<?php
require 'config/auth.php';
require 'config/conexao.php';

// Permitir apenas administradores
if (empty($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: dashboard.php');
    exit;
}

$page_title = 'Gestão de usuários';
include 'layout/top.php';

$show = $_GET['show'] ?? 'active';

// Buscar usuários
$sql = "SELECT id, name, email, role, active FROM users";
if ($show === 'active') {
    $sql .= " WHERE active = 1";
} elseif ($show === 'inactive') {
    $sql .= " WHERE active = 0";
}
$sql .= " ORDER BY name ASC";

$stmt = $pdo->query($sql);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <h2 class="h5 mb-1">Gestão de usuários</h2>
    <p class="text-muted small mb-0">
      Controle de acesso ao sistema: administradores e vendedores.
    </p>
  </div>
  <div>
    <a href="user_form.php" class="btn btn-dark btn-sm">Novo usuário</a>
  </div>
</div>

<div class="mb-2">
  <div class="btn-group btn-group-sm">
    <a href="users.php?show=active" class="btn btn-outline-secondary <?= $show === 'active' ? 'active' : ''; ?>">Ativos</a>
    <a href="users.php?show=inactive" class="btn btn-outline-secondary <?= $show === 'inactive' ? 'active' : ''; ?>">Inativos</a>
    <a href="users.php?show=all" class="btn btn-outline-secondary <?= $show === 'all' ? 'active' : ''; ?>">Todos</a>
  </div>
</div>

<div class="card shadow-sm border-0">
  <div class="card-body">
    <?php if (!$users): ?>
      <p class="text-muted small mb-0">Nenhum usuário encontrado.</p>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table table-sm align-middle">
          <thead>
            <tr>
              <th>Nome</th>
              <th>Email</th>
              <th style="width:120px;">Perfil</th>
              <th class="text-center" style="width:80px;">Status</th>
              <th class="text-end" style="width:220px;">Ações</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($users as $u): ?>
              <tr>
                <td><?= htmlspecialchars($u['name']); ?></td>
                <td><?= htmlspecialchars($u['email']); ?></td>

                <!-- Exibir perfil formatado -->
                <td><?= $u['role'] === 'admin' ? 'Administrador' : 'Vendedor'; ?></td>

                <td class="text-center">
                  <?php if ((int)$u['active'] === 1): ?>
                    <span class="badge bg-success">Ativo</span>
                  <?php else: ?>
                    <span class="badge bg-secondary">Inativo</span>
                  <?php endif; ?>
                </td>

                <td class="text-end">

                  <a href="user_form.php?id=<?= $u['id']; ?>" class="btn btn-outline-primary btn-sm">
                    Editar
                  </a>

                  <?php if ((int)$u['active'] === 1): ?>
                    <a href="user_toggle.php?id=<?= $u['id']; ?>&action=deactivate"
                       class="btn btn-outline-danger btn-sm"
                       onclick="return confirm('Desativar este usuário?');">
                      Desativar
                    </a>
                  <?php else: ?>
                    <a href="user_toggle.php?id=<?= $u['id']; ?>&action=activate"
                       class="btn btn-outline-success btn-sm"
                       onclick="return confirm('Ativar este usuário?');">
                      Ativar
                    </a>
                  <?php endif; ?>

                  <!-- Botão de excluir (com proteções) -->
                  <?php if ($u['id'] != $_SESSION['user_id'] && $u['role'] !== 'admin'): ?>
                    <a href="user_delete.php?id=<?= $u['id']; ?>"
                       class="btn btn-sm btn-danger"
                       onclick="return confirm('Tem certeza que deseja excluir este usuário DEFINITIVAMENTE?');">
                      Excluir
                    </a>
                  <?php endif; ?>

                </td>

              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php include 'layout/bottom.php'; ?>
