<?php
require 'config/auth.php';
require 'config/conexao.php';

$page_title = 'Gestão de clientes';
include 'layout/top.php';

$alert = '';

// --- INSERIR NOVO CLIENTE ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['novo_cliente'])) {
    $name        = trim($_POST['name'] ?? '');
    $nif         = trim($_POST['nif'] ?? '');
    $phone       = trim($_POST['phone'] ?? '');
    $email       = trim($_POST['email'] ?? '');
    $address     = trim($_POST['address'] ?? '');
    $lead_source = trim($_POST['lead_source'] ?? '');
    $notes       = trim($_POST['notes'] ?? '');

    if ($name === '') {
        $alert = '<div class="alert alert-danger py-2">Nome do cliente é obrigatório.</div>';
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO customers (name, nif, phone, email, address, lead_source, notes, created_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $name,
            $nif,
            $phone,
            $email,
            $address,
            $lead_source,
            $notes,
            $_SESSION['user_id'] ?? null
        ]);
        $alert = '<div class="alert alert-success py-2">Cliente cadastrado com sucesso.</div>';
    }
}

// --- EXCLUIR CLIENTE (delete direto) ---
if (isset($_GET['delete'])) {
    $idDelete = (int)$_GET['delete'];

    // no futuro podemos bloquear se tiver orçamentos/vendas
    $stmt = $pdo->prepare("SELECT id FROM customers WHERE id = ?");
    $stmt->execute([$idDelete]);
    $cli = $stmt->fetch();

    if ($cli) {
        $del = $pdo->prepare("DELETE FROM customers WHERE id = ?");
        $del->execute([$idDelete]);
        $alert = '<div class="alert alert-success py-2">Cliente removido.</div>';
    } else {
        $alert = '<div class="alert alert-warning py-2">Cliente não encontrado.</div>';
    }
}

// --- FILTRO DE BUSCA ---
$busca = trim($_GET['q'] ?? '');

$where  = "1=1";
$params = [];

if ($busca !== '') {
    $where .= " AND (c.name LIKE ? OR c.email LIKE ? OR c.phone LIKE ? OR c.nif LIKE ?)";
    $like = '%' . $busca . '%';
    $params = [$like, $like, $like, $like];
}

// --- LISTA DE CLIENTES ---
$sql = "
    SELECT c.*
    FROM customers c
    WHERE $where
    ORDER BY c.created_at DESC
    LIMIT 200
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$clientes = $stmt->fetchAll();
?>

<?php if ($alert): ?>
  <?php echo $alert; ?>
<?php endif; ?>

<div class="row g-3 mb-3">
  <div class="col-md-8">
    <div class="card shadow-sm border-0 h-100">
      <div class="card-body">
        <h2 class="h6 mb-3">Clientes cadastrados</h2>

        <form method="get" class="row g-2 mb-3">
          <div class="col-md-6">
            <input type="text" name="q" class="form-control"
                   placeholder="Pesquisar por nome, NIF, telefone ou email"
                   value="<?php echo htmlspecialchars($busca); ?>">
          </div>
          <div class="col-md-3">
            <button class="btn btn-outline-secondary w-100">Buscar</button>
          </div>
        </form>

        <?php if (!$clientes): ?>
          <p class="text-muted small mb-0">Nenhum cliente encontrado.</p>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-sm align-middle">
              <thead>
                <tr>
                  <th style="width:60px;">ID</th>
                  <th>Nome</th>
                  <th>Contato</th>
                  <th style="width:150px;">NIF</th>
                  <th style="width:150px;"></th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($clientes as $c): ?>
                  <tr>
                    <td><?php echo (int)$c['id']; ?></td>
                    <td>
                      <strong><?php echo htmlspecialchars($c['name']); ?></strong><br>
                      <small class="text-muted">
                        <?php echo htmlspecialchars($c['lead_source'] ?: ''); ?>
                      </small>
                    </td>
                    <td>
                      <?php if ($c['phone']): ?>
                        <div><i class="fa fa-phone me-1"></i><?php echo htmlspecialchars($c['phone']); ?></div>
                      <?php endif; ?>
                      <?php if ($c['email']): ?>
                        <div><i class="fa fa-envelope me-1"></i><?php echo htmlspecialchars($c['email']); ?></div>
                      <?php endif; ?>
                    </td>
                    <td><?php echo htmlspecialchars($c['nif']); ?></td>
<td class="text-end">
  <a href="customer_view.php?id=<?php echo $c['id']; ?>" class="btn btn-outline-secondary btn-sm">
    Ver
  </a>
  <a href="customer_edit.php?id=<?php echo $c['id']; ?>" class="btn btn-outline-primary btn-sm">
    Editar
  </a>
  <a href="customers.php?delete=<?php echo $c['id']; ?>"
     class="btn btn-outline-danger btn-sm"
     onclick="return confirm('Remover este cliente?');">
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
  </div>

  <div class="col-md-4">
    <div class="card shadow-sm border-0 h-100">
      <div class="card-body">
        <h2 class="h6 mb-3">Novo cliente rápido</h2>
        <form method="post" class="row g-2">
          <div class="col-12">
            <label class="form-label">Nome *</label>
            <input type="text" name="name" class="form-control" required>
          </div>
          <div class="col-md-6">
            <label class="form-label">NIF</label>
            <input type="text" name="nif" class="form-control">
          </div>
          <div class="col-md-6">
            <label class="form-label">Telefone</label>
            <input type="text" name="phone" class="form-control">
          </div>
          <div class="col-12">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control">
          </div>
          <div class="col-12">
            <label class="form-label">Morada</label>
            <input type="text" name="address" class="form-control">
          </div>
          <div class="col-12">
            <label class="form-label">Origem do lead</label>
            <input type="text" name="lead_source" class="form-control"
                   placeholder="OLX, Standvirtual, Instagram, Indicação...">
          </div>
          <div class="col-12">
            <label class="form-label">Notas</label>
            <textarea name="notes" class="form-control" rows="2"></textarea>
          </div>
          <div class="col-12 mt-2">
            <button class="btn btn-dark w-100" name="novo_cliente" value="1">Gravar cliente</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<?php include 'layout/bottom.php'; ?>
