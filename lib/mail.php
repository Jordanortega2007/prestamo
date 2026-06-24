<?php
require_once __DIR__ . '/../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

class Mailer
{
    private static $instance = null;
    private $mail;
    private $enabled = true;

    private function __construct()
    {
        $this->mail = new PHPMailer(true);

        $smtpHost = getenv('SMTP_HOST') ?: '';
        $smtpPort = getenv('SMTP_PORT') ?: '587';
        $smtpUser = getenv('SMTP_USER') ?: '';
        $smtpPass = getenv('SMTP_PASS') ?: '';
        $fromEmail = getenv('SMTP_FROM_EMAIL') ?: 'noreply@creditosfaciles.co';
        $fromName = getenv('SMTP_FROM_NAME') ?: APP_NAME;

        if (empty($smtpHost)) {
            $this->enabled = false;
            return;
        }

        try {
            $this->mail->isSMTP();
            $this->mail->Host = $smtpHost;
            $this->mail->SMTPAuth = true;
            $this->mail->Username = $smtpUser;
            $this->mail->Password = $smtpPass;
            $this->mail->SMTPSecure = intval($smtpPort) === 465 ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
            $this->mail->Port = intval($smtpPort);
            $this->mail->setFrom($fromEmail, $fromName);
            $this->mail->CharSet = 'UTF-8';
            $this->mail->isHTML(true);
        } catch (Exception $e) {
            error_log("Mailer init: " . $e->getMessage());
            $this->enabled = false;
        }
    }

    public static function getInstance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function isEnabled()
    {
        return $this->enabled;
    }

    private function send($to, $name, $subject, $htmlBody)
    {
        if (!$this->enabled) return false;
        try {
            $this->mail->clearAddresses();
            $this->mail->addAddress($to, $name);
            $this->mail->Subject = $subject;
            $this->mail->Body = $this->wrapTemplate($htmlBody);
            $this->mail->AltBody = strip_tags(str_replace(['<br>', '<br/>', '</p>'], "\n", $htmlBody));
            $this->mail->send();
            return true;
        } catch (Exception $e) {
            error_log("Mailer send to $to: " . $e->getMessage());
            return false;
        }
    }

