<?php
require 'config/auth.php';
require 'config/conexao.php';

$userId   = $_SESSION['user_id'];
$userRole = $_SESSION['user_role'] ?? 'user';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// lista de usuarios
$usuarios = $pdo->query("SELECT id, name FROM users WHERE active = 1 ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);

// valores padrao
$tarefa = [
    'title'       => '',
    'description' => '',
    'assigned_to' => $userId,
    'due_date'    => '',
    'done'        => 0,
];

if ($id > 0) {
    $stmt = $pdo->prepare("SELECT * FROM tasks WHERE id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($row) {
        $tarefa['title']       = $row['title'] ?? '';
        $tarefa['description'] = $row['description'] ?? '';
        $tarefa['assigned_to'] = $row['assigned_to'] ?? $userId;
        $tarefa['due_date']    = $row['due_date'] ?? '';
        $tarefa['done']        = $row['done'] ?? 0;
    } else {
        header('Location: tasks.php');
        exit;
    }
}

$erro  = '';
$alert = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tarefa['title']       = trim($_POST['title'] ?? '');
    $tarefa['description'] = trim($_POST['description'] ?? '');
    $tarefa['assigned_to'] = (int)($_POST['assigned_to'] ?? $userId);
    $tarefa['due_date']    = $_POST['due_date'] ?: null;
    $tarefa['done']        = isset($_POST['done']) ? 1 : 0;

    if ($tarefa['title'] === '') {
        $erro = 'O titulo da tarefa e obrigatorio.';
    } else {
        try {
            if ($id > 0) {
                // UPDATE com parametros explicitos
                $sql = "
                    UPDATE tasks SET
                        title       = :title,
                        description = :description,
                        assigned_to = :assigned_to,
                        due_date    = :due_date,
                        done        = :done
                    WHERE id = :id
                ";
                $stmt = $pdo->prepare($sql);
                $params = [
                    ':title'       => $tarefa['title'],
                    ':description' => $tarefa['description'],
                    ':assigned_to' => $tarefa['assigned_to'],
                    ':due_date'    => $tarefa['due_date'],
                    ':done'        => $tarefa['done'],
                    ':id'          => $id,
                ];
                $stmt->execute($params);
                $alert = 'Tarefa atualizada com sucesso.';
            } else {
                // INSERT com parametros explicitos
                $sql = "
                    INSERT INTO tasks (
                        title, description, assigned_to, due_date, done, created_by, created_at
                    ) VALUES (
                        :title, :description, :assigned_to, :due_date, :done, :created_by, NOW()
                    )
                ";
                $stmt = $pdo->prepare($sql);
                $params = [
                    ':title'       => $tarefa['title'],
                    ':description' => $tarefa['description'],
                    ':assigned_to' => $tarefa['assigned_to'],
                    ':due_date'    => $tarefa['due_date'],
                    ':done'        => $tarefa['done'],
                    ':created_by'  => $userId,
                ];
                $stmt->execute($params);
                $id    = (int)$pdo->lastInsertId();
                $alert = 'Tarefa criada com sucesso.';
            }
        } catch (PDOException $e) {
            $erro = 'Erro ao gravar no banco: ' . $e->getMessage();
        }
    }
}

$page_title = $id > 0 ? 'Editar tarefa' : 'Nova tarefa';
include 'layout/top.php';
?>

<?php if ($erro): ?>
  <div class="alert alert-danger py-2"><?php echo htmlspecialchars($erro); ?></div>
<?php endif; ?>

<?php if ($alert): ?>
  <div class="alert alert-success py-2"><?php echo htmlspecialchars($alert); ?></div>
<?php endif; ?>

<div class="card shadow-sm border-0">
  <div class="card-body">
    <form method="post" class="row g-3">
      <div class="col-12">
        <label class="form-label">Titulo *</label>
        <input type="text" name="title" class="form-control" required
               value="<?php echo htmlspecialchars($tarefa['title']); ?>">
      </div>
      <div class="col-12">
        <label class="form-label">Descricao</label>
        <textarea name="description" class="form-control" rows="4"><?php
          echo htmlspecialchars($tarefa['description']);
        ?></textarea>
      </div>
      <div class="col-md-4">
        <label class="form-label">Responsavel</label>
        <select name="assigned_to" class="form-select">
          <?php foreach ($usuarios as $u): ?>
            <option value="<?php echo $u['id']; ?>"
              <?php echo $tarefa['assigned_to'] == $u['id'] ? 'selected' : ''; ?>>
              <?php echo htmlspecialchars($u['name']); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4">
        <label class="form-label">Data limite</label>
        <input type="date" name="due_date" class="form-control"
               value="<?php echo htmlspecialchars($tarefa['due_date']); ?>">
      </div>
      <div class="col-md-4 d-flex align-items-end">
        <div class="form-check">
          <input class="form-check-input" type="checkbox" name="done" id="doneCheck"
                 <?php echo (int)$tarefa['done'] === 1 ? 'checked' : ''; ?>>
          <label class="form-check-label" for="doneCheck">
            Tarefa concluida
          </label>
        </div>
      </div>

      <div class="col-12 mt-3">
        <button class="btn btn-dark">Gravar</button>
        <a href="tasks.php" class="btn btn-outline-secondary">Voltar</a>
      </div>
    </form>
  </div>
</div>

<?php include 'layout/bottom.php'; ?>
