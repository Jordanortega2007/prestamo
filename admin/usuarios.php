<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../middleware.php';
requireAdmin();

$busqueda = trim($_GET['busqueda'] ?? '');
$page = safePage($_GET['page'] ?? 1);
$offset = ($page - 1) * ITEMS_PER_PAGE;

if ($busqueda) {
    $like = "%$busqueda%";
    $total = db_fetchOne("SELECT COUNT(*) as c FROM usuarios WHERE nombre LIKE ? OR email LIKE ? OR documento LIKE ?", [$like, $like, $like], 'sss')['c'] ?? 0;
    $usuarios = db_fetchAll("SELECT * FROM usuarios WHERE nombre LIKE ? OR email LIKE ? OR documento LIKE ? ORDER BY created_at DESC LIMIT ? OFFSET ?", [$like, $like, $like, ITEMS_PER_PAGE, $offset], 'sssii');
} else {
    $total = db_fetchOne("SELECT COUNT(*) as c FROM usuarios")['c'] ?? 0;
    $usuarios = db_fetchAll("SELECT * FROM usuarios ORDER BY created_at DESC LIMIT ? OFFSET ?", [ITEMS_PER_PAGE, $offset], 'ii');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cambiar_estado'])) {
    verifyCsrfToken();
    $uid = intval($_POST['uid'] ?? 0);
    $nuevoEstado = $_POST['nuevo_estado'] ?? '';
    if ($uid && in_array($nuevoEstado, ['activo','inactivo','bloqueado'])) {
        db_query("UPDATE usuarios SET estado=? WHERE id=?", [$nuevoEstado, $uid], 'si');
        auditoria_registrar('Cambio de estado de usuario', "Usuario ID: $uid -> $nuevoEstado");
        $_SESSION['success'] = 'Estado actualizado.';
        redirect('usuarios.php');
    }
}

$titulo = '- Admin Usuarios';
include __DIR__ . '/../header.php';
?>
<div class="container-fluid">
  <div class="row">
    <div class="col-lg-2 px-0">
      <div class="sidebar"><?php include __DIR__ . '/sidebar.php'; ?></div>
    </div>
    <div class="col-lg-10 px-4">
      <?php foreach (['success','error'] as $msg): if (isset($_SESSION[$msg])): ?>
      <div class="alert alert-<?= $msg==='success'?'success':'danger' ?> alert-loan"><?= $_SESSION[$msg]; unset($_SESSION[$msg]); ?></div>
      <?php endif; endforeach; ?>
      <div class="d-flex justify-content-between align-items-center mb-4">
      <h4 class="fw-bold mb-0"><i class="bi bi-people"></i> Usuarios</h4>
      <a href="exportar.php?tipo=usuarios" class="btn btn-sm btn-loan-outline"><i class="bi bi-download"></i> Exportar CSV</a>
      </div>
      <form method="GET" class="row g-2 mb-4">
        <div class="col-md-6">
          <div class="input-group">
            <input type="text" name="busqueda" class="form-control" placeholder="Buscar por nombre, email o documento..." value="<?= htmlspecialchars($busqueda) ?>">
            <button class="btn btn-loan-primary" type="submit"><i class="bi bi-search"></i></button>
          </div>
        </div>
        <div class="col-md-2"><a href="usuarios.php" class="btn btn-loan-outline">Limpiar</a></div>
      </form>
      <div class="card-dashboard"><div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-loan mb-0">
            <thead><tr><th>ID</th><th>Nombre</th><th>Email</th><th>Documento</th><th>Rol</th><th>Estado</th><th>Registro</th><th></th></tr></thead>
            <tbody>
              <?php foreach ($usuarios as $u): ?>
              <tr>
                <td><?= $u['id'] ?></td>
                <td><?= htmlspecialchars($u['nombre'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($u['email'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($u['documento']??'', ENT_QUOTES, 'UTF-8') ?></td>
                <td><span class="badge bg-<?= $u['rol']==='admin'?'danger':'secondary' ?>"><?= $u['rol'] ?></span></td>
                <td><?php
                  $mapEstado = ['activo'=>'success','inactivo'=>'warning','bloqueado'=>'danger'];
                  echo '<span class="badge bg-' . ($mapEstado[$u['estado']]??'secondary') . '">' . $u['estado'] . '</span>';
                ?></td>
                <td><?= date('d/m/Y', strtotime($u['created_at'])) ?></td>
                <td>
                  <button class="btn btn-sm btn-loan-outline" data-bs-toggle="modal" data-bs-target="#estadoModal<?= $u['id'] ?>">Cambiar estado</button>
                </td>
              </tr>
              <!-- Modal cambiar estado -->
              <div class="modal fade" id="estadoModal<?= $u['id'] ?>" tabindex="-1">
                <div class="modal-dialog"><div class="modal-content">
                  <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                    <input type="hidden" name="uid" value="<?= $u['id'] ?>">
                    <div class="modal-header"><h5 class="modal-title">Cambiar estado: <?= htmlspecialchars($u['nombre']) ?></h5>
                      <button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <div class="modal-body">
                      <select name="nuevo_estado" class="form-select" required>
                        <option value="activo" <?= $u['estado']==='activo'?'selected':'' ?>>Activo</option>
                        <option value="inactivo" <?= $u['estado']==='inactivo'?'selected':'' ?>>Inactivo</option>
                        <option value="bloqueado" <?= $u['estado']==='bloqueado'?'selected':'' ?>>Bloqueado</option>
                      </select>
                    </div>
                    <div class="modal-footer">
                      <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                      <button type="submit" name="cambiar_estado" class="btn btn-primary">Guardar</button>
                    </div>
                  </form>
                </div></div>
              </div>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div></div>
      <?php if ($total > ITEMS_PER_PAGE): ?>
      <nav class="mt-3"><ul class="pagination pagination-sm">
        <?php for ($i=1; $i<=ceil($total/ITEMS_PER_PAGE); $i++): ?>
        <li class="page-item <?= $i===$page?'active':'' ?>"><a class="page-link" href="?page=<?= $i ?>&busqueda=<?= urlencode($busqueda) ?>"><?= $i ?></a></li>
        <?php endfor; ?>
      </ul></nav>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../footer.php'; ?>
