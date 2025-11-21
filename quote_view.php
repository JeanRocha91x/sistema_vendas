<?php
require 'config/auth.php';
require 'config/conexao.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    header('Location: quotes.php');
    exit;
}

$sql = "
    SELECT 
        q.*,
        c.name AS customer_name,
        c.phone AS customer_phone,
        c.email AS customer_email,
        c.nif   AS customer_nif,
        v.model AS vehicle_model,
        v.plate AS vehicle_plate
    FROM quotations q
    LEFT JOIN customers c ON q.customer_id = c.id
    LEFT JOIN vehicles  v ON q.vehicle_id  = v.id
    WHERE q.id = ?
";
$stmt = $pdo->prepare($sql);
$stmt->execute([$id]);
$q = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$q) {
    header('Location: quotes.php');
    exit;
}

$page_title = 'Orçamento #' . $q['id'];
include 'layout/top.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h2 class="h6 mb-0">Orçamento #<?php echo (int)$q['id']; ?></h2>
  <div class="btn-group">
    <a href="quote_print.php?id=<?php echo $q['id']; ?>" 
       class="btn btn-outline-dark btn-sm" 
       target="_blank">
      Imprimir / PDF
    </a>
    <a href="quote_form.php?id=<?php echo $q['id']; ?>" class="btn btn-outline-primary btn-sm">
      Editar
    </a>
    <a href="quotes.php" class="btn btn-outline-secondary btn-sm">
      Voltar
    </a>
  </div>
</div>

<div class="row g-3">
  <div class="col-md-6">
    <div class="card shadow-sm border-0 mb-3">
      <div class="card-body small">
        <h3 class="h6 mb-3">Cliente</h3>
        <p class="mb-1"><strong><?php echo htmlspecialchars($q['customer_name'] ?? ''); ?></strong></p>
        <?php if (!empty($q['customer_nif'])): ?>
          <div>NIF: <?php echo htmlspecialchars($q['customer_nif']); ?></div>
        <?php endif; ?>
        <?php if (!empty($q['customer_phone'])): ?>
          <div>Telefone: <?php echo htmlspecialchars($q['customer_phone']); ?></div>
        <?php endif; ?>
        <?php if (!empty($q['customer_email'])): ?>
          <div>Email: <?php echo htmlspecialchars($q['customer_email']); ?></div>
        <?php endif; ?>
      </div>
    </div>

    <div class="card shadow-sm border-0">
      <div class="card-body small">
        <h3 class="h6 mb-3">Veículo</h3>
        <p class="mb-1"><strong><?php echo htmlspecialchars($q['vehicle_model'] ?? ''); ?></strong></p>
        <?php if (!empty($q['vehicle_plate'])): ?>
          <div>Matrícula: <?php echo htmlspecialchars($q['vehicle_plate']); ?></div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-md-6">
    <div class="card shadow-sm border-0 mb-3">
      <div class="card-body small">
        <h3 class="h6 mb-3">Detalhes do orçamento</h3>
        <div class="mb-2">
          <strong>Valor:</strong><br>
          <?php echo $q['amount'] !== null ? '€ ' . number_format($q['amount'], 2, ',', '.') : '—'; ?>
        </div>
        <div class="mb-2">
          <strong>Validade:</strong><br>
          <?php echo !empty($q['validity_date']) ? date('d/m/Y', strtotime($q['validity_date'])) : '—'; ?>
        </div>
        <div class="mb-2">
          <strong>Status:</strong><br>
          <?php echo htmlspecialchars($q['status']); ?>
        </div>
        <div class="mb-2">
          <strong>Condições de pagamento:</strong><br>
          <?php echo nl2br(htmlspecialchars($q['payment_terms'])); ?>
        </div>
      </div>
    </div>

    <div class="card shadow-sm border-0">
      <div class="card-body small">
        <h3 class="h6 mb-3">Observações</h3>
        <div class="border rounded p-2 bg-light" style="min-height:60px;">
          <?php echo nl2br(htmlspecialchars($q['notes'])); ?>
        </div>
      </div>
    </div>
  </div>
</div>

<?php include 'layout/bottom.php'; ?>
