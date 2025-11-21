<?php
require 'config/auth.php';
require 'config/conexao.php';

// ---------- FILTROS ----------
$date_from = $_GET['date_from'] ?? '';
$date_to   = $_GET['date_to']   ?? '';
$user_id   = isset($_GET['user_id']) && $_GET['user_id'] !== '' ? (int)$_GET['user_id'] : null;
$export    = $_GET['export'] ?? '';

// lista de usuarios (para filtro por vendedor)
$usersStmt = $pdo->query("SELECT id, name FROM users WHERE active = 1 ORDER BY name ASC");
$usuarios  = $usersStmt->fetchAll(PDO::FETCH_ASSOC);

// ---------- MONTAR WHERE PARA VEICULOS (alias v) ----------
$vehWhere  = "v.deleted_at IS NULL";
$vehParams = [];

if ($date_from !== '') {
    $vehWhere .= " AND DATE(v.created_at) >= :v_from";
    $vehParams[':v_from'] = $date_from;
}
if ($date_to !== '') {
    $vehWhere .= " AND DATE(v.created_at) <= :v_to";
    $vehParams[':v_to'] = $date_to;
}
if ($user_id !== null) {
    $vehWhere .= " AND v.created_by = :v_user";
    $vehParams[':v_user'] = $user_id;
}

// ---------- MONTAR WHERE PARA ORCAMENTOS (alias q) ----------
$quoteWhere  = "1=1";
$quoteParams = [];

if ($date_from !== '') {
    $quoteWhere .= " AND DATE(q.created_at) >= :q_from";
    $quoteParams[':q_from'] = $date_from;
}
if ($date_to !== '') {
    $quoteWhere .= " AND DATE(q.created_at) <= :q_to";
    $quoteParams[':q_to'] = $date_to;
}
if ($user_id !== null) {
    $quoteWhere .= " AND q.created_by = :q_user";
    $quoteParams[':q_user'] = $user_id;
}

// ======================================================
//  EXPORTACOES CSV
// ======================================================

if ($export === 'vehicles') {
    $sql = "
        SELECT 
          v.id,
          b.name AS marca,
          v.model,
          v.plate,
          v.status,
          v.type,
          v.fuel_type,
          v.purchase_price,
          v.sale_price,
          v.created_at,
          u.name AS vendedor
        FROM vehicles v
        LEFT JOIN brands b ON v.brand_id = b.id
        LEFT JOIN users  u ON v.created_by = u.id
        WHERE $vehWhere
        ORDER BY v.created_at DESC
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($vehParams);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="veiculos_relatorio.csv"');

    $out = fopen('php://output', 'w');
    fputcsv($out, [
        'ID','Marca','Modelo','Matricula','Status','Tipo','Combustivel',
        'Preco_compra','Preco_venda','Criado_em','Vendedor'
    ], ';');

    foreach ($rows as $r) {
        fputcsv($out, [
            $r['id'],
            $r['marca'],
            $r['model'],
            $r['plate'],
            $r['status'],
            $r['type'],
            $r['fuel_type'],
            $r['purchase_price'],
            $r['sale_price'],
            $r['created_at'],
            $r['vendedor'],
        ], ';');
    }
    fclose($out);
    exit;
}

if ($export === 'quotes') {
    $sql = "
        SELECT
          q.id,
          q.created_at,
          q.status,
          q.amount,
          c.name  AS cliente,
          v.model AS veiculo,
          u.name  AS vendedor
        FROM quotations q
        LEFT JOIN customers c ON q.customer_id = c.id
        LEFT JOIN vehicles  v ON q.vehicle_id  = v.id
        LEFT JOIN users     u ON q.created_by  = u.id
        WHERE $quoteWhere
        ORDER BY q.created_at DESC
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($quoteParams);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="orcamentos_relatorio.csv"');

    $out = fopen('php://output', 'w');
    fputcsv($out, [
        'ID','Data','Status','Valor','Cliente','Veiculo','Vendedor'
    ], ';');

    foreach ($rows as $r) {
        fputcsv($out, [
            $r['id'],
            $r['created_at'],
            $r['status'],
            $r['amount'],
            $r['cliente'],
            $r['veiculo'],
            $r['vendedor'],
        ], ';');
    }
    fclose($out);
    exit;
}

// ======================================================
//  AQUI COMECA A PAGINA HTML DOS RELATORIOS
// ======================================================

$page_title = 'Relatorios gerais';
include 'layout/top.php';

