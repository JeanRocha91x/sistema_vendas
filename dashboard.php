<?php
require __DIR__ . '/crm/core/session.php';
require 'config/auth.php';
require 'config/conexao.php';

$pdo->exec("
  UPDATE quotations
  SET status = 'Expirado'
  WHERE status = 'Aberto'
    AND validity_date IS NOT NULL
    AND validity_date < CURDATE()
");

$totEstoque = $pdo->query("SELECT COUNT(*) AS c FROM vehicles WHERE status <> 'Vendido' AND deleted_at IS NULL")->fetch()['c'] ?? 0;

$totVendidosMes = $pdo->query("
  SELECT COUNT(*) AS c FROM vehicles 
  WHERE status = 'Vendido' 
    AND sale_date >= DATE_FORMAT(CURDATE(), '%Y-%m-01')
    AND deleted_at IS NULL
")->fetch()['c'] ?? 0;

$totLucroMes = $pdo->query("
  SELECT SUM(profit) AS s FROM vehicles 
  WHERE status = 'Vendido' 
    AND sale_date >= DATE_FORMAT(CURDATE(), '%Y-%m-01')
    AND deleted_at IS NULL
")->fetch()['s'] ?? 0;

$userId = $_SESSION['user_id'];
$hoje   = date('Y-m-d');

$stmt = $pdo->prepare("SELECT COUNT(*) AS c FROM tasks WHERE assigned_to = ? AND done = 0 AND due_date = ?");
$stmt->execute([$userId, $hoje]);
$tarefasHoje = $stmt->fetch()['c'] ?? 0;

$stmt = $pdo->prepare("SELECT COUNT(*) AS c FROM tasks WHERE assigned_to = ? AND done = 0 AND due_date < ?");
$stmt->execute([$userId, $hoje]);
$tarefasAtrasadas = $stmt->fetch()['c'] ?? 0;

$vendidosSemEntrega = $pdo->query("
  SELECT COUNT(*) AS c FROM vehicles
  WHERE status = 'Vendido'
    AND (sale_stage IS NULL OR sale_stage <> 'Entregue')
    AND deleted_at IS NULL
")->fetch()['c'] ?? 0;

$entradaSemContrato = $pdo->query("
  SELECT COUNT(*) AS c FROM vehicles
  WHERE sale_stage = 'Entrada paga'
    AND contract_signed_date IS NULL
    AND deleted_at IS NULL
")->fetch()['c'] ?? 0;

$page_title = 'Dashboard';
include 'layout/top.php';
?>

<style>
/* ======================================
       CARDS GLASS VISION PRO
====================================== */
.card-glass {
  background: rgba(255, 255, 255, 0.06);
  border: 1px solid rgba(255,255,255,0.12);
  backdrop-filter: blur(16px);
  -webkit-backdrop-filter: blur(16px);
  border-radius: 18px;
  padding: 22px;
  transition: .3s ease;
  box-shadow: 0 8px 22px rgba(0,0,0,0.35);
}

.card-glass:hover {
  transform: translateY(-3px);
  box-shadow: 0 12px 30px rgba(0,0,0,0.55);
}

.card-glass small {
  color:#9ca3af;
}

.card-glass h3 {
  margin-top:10px;
  color:white;
  font-weight:500;
}
</style>

<div class="row g-4 mb-4">

  <div class="col-md-3">
    <div class="card-glass">
      <small>Veículos em stock</small>
      <h3><?= (int)$totEstoque ?></h3>
    </div>
  </div>

  <div class="col-md-3">
    <div class="card-glass">
      <small>Vendidos no mês</small>
      <h3><?= (int)$totVendidosMes ?></h3>
    </div>
  </div>

  <div class="col-md-3">
    <div class="card-glass">
      <small>Lucro no mês</small>
      <h3 style="color:#10b981;">€ <?= number_format($totLucroMes ?? 0, 2, ',', '.') ?></h3>
    </div>
  </div>

  <div class="col-md-3">
    <div class="card-glass">
      <small>Tarefas de hoje</small>
      <h3><?= (int)$tarefasHoje ?></h3>
      <small>Atrasadas: <span style="color:#ef4444;"><?= (int)$tarefasAtrasadas ?></span></small>
    </div>
  </div>

</div>

<div class="row g-4 mb-4">

  <div class="col-md-6">
    <div class="card-glass">
      <small>Vendidos sem entrega concluída</small>
      <h3 style="color:<?= $vendidosSemEntrega ? '#ef4444' : '#fff' ?>;">
        <?= (int)$vendidosSemEntrega ?>
      </h3>
      <small>Atualize os estados das vendas.</small>
    </div>
  </div>

  <div class="col-md-6">
    <div class="card-glass">
      <small>Entradas sem contrato assinado</small>
      <h3 style="color:<?= $entradaSemContrato ? '#ef4444' : '#fff' ?>;">
        <?= (int)$entradaSemContrato ?>
      </h3>
      <small>Regularize contratos pendentes.</small>
    </div>
  </div>

</div>

<?php include 'layout/bottom.php'; ?>
