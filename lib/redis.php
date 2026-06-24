<?php

class RedisClient {
    private static $instance = null;
    private $client = null;
    private $fallback = false;
    private $fallbackDir = '';

    private function __construct() {
        $host = defined('REDIS_HOST') ? REDIS_HOST : '127.0.0.1';
        $port = defined('REDIS_PORT') ? REDIS_PORT : 6379;
        $pass = defined('REDIS_PASSWORD') ? REDIS_PASSWORD : '';
        $this->fallbackDir = sys_get_temp_dir() . '/redis_fallback';
        if (!is_dir($this->fallbackDir)) @mkdir($this->fallbackDir, 0777, true);

        if (class_exists('\Predis\Client')) {
            try {
                $params = ['scheme' => 'tcp', 'host' => $host, 'port' => $port, 'timeout' => 1.0];
                if ($pass) $params['password'] = $pass;
                $this->client = new \Predis\Client($params);
                $this->client->ping();
                return;
            } catch (Exception $e) {
                error_log("RedisClient: Predis connection failed: " . $e->getMessage());
            }
        }
        $this->fallback = true;
    }

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function isAvailable() {
        return !$this->fallback;
    }

    public function ping() {
        if ($this->fallback) return 'PONG (file)';
        try { return $this->client->ping(); }
        catch (Exception $e) { $this->fallback = true; return 'PONG (file)'; }
    }

    public function incr($key, $ttl = 0) {
        if (!$this->fallback) {
            try {
                $val = $this->client->incr($key);
                if ($ttl > 0) $this->client->expire($key, $ttl);
                return $val;
            } catch (Exception $e) { $this->fallback = true; }
        }
        $file = $this->fallbackDir . '/' . md5($key) . '.json';
        $data = @file_exists($file) ? json_decode(file_get_contents($file), true) : ['count' => 0, 'time' => time()];
        if ($data['time'] < time() - $ttl) { $data = ['count' => 0, 'time' => time()]; }
        $data['count']++;
        file_put_contents($file, json_encode($data));
        return $data['count'];
    }

    public function get($key) {
        if (!$this->fallback) {
            try { return $this->client->get($key); }
            catch (Exception $e) { $this->fallback = true; }
        }
        $file = $this->fallbackDir . '/' . md5($key) . '.val';
        return @file_exists($file) ? file_get_contents($file) : null;
    }

    public function set($key, $value, $ttl = 0) {
        if (!$this->fallback) {
            try {
                $r = $this->client->set($key, $value);
                if ($ttl > 0) $this->client->expire($key, $ttl);
                return $r;
            } catch (Exception $e) { $this->fallback = true; }
        }
        $file = $this->fallbackDir . '/' . md5($key) . '.val';
        file_put_contents($file, $value);
        return true;
    }

    public function exists($key) {
        if (!$this->fallback) {
            try { return $this->client->exists($key); }
            catch (Exception $e) { $this->fallback = true; }
        }
        return file_exists($this->fallbackDir . '/' . md5($key) . '.val');
    }

    public function lpush($queue, $data) {
        $json = json_encode($data, JSON_UNESCAPED_UNICODE);
        if (!$this->fallback) {
            try { return $this->client->lpush($queue, [$json]); }
            catch (Exception $e) { $this->fallback = true; }
        }
        $file = $this->fallbackDir . '/' . md5($queue) . '.queue';
        $items = @file_exists($file) ? json_decode(file_get_contents($file), true) : [];
        array_unshift($items, $data);
        file_put_contents($file, json_encode($items, JSON_UNESCAPED_UNICODE));
        return count($items);
    }

    public function rpop($queue) {
        if (!$this->fallback) {
            try { $val = $this->client->rpop($queue); return $val ? json_decode($val, true) : null; }
            catch (Exception $e) { $this->fallback = true; }
        }
        $file = $this->fallbackDir . '/' . md5($queue) . '.queue';
        $items = @file_exists($file) ? json_decode(file_get_contents($file), true) : [];
        if (empty($items)) return null;
        $item = array_pop($items);
        file_put_contents($file, json_encode($items, JSON_UNESCAPED_UNICODE));
        return $item;
    }

    public function llen($queue) {
        if (!$this->fallback) {
            try { return $this->client->llen($queue); }
            catch (Exception $e) { $this->fallback = true; }
        }
        $file = $this->fallbackDir . '/' . md5($queue) . '.queue';
        $items = @file_exists($file) ? json_decode(file_get_contents($file), true) : [];
        return count($items);
    }

    public function ttl($key) {
        if (!$this->fallback) {
            try { return $this->client->ttl($key); }
            catch (Exception $e) { $this->fallback = true; }
        }
        return -1;
    }

    public function expire($key, $ttl) {
        if (!$this->fallback) {
            try { return $this->client->expire($key, $ttl); }
            catch (Exception $e) { $this->fallback = true; }
        }
        return true;
    }

    public function rateLimitCheck($key, $max = 60, $window = 60) {
        $redisKey = 'ratelimit:' . $key;
        $count = $this->incr($redisKey);
        if ($count === 1) $this->expire($redisKey, $window);
        return $count <= $max;
    }

    public function queuePush($queue, $data) {
        return $this->lpush('queue:' . $queue, $data);
    }

    public function queuePop($queue) {
        return $this->rpop('queue:' . $queue);
    }

    public function queueLength($queue) {
        return $this->llen('queue:' . $queue);
    }
}
