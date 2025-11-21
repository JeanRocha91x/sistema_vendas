<?php
require 'config/auth.php';
require 'config/conexao.php';

// ---------------- FILTROS ----------------
$date_from = $_GET['date_from'] ?? '';
$date_to   = $_GET['date_to']   ?? '';
$origin    = trim($_GET['origin'] ?? '');
$export    = $_GET['export'] ?? '';

// --------- AGRUPAR CLIENTES POR ORIGEM (tabela customers) ---------
$custWhere  = "1=1";
$custParams = [];

if ($date_from !== '') {
    $custWhere .= " AND DATE(created_at) >= :c_from";
    $custParams[':c_from'] = $date_from;
}
if ($date_to !== '') {
    $custWhere .= " AND DATE(created_at) <= :c_to";
    $custParams[':c_to'] = $date_to;
}
if ($origin !== '') {
    $custWhere .= " AND (lead_source LIKE :c_origin)";
    $custParams[':c_origin'] = '%' . $origin . '%';
}

$sql = "
    SELECT
      lead_source,
      COUNT(*) AS total_clientes
    FROM customers
    WHERE $custWhere
    GROUP BY lead_source
";
$stmt = $pdo->prepare($sql);
$stmt->execute($custParams);
$clientesPorOrigem = [];
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $src = $row['lead_source'] ?? '';
    $key = $src === '' ? 'Nao informado' : $src;
    $clientesPorOrigem[$key] = [
        'origem'         => $key,
        'total_clientes' => (int)$row['total_clientes'],
    ];
}

// --------- AGRUPAR ORCAMENTOS POR ORIGEM (quotations + customers) ---------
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
if ($origin !== '') {
    $quoteWhere .= " AND (c.lead_source LIKE :q_origin)";
    $quoteParams[':q_origin'] = '%' . $origin . '%';
}

$sql = "
    SELECT
      c.lead_source,
      COUNT(*) AS total_orcamentos,
      SUM(CASE WHEN q.status = 'Aberto'     THEN 1 ELSE 0 END) AS orc_abertos,
      SUM(CASE WHEN q.status = 'Aprovado'   THEN 1 ELSE 0 END) AS orc_aprovados,
      SUM(CASE WHEN q.status = 'Convertido' THEN 1 ELSE 0 END) AS orc_convertidos,
      SUM(CASE WHEN q.status = 'Convertido' THEN COALESCE(q.amount,0) ELSE 0 END) AS valor_convertido
    FROM quotations q
    LEFT JOIN customers c ON q.customer_id = c.id
    WHERE $quoteWhere
    GROUP BY c.lead_source
";
$stmt = $pdo->prepare($sql);
$stmt->execute($quoteParams);
$orcPorOrigem = [];
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $src = $row['lead_source'] ?? '';
    $key = $src === '' ? 'Nao informado' : $src;
    $orcPorOrigem[$key] = [
        'origem'           => $key,
        'total_orcamentos' => (int)$row['total_orcamentos'],
        'orc_abertos'      => (int)$row['orc_abertos'],
        'orc_aprovados'    => (int)$row['orc_aprovados'],
        'orc_convertidos'  => (int)$row['orc_convertidos'],
        'valor_convertido' => (float)$row['valor_convertido'],
    ];
}

// --------- JUNTAR CLIENTES + ORCAMENTOS POR ORIGEM ---------
$origens = [];

// primeiro, origens presentes em clientes
foreach ($clientesPorOrigem as $key => $c) {
    $o = $orcPorOrigem[$key] ?? [
        'origem'           => $key,
        'total_orcamentos' => 0,
        'orc_abertos'      => 0,
        'orc_aprovados'    => 0,
        'orc_convertidos'  => 0,
        'valor_convertido' => 0,
    ];

    $origens[$key] = [
        'origem'           => $key,
        'total_clientes'   => $c['total_clientes'],
        'total_orcamentos' => $o['total_orcamentos'],
        'orc_abertos'      => $o['orc_abertos'],
        'orc_aprovados'    => $o['orc_aprovados'],
        'orc_convertidos'  => $o['orc_convertidos'],
        'valor_convertido' => $o['valor_convertido'],
    ];
}

