# Guía de Despliegue — Créditos Fáciles

> URL: https://creditosfaciles.co
> Stack: PHP 8.2 + MySQL 8 + Nginx + Docker (opcional)

---

## 1. Despliegue Rápido con Docker (Recomendado)

### Requisitos
- Docker 24+ y Docker Compose 2.20+
- Git
- Dominio: `creditosfaciles.co` apuntando al servidor

### Pasos

```bash
# 1. Clonar repositorio
git clone <repo> /var/www/creditosfaciles
cd /var/www/creditosfaciles

# 2. Configurar variables de entorno
cp .env.production .env
# Editar .env con valores reales:
#   DB_PASS=<contraseña-segura>
#   DB_ROOT_PASS=<contraseña-root>
#   JWT_SECRET=<64-caracteres-hex>

# 3. Generar SSL con Let's Encrypt
sudo apt install certbot
sudo certbot certonly --standalone -d creditosfaciles.co -d www.creditosfaciles.co
sudo cp /etc/letsencrypt/live/creditosfaciles.co/fullchain.pem docker/ssl/cert.pem
sudo cp /etc/letsencrypt/live/creditosfaciles.co/privkey.pem docker/ssl/key.pem

# 4. Iniciar servicios
docker-compose up -d --build

# 5. Ejecutar migración
docker exec creditosfaciles_app php /var/www/html/migracion.php

# 6. Verificar
curl https://creditosfaciles.co/health
curl https://creditosfaciles.co/api/health
```

### Comandos útiles

```bash
# Ver logs
docker-compose logs -f app
docker-compose logs -f db

# Reiniciar servicios
docker-compose restart

# Backup BD
docker exec creditosfaciles_db mysqldump -u root -p creditosfaciles_db > backup.sql

# Restaurar BD
cat backup.sql | docker exec -i creditosfaciles_db mysql -u root -p creditosfaciles_db

# Escalar
docker-compose up -d --scale app=3
```

---

## 2. Despliegue en VPS (Ubuntu 24.04) — Sin Docker

