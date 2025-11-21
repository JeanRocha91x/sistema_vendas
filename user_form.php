<?php
require 'config/auth.php';
require 'config/conexao.php';

if (empty($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: dashboard.php');
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// valores padrao
$user = [
    'name'   => '',
    'email'  => '',
    'role'   => 'user',
    'active' => 1,
];

if ($id > 0) {
    $stmt = $pdo->prepare("SELECT id, name, email, role, active FROM users WHERE id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row) {
        $user = $row;
    } else {
        header('Location: users.php');
        exit;
    }
}

$erro  = '';
$alert = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user['name']   = trim($_POST['name'] ?? '');
    $user['email']  = trim($_POST['email'] ?? '');
    $user['role']   = $_POST['role'] ?? 'user';
    $user['active'] = isset($_POST['active']) ? 1 : 0;
    $password       = $_POST['password'] ?? '';
    $password_conf  = $_POST['password_confirm'] ?? '';

    if ($user['name'] === '' || $user['email'] === '') {
        $erro = 'Nome e email sao obrigatorios.';
    } elseif (!filter_var($user['email'], FILTER_VALIDATE_EMAIL)) {
        $erro = 'Email invalido.';
    } elseif ($id === 0 && $password === '') {
        $erro = 'Senha e obrigatoria para novo usuario.';
    } elseif ($password !== '' && $password !== $password_conf) {
        $erro = 'Senha e confirmacao nao conferem.';
    } else {
        // verificar se ja existe email de outro usuario
        $sqlCheck = "SELECT id FROM users WHERE email = ? AND id <> ?";
        $stmtCheck = $pdo->prepare($sqlCheck);
        $stmtCheck->execute([$user['email'], $id]);
        if ($stmtCheck->fetch()) {
            $erro = 'Ja existe um usuario com este email.';
        } else {
            try {
                if ($id > 0) {
                    // update
                    if ($password !== '') {
                        $hash = password_hash($password, PASSWORD_DEFAULT);
                        $sql = "
                            UPDATE users SET
                              name   = :name,
                              email  = :email,
                              role   = :role,
                              active = :active,
                              password = :password
                            WHERE id = :id
                        ";
                        $params = [
                            ':name'     => $user['name'],
                            ':email'    => $user['email'],
                            ':role'     => $user['role'],
                            ':active'   => $user['active'],
                            ':password' => $hash,
                            ':id'       => $id,
                        ];
                    } else {
                        $sql = "
                            UPDATE users SET
                              name   = :name,
                              email  = :email,
                              role   = :role,
                              active = :active
                            WHERE id = :id
                        ";
                        $params = [
                            ':name'   => $user['name'],
                            ':email'  => $user['email'],
                            ':role'   => $user['role'],
                            ':active' => $user['active'],
                            ':id'     => $id,
                        ];
                    }
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute($params);
                    $alert = 'Usuario atualizado com sucesso.';
                } else {
                    // insert
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $sql = "
                        INSERT INTO users (name, email, password, role, active)
                        VALUES (:name, :email, :password, :role, :active)
                    ";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([
                        ':name'     => $user['name'],
                        ':email'    => $user['email'],
                        ':password' => $hash,
                        ':role'     => $user['role'],
                        ':active'   => $user['active'],
                    ]);
                    $id = (int)$pdo->lastInsertId();
                    $alert = 'Usuario criado com sucesso.';
                }
            } catch (PDOException $e) {
                $erro = 'Erro ao gravar no banco: ' . $e->getMessage();
            }
        }
    }
}

$page_title = $id > 0 ? 'Editar usuario' : 'Novo usuario';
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
        <label class="form-label">Nome *</label>
        <input type="text" name="name" class="form-control" required
               value="<?php echo htmlspecialchars($user['name']); ?>">
      </div>

      <div class="col-12">
        <label class="form-label">Email *</label>
        <input type="email" name="email" class="form-control" required
               value="<?php echo htmlspecialchars($user['email']); ?>">
      </div>

      <div class="col-md-4">
        <label class="form-label">Perfil</label>
        <select name="role" class="form-select">
          <option value="user"  <?php echo $user['role'] === 'user' ? 'selected' : ''; ?>>Vendedor</option>
          <option value="admin" <?php echo $user['role'] === 'admin' ? 'selected' : ''; ?>>Administrador</option>
        </select>
      </div>

      <div class="col-md-4 d-flex align-items-end">
        <div class="form-check">
          <input class="form-check-input" type="checkbox" name="active" id="activeCheck"
                 <?php echo (int)$user['active'] === 1 ? 'checked' : ''; ?>>
          <label class="form-check-label" for="activeCheck">
            Usuario ativo
          </label>
        </div>
      </div>

      <div class="col-12">
        <hr>
      </div>

      <div class="col-md-6">
        <label class="form-label">
          <?php echo $id > 0 ? 'Nova senha (opcional)' : 'Senha *'; ?>
        </label>
        <input type="password" name="password" class="form-control"
               <?php echo $id === 0 ? 'required' : ''; ?>>
      </div>

      <div class="col-md-6">
        <label class="form-label">
          <?php echo $id > 0 ? 'Confirmar nova senha' : 'Confirmar senha *'; ?>
        </label>
        <input type="password" name="password_confirm" class="form-control"
               <?php echo $id === 0 ? 'required' : ''; ?>>
      </div>

      <div class="col-12 mt-2">
        <button class="btn btn-dark">Gravar</button>
        <a href="users.php" class="btn btn-outline-secondary">Voltar</a>
      </div>
    </form>
  </div>
</div>

<?php include 'layout/bottom.php'; ?>
