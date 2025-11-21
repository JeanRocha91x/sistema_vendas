<?php
require 'config/conexao.php';
require 'config/sessao.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';

    // LOGIN SIMPLES: ignora hash e banco, usa credencial fixa
    if ($email === 'admin@localhost' && $pass === 'admin123') {

        // Seta a sessão do admin
        $_SESSION['user_id']     = 1;
        $_SESSION['user_name']   = 'Admin';
        $_SESSION['user_role']   = 'admin';
        $_SESSION['location_id'] = null;

        header('Location: dashboard.php');
        exit;
    } else {
        $error = 'Credenciais inválidas.';
    }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
  <meta charset="UTF-8">
  <title>Login - Gestão de Veículos</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container d-flex align-items-center justify-content-center" style="min-height:100vh;">
  <div class="card shadow-sm border-0" style="max-width:420px; width:100%;">
    <div class="card-body">
      <h1 class="h5 mb-3 text-center">Gestão de Veículos</h1>
      <?php if ($error): ?>
        <div class="alert alert-danger py-2"><?php echo htmlspecialchars($error); ?></div>
      <?php endif; ?>
      <form method="post">
        <div class="mb-3">
          <label class="form-label">Email</label>
          <input type="email" name="email" class="form-control" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Senha</label>
          <input type="password" name="password" class="form-control" required>
        </div>
        <button class="btn btn-dark w-100">Entrar</button>
      </form>
    </div>
  </div>
</div>
</body>
</html>
