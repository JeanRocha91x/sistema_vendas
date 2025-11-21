<?php
require 'config/auth.php';
require 'config/conexao.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    header('Location: customers.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM customers WHERE id = ?");
$stmt->execute([$id]);
$c = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$c) {
    header('Location: customers.php');
    exit;
}

$page_title = 'Cliente: ' . $c['name'];
include 'layout/top.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h2 class="h6 mb-0">Dados do cliente</h2>
  <div>
    <a href="customer_edit.php?id=<?php echo $c['id']; ?>" class="btn btn-outline-primary btn-sm">
      Editar
    </a>
    <a href="customers.php" class="btn btn-outline-secondary btn-sm">
      Voltar para lista
    </a>
  </div>
</div>

<div class="card shadow-sm border-0 mb-3">
  <div class="card-body small">
    <div class="row g-3">
      <!-- Linha 1: Nome / NIF / Origem lead -->
      <div class="col-md-4">
        <strong>Nome</strong><br>
        <?php echo htmlspecialchars($c['name']); ?>
      </div>
      <div class="col-md-4">
        <strong>NIF</strong><br>
        <?php echo htmlspecialchars($c['nif']); ?>
      </div>
      <div class="col-md-4">
        <strong>Origem do lead</strong><br>
        <?php echo htmlspecialchars($c['lead_source']); ?>
      </div>

      <!-- Linha 2: Telefone / Email / Morada -->
      <div class="col-md-4">
        <strong>Telefone</strong><br>
        <?php echo htmlspecialchars($c['phone']); ?>
      </div>
      <div class="col-md-4">
        <strong>Email</strong><br>
        <?php echo htmlspecialchars($c['email']); ?>
      </div>
      <div class="col-md-4">
        <strong>Morada</strong><br>
        <?php echo htmlspecialchars($c['address']); ?>
      </div>

      <!-- Linha 3: Notas -->
      <div class="col-12">
        <strong>Notas / historico</strong><br>
        <div class="border rounded p-2 bg-light" style="min-height:60px;">
          <?php echo nl2br(htmlspecialchars($c['notes'])); ?>
        </div>
      </div>
    </div>
  </div>
</div>

<?php include 'layout/bottom.php'; ?>
