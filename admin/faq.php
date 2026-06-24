<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../middleware.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken();
    $accion = $_POST['accion'] ?? '';
    if ($accion === 'crear') {
        $pregunta = trim($_POST['pregunta'] ?? '');
        $respuesta = trim($_POST['respuesta'] ?? '');
        if ($pregunta && $respuesta) {
            $orden = intval($_POST['orden'] ?? 0);
            db_insert("INSERT INTO faq (pregunta, respuesta, orden) VALUES (?,?,?)", [$pregunta, $respuesta, $orden], 'ssi');
            auditoria_registrar('FAQ creada', "Pregunta: $pregunta");
            $_SESSION['success'] = 'Pregunta agregada.';
        }
    } elseif ($accion === 'editar') {
        $id = intval($_POST['id'] ?? 0);
        $pregunta = trim($_POST['pregunta'] ?? '');
        $respuesta = trim($_POST['respuesta'] ?? '');
        if ($id && $pregunta && $respuesta) {
            db_query("UPDATE faq SET pregunta=?, respuesta=?, orden=? WHERE id=?", [$pregunta, $respuesta, intval($_POST['orden']??0), $id], 'ssii');
            auditoria_registrar('FAQ editada', "ID: $id");
            $_SESSION['success'] = 'Pregunta actualizada.';
        }
    } elseif ($accion === 'eliminar') {
        $id = intval($_POST['id'] ?? 0);
        if ($id) {
            db_query("DELETE FROM faq WHERE id=?", [$id], 'i');
            auditoria_registrar('FAQ eliminada', "ID: $id");
            $_SESSION['success'] = 'Pregunta eliminada.';
        }
    } elseif ($accion === 'toggle') {
        $id = intval($_POST['id'] ?? 0);
        $faq = db_fetchOne("SELECT activo FROM faq WHERE id=?", [$id], 'i');
        if ($faq) {
            $nuevo = $faq['activo'] ? 0 : 1;
            db_query("UPDATE faq SET activo=? WHERE id=?", [$nuevo, $id], 'ii');
            $_SESSION['success'] = $nuevo ? 'Pregunta activada.' : 'Pregunta desactivada.';
        }
    }
    redirect('faq.php');
}

$faqs = db_fetchAll("SELECT * FROM faq ORDER BY orden ASC");

$titulo = '- Admin FAQ';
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
        <h4 class="fw-bold mb-0"><i class="bi bi-question-circle"></i> Preguntas Frecuentes</h4>
        <button class="btn btn-loan btn-loan-primary" data-bs-toggle="modal" data-bs-target="#crearModal"><i class="bi bi-plus-lg"></i> Nueva pregunta</button>
      </div>
      <div class="card-dashboard"><div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-loan mb-0">
            <thead><tr><th>#</th><th>Pregunta</th><th>Respuesta</th><th>Orden</th><th>Activo</th><th></th></tr></thead>
            <tbody>
              <?php foreach ($faqs as $f): ?>
              <tr>
                <td><?= $f['id'] ?></td>
                <td><?= htmlspecialchars(mb_substr($f['pregunta'],0,60), ENT_QUOTES, 'UTF-8') ?><?= mb_strlen($f['pregunta'])>60?'...':'' ?></td>
                <td><?= htmlspecialchars(mb_substr($f['respuesta'],0,80), ENT_QUOTES, 'UTF-8') ?><?= mb_strlen($f['respuesta'])>80?'...':'' ?></td>
                <td><?= $f['orden'] ?></td>
                <td><?= $f['activo']?'<span class="badge bg-success">Sí</span>':'<span class="badge bg-secondary">No</span>' ?></td>
                <td>
                  <div class="d-flex gap-1">
                    <button class="btn btn-sm btn-loan-outline" data-bs-toggle="modal" data-bs-target="#editarModal<?= $f['id'] ?>"><i class="bi bi-pencil"></i></button>
                    <form method="POST" class="d-inline">
                      <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                      <input type="hidden" name="id" value="<?= $f['id'] ?>">
                      <input type="hidden" name="accion" value="toggle">
                      <button type="submit" class="btn btn-sm btn-loan-outline"><?= $f['activo']?'<i class="bi bi-eye-slash"></i>':'<i class="bi bi-eye"></i>' ?></button>
                    </form>
                    <form method="POST" class="d-inline" onsubmit="return confirm('¿Eliminar esta pregunta?')">
                      <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                      <input type="hidden" name="id" value="<?= $f['id'] ?>">
                      <input type="hidden" name="accion" value="eliminar">
                      <button type="submit" class="btn btn-sm btn-loan-danger"><i class="bi bi-trash"></i></button>
                    </form>
                  </div>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div></div>
    </div>
  </div>
</div>

<!-- Modal crear -->
<div class="modal fade" id="crearModal" tabindex="-1">
  <div class="modal-dialog"><div class="modal-content">
    <form method="POST">
      <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
      <input type="hidden" name="accion" value="crear">
      <div class="modal-header"><h5 class="modal-title">Nueva pregunta</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <div class="mb-3"><label class="form-label">Pregunta</label><input type="text" name="pregunta" class="form-control" required></div>
        <div class="mb-3"><label class="form-label">Respuesta</label><textarea name="respuesta" class="form-control" rows="4" required></textarea></div>
        <div class="mb-3"><label class="form-label">Orden</label><input type="number" name="orden" class="form-control" value="0"></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
        <button type="submit" class="btn btn-primary">Guardar</button>
      </div>
    </form>
  </div></div>
</div>

<?php foreach ($faqs as $f): ?>
<div class="modal fade" id="editarModal<?= $f['id'] ?>" tabindex="-1">
  <div class="modal-dialog"><div class="modal-content">
    <form method="POST">
      <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
      <input type="hidden" name="accion" value="editar">
      <input type="hidden" name="id" value="<?= $f['id'] ?>">
      <div class="modal-header"><h5 class="modal-title">Editar pregunta</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <div class="mb-3"><label class="form-label">Pregunta</label><input type="text" name="pregunta" class="form-control" value="<?= htmlspecialchars($f['pregunta'], ENT_QUOTES, 'UTF-8') ?>" required></div>
        <div class="mb-3"><label class="form-label">Respuesta</label><textarea name="respuesta" class="form-control" rows="4" required><?= htmlspecialchars($f['respuesta'], ENT_QUOTES, 'UTF-8') ?></textarea></div>
        <div class="mb-3"><label class="form-label">Orden</label><input type="number" name="orden" class="form-control" value="<?= $f['orden'] ?>"></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
        <button type="submit" class="btn btn-primary">Guardar</button>
      </div>
    </form>
  </div></div>
</div>
<?php endforeach; ?>

<?php include __DIR__ . '/../footer.php'; ?>