// ---------- RESUMO GERAL (veiculos) ----------
$sql = "
  SELECT
    SUM(CASE WHEN v.status = 'Estoque' AND v.deleted_at IS NULL THEN 1 ELSE 0 END) AS v_estoque,
    SUM(CASE WHEN v.status = 'Vendido' AND v.deleted_at IS NULL THEN 1 ELSE 0 END) AS v_vendido,
    SUM(CASE WHEN v.deleted_at IS NULL THEN 1 ELSE 0 END)                           AS v_total,
    SUM(CASE WHEN v.deleted_at IS NULL THEN COALESCE(v.purchase_price,0) ELSE 0 END) AS total_compra,
    SUM(CASE WHEN v.deleted_at IS NULL THEN COALESCE(v.sale_price,0)     ELSE 0 END) AS total_venda,
    SUM(
      CASE WHEN v.status = 'Vendido' AND v.deleted_at IS NULL 
           THEN COALESCE(v.sale_price,0) - COALESCE(v.purchase_price,0)
           ELSE 0
      END
    ) AS total_lucro
  FROM vehicles v
  WHERE $vehWhere
";
$stmt = $pdo->prepare($sql);
$stmt->execute($vehParams);
$summary = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$summary) {
    $summary = [
        'v_estoque'   => 0,
        'v_vendido'   => 0,
        'v_total'     => 0,
        'total_compra'=> 0,
        'total_venda' => 0,
        'total_lucro' => 0,
    ];
}

// ---------- VEICULOS POR TIPO ----------
$sql = "
  SELECT v.type, COUNT(*) AS qtd
  FROM vehicles v
  WHERE $vehWhere
  GROUP BY v.type
  ORDER BY qtd DESC
";
$stmt = $pdo->prepare($sql);
$stmt->execute($vehParams);
$porTipo = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ---------- VEICULOS POR MARCA ----------
$sql = "
  SELECT b.name AS marca, COUNT(*) AS qtd
  FROM vehicles v
  LEFT JOIN brands b ON v.brand_id = b.id
  WHERE $vehWhere
  GROUP BY b.name
  ORDER BY qtd DESC, marca ASC
";
$stmt = $pdo->prepare($sql);
$stmt->execute($vehParams);
$porMarca = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ---------- VEICULOS POR COMBUSTIVEL ----------
$sql = "
  SELECT v.fuel_type, COUNT(*) AS qtd
  FROM vehicles v
  WHERE $vehWhere
  GROUP BY v.fuel_type
  ORDER BY qtd DESC
";
$stmt = $pdo->prepare($sql);
$stmt->execute($vehParams);
$porCombustivel = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ---------- ORCAMENTOS POR STATUS ----------
$sql = "
  SELECT q.status, COUNT(*) AS qtd, SUM(COALESCE(q.amount,0)) AS total
  FROM quotations q
  WHERE $quoteWhere
  GROUP BY q.status
  ORDER BY qtd DESC
";
$stmt = $pdo->prepare($sql);
$stmt->execute($quoteParams);
$orcPorStatus = $stmt->fetchAll(PDO::FETCH_ASSOC);

// query base para manter filtros nos links de export
$queryBase = http_build_query([
    'date_from' => $date_from,
    'date_to'   => $date_to,
    'user_id'   => $user_id,
]);
?>
<div class="mb-3">
  <!-- <h2 class="h5 mb-1">Relatorios gerais</h2> -->
  <p class="text-muted small mb-2">
    Visao geral de veiculos, vendas e orcamentos da loja.
  </p>

  <form method="get" class="row g-2 mb-2">
    <div class="col-md-3">
      <label class="form-label small mb-1">Data inicial</label>
      <input type="date" name="date_from" class="form-control"
             value="<?php echo htmlspecialchars($date_from); ?>">
    </div>
    <div class="col-md-3">
      <label class="form-label small mb-1">Data final</label>
      <input type="date" name="date_to" class="form-control"
             value="<?php echo htmlspecialchars($date_to); ?>">
    </div>
    <div class="col-md-3">
      <label class="form-label small mb-1">Vendedor</label>
      <select name="user_id" class="form-select">
        <option value="">Todos</option>
        <?php foreach ($usuarios as $u): ?>
          <option value="<?php echo $u['id']; ?>"
            <?php echo $user_id === (int)$u['id'] ? 'selected' : ''; ?>>
            <?php echo htmlspecialchars($u['name']); ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-3 d-flex align-items-end">
      <button class="btn btn-dark w-100">Filtrar</button>
    </div>
  </form>

  <div class="d-flex gap-2 mb-2">
    <a href="reports.php?<?php echo $queryBase; ?>&export=vehicles"
       class="btn btn-outline-secondary btn-sm">
      Exportar veiculos (CSV)
    </a>
    <a href="reports.php?<?php echo $queryBase; ?>&export=quotes"
       class="btn btn-outline-secondary btn-sm">
      Exportar orcamentos (CSV)
    </a>
  </div>

  <p class="small text-muted">
    Filtros aplicados em: veiculos, orcamentos e exportacoes.
  </p>
</div>

