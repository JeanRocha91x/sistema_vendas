<?php
require 'config/auth.php';
require 'config/conexao.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    header('Location: customers.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM customers WHERE id = ?");
$stmt->execute([$id]);
$c = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$c) {
    header('Location: customers.php');
    exit;
}

$erro  = '';
$alert = '';

// processar atualização
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name        = trim($_POST['name'] ?? '');
    $nif         = trim($_POST['nif'] ?? '');
    $phone       = trim($_POST['phone'] ?? '');
    $email       = trim($_POST['email'] ?? '');
    $address     = trim($_POST['address'] ?? '');
    $lead_source = trim($_POST['lead_source'] ?? '');
    $notes       = trim($_POST['notes'] ?? '');

    if ($name === '') {
        $erro = 'Nome do cliente é obrigatório.';
    } else {
        $up = $pdo->prepare("
            UPDATE customers
            SET name = ?, nif = ?, phone = ?, email = ?, address = ?, lead_source = ?, notes = ?
            WHERE id = ?
        ");
        $up->execute([
            $name, $nif, $phone, $email, $address, $lead_source, $notes, $id
        ]);

        $alert = 'Dados atualizados com sucesso.';

        // atualizar dados locais
        $c['name']        = $name;
        $c['nif']         = $nif;
        $c['phone']       = $phone;
        $c['email']       = $email;
        $c['address']     = $address;
        $c['lead_source'] = $lead_source;
        $c['notes']       = $notes;
    }
}

$page_title = 'Editar cliente: ' . $c['name'];
include 'layout/top.php';
?>

<?php if ($erro): ?>
  <div class="alert alert-danger py-2"><?php echo htmlspecialchars($erro); ?></div>
<?php endif; ?>

<?php if ($alert): ?>
  <div class="alert alert-success py-2"><?php echo htmlspecialchars($alert); ?></div>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h2 class="h6 mb-0">Editar dados do cliente</h2>
  <a href="customer_view.php?id=<?php echo $c['id']; ?>" class="btn btn-outline-secondary btn-sm">
    Voltar para ver cliente
  </a>
</div>

<div class="card shadow-sm border-0 mb-3">
  <div class="card-body">
    <form method="post" class="row g-3">
      <div class="col-md-6">
        <label class="form-label">Nome *</label>
        <input type="text" name="name" class="form-control" required
               value="<?php echo htmlspecialchars($c['name']); ?>">
      </div>
      <div class="col-md-3">
        <label class="form-label">NIF</label>
        <input type="text" name="nif" class="form-control"
               value="<?php echo htmlspecialchars($c['nif']); ?>">
      </div>
      <div class="col-md-3">
        <label class="form-label">Origem do lead</label>
        <input type="text" name="lead_source" class="form-control"
               value="<?php echo htmlspecialchars($c['lead_source']); ?>">
      </div>

      <div class="col-md-4">
        <label class="form-label">Telefone</label>
        <input type="text" name="phone" class="form-control"
               value="<?php echo htmlspecialchars($c['phone']); ?>">
      </div>
      <div class="col-md-4">
        <label class="form-label">Email</label>
        <input type="email" name="email" class="form-control"
               value="<?php echo htmlspecialchars($c['email']); ?>">
      </div>
      <div class="col-md-4">
        <label class="form-label">Morada</label>
        <input type="text" name="address" class="form-control"
               value="<?php echo htmlspecialchars($c['address']); ?>">
      </div>

      <div class="col-12">
        <label class="form-label">Notas / histórico</label>
        <textarea name="notes" class="form-control" rows="4"><?php
          echo htmlspecialchars($c['notes']);
        ?></textarea>
      </div>

      <div class="col-12 mt-2">
        <button class="btn btn-dark">Gravar alterações</button>
        <a href="customer_view.php?id=<?php echo $c['id']; ?>" class="btn btn-outline-secondary">
          Cancelar
        </a>
      </div>
    </form>
  </div>
</div>

<?php include 'layout/bottom.php'; ?>
