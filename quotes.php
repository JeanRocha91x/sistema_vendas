<?php
require 'config/auth.php';
require 'config/conexao.php';

$page_title = 'Lista de orçamentos';
include 'layout/top.php';

$alert = '';

// -------- EXCLUIR ORÇAMENTO ----------
if (isset($_GET['delete'])) {
    $idDelete = (int)$_GET['delete'];

    $stmt = $pdo->prepare("SELECT id FROM quotations WHERE id = ?");
    $stmt->execute([$idDelete]);
    $q = $stmt->fetch();

    if ($q) {
        $del = $pdo->prepare("DELETE FROM quotations WHERE id = ?");
        $del->execute([$idDelete]);
        $alert = '<div class="alert alert-success py-2">Orçamento removido.</div>';
    } else {
        $alert = '<div class="alert alert-warning py-2">Orçamento não encontrado.</div>';
    }
}

// -------- FILTROS ----------
$status = trim($_GET['status'] ?? '');
$busca  = trim($_GET['q'] ?? '');

$where  = "1=1";
$params = [];

if ($status !== '') {
    $where .= " AND q.status = ?";
    $params[] = $status;
}

if ($busca !== '') {
    $where .= " AND (c.name LIKE ? OR v.model LIKE ?)";
    $like = '%' . $busca . '%';
    $params[] = $like;
    $params[] = $like;
}

// -------- BUSCAR ORÇAMENTOS ----------
$sql = "
    SELECT 
        q.*,
        c.name AS customer_name,
        v.model AS vehicle_model,
        v.plate AS vehicle_plate
    FROM quotations q
    LEFT JOIN customers c ON q.customer_id = c.id
    LEFT JOIN vehicles  v ON q.vehicle_id  = v.id
    WHERE $where
    ORDER BY q.created_at DESC
    LIMIT 200
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$quotes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<?php if ($alert): ?>
  <?php echo $alert; ?>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h2 class="h6 mb-0">Orçamentos</h2>
  <a href="quote_form.php" class="btn btn-dark btn-sm">
    <i class="fa fa-plus me-1"></i> Novo orçamento
  </a>
</div>

<div class="card shadow-sm border-0">
  <div class="card-body">
    <form class="row g-2 mb-3" method="get">
      <div class="col-md-4">
        <input type="text" name="q" class="form-control"
               placeholder="Cliente ou modelo do veículo"
               value="<?php echo htmlspecialchars($busca); ?>">
      </div>
      <div class="col-md-3">
        <select name="status" class="form-select">
          <option value="">Todos os status</option>
          <?php
          $statuses = ['Aberto','Aprovado','Recusado','Expirado','Convertido'];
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

    <?php if (!$quotes): ?>
      <p class="text-muted small mb-0">Nenhum orçamento encontrado.</p>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table table-sm align-middle">
          <thead>
            <tr>
              <th style="width:70px;">ID</th>
              <th>Cliente</th>
              <th>Veículo</th>
              <th style="width:140px;">Valor</th>
              <th style="width:120px;">Validade</th>
              <th style="width:120px;">Status</th>
              <th style="width:200px;"></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($quotes as $q): ?>
              <tr>
                <td><?php echo (int)$q['id']; ?></td>
                <td><?php echo htmlspecialchars($q['customer_name'] ?? '—'); ?></td>
                <td>
                  <?php echo htmlspecialchars($q['vehicle_model'] ?? '—'); ?>
                  <?php if (!empty($q['vehicle_plate'])): ?>
                    <br><small class="text-muted"><?php echo htmlspecialchars($q['vehicle_plate']); ?></small>
                  <?php endif; ?>
                </td>
                <td>
                  <?php if ($q['amount'] !== null): ?>
                    € <?php echo number_format($q['amount'], 2, ',', '.'); ?>
                  <?php endif; ?>
                </td>
                <td>
                  <?php echo !empty($q['validity_date']) ? date('d/m/Y', strtotime($q['validity_date'])) : '—'; ?>
                </td>
                <td><?php echo htmlspecialchars($q['status']); ?></td>
                <td class="text-end">
                  <a href="quote_view.php?id=<?php echo $q['id']; ?>" class="btn btn-outline-secondary btn-sm">
                    Ver
                  </a>
                  <a href="quote_form.php?id=<?php echo $q['id']; ?>" class="btn btn-outline-primary btn-sm">
                    Editar
                  </a>
                  <a href="quotes.php?delete=<?php echo $q['id']; ?>"
                     class="btn btn-outline-danger btn-sm"
                     onclick="return confirm('Remover este orçamento?');">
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
