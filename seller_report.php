<?php
require 'config/auth.php';
require 'config/conexao.php';

// ---------------- FILTROS ----------------
$date_from = $_GET['date_from'] ?? '';
$date_to   = $_GET['date_to']   ?? '';
$export    = $_GET['export'] ?? '';

// lista de usuarios ativos (vendedores)
$usersStmt = $pdo->query("SELECT id, name, email, role FROM users WHERE active = 1 ORDER BY name ASC");
$usuarios  = $usersStmt->fetchAll(PDO::FETCH_ASSOC);

// montar where para veiculos (alias v) usando data de criacao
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

// where para orcamentos (alias q)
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

// ---------------- AGRUPAR DADOS POR VENDEDOR ----------------

// 1) Veiculos por vendedor
$sql = "
    SELECT
      v.created_by AS user_id,
      COUNT(*) AS total_veiculos,
      SUM(CASE WHEN v.status = 'Vendido' THEN 1 ELSE 0 END) AS veiculos_vendidos,
      SUM(CASE WHEN v.status = 'Vendido' THEN COALESCE(v.sale_price,0) ELSE 0 END) AS total_vendas,
      SUM(
        CASE WHEN v.status = 'Vendido'
             THEN COALESCE(v.sale_price,0) - COALESCE(v.purchase_price,0)
             ELSE 0
        END
      ) AS lucro_total
    FROM vehicles v
    WHERE $vehWhere
    GROUP BY v.created_by
";
$stmt = $pdo->prepare($sql);
$stmt->execute($vehParams);
$veiculosPorVendedor = [];
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $veiculosPorVendedor[(int)$row['user_id']] = $row;
}

// 2) Orcamentos por vendedor
$sql = "
    SELECT
      q.created_by AS user_id,
      COUNT(*) AS total_orcamentos,
      SUM(CASE WHEN q.status = 'Aberto'     THEN 1 ELSE 0 END) AS orc_abertos,
      SUM(CASE WHEN q.status = 'Aprovado'   THEN 1 ELSE 0 END) AS orc_aprovados,
      SUM(CASE WHEN q.status = 'Convertido' THEN 1 ELSE 0 END) AS orc_convertidos,
      SUM(CASE WHEN q.status = 'Convertido' THEN COALESCE(q.amount,0) ELSE 0 END) AS valor_convertido
    FROM quotations q
    WHERE $quoteWhere
    GROUP BY q.created_by
";
$stmt = $pdo->prepare($sql);
$stmt->execute($quoteParams);
$orcPorVendedor = [];
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $orcPorVendedor[(int)$row['user_id']] = $row;
}

// ---------------- MONTAR MATRIZ FINAL ----------------
$vendedores = []; // [user_id] => dados combinados

foreach ($usuarios as $u) {
    $uid = (int)$u['id'];

    $vData = $veiculosPorVendedor[$uid] ?? [
        'total_veiculos'     => 0,
        'veiculos_vendidos'  => 0,
        'total_vendas'       => 0,
        'lucro_total'        => 0,
    ];

    $qData = $orcPorVendedor[$uid] ?? [
        'total_orcamentos'   => 0,
        'orc_abertos'        => 0,
        'orc_aprovados'      => 0,
        'orc_convertidos'    => 0,
        'valor_convertido'   => 0,
    ];

    $vendedores[$uid] = [
        'id'                => $uid,
        'nome'              => $u['name'],
        'email'             => $u['email'],
        'role'              => $u['role'],

        'total_veiculos'    => (int)$vData['total_veiculos'],
        'veiculos_vendidos' => (int)$vData['veiculos_vendidos'],
        'total_vendas'      => (float)$vData['total_vendas'],
        'lucro_total'       => (float)$vData['lucro_total'],

        'total_orcamentos'  => (int)$qData['total_orcamentos'],
        'orc_abertos'       => (int)$qData['orc_abertos'],
        'orc_aprovados'     => (int)$qData['orc_aprovados'],
        'orc_convertidos'   => (int)$qData['orc_convertidos'],
        'valor_convertido'  => (float)$qData['valor_convertido'],
    ];
}