### Requisitos
- Ubuntu 24.04 LTS
- PHP 8.2+ (php-fpm, mysql, mbstring, xml, curl, gd, bcmath)
- MySQL 8.0+
- Nginx 1.24+
- Composer (si se requiere)
- Certbot (Let's Encrypt)

### Instalación de dependencias

```bash
# Actualizar sistema
sudo apt update && sudo apt upgrade -y

# Instalar PHP 8.2 + extensiones
sudo apt install -y php8.2 php8.2-fpm php8.2-mysql php8.2-mbstring \
    php8.2-xml php8.2-curl php8.2-gd php8.2-bcmath php8.2-opcache \
    php8.2-intl php8.2-zip

# Instalar Nginx
sudo apt install -y nginx

# Instalar MySQL 8
sudo apt install -y mysql-server
sudo mysql_secure_installation

# Instalar Certbot
sudo apt install -y certbot python3-certbot-nginx
```

### Configurar aplicación

```bash
# Crear directorio
sudo mkdir -p /var/www/creditosfaciles
cd /var/www/creditosfaciles

# Copiar archivos
# (scp, rsync, o git clone aquí)
sudo chown -R www-data:www-data /var/www/creditosfaciles
sudo chmod -R 755 /var/www/creditosfaciles/storage /var/www/creditosfaciles/uploads

# Configurar Nginx
sudo cp docker/nginx.conf /etc/nginx/sites-available/creditosfaciles
sudo ln -sf /etc/nginx/sites-available/creditosfaciles /etc/nginx/sites-enabled/
sudo rm /etc/nginx/sites-enabled/default
sudo nginx -t
sudo systemctl reload nginx

# SSL
sudo certbot --nginx -d creditosfaciles.co -d www.creditosfaciles.co

# Base de datos
sudo mysql -u root -p -e "CREATE DATABASE creditosfaciles_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
sudo mysql -u root -p -e "CREATE USER 'creditos_user'@'localhost' IDENTIFIED BY '<tu-contraseña>';"
sudo mysql -u root -p -e "GRANT ALL PRIVILEGES ON creditosfaciles_db.* TO 'creditos_user'@'localhost';"
sudo mysql -u root -p -e "FLUSH PRIVILEGES;"

# Migrar BD
cd /var/www/creditosfaciles
php migracion.php

# Configurar PHP
sudo cp docker/php.ini /etc/php/8.2/fpm/conf.d/99-production.ini
sudo systemctl restart php8.2-fpm
```

### Optimización

```bash
# OpCache
echo 'opcache.enable=1
opcache.memory_consumption=128
opcache.interned_strings_buffer=8
opcache.max_accelerated_files=10000
opcache.revalidate_freq=60' | sudo tee /etc/php/8.2/fpm/conf.d/10-opcache.ini

# Tareas programadas (cron)
crontab -e
# Agregar:
* * * * * php /var/www/creditosfaciles/cron.php >> /var/log/creditosfaciles/cron.log 2>&1
0 3 * * * certbot renew --quiet
```

---

## 3. Despliegue en Hostinger / Compartido

Hostinger y similares NO soportan Docker. Usar despliegue manual:

1. **Subir archivos** vía FTP/cPanel a `public_html/`
2. **Base de datos**: Crear BD en cPanel → importar schema desde `database/init.sql`
3. **Configurar** `config.php` con datos de la BD de Hostinger
4. **SSL**: Activar SSL gratuito desde cPanel (AutoSSL)
5. **.htaccess** (Hostinger usa Apache):

```apache
# .htaccess para Hostinger/Apache
<IfModule mod_rewrite.c>
    RewriteEngine On

    # HTTPS redirect
    RewriteCond %{HTTPS} off
    RewriteRule ^(.*)$ https://%{HTTP_HOST}/$1 [R=301,L]

    # Friendly URLs
    RewriteRule ^login$ login.php [L]
    RewriteRule ^registro$ register.php [L]
    RewriteRule ^dashboard$ dashboard.php [L]
    RewriteRule ^solicitar-prestamo$ solicitar.php [L]
    RewriteRule ^mis-solicitudes$ mis-prestamos.php [L]
    RewriteRule ^perfil$ perfil.php [L]
    RewriteRule ^faq$ faq.php [L]
    RewriteRule ^simulador$ simulador.php [L]
    RewriteRule ^pagos$ pagos.php [L]
    RewriteRule ^cerrar-sesion$ logout.php [L]

    # API
    RewriteRule ^api/(.*)$ api/router.php?action=$1 [QSA,L]

    # Security
    <FilesMatch "\.(env|sql|md|log|yml|yaml|json)$">
        Require all denied
    </FilesMatch>
</IfModule>
```

---

## 4. Despliegue en DigitalOcean Droplet

DigitalOcean ofrece droplets con Docker preinstalado.

### Usando Docker (recomendado)
```bash
# Seguir pasos de "Despliegue Rápido con Docker" arriba

# Firewall
ufw allow 22/tcp
ufw allow 80/tcp
ufw allow 443/tcp
ufw enable

# Monitoreo básico
apt install -y htop net-tools
```

### Usando 1-Click LAMP
```bash
# Usar droplet "LAMP on Ubuntu 24.04" desde marketplace
# Seguir pasos de "VPS" arriba
```

---

## 5. SSL / HTTPS

### Generación automática (recomendado)

```bash
# El script maneja instalación de acme.sh + emisión + renovación
bash scripts/ssl-setup.sh admin@creditosfaciles.co creditosfaciles.co

# Opción Docker:
bash scripts/ssl-setup-docker.sh admin@creditosfaciles.co creditosfaciles.co
```

### Let's Encrypt (manual)
```bash
sudo certbot certonly --webroot -w /var/www/html -d creditosfaciles.co
sudo cp /etc/letsencrypt/live/creditosfaciles.co/fullchain.pem docker/ssl/cert.pem
sudo cp /etc/letsencrypt/live/creditosfaciles.co/privkey.pem docker/ssl/key.pem
```

### Auto-renewal
Con Docker Compose, el servicio `ssl-renew` usa `neilpang/acme.sh` en modo daemon y renueva automáticamente.

Si usas certbot, añadir a crontab:
```bash
0 3 * * * certbot renew --quiet && cp /etc/letsencrypt/live/creditosfaciles.co/fullchain.pem /path/to/docker/ssl/cert.pem && cp /etc/letsencrypt/live/creditosfaciles.co/privkey.pem /path/to/docker/ssl/key.pem && docker exec creditosfaciles_app nginx -s reload
```

### Verificar SSL
```bash
# Verificar expiración
bash scripts/ssl-check.sh

# Verificar conexión HTTPS
curl -I https://creditosfaciles.co
# HTTP/2 200
# strict-transport-security: max-age=31536000
```

---

## 6. Monitoreo

### Health check
```bash
# Endpoint de salud
curl https://creditosfaciles.co/api/health
# Respuesta esperada:
# {"estado":"ok","servicio":"Creditos Faciles","version":"2.0.0","timestamp":"2026-06-23T..."}
```

### Logs
```bash
# Docker
docker-compose logs -f --tail=100 app

# Nginx
tail -f /var/log/nginx/access.log
tail -f /var/log/nginx/error.log

# PHP
tail -f /var/log/php/error.log
```

---

## 7. Backup y Restauración

### Scripts disponibles

| Script | Propósito |
|--------|-----------|
| `scripts/backup.sh` | Backup local: BD + archivos + rotación 30 días |
| `scripts/backup-s3.sh` | Sincronizar backups a S3/cloud (requiere rclone) |
| `scripts/crontab.example` | Programación cron de todos los scripts |

### Backup local (automático)

```bash
# Ejecución manual
bash scripts/backup.sh

# Output:
#   /var/backups/creditosfaciles/
#   ├── db_20260623_040000.sql.gz
#   ├── files_20260623_040000.tar.gz
#   └── backup_20260623_040000.log
```

### Installar cron automático

```bash
# 1. Crear directorio de logs
sudo mkdir -p /var/log/creditosfaciles

# 2. Vincular scripts a /usr/local/bin/
sudo ln -sf /var/www/creditosfaciles/scripts/backup.sh /usr/local/bin/backup.sh
sudo ln -sf /var/www/creditosfaciles/scripts/backup-s3.sh /usr/local/bin/backup-s3.sh

# 3. Instalar crontab
crontab /var/www/creditosfaciles/scripts/crontab.example

# 4. Verificar
crontab -l
```

### Backup en la nube (S3, B2, Spaces)

```bash
# 1. Instalar rclone
curl https://rclone.org/install.sh | sudo bash

# 2. Configurar remote (ej: AWS S3)
rclone config
#   name: s3
#   type: s3
#   provider: AWS
#   env_auth: false
#   access_key_id: AKIA...
#   secret_access_key: ...

# 3. Ejecutar sync
bash scripts/backup-s3.sh

# 4. Verificar
rclone ls s3:creditosfaciles-backup
```

### Restaurar

```bash
# Restaurar BD
gunzip < /var/backups/creditosfaciles/db_20260623.sql.gz | \
    docker exec -i creditosfaciles_db mysql -u root -p"$DB_ROOT_PASS" creditosfaciles_db

# Restaurar archivos
tar -xzf /var/backups/creditosfaciles/files_20260623.tar.gz \
    -C /var/www/creditosfaciles/

# Restaurar desde S3
rclone copy s3:creditosfaciles-backup/db_20260623.sql.gz /tmp/
gunzip < /tmp/db_20260623.sql.gz | \
    docker exec -i creditosfaciles_db mysql -u root -p"$DB_ROOT_PASS" creditosfaciles_db
```

---

## 8. URLs de la aplicación

| Ruta amigable   | Archivo real        | Descripción              |
|-----------------|---------------------|--------------------------|
| `/`             | `index.php`         | Landing page             |
| `/login`        | `login.php`         | Inicio de sesión         |
| `/registro`     | `register.php`      | Registro de usuario      |
| `/dashboard`    | `dashboard.php`     | Panel de usuario         |
| `/solicitar-prestamo` | `solicitar.php` | Solicitar préstamo      |
| `/mis-solicitudes` | `mis-prestamos.php` | Ver solicitudes       |
| `/simulador`    | `simulador.php`     | Simulador de préstamos   |
| `/perfil`       | `perfil.php`        | Editar perfil            |
| `/faq`          | `faq.php`           | Preguntas frecuentes     |
| `/pagos`        | `pagos.php`         | Pagos                    |
| `/admin`        | `admin/index.php`   | Admin dashboard          |
| `/admin/prestamos` | `admin/solicitudes.php` | Admin: solicitudes  |
| `/admin/usuarios` | `admin/usuarios.php` | Admin: usuarios       |
| `/api/*`        | `api/router.php`    | API REST                 |
| `/404`          | `404.php`           | Página 404               |
| `/sitemap.xml`  | `sitemap.xml`       | Sitemap SEO              |
| `/robots.txt`   | `robots.txt`        | Robots SEO               |

---

## 9. Seguridad

### Headers HTTP (configurados en nginx.conf)
- `Strict-Transport-Security` — HSTS 1 año
- `X-Frame-Options: SAMEORIGIN`
- `X-Content-Type-Options: nosniff`
- `Content-Security-Policy` — CSP restrictivo
- `Referrer-Policy: strict-origin-when-cross-origin`
- `Permissions-Policy` — Sin permisos de cámara/micrófono

### Rate Limiting
- API: 60 requests/minuto por IP
- Login: 5 intentos antes de bloqueo de 15 minutos

### JWT
- Algoritmo: HS256
- Expiración: 2 horas
- Cookie HttpOnly + Secure + SameSite

---

## 10. Correo Electrónico (SMTP)

### Configuración
Las notificaciones por correo se envían vía SMTP usando PHPMailer. Configurar en `.env`:

```
SMTP_HOST=smtp.tu-proveedor.com
SMTP_PORT=587
SMTP_USER=noreply@creditosfaciles.co
SMTP_PASS=<contraseña-smtp>
SMTP_FROM_EMAIL=noreply@creditosfaciles.co
SMTP_FROM_NAME=Créditos Fáciles
```

### Tipos de correo enviados

| Evento | Destinatario | Asunto |
|--------|-------------|--------|
| Registro de usuario | Cliente | Bienvenido a FinLoan |
| Solicitud creada | Cliente | Solicitud #S-XXXX recibida |
| En validación | Cliente | Solicitud #S-XXXX — En validación |
| Documentación requerida | Cliente | Documentación requerida — #S-XXXX |
| Préstamo aprobado | Cliente | Solicitud #S-XXXX — Aprobado |
| Préstamo rechazado | Cliente | Solicitud #S-XXXX — Rechazado |
| Préstamo desembolsado | Cliente | Solicitud #S-XXXX — Desembolsado |
| Contraseña cambiada | Cliente | Contraseña actualizada |
| Cuenta bloqueada | Cliente | Cuenta bloqueada |

### Sin SMTP configurado
Si `SMTP_HOST` está vacío, el sistema funciona sin correos. Las notificaciones internas (en la plataforma) siempre se registran.

### Proveedores recomendados
- **Hostinger**: `smtp.hostinger.com:587` (autenticación completa)
- **SendGrid**: `smtp.sendgrid.net:587` (API Key como password)
- **Mailgun**: `smtp.mailgun.org:587`
- **Gmail**: `smtp.gmail.com:587` (requiere App Password)

### Verificar envío
```bash
php -r "require 'lib/mail.php'; Mailer::getInstance()->sendWelcome('test@ejemplo.com', 'Test');"
```

---

## 11. CI/CD (GitHub Actions)

### Pipeline

El proyecto incluye un pipeline automatizado en `.github/workflows/deploy.yml` con 5 jobs:

```
lint → test → build → deploy → notify
```

| Job | Descripción |
|-----|-------------|
| `lint` | Valida `composer.json` + PHP syntax check en todos los archivos `.php` |
| `test` | Ejecuta los 63 tests QA (`tests/ejecutar.php`) |
| `build` | Construye imagen Docker y la sube a Docker Hub con tags `latest` + `{sha}` |
| `deploy` | Conecta via SSH al VPS y ejecuta `scripts/deploy.sh {sha}` |
| `notify` | Reporta el estado final del despliegue |

### Secrets requeridos en GitHub (`Settings → Secrets and variables → Actions`)

| Secret | Descripción |
|--------|-------------|
| `DOCKER_USERNAME` | Usuario de Docker Hub |
| `DOCKER_PASSWORD` | Password o token de Docker Hub |
| `VPS_HOST` | IP o dominio del servidor |
| `VPS_USER` | Usuario SSH (ej: `root`) |
| `VPS_SSH_KEY` | Clave privada SSH (nunca compartir) |
| `VPS_PORT` | Puerto SSH (default: `22`) |
| `JWT_SECRET` | Secreto JWT (64 caracteres hex) |
| `DB_PASS` | Contraseña de base de datos |
| `DB_ROOT_PASS` | Contraseña root de MySQL |

### Configurar secrets (automático)

```bash
# 1. Instalar gh CLI
sudo apt install gh

# 2. Autenticar
gh auth login

# 3. Configurar repo (reemplazar con tu usuario/repo)
export REPO="tu-usuario/creditosfaciles"

# 4. Ejecutar script interactivo
bash scripts/setup-github-secrets.sh
```

### Configurar secrets (manual)

En GitHub:
1. Ir a `Settings → Secrets and variables → Actions`
2. Crear cada secret con el botón `New repository secret`
3. Añadir los 9 secrets listados arriba

### Flujo de trabajo

```bash
# 1. Clonar en el VPS (solo la primera vez)
git clone https://github.com/tu-usuario/creditosfaciles.git /var/www/creditosfaciles
cd /var/www/creditosfaciles
cp .env.production .env
# Editar .env con valores reales

# 2. Hacer cambios y push
git add .
git commit -m "feat: agrega tal cosa"
git push origin main

# 3. El pipeline se ejecuta automáticamente
#    Ver en: https://github.com/tu-usuario/creditosfaciles/actions
```

### Despliegue manual (sin CI/CD)

```bash
# En el VPS
cd /var/www/creditosfaciles
git pull origin main
bash scripts/deploy.sh
```

---

## 12. Troubleshooting

### Error 502 Bad Gateway
```bash
# PHP-FPM no está corriendo
sudo systemctl status php8.2-fpm
sudo systemctl restart php8.2-fpm
```

### Error 503 Service Unavailable
```bash
# Modo mantenimiento activo
rm /var/www/html/maintenance.enable
```

### Error "Connection refused" en BD
```bash
# Verificar MySQL
sudo systemctl status mysql
docker-compose logs db
```

### Permisos de archivos
```bash
sudo chown -R www-data:www-data /var/www/creditosfaciles
sudo find /var/www/creditosfaciles -type f -exec chmod 644 {} \;
sudo find /var/www/creditosfaciles -type d -exec chmod 755 {} \;
```

---

## 13. Referencias

- Docker: https://docs.docker.com/
- Nginx: https://nginx.org/en/docs/
- PHP 8.2: https://www.php.net/manual/en/
- MySQL 8: https://dev.mysql.com/doc/
- Let's Encrypt: https://letsencrypt.org/
- Certbot: https://certbot.eff.org/
