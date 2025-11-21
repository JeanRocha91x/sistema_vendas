<?php
require 'config/auth.php';
require 'config/conexao.php';

$page_title = 'Marcas';
include 'layout/top.php';

// --- INSERIR NOVA MARCA ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nova_marca'])) {
    $nome = trim($_POST['nome'] ?? '');

    if ($nome !== '') {
        $stmt = $pdo->prepare("INSERT INTO brands (name) VALUES (?)");
        $stmt->execute([$nome]);
        echo '<div class="alert alert-success py-2">Marca adicionada com sucesso.</div>';
    } else {
        echo '<div class="alert alert-danger py-2">O nome da marca não pode ser vazio.</div>';
    }
}

// --- REMOVER MARCA ---
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];

    $chk = $pdo->prepare("SELECT COUNT(*) AS c FROM vehicles WHERE brand_id = ? AND deleted_at IS NULL");
    $chk->execute([$id]);
    $qtd = $chk->fetch()['c'] ?? 0;

    if ($qtd > 0) {
        echo '<div class="alert alert-warning py-2">Não é possível apagar esta marca porque existem veículos associados.</div>';
    } else {
        $pdo->prepare("DELETE FROM brands WHERE id = ?")->execute([$id]);
        echo '<div class="alert alert-success py-2">Marca removida.</div>';
    }
}

$marcas = $pdo->query("SELECT * FROM brands ORDER BY name ASC")->fetchAll();
?>

<div class="card shadow-sm border-0 mb-3">
  <div class="card-body">
    <h2 class="h6 mb-3">Nova marca</h2>
    <form method="post" class="row g-2">
      <div class="col-md-6">
        <input type="text" name="nome" class="form-control" placeholder="Ex: Peugeot" required>
      </div>
      <div class="col-md-3">
        <button class="btn btn-dark w-100" name="nova_marca" value="1">Adicionar</button>
      </div>
    </form>
  </div>
</div>

<div class="card shadow-sm border-0">
  <div class="card-body">
    <h2 class="h6 mb-3">Marcas cadastradas</h2>
    <?php if (!$marcas): ?>
      <p class="text-muted small mb-0">Nenhuma marca cadastrada.</p>
    <?php else: ?>
      <table class="table table-sm align-middle">
        <thead>
          <tr>
            <th style="width:70px;">ID</th>
            <th>Nome</th>
            <th style="width:120px;"></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($marcas as $m): ?>
            <tr>
              <td><?php echo (int)$m['id']; ?></td>
              <td><?php echo htmlspecialchars($m['name']); ?></td>
              <td class="text-end">
                <a href="brands.php?delete=<?php echo $m['id']; ?>"
                   class="btn btn-sm btn-outline-danger"
                   onclick="return confirm('Remover esta marca?');">
                  Apagar
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</div>

<?php include 'layout/bottom.php'; ?>
