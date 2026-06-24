<?php
require_once 'config.php';
require_once 'middleware.php';
require_once 'lib/mail.php';
requireAuth();
$uid = $_SESSION['usuario_id'];
$user = db_fetchOne("SELECT * FROM usuarios WHERE id=?", [$uid], 'i');
$error = $success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken();
    $nombre = trim($_POST['nombre'] ?? '');
    $telefono = trim($_POST['telefono'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $ingresos = trim($_POST['ingresos'] ?? '');
    $password_actual = $_POST['password_actual'] ?? '';
    $password_nueva = $_POST['password_nueva'] ?? '';
    $v = new Validador(compact('nombre','email'));
    $v->campo('nombre')->requerido('El nombre es obligatorio.');
    $v->campo('email')->requerido('El correo es obligatorio.')->email('Correo inválido.');
    if (!empty($password_nueva)) {
        $v->campo('password_nueva')->longitudMin(8, 'Mínimo 8 caracteres.');
    }
    if (!$v->valido()) {
        $error = $v->primerError();
    } elseif (!empty($email) && $email !== $user['email']) {
        $existe = db_fetchOne("SELECT id FROM usuarios WHERE email=? AND id!=?", [$email, $uid], 'si');
        if ($existe) $error = 'El correo ya está registrado.';
    }
    if (!$error) {
        if (!empty($password_nueva)) {
            if (!password_verify($password_actual, $user['password'])) {
                $error = 'La contraseña actual no es correcta.';
            } else {
                $hash = hashPassword($password_nueva);
                db_query("UPDATE usuarios SET nombre=?, email=?, telefono=?, ingresos_mensuales=?, password=? WHERE id=?",
                    [$nombre, $email, $telefono, $ingresos, $hash, $uid], 'sssdsi');
                queueMail('password_changed', ['email' => $email, 'nombre' => $nombre]);
            }
        } else {
            db_query("UPDATE usuarios SET nombre=?, email=?, telefono=?, ingresos_mensuales=? WHERE id=?",
                [$nombre, $email, $telefono, $ingresos, $uid], 'sssdi');
        }
        if (!$error) {
            $_SESSION['nombre'] = $nombre;
            $_SESSION['email'] = $email;
            auditoria_registrar('Actualización de perfil', "Usuario ID: $uid");
            $success = 'Perfil actualizado correctamente.';
            $user = db_fetchOne("SELECT * FROM usuarios WHERE id=?", [$uid], 'i');
        }
    }
}
$titulo = '- Mi Perfil';
include 'header.php';
?>
<div class="container">
  <div class="row justify-content-center">
    <div class="col-lg-8">
      <h4 class="fw-bold mb-4"><i class="bi bi-person-fill"></i> Mi Perfil</h4>
      <?php if ($success): ?>
      <div class="alert alert-success alert-loan"><i class="bi bi-check-circle-fill"></i> <?= $success ?></div>
      <?php endif; ?>
      <?php if ($error): ?>
      <div class="alert alert-danger alert-loan"><i class="bi bi-exclamation-triangle-fill"></i> <?= $error ?></div>
      <?php endif; ?>
      <div class="card-dashboard"><div class="card-body">
        <form method="POST">
          <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
          <div class="row g-3">
            <div class="col-6"><label class="form-label">Nombre</label><input type="text" name="nombre" class="form-control" value="<?= htmlspecialchars($user['nombre']??'', ENT_QUOTES, 'UTF-8') ?>" required></div>
            <div class="col-6"><label class="form-label">Correo</label><input type="email" name="email" class="form-control" value="<?= htmlspecialchars($user['email']??'', ENT_QUOTES, 'UTF-8') ?>" required></div>
            <div class="col-6"><label class="form-label">Teléfono</label><input type="text" name="telefono" class="form-control" value="<?= htmlspecialchars($user['telefono']??'', ENT_QUOTES, 'UTF-8') ?>"></div>
            <div class="col-6"><label class="form-label">Documento</label><input type="text" class="form-control" value="<?= htmlspecialchars($user['documento']??'', ENT_QUOTES, 'UTF-8') ?>" disabled></div>
            <div class="col-6"><label class="form-label">Ingresos mensuales</label>
              <div class="input-group"><span class="input-group-text">$</span>
              <input type="number" name="ingresos" class="form-control" value="<?= $user['ingresos_mensuales']??0 ?>" min="0" step="1000"></div></div>
            <div class="col-12"><hr><h6 class="fw-bold">Cambiar contraseña</h6><p class="small text-muted">Deja en blanco si no deseas cambiarla.</p></div>
            <div class="col-6"><label class="form-label">Contraseña actual</label><input type="password" name="password_actual" class="form-control" autocomplete="off"></div>
            <div class="col-6"><label class="form-label">Nueva contraseña</label><input type="password" name="password_nueva" class="form-control" placeholder="Mínimo 8 caracteres" autocomplete="new-password"></div>
          </div>
          <button type="submit" class="btn btn-loan btn-loan-primary mt-4"><i class="bi bi-save-fill"></i> Guardar cambios</button>
        </form>
      </div></div>
    </div>
  </div>
</div>
<?php include 'footer.php'; ?>
