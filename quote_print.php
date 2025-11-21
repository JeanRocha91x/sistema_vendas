<?php
require 'config/auth.php';
require 'config/conexao.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    exit('Orçamento não encontrado.');
}

// Dados da empresa (SELECT * para não dar erro se tiver mais/menos colunas)
$stmtCompany = $pdo->query("SELECT * FROM company_settings WHERE id = 1");
$company = $stmtCompany->fetch(PDO::FETCH_ASSOC) ?: [];

// Dados do orçamento + cliente + veículo
$sql = "
    SELECT 
        q.*,
        c.name  AS customer_name,
        c.phone AS customer_phone,
        c.email AS customer_email,
        c.nif   AS customer_nif,
        c.address AS customer_address,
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
    exit('Orçamento não encontrado.');
}

// Campos da empresa com fallback
$company_name    = $company['company_name']    ?? 'Minha Empresa';
$company_nif     = $company['company_nif']     ?? '';
$company_address = $company['company_address'] ?? '';
$company_city    = $company['company_city']    ?? '';
$company_phone   = $company['company_phone']   ?? '';
$company_email   = $company['company_email']   ?? '';
$company_logo    = $company['logo_path']       ?? null;

$dataHoje = date('d/m/Y');
$validade = !empty($q['validity_date']) ? date('d/m/Y', strtotime($q['validity_date'])) : '—';
$valor    = $q['amount'] !== null ? '€ ' . number_format($q['amount'], 2, ',', '.') : '—';

?>
<!DOCTYPE html>
<html lang="pt">
<head>
  <meta charset="UTF-8">
  <title>Orçamento #<?php echo (int)$q['id']; ?></title>
  <style>
    * {
      box-sizing: border-box;
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
    }
    body {
      margin: 0;
      padding: 20px;
      background: #f5f5f5;
    }
    .page {
      width: 210mm;
      min-height: 297mm;
      margin: 0 auto;
      background: #ffffff;
      padding: 20mm 18mm;
      box-shadow: 0 0 5px rgba(0,0,0,.1);
    }
    .header {
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
      border-bottom: 1px solid #ddd;
      padding-bottom: 12px;
      margin-bottom: 16px;
    }
    .company-info {
      font-size: 12px;
      line-height: 1.4;
    }
    .company-name {
      font-size: 16px;
      font-weight: 600;
      margin-bottom: 4px;
    }
    .logo {
      max-width: 140px;
      max-height: 60px;
      object-fit: contain;
    }
    .doc-title {
      text-align: left;
      margin-bottom: 10px;
    }
    .doc-title h1 {
      font-size: 18px;
      margin: 0 0 4px;
    }
    .doc-meta {
      font-size: 12px;
    }
    .section {
      margin-top: 14px;
      margin-bottom: 10px;
    }
    .section-title {
      font-size: 13px;
      font-weight: 600;
      border-bottom: 1px solid #ddd;
      padding-bottom: 4px;
      margin-bottom: 6px;
    }
    .row {
      display: flex;
      flex-wrap: wrap;
      margin: 0 -8px;
      font-size: 12px;
    }
    .col-6 {
      width: 50%;
      padding: 0 8px;
      margin-bottom: 4px;
    }
    .col-12 {
      width: 100%;
      padding: 0 8px;
      margin-bottom: 4px;
    }
    .label {
      font-weight: 600;
      display: block;
    }
    .value {
      margin-top: 1px;
    }
    .box-notes {
      border: 1px solid #ddd;
      border-radius: 4px;
      padding: 6px;
      min-height: 60px;
      background: #fafafa;
      white-space: pre-wrap;
    }
    .footer {
      margin-top: 30px;
      font-size: 11px;
      text-align: center;
      color: #777;
    }
    .no-print {
      margin: 10px auto;
      text-align: center;
    }
    .no-print button {
      padding: 6px 16px;
      border-radius: 4px;
      border: 1px solid #333;
      background: #333;
      color: #fff;
      cursor: pointer;
    }
    .no-print button:hover {
      background: #000;
    }
    @media print {
      body {
        background: #ffffff;
        padding: 0;
      }
      .page {
        margin: 0;
        box-shadow: none;
        width: 100%;
        min-height: auto;
        padding: 10mm;
      }
      .no-print {
        display: none;
      }
    }
  </style>