// ---------------- EXPORT CSV ----------------
if ($export === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="relatorio_vendedores.csv"');

    $out = fopen('php://output', 'w');
    fputcsv($out, [
        'ID',
        'Nome',
        'Email',
        'Perfil',
        'Total_veiculos',
        'Veiculos_vendidos',
        'Total_vendas',
        'Lucro_total',
        'Total_orcamentos',
        'Orc_abertos',
        'Orc_aprovados',
        'Orc_convertidos',
        'Valor_convertido'
    ], ';');

    foreach ($vendedores as $v) {
        fputcsv($out, [
            $v['id'],
            $v['nome'],
            $v['email'],
            $v['role'],
            $v['total_veiculos'],
            $v['veiculos_vendidos'],
            $v['total_vendas'],
            $v['lucro_total'],
            $v['total_orcamentos'],
            $v['orc_abertos'],
            $v['orc_aprovados'],
            $v['orc_convertidos'],
            $v['valor_convertido'],
        ], ';');
    }

    fclose($out);
    exit;
}

// ---------------- HTML DA PAGINA ----------------
$page_title = 'Relatorio de vendedores';
include 'layout/top.php';

// manter filtros no link de export
$queryBase = http_build_query([
    'date_from' => $date_from,
    'date_to'   => $date_to,
]);
?>

<div class="mb-3">
  <!-- <h2 class="h5 mb-1">Relatorio de vendedores</h2> -->
  <p class="text-muted small mb-2">
    Performance por vendedor considerando veiculos e orcamentos.
  </p>

  <form method="get" class="row g-2 mb-2">
    <div class="col-md-3">
      <label class="form-label small mb-1">Data inicial (criacao)</label>
      <input type="date" name="date_from" class="form-control"
             value="<?php echo htmlspecialchars($date_from); ?>">
    </div>
    <div class="col-md-3">
      <label class="form-label small mb-1">Data final (criacao)</label>
      <input type="date" name="date_to" class="form-control"
             value="<?php echo htmlspecialchars($date_to); ?>">
    </div>
    <div class="col-md-3 d-flex align-items-end">
      <button class="btn btn-dark w-100">Filtrar</button>
    </div>
    <div class="col-md-3 d-flex align-items-end">
      <a href="?<?php echo $queryBase; ?>&export=csv"
         class="btn btn-outline-secondary w-100">
        Exportar CSV
      </a>
    </div>
  </form>

  <p class="small text-muted">
    Os filtros aplicam-se tanto aos veiculos quanto aos orcamentos.
    Considera datas de criacao dos registros.
  </p>
</div>

<div class="card shadow-sm border-0">
  <div class="card-body">
    <?php if (!$vendedores): ?>
      <p class="text-muted small mb-0">Nenhum vendedor encontrado.</p>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table table-sm align-middle">
          <thead>
            <tr>
              <th>Vendedor</th>
              <th class="text-center">Veiculos</th>
              <th class="text-center">Vendidos</th>
              <th class="text-end">Total vendas</th>
              <th class="text-end">Lucro total</th>
              <th class="text-center">Orcamentos</th>
              <th class="text-center">Abertos</th>
              <th class="text-center">Aprovados</th>
              <th class="text-center">Convertidos</th>
              <th class="text-end">Valor convertido</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($vendedores as $v): ?>
              <tr>
                <td>
                  <strong><?php echo htmlspecialchars($v['nome']); ?></strong><br>
                  <small class="text-muted"><?php echo htmlspecialchars($v['email']); ?></small>
                </td>
                <td class="text-center">
                  <?php echo $v['total_veiculos']; ?>
                </td>
                <td class="text-center">
                  <?php echo $v['veiculos_vendidos']; ?>
                </td>
                <td class="text-end">
                  &euro; <?php echo number_format($v['total_vendas'], 2, ',', '.'); ?>
                </td>
                <td class="text-end">
                  &euro; <?php echo number_format($v['lucro_total'], 2, ',', '.'); ?>
                </td>
                <td class="text-center">
                  <?php echo $v['total_orcamentos']; ?>
                </td>
                <td class="text-center">
                  <?php echo $v['orc_abertos']; ?>
                </td>
                <td class="text-center">
                  <?php echo $v['orc_aprovados']; ?>
                </td>
                <td class="text-center">
                  <?php echo $v['orc_convertidos']; ?>
                </td>
                <td class="text-end">
                  &euro; <?php echo number_format($v['valor_convertido'], 2, ',', '.'); ?>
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