<!-- RESUMO GERAL -->
<div class="row g-3 mb-3">
  <div class="col-md-4">
    <div class="card shadow-sm border-0 h-100">
      <div class="card-body">
        <div class="small text-muted mb-1">Veiculos (filtro atual)</div>
        <div class="h3 mb-1">
          <?php echo (int)$summary['v_total']; ?> <span class="fs-6">total</span>
        </div>
        <div class="small text-muted">
          Em estoque: <?php echo (int)$summary['v_estoque']; ?> &middot;
          Vendidos: <?php echo (int)$summary['v_vendido']; ?>
        </div>
      </div>
    </div>
  </div>

  <div class="col-md-4">
    <div class="card shadow-sm border-0 h-100">
      <div class="card-body">
        <div class="small text-muted mb-1">Valores acumulados</div>
        <div class="mb-1">
          <strong>Compra:</strong>
          &euro; <?php echo number_format($summary['total_compra'], 2, ',', '.'); ?>
        </div>
        <div class="mb-1">
          <strong>Venda:</strong>
          &euro; <?php echo number_format($summary['total_venda'], 2, ',', '.'); ?>
        </div>
      </div>
    </div>
  </div>

  <div class="col-md-4">
    <div class="card shadow-sm border-0 h-100">
      <div class="card-body">
        <div class="small text-muted mb-1">Lucro bruto (vendidos)</div>
        <div class="h3 mb-1">
          &euro; <?php echo number_format($summary['total_lucro'], 2, ',', '.'); ?>
        </div>
        <div class="small text-muted">
          Calculado como venda - compra nos veiculos com status "Vendido".
        </div>
      </div>
    </div>
  </div>
</div>

<div class="row g-3">
  <!-- VEICULOS POR TIPO -->
  <div class="col-md-4">
    <div class="card shadow-sm border-0 h-100">
      <div class="card-body">
        <h3 class="h6 mb-3">Veiculos por tipo</h3>
        <?php if (!$porTipo): ?>
          <p class="text-muted small mb-0">Sem dados de veiculos.</p>
        <?php else: ?>
          <table class="table table-sm small mb-0">
            <thead>
              <tr>
                <th>Tipo</th>
                <th class="text-end">Qtd</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($porTipo as $row): ?>
                <tr>
                  <td><?php echo htmlspecialchars($row['type'] ?: 'Nao informado'); ?></td>
                  <td class="text-end"><?php echo (int)$row['qtd']; ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- VEICULOS POR MARCA -->
  <div class="col-md-4">
    <div class="card shadow-sm border-0 h-100">
      <div class="card-body">
        <h3 class="h6 mb-3">Veiculos por marca</h3>
        <?php if (!$porMarca): ?>
          <p class="text-muted small mb-0">Sem dados de veiculos.</p>
        <?php else: ?>
          <table class="table table-sm small mb-0">
            <thead>
              <tr>
                <th>Marca</th>
                <th class="text-end">Qtd</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($porMarca as $row): ?>
                <tr>
                  <td><?php echo htmlspecialchars($row['marca'] ?: 'Nao informado'); ?></td>
                  <td class="text-end"><?php echo (int)$row['qtd']; ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- VEICULOS POR COMBUSTIVEL -->
  <div class="col-md-4">
    <div class="card shadow-sm border-0 h-100">
      <div class="card-body">
        <h3 class="h6 mb-3">Veiculos por combustivel</h3>
        <?php if (!$porCombustivel): ?>
          <p class="text-muted small mb-0">Sem dados de veiculos.</p>
        <?php else: ?>
          <table class="table table-sm small mb-0">
            <thead>
              <tr>
                <th>Combustivel</th>
                <th class="text-end">Qtd</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($porCombustivel as $row): ?>
                <tr>
                  <td><?php echo htmlspecialchars($row['fuel_type'] ?: 'Nao informado'); ?></td>
                  <td class="text-end"><?php echo (int)$row['qtd']; ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<!-- ORCAMENTOS POR STATUS -->
<div class="row g-3 mt-3">
  <div class="col-md-6">
    <div class="card shadow-sm border-0 h-100">
      <div class="card-body">
        <h3 class="h6 mb-3">Orcamentos por status (filtro atual)</h3>
        <?php if (!$orcPorStatus): ?>
          <p class="text-muted small mb-0">Nenhum orcamento para o filtro selecionado.</p>
        <?php else: ?>
          <table class="table table-sm small mb-0">
            <thead>
              <tr>
                <th>Status</th>
                <th class="text-end">Qtd</th>
                <th class="text-end">Total</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($orcPorStatus as $row): ?>
                <tr>
                  <td><?php echo htmlspecialchars($row['status']); ?></td>
                  <td class="text-end"><?php echo (int)$row['qtd']; ?></td>
                  <td class="text-end">
                    &euro; <?php echo number_format($row['total'], 2, ',', '.'); ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<?php include 'layout/bottom.php'; ?>