</head>
<body>

<div class="no-print">
  <button onclick="window.print()">Imprimir / Guardar em PDF</button>
</div>

<div class="page">
  <div class="header">
    <div class="company-info">
      <div class="company-name"><?php echo htmlspecialchars($company_name); ?></div>
      <?php if ($company_address): ?>
        <div><?php echo htmlspecialchars($company_address); ?></div>
      <?php endif; ?>
      <?php if ($company_city): ?>
        <div><?php echo htmlspecialchars($company_city); ?></div>
      <?php endif; ?>
      <?php if ($company_nif): ?>
        <div>NIF: <?php echo htmlspecialchars($company_nif); ?></div>
      <?php endif; ?>
      <?php if ($company_phone): ?>
        <div>Tel: <?php echo htmlspecialchars($company_phone); ?></div>
      <?php endif; ?>
      <?php if ($company_email): ?>
        <div>Email: <?php echo htmlspecialchars($company_email); ?></div>
      <?php endif; ?>
    </div>

    <div>
      <?php if (!empty($company_logo)): ?>
        <img src="<?php echo htmlspecialchars($company_logo); ?>" alt="Logo" class="logo">
      <?php endif; ?>
    </div>
  </div>

  <div class="doc-title">
    <h1>Orçamento</h1>
    <div class="doc-meta">
      Nº <?php echo (int)$q['id']; ?> &nbsp; | &nbsp;
      Data: <?php echo $dataHoje; ?> &nbsp; | &nbsp;
      Validade: <?php echo $validade; ?>
    </div>
  </div>

  <div class="section">
    <div class="section-title">Dados do cliente</div>
    <div class="row">
      <div class="col-6">
        <span class="label">Nome</span>
        <span class="value"><?php echo htmlspecialchars($q['customer_name'] ?? ''); ?></span>
      </div>
      <div class="col-6">
        <span class="label">NIF</span>
        <span class="value"><?php echo htmlspecialchars($q['customer_nif'] ?? ''); ?></span>
      </div>
      <div class="col-6">
        <span class="label">Telefone</span>
        <span class="value"><?php echo htmlspecialchars($q['customer_phone'] ?? ''); ?></span>
      </div>
      <div class="col-6">
        <span class="label">Email</span>
        <span class="value"><?php echo htmlspecialchars($q['customer_email'] ?? ''); ?></span>
      </div>
      <div class="col-12">
        <span class="label">Morada</span>
        <span class="value"><?php echo htmlspecialchars($q['customer_address'] ?? ''); ?></span>
      </div>
    </div>
  </div>

  <div class="section">
    <div class="section-title">Dados do veículo</div>
    <div class="row">
      <div class="col-6">
        <span class="label">Modelo</span>
        <span class="value"><?php echo htmlspecialchars($q['vehicle_model'] ?? ''); ?></span>
      </div>
      <div class="col-6">
        <span class="label">Matrícula</span>
        <span class="value"><?php echo htmlspecialchars($q['vehicle_plate'] ?? ''); ?></span>
      </div>
    </div>
  </div>

  <div class="section">
    <div class="section-title">Condições comerciais</div>
    <div class="row">
      <div class="col-6">
        <span class="label">Valor do orçamento</span>
        <span class="value"><?php echo $valor; ?></span>
      </div>
      <div class="col-6">
        <span class="label">Status</span>
        <span class="value"><?php echo htmlspecialchars($q['status']); ?></span>
      </div>
      <div class="col-12" style="margin-top:8px;">
        <span class="label">Condições de pagamento</span>
        <div class="box-notes"><?php echo nl2br(htmlspecialchars($q['payment_terms'] ?? '')); ?></div>
      </div>
    </div>
  </div>

  <div class="section">
    <div class="section-title">Observações</div>
    <div class="box-notes">
      <?php echo nl2br(htmlspecialchars($q['notes'] ?? '')); ?>
    </div>
  </div>

  <div class="footer">
    Este orçamento é válido até <?php echo $validade; ?>, salvo venda ou alteração sem aviso prévio.
  </div>
</div>

</body>
</html>