// depois, origens que so aparecem em orcamentos
foreach ($orcPorOrigem as $key => $o) {
    if (!isset($origens[$key])) {
        $origens[$key] = [
            'origem'           => $key,
            'total_clientes'   => 0,
            'total_orcamentos' => $o['total_orcamentos'],
            'orc_abertos'      => $o['orc_abertos'],
            'orc_aprovados'    => $o['orc_aprovados'],
            'orc_convertidos'  => $o['orc_convertidos'],
            'valor_convertido' => $o['valor_convertido'],
        ];
    }
}

// --------- EXPORTAR CSV ---------
if ($export === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="relatorio_origem_lead.csv"');

    $out = fopen('php://output', 'w');
    fputcsv($out, [
        'Origem',
        'Total_clientes',
        'Total_orcamentos',
        'Orc_abertos',
        'Orc_aprovados',
        'Orc_convertidos',
        'Valor_convertido'
    ], ';');

    foreach ($origens as $o) {
        fputcsv($out, [
            $o['origem'],
            $o['total_clientes'],
            $o['total_orcamentos'],
            $o['orc_abertos'],
            $o['orc_aprovados'],
            $o['orc_convertidos'],
            $o['valor_convertido'],
        ], ';');
    }

    fclose($out);
    exit;
}

// --------- HTML DA PAGINA ---------
$page_title = 'Relatorio por origem de lead';
include 'layout/top.php';

$queryBase = http_build_query([
    'date_from' => $date_from,
    'date_to'   => $date_to,
    'origin'    => $origin,
]);
?>

<div class="mb-3">
  <!-- <h2 class="h5 mb-1">Relatorio por origem de lead</h2> -->
  <p class="text-muted small mb-2">
    Quantos clientes e orcamentos vieram de cada origem (WhatsApp, Instagram, TikTok, Indicacao, etc).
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
      <label class="form-label small mb-1">Origem (palavra-chave)</label>
      <input type="text" name="origin" class="form-control"
             placeholder="ex: tiktok, instagram..."
             value="<?php echo htmlspecialchars($origin); ?>">
    </div>
    <div class="col-md-3 d-flex align-items-end">
      <button class="btn btn-dark w-100">Filtrar</button>
    </div>
  </form>

  <div class="mb-2">
    <a href="?<?php echo $queryBase; ?>&export=csv"
       class="btn btn-outline-secondary btn-sm">
      Exportar CSV
    </a>
  </div>

  <p class="small text-muted">
    Filtro por data aplica-se a criacao de clientes e criacao de orcamentos.
    A origem filtra por qualquer parte do texto em <code>lead_source</code> (ex: "tik" pega "tiktok").
  </p>
</div>

<div class="card shadow-sm border-0">
  <div class="card-body">
    <?php if (!$origens): ?>
      <p class="text-muted small mb-0">Nenhum dado encontrado para o filtro selecionado.</p>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table table-sm align-middle">
          <thead>
            <tr>
              <th>Origem</th>
              <th class="text-center">Clientes</th>
              <th class="text-center">Orcamentos</th>
              <th class="text-center">Abertos</th>
              <th class="text-center">Aprovados</th>
              <th class="text-center">Convertidos</th>
              <th class="text-end">Valor convertido</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($origens as $o): ?>
              <tr>
                <td><?php echo htmlspecialchars($o['origem']); ?></td>
                <td class="text-center"><?php echo $o['total_clientes']; ?></td>
                <td class="text-center"><?php echo $o['total_orcamentos']; ?></td>
                <td class="text-center"><?php echo $o['orc_abertos']; ?></td>
                <td class="text-center"><?php echo $o['orc_aprovados']; ?></td>
                <td class="text-center"><?php echo $o['orc_convertidos']; ?></td>
                <td class="text-end">
                  &euro; <?php echo number_format($o['valor_convertido'], 2, ',', '.'); ?>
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