    private function wrapTemplate($content)
    {
        $year = date('Y');
        return <<<HTML
<!DOCTYPE html>
<html lang="es">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<style>
  body { margin:0; padding:0; background:#f4f7fc; font-family:'Segoe UI','Helvetica Neue',Arial,sans-serif; }
  .container { max-width:600px; margin:0 auto; padding:30px 20px; }
  .header { text-align:center; padding:30px 0 20px; }
  .header h1 { color:#0b3d2e; font-size:28px; margin:0; }
  .header h1 span { color:#00b894; }
  .card { background:#fff; border-radius:12px; padding:35px; box-shadow:0 2px 12px rgba(0,0,0,.08); }
  .footer { text-align:center; padding:25px 0; color:#8899aa; font-size:13px; }
  .footer a { color:#00b894; text-decoration:none; }
  .btn { display:inline-block; padding:12px 28px; border-radius:8px; text-decoration:none; font-weight:600; }
  .btn-primary { background:#0b3d2e; color:#fff; }
  .badge { display:inline-block; padding:4px 12px; border-radius:20px; font-size:13px; font-weight:600; }
  .badge-success { background:#d4edda; color:#155724; }
  .badge-danger { background:#f8d7da; color:#721c24; }
  .badge-warning { background:#fff3cd; color:#856404; }
  .badge-info { background:#d1ecf1; color:#0c5460; }
</style></head>
<body>
<div class="container">
  <div class="header"><h1>Fin<span>Loan</span></h1></div>
  <div class="card">$content</div>
  <div class="footer">
    <p>Créditos Fáciles — Préstamos en Línea</p>
    <p><a href="https://creditosfaciles.co">creditosfaciles.co</a> &bull; Bogotá, Colombia</p>
    <p style="margin-top:10px;font-size:11px;color:#aabbcc;">
      Este correo fue generado automáticamente. No respondas a este mensaje.<br>
      &copy; $year FinLoan. Todos los derechos reservados.
    </p>
  </div>
</div>
</body>
</html>
HTML;
    }

    public function sendWelcome($to, $name)
    {
        $body = <<<HTML
<h2 style="margin-top:0;color:#0b3d2e;">¡Bienvenido, $name!</h2>
<p>Tu cuenta en <strong>FinLoan</strong> ha sido creada exitosamente.</p>
<p>Ya puedes iniciar sesión y solicitar tu primer préstamo de manera rápida y segura.</p>
<div style="text-align:center;margin:30px 0;">
  <a href="https://creditosfaciles.co/login.php" class="btn btn-primary">Iniciar sesión</a>
</div>
<table style="width:100%;border-collapse:collapse;margin-top:20px;">
  <tr><td style="padding:8px 0;color:#667788;">¿Qué puedes hacer ahora?</td></tr>
  <tr><td style="padding:4px 0;">✓ Solicitar un préstamo de \$500.000 a \$50.000.000</td></tr>
  <tr><td style="padding:4px 0;">✓ Simular cuotas mensuales según tu capacidad de pago</td></tr>
  <tr><td style="padding:4px 0;">✓ Dar seguimiento a tus solicitudes en tiempo real</td></tr>
</table>
HTML;
        return $this->send($to, $name, 'Bienvenido a FinLoan — ' . APP_NAME, $body);
    }

    public function sendLoanReceived($to, $name, $loanId)
    {
        $id = '#S-' . str_pad($loanId, 4, '0', STR_PAD_LEFT);
        $body = <<<HTML
<h2 style="margin-top:0;color:#0b3d2e;">Solicitud recibida</h2>
<p>Hola <strong>$name</strong>,</p>
<p>Tu solicitud de préstamo <strong>$id</strong> ha sido recibida correctamente.</p>
<p>Un administrador revisará tu información y se comunicará contigo en un plazo de <strong>24 a 72 horas hábiles</strong>.</p>
<div style="text-align:center;margin:30px 0;">
  <a href="https://creditosfaciles.co/mis-prestamos.php" class="btn btn-primary">Ver mis solicitudes</a>
</div>
HTML;
        return $this->send($to, $name, "Solicitud $id recibida — " . APP_NAME, $body);
    }

    public function sendLoanStatus($to, $name, $loanId, $status, $observations = '')
    {
        $id = '#S-' . str_pad($loanId, 4, '0', STR_PAD_LEFT);
        $statusLabels = [
            'en_revision' => ['En revisión', 'badge-info', 'está siendo revisada por nuestro equipo.'],
            'aprobado' => ['Aprobado', 'badge-success', 'ha sido aprobado. Nos pondremos en contacto para coordinar el desembolso.'],
            'rechazado' => ['Rechazado', 'badge-danger', 'no ha sido aprobado en esta ocasión.'],
            'desembolsado' => ['Desembolsado', 'badge-success', 'ha sido desembolsado exitosamente.'],
            'documentacion_requerida' => ['Documentación requerida', 'badge-warning', 'requiere documentación adicional.'],
        ];
        list($label, $badgeClass, $message) = $statusLabels[$status] ?? ['Actualizado', 'badge-info', 'ha sido actualizado.'];
        $obsHtml = $observations ? "<p><strong>Observaciones del administrador:</strong></p><blockquote style=\"background:#f8f9fa;padding:15px;border-radius:8px;margin:15px 0;color:#555;\">" . nl2br(htmlspecialchars($observations)) . "</blockquote>" : '';
        $body = <<<HTML
<h2 style="margin-top:0;color:#0b3d2e;">Estado de tu solicitud</h2>
<p>Hola <strong>$name</strong>,</p>
<p>Tu solicitud <strong>$id</strong> <span class="badge $badgeClass">$label</span></p>
<p>$message</p>
$obsHtml
<div style="text-align:center;margin:30px 0;">
  <a href="https://creditosfaciles.co/mis-prestamos.php" class="btn btn-primary">Ver detalle</a>
</div>
HTML;
        return $this->send($to, $name, "Solicitud $id — $label", $body);
    }

    public function sendDocumentRequest($to, $name, $loanId, $observations)
    {
        $id = '#S-' . str_pad($loanId, 4, '0', STR_PAD_LEFT);
        $obsHtml = nl2br(htmlspecialchars($observations));
        $body = <<<HTML
<h2 style="margin-top:0;color:#856404;">Documentación requerida</h2>
<p>Hola <strong>$name</strong>,</p>
<p>Para continuar con el proceso de tu solicitud <strong>$id</strong>, necesitamos que nos hagas llegar la siguiente documentación:</p>
<blockquote style="background:#fff3cd;padding:15px;border-radius:8px;margin:15px 0;color:#856404;">$obsHtml</blockquote>
<p>Por favor, envía los documentos escaneados o fotografiados a través de los canales de atención al cliente.</p>
<div style="text-align:center;margin:30px 0;">
  <a href="https://creditosfaciles.co/mis-prestamos.php" class="btn btn-primary">Ver solicitud</a>
</div>
HTML;
        return $this->send($to, $name, "Documentación requerida — $id", $body);
    }

    public function sendPasswordChanged($to, $name)
    {
        $body = <<<HTML
<h2 style="margin-top:0;color:#0b3d2e;">Contraseña actualizada</h2>
<p>Hola <strong>$name</strong>,</p>
<p>Tu contraseña de acceso a <strong>FinLoan</strong> ha sido cambiada exitosamente.</p>
<p>Si no realizaste este cambio, por favor contáctanos de inmediato al correo <a href="mailto:soporte@creditosfaciles.co">soporte@creditosfaciles.co</a>.</p>
<div style="text-align:center;margin:30px 0;">
  <a href="https://creditosfaciles.co/login.php" class="btn btn-primary">Iniciar sesión</a>
</div>
HTML;
        return $this->send($to, $name, 'Contraseña actualizada — ' . APP_NAME, $body);
    }

    public function sendAccountLocked($to, $name, $minutes = 15)
    {
        $body = <<<HTML
<h2 style="margin-top:0;color:#721c24;">Cuenta bloqueada temporalmente</h2>
<p>Hola <strong>$name</strong>,</p>
<p>Tu cuenta ha sido bloqueada temporalmente por <strong>$minutes minutos</strong> debido a múltiples intentos de inicio de sesión fallidos.</p>
<p>Pasado ese tiempo podrás intentar nuevamente. Si olvidaste tu contraseña, puedes solicitar un restablecimiento.</p>
<p>Si reconoces esta actividad, puedes ignorar este mensaje.</p>
<div style="text-align:center;margin:30px 0;">
  <a href="https://creditosfaciles.co/login.php" class="btn btn-primary">Ir al inicio de sesión</a>
</div>
HTML;
        return $this->send($to, $name, 'Cuenta bloqueada — ' . APP_NAME, $body);
    }
}
