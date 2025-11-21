<?php
require 'config/auth.php';
require 'config/conexao.php';

$alert = '';

// --- EXCLUIR (SOFT DELETE) VEÍCULO ---
if (isset($_GET['delete'])) {
    $idDelete = (int)$_GET['delete'];

    // Confere se existe
    $stmt = $pdo->prepare("SELECT id, status FROM vehicles WHERE id = ? AND deleted_at IS NULL");
    $stmt->execute([$idDelete]);
    $veic = $stmt->fetch();

    if ($veic) {
        // Se quiser bloquear exclusão de vendidos, descomenta:
//        if ($veic['status'] === 'Vendido') {
//            $alert = '<div class="alert alert-warning py-2">Não é possível excluir um veículo já vendido.</div>';
//        } else {
            $up = $pdo->prepare("UPDATE vehicles SET deleted_at = NOW() WHERE id = ?");
            $up->execute([$idDelete]);
            $alert = '<div class="alert alert-success py-2">Veículo excluído do stock.</div>';
//        }
    } else {
        $alert = '<div class="alert alert-warning py-2">Veículo não encontrado ou já excluído.</div>';
    }
}

// --- FILTROS ---
$status = $_GET['status'] ?? '';
$where  = "v.deleted_at IS NULL";
$params = [];

if ($status !== '') {
    $where .= " AND v.status = ?";
    $params[] = $status;
}

// --- CONSULTA PRINCIPAL ---
$sql = "
  SELECT v.*, b.name AS brand_name
  FROM vehicles v
  LEFT JOIN brands b ON v.brand_id = b.id
  WHERE $where
  ORDER BY v.created_at DESC
  LIMIT 200
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$veiculos = $stmt->fetchAll();

// --- CONTADORES RÁPIDOS ---
$totEstoque = $pdo->query("SELECT COUNT(*) AS c FROM vehicles WHERE status = 'Estoque' AND deleted_at IS NULL")->fetch()['c'] ?? 0;
$totPrep    = $pdo->query("SELECT COUNT(*) AS c FROM vehicles WHERE status = 'Em preparação' AND deleted_at IS NULL")->fetch()['c'] ?? 0;
$totReserv  = $pdo->query("SELECT COUNT(*) AS c FROM vehicles WHERE status = 'Reservado' AND deleted_at IS NULL")->fetch()['c'] ?? 0;
$totVend    = $pdo->query("SELECT COUNT(*) AS c FROM vehicles WHERE status = 'Vendido' AND deleted_at IS NULL")->fetch()['c'] ?? 0;

$page_title = 'Veículos';
include 'layout/top.php';
?>

<?php if ($alert): ?>
  <?php echo $alert; ?>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <span class="badge bg-secondary me-1">Estoque: <?php echo (int)$totEstoque; ?></span>
    <span class="badge bg-info text-dark me-1">Preparação: <?php echo (int)$totPrep; ?></span>
    <span class="badge bg-warning text-dark me-1">Reservado: <?php echo (int)$totReserv; ?></span>
    <span class="badge bg-success me-1">Vendido: <?php echo (int)$totVend; ?></span>
  </div>
  <a href="vehicle_form.php" class="btn btn-dark btn-sm">
    <i class="fa fa-plus me-1"></i> Novo veículo
  </a>
</div>

<div class="card shadow-sm border-0">
  <div class="card-body">
    <form class="row g-2 mb-3" method="get">
      <div class="col-md-3">
        <select name="status" class="form-select">
          <option value="">Todos os status</option>
          <?php
          $statuses = ['Estoque','Em preparação','Reservado','Vendido'];
          foreach ($statuses as $s):
          ?>
            <option value="<?php echo $s; ?>" <?php echo $status === $s ? 'selected' : ''; ?>>
              <?php echo $s; ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <button class="btn btn-outline-secondary w-100">Filtrar</button>
      </div>
    </form>

    <?php if (!$veiculos): ?>
      <p class="text-muted small mb-0">Nenhum veículo encontrado.</p>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table table-sm align-middle">
          <thead>
            <tr>
              <th>ID</th>
              <th>Veículo</th>
              <th>Ano</th>
              <th>Matrícula</th>
              <th>Status</th>
              <th>Compra</th>
              <th>Venda</th>
              <th style="width:200px;"></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($veiculos as $v): ?>
              <tr>
                <td><?php echo (int)$v['id']; ?></td>
                <td>
                  <strong><?php echo htmlspecialchars(($v['brand_name'] ?? '') . ' ' . $v['model']); ?></strong><br>
                  <small class="text-muted"><?php echo htmlspecialchars($v['name']); ?></small>
                </td>
                <td><?php echo (int)$v['year']; ?></td>
                <td><?php echo htmlspecialchars($v['plate']); ?></td>
                <td><?php echo htmlspecialchars($v['status']); ?></td>
                <td>
                  <?php if ($v['purchase_price'] !== null): ?>
                    € <?php echo number_format($v['purchase_price'], 2, ',', '.'); ?>
                  <?php endif; ?>
                </td>
                <td>
                  <?php if ($v['sale_price'] !== null): ?>
                    € <?php echo number_format($v['sale_price'], 2, ',', '.'); ?>
                  <?php endif; ?>
                </td>
                <td class="text-end">
                  <a href="vehicle_view.php?id=<?php echo $v['id']; ?>" class="btn btn-outline-secondary btn-sm">
                    Ver
                  </a>
                  <a href="vehicle_form.php?id=<?php echo $v['id']; ?>" class="btn btn-outline-primary btn-sm">
                    Editar
                  </a>
                  <a href="vehicles.php?delete=<?php echo $v['id']; ?>"
                     class="btn btn-outline-danger btn-sm"
                     onclick="return confirm('Tem certeza que deseja excluir este veículo do stock?');">
                    Excluir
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

<?php include 'layout/bottom.php'; ?>
