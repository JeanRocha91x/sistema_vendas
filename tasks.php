<?php
require 'config/auth.php';
require 'config/conexao.php';

$page_title = 'Lista de tarefas';
include 'layout/top.php';

$userId   = $_SESSION['user_id'];
$userRole = $_SESSION['user_role'] ?? 'user';

$alert = '';

// -------- NOVA TAREFA RAPIDA ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nova_tarefa'])) {
    $title       = trim($_POST['title'] ?? '');
    $due_date    = $_POST['due_date'] ?: null;
    $assigned_to = (int)($_POST['assigned_to'] ?? $userId);
    $description = trim($_POST['description'] ?? '');

    if ($title === '') {
        $alert = '<div class="alert alert-danger py-2">O titulo da tarefa e obrigatorio.</div>';
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO tasks (title, description, assigned_to, due_date, done, created_by, created_at)
            VALUES (?, ?, ?, ?, 0, ?, NOW())
        ");
        $stmt->execute([
            $title,
            $description,
            $assigned_to,
            $due_date,
            $userId
        ]);
        $alert = '<div class="alert alert-success py-2">Tarefa criada com sucesso.</div>';
    }
}

// -------- FILTROS ----------
$filter = $_GET['filter'] ?? '';

$where  = "1=1";
$params = [];

// se nao for admin, so ve as proprias tarefas
if ($userRole !== 'admin') {
    $where .= " AND t.assigned_to = ?";
    $params[] = $userId;
}

$today = date('Y-m-d');

switch ($filter) {
    case 'today':
        $where .= " AND t.due_date = ?";
        $params[] = $today;
        break;
    case 'overdue':
        $where .= " AND t.done = 0 AND t.due_date IS NOT NULL AND t.due_date < ?";
        $params[] = $today;
        break;
    case 'done':
        $where .= " AND t.done = 1";
        break;
    case 'open':
        $where .= " AND t.done = 0";
        break;
    default:
        break;
}

// -------- BUSCAR TAREFAS ----------
$sql = "
    SELECT 
        t.*,
        u.name AS assigned_name
    FROM tasks t
    LEFT JOIN users u ON t.assigned_to = u.id
    WHERE $where
    ORDER BY 
      t.done ASC,
      t.due_date IS NULL ASC,
      t.due_date ASC,
      t.created_at DESC
    LIMIT 200
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$tarefas = $stmt->fetchAll(PDO::FETCH_ASSOC);

// lista de usuarios
$usuarios = $pdo->query("SELECT id, name FROM users WHERE active = 1 ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
?>

<?php if ($alert): ?>
  <?php echo $alert; ?>
<?php endif; ?>

<div class="row g-3">
  <div class="col-md-8">
    <div class="d-flex justify-content-between align-items-center mb-2">
      <h2 class="h6 mb-0">Tarefas</h2>
      <div class="btn-group btn-group-sm">
        <a href="tasks.php" class="btn btn-outline-secondary <?php echo $filter === '' ? 'active' : ''; ?>">Todas</a>
        <a href="tasks.php?filter=open" class="btn btn-outline-secondary <?php echo $filter === 'open' ? 'active' : ''; ?>">Em aberto</a>
        <a href="tasks.php?filter=today" class="btn btn-outline-secondary <?php echo $filter === 'today' ? 'active' : ''; ?>">Hoje</a>
        <a href="tasks.php?filter=overdue" class="btn btn-outline-secondary <?php echo $filter === 'overdue' ? 'active' : ''; ?>">Atrasadas</a>
        <a href="tasks.php?filter=done" class="btn btn-outline-secondary <?php echo $filter === 'done' ? 'active' : ''; ?>">Concluidas</a>
      </div>
    </div>

    <div class="card shadow-sm border-0">
      <div class="card-body">
        <?php if (!$tarefas): ?>
          <p class="text-muted small mb-0">Nenhuma tarefa encontrada.</p>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-sm align-middle">
              <thead>
                <tr>
                  <th style="width:40px;"></th>
                  <th>Tarefa</th>
                  <th style="width:120px;">Prazo</th>
                  <th style="width:150px;">Responsavel</th>
                  <th style="width:140px;"></th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($tarefas as $t): 
                  $isDone = (int)$t['done'] === 1;
                  $due    = $t['due_date'];
                  $classeLinha = '';
                  if (!$isDone && $due && $due < $today) {
                    $classeLinha = 'table-danger';
                  } elseif (!$isDone && $due === $today) {
                    $classeLinha = 'table-warning';
                  }
                ?>
                  <tr class="<?php echo $classeLinha; ?>">
                    <td class="text-center">
                      <?php if ($isDone): ?>
                        <a href="task_toggle.php?id=<?php echo $t['id']; ?>&action=undo"
                           class="text-success"
                           title="Marcar como nao concluida">
                          <i class="fa fa-check-circle"></i>
                        </a>
                      <?php else: ?>
                        <a href="task_toggle.php?id=<?php echo $t['id']; ?>&action=done"
                           class="text-muted"
                           title="Marcar como concluida">
                          <i class="fa fa-circle"></i>
                        </a>
                      <?php endif; ?>
                    </td>
                    <td>
                      <strong><?php echo htmlspecialchars($t['title']); ?></strong><br>
                      <?php if (!empty($t['description'])): ?>
                        <small class="text-muted"><?php echo nl2br(htmlspecialchars($t['description'])); ?></small>
                      <?php endif; ?>
                    </td>
                    <td>
                      <?php echo $due ? date('d/m/Y', strtotime($due)) : '¡ª'; ?>
                    </td>
                    <td>
                      <?php echo htmlspecialchars($t['assigned_name'] ?? ''); ?>
                    </td>
                    <td class="text-end">
                      <a href="task_form.php?id=<?php echo $t['id']; ?>" class="btn btn-outline-primary btn-sm">
                        Editar
                      </a>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-md-4">
    <div class="card shadow-sm border-0">
      <div class="card-body">
        <h2 class="h6 mb-3">Nova tarefa</h2>
        <form method="post" class="row g-2">
          <div class="col-12">
            <label class="form-label">Titulo *</label>
            <input type="text" name="title" class="form-control" required>
          </div>
          <div class="col-12">
            <label class="form-label">Descricao</label>
            <textarea name="description" class="form-control" rows="2"></textarea>
          </div>
          <div class="col-md-6">
            <label class="form-label">Data limite</label>
            <input type="date" name="due_date" class="form-control">
          </div>
          <div class="col-md-6">
            <label class="form-label">Responsavel</label>
            <select name="assigned_to" class="form-select">
              <?php foreach ($usuarios as $u): ?>
                <option value="<?php echo $u['id']; ?>"
                  <?php echo $u['id'] == $userId ? 'selected' : ''; ?>>
                  <?php echo htmlspecialchars($u['name']); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-12 mt-2">
            <button class="btn btn-dark w-100" name="nova_tarefa" value="1">Gravar tarefa</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<?php include 'layout/bottom.php'; ?>
