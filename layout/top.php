<?php
require_once __DIR__ . '/../config/sessao.php';
require_once __DIR__ . '/../config/conexao.php';

$page_title = $page_title ?? 'Painel';

// Empresa
$stmtCompany = $pdo->query("SELECT company_name, logo_path FROM company_settings WHERE id = 1");
$companyInfo = $stmtCompany->fetch() ?: [
    'company_name' => 'Gestão de Veículos',
    'logo_path' => null
];

// Página ativa
$current_page = basename($_SERVER['PHP_SELF']);
function isActive($file){
    global $current_page;
    return $current_page === $file ? 'active-menu' : '';
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
<meta charset="UTF-8">
<title><?= htmlspecialchars($page_title); ?></title>
<meta name="viewport" content="width=device-width, initial-scale=1">

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">

<style>
/* ===========================================
      VISION PRO DARK MODE + GLASS UI
=========================================== */

body {
    margin:0;
    background:#0d0f12;
    color:#e5e7eb;
    font-family: "Inter", sans-serif;
    overflow-x:hidden;
}

/* SIDEBAR GLASS */
.sidebar {
    position:fixed;
    top:0;
    left:0;
    height:100vh;
    width:260px;
    backdrop-filter: blur(18px) saturate(180%);
    -webkit-backdrop-filter: blur(18px) saturate(180%);
    background: rgba(17, 24, 39, 0.55);
    border-right:1px solid rgba(255,255,255,0.08);
    box-shadow: 5px 0 22px rgba(0,0,0,0.45);
    overflow-y:auto;
    z-index:1000;
}

/* MOBILE */
@media(max-width:768px){
    .sidebar { transform:translateX(-260px); transition:0.25s; }
    .sidebar.open { transform:translateX(0); }
}

.sidebar a {
    display:flex;
    align-items:center;
    padding:13px 18px;
    text-decoration:none !important;
    border-bottom:1px solid rgba(255,255,255,0.06);
    color:#d1d5db;
    transition:0.25s;
}

.sidebar a:hover {
    background:rgba(255,255,255,0.08);
    color:#fff;
}

/* ITEM ATIVO */
.active-menu {
    background:#2563eb !important;
    color:#fff !important;
    font-weight:600;
}
.active-menu i { color:#fff !important; }

/* CONTENT */
.content-area {
    margin-left:260px;
    padding:30px;
}
@media(max-width:768px){
    .content-area { margin-left:0; }
}

/* TOP MOBILE */
.mobile-top {
    background:#111827;
    padding:10px;
    color:white;
    display:flex;
    align-items:center;
}

/* NICE SCROLLBAR */
.sidebar::-webkit-scrollbar { width:6px; }
.sidebar::-webkit-scrollbar-thumb {
    background:#374151;
    border-radius:10px;
}

</style>
</head>

<body>

<!-- MOBILE HEADER -->
<div class="d-md-none mobile-top">
    <button class="btn btn-outline-light me-2" id="mobileMenuBtn">
        <i class="fa fa-bars"></i>
    </button>
    <strong><?= htmlspecialchars($companyInfo['company_name']); ?></strong>
</div>

<!-- SIDEBAR -->
<nav class="sidebar" id="sidebarMenu">

<div class="p-3 border-bottom border-secondary">
    <a href="dashboard.php" class="d-flex align-items-center text-light text-decoration-none">
        <?php if (!empty($companyInfo['logo_path'])): ?>
            <img src="<?= htmlspecialchars($companyInfo['logo_path']); ?>" style="height:32px;margin-right:10px;">
        <?php else: ?>
            <i class="fa fa-car-side me-2"></i>
        <?php endif; ?>
        <span class="fw-semibold"><?= htmlspecialchars($companyInfo['company_name']); ?></span>
    </a>
</div>

<a href="dashboard.php" class="<?= isActive('dashboard.php'); ?>"><i class="fa fa-gauge me-2"></i>Dashboard</a>
<a href="vehicles.php" class="<?= isActive('vehicles.php'); ?> <?= isActive('vehicle_form.php'); ?>"><i class="fa fa-car me-2"></i>Veículos</a>
<a href="brands.php" class="<?= isActive('brands.php'); ?>"><i class="fa fa-tags me-2"></i>Marcas</a>
<a href="customers.php" class="<?= isActive('customers.php'); ?> <?= isActive('customer_view.php'); ?>"><i class="fa fa-user me-2"></i>Clientes</a>
<a href="quotes.php" class="<?= isActive('quotes.php'); ?> <?= isActive('quote_form.php'); ?>"><i class="fa fa-file-invoice-dollar me-2"></i>Orçamentos</a>
<a href="tasks.php" class="<?= isActive('tasks.php'); ?> <?= isActive('task_form.php'); ?>"><i class="fa fa-list-check me-2"></i>Tarefas</a>
<a href="my_dashboard.php" class="<?= isActive('my_dashboard.php'); ?>"><i class="fa fa-user-circle me-2"></i>Meu painel</a>

<?php if (($_SESSION['user_role'] ?? '') === 'admin'): ?>
<a href="reports.php" class="<?= isActive('reports.php'); ?>"><i class="fa fa-chart-column me-2"></i>Relatórios</a>
<a href="seller_report.php" class="<?= isActive('seller_report.php'); ?>"><i class="fa fa-user-tie me-2"></i>Vendedores</a>
<a href="lead_report.php" class="<?= isActive('lead_report.php'); ?>"><i class="fa fa-bullhorn me-2"></i>Origem leads</a>
<a href="company.php" class="<?= isActive('company.php'); ?>"><i class="fa fa-building me-2"></i>Empresa</a>
<a href="users.php" class="<?= isActive('users.php'); ?> <?= isActive('user_form.php'); ?>"><i class="fa fa-users-gear me-2"></i>Usuários</a>
<?php endif; ?>

<a href="logout.php"><i class="fa fa-right-from-bracket me-2"></i>Sair</a>

</nav>

<!-- CONTENT -->
<main class="content-area">
<h1 class="h5 mb-4"><?= htmlspecialchars($page_title); ?></h1>
