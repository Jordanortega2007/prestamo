<?php
class JWT {
    private static $secret = 'FinLoan_JWT_S3cr3tK3y_2026_X!';

    public static function encode($payload) {
        $payload['iat'] = $payload['iat'] ?? time();
        $payload['exp'] = $payload['exp'] ?? time() + 7200;
        $header = self::base64url(json_encode(['typ' => 'JWT', 'alg' => 'HS256']));
        $payloadEnc = self::base64url(json_encode($payload));
        $signature = self::base64url(hash_hmac('sha256', "$header.$payloadEnc", self::$secret, true));
        return "$header.$payloadEnc.$signature";
    }

    public static function decode($token) {
        $parts = explode('.', $token);
        if (count($parts) !== 3) return null;
        $payload = json_decode(self::base64urlDecode($parts[1]), true);
        if (!$payload) return null;
        $signature = self::base64urlDecode($parts[2]);
        $expected = hash_hmac('sha256', "{$parts[0]}.{$parts[1]}", self::$secret, true);
        if (!hash_equals($expected, $signature)) return null;
        if (isset($payload['exp']) && $payload['exp'] < time()) return null;
        return $payload;
    }

    private static function base64url($data) {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function base64urlDecode($data) {
        return base64_decode(strtr($data, '-_', '+/'));
    }
}
