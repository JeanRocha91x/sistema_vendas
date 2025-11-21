<?php
require 'config/auth.php';
require 'config/conexao.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = $pdo->prepare("
  SELECT v.*, b.name AS brand_name
  FROM vehicles v
  LEFT JOIN brands b ON v.brand_id = b.id
  WHERE v.id = ? AND v.deleted_at IS NULL
");
$stmt->execute([$id]);
$v = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$v) {
    header('Location: vehicles.php');
    exit;
}

$page_title = 'Veículo #' . $v['id'];
include 'layout/top.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <h2 class="h6 mb-1">
      <?php echo htmlspecialchars(($v['brand_name'] ?? '') . ' ' . $v['model']); ?>
    </h2>
    <div class="small text-muted">
      <?php echo htmlspecialchars($v['name']); ?>
    </div>
  </div>
  <div>
    <a href="vehicle_form.php?id=<?php echo $v['id']; ?>" class="btn btn-outline-primary btn-sm">
      Editar
    </a>
    <a href="vehicles.php" class="btn btn-outline-secondary btn-sm">
      Voltar
    </a>
  </div>
</div>

<div class="row g-3">
  <div class="col-md-8">
    <div class="card shadow-sm border-0 mb-3">
      <div class="card-body">
        <h3 class="h6 mb-3">Dados principais</h3>
        <div class="row small">
          <div class="col-md-4 mb-2"><strong>Marca / Modelo:</strong><br><?php echo htmlspecialchars(($v['brand_name'] ?? '') . ' ' . $v['model']); ?></div>
          <div class="col-md-2 mb-2"><strong>Ano:</strong><br><?php echo (int)$v['year']; ?></div>
          <div class="col-md-3 mb-2"><strong>Matrícula:</strong><br><?php echo htmlspecialchars($v['plate']); ?></div>
          <div class="col-md-3 mb-2"><strong>Status:</strong><br><?php echo htmlspecialchars($v['status']); ?></div>

          <div class="col-md-3 mb-2"><strong>Cor:</strong><br><?php echo htmlspecialchars($v['color']); ?></div>
          <div class="col-md-3 mb-2"><strong>Combustível:</strong><br><?php echo htmlspecialchars($v['fuel_type']); ?></div>
          <div class="col-md-3 mb-2"><strong>Tipo:</strong><br><?php echo htmlspecialchars($v['type']); ?></div>
          <div class="col-md-3 mb-2"><strong>Cilindrada:</strong><br><?php echo htmlspecialchars($v['engine_capacity']); ?></div>

          <div class="col-md-3 mb-2"><strong>Potência:</strong><br><?php echo htmlspecialchars($v['horsepower']); ?> cv</div>
          <div class="col-md-3 mb-2"><strong>Origem:</strong><br><?php echo htmlspecialchars($v['origin']); ?></div>
          <div class="col-md-3 mb-2"><strong>Km:</strong><br><?php echo $v['mileage'] ? number_format($v['mileage'], 0, ',', '.') . ' km' : ''; ?></div>
        </div>
      </div>
    </div>

    <div class="card shadow-sm border-0">
      <div class="card-body">
        <h3 class="h6 mb-3">Observações</h3>
        <p class="small mb-0"><?php echo nl2br(htmlspecialchars($v['notes'])); ?></p>
      </div>
    </div>
  </div>

  <div class="col-md-4">
    <div class="card shadow-sm border-0 mb-3">
      <div class="card-body">
        <h3 class="h6 mb-3">Financeiro</h3>
        <ul class="list-unstyled small mb-0">
          <li><strong>Preço de compra:</strong><br>
            <?php echo $v['purchase_price'] !== null ? '€ ' . number_format($v['purchase_price'], 2, ',', '.') : '-'; ?>
          </li>
          <li class="mt-2"><strong>Data de compra:</strong><br>
            <?php echo $v['purchase_date'] ? date('d/m/Y', strtotime($v['purchase_date'])) : '-'; ?>
          </li>
          <li class="mt-2"><strong>Preço de venda:</strong><br>
            <?php echo $v['sale_price'] !== null ? '€ ' . number_format($v['sale_price'], 2, ',', '.') : '-'; ?>
          </li>
          <li class="mt-2"><strong>Data de venda:</strong><br>
            <?php echo $v['sale_date'] ? date('d/m/Y', strtotime($v['sale_date'])) : '-'; ?>
          </li>
        </ul>
      </div>
    </div>

    <div class="card shadow-sm border-0">
      <div class="card-body">
        <h3 class="h6 mb-3">IVA</h3>
        <ul class="list-unstyled small mb-0">
          <li><strong>Taxa IVA:</strong> <?php echo htmlspecialchars($v['vat_rate']); ?>%</li>
          <li><strong>IVA dedutível:</strong> <?php echo htmlspecialchars($v['vat_deductible']); ?></li>
        </ul>
      </div>
    </div>
  </div>
</div>

<?php include 'layout/bottom.php'; ?>
