<?php
require 'config/auth.php';
require 'config/conexao.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// buscar clientes e veículos para os selects
$clientes = $pdo->query("SELECT id, name FROM customers ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
$veiculos = $pdo->query("
    SELECT id, model, plate 
    FROM vehicles 
    WHERE deleted_at IS NULL 
    ORDER BY model ASC
")->fetchAll(PDO::FETCH_ASSOC);

$quote = [
    'customer_id'   => '',
    'vehicle_id'    => '',
    'amount'        => '',
    'validity_date' => '',
    'status'        => 'Aberto',
    'payment_terms' => '',
    'notes'         => '',
];

if ($id > 0) {
    $stmt = $pdo->prepare("SELECT * FROM quotations WHERE id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row) {
        foreach ($row as $k => $v) {
            if (array_key_exists($k, $quote)) {
                $quote[$k] = $v;
            }
        }
    } else {
        header('Location: quotes.php');
        exit;
    }
}

$erro  = '';
$alert = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $quote['customer_id']   = (int)($_POST['customer_id'] ?? 0);
    $quote['vehicle_id']    = (int)($_POST['vehicle_id'] ?? 0);
    $quote['amount']        = $_POST['amount'] !== '' ? (float)str_replace(',', '.', $_POST['amount']) : null;
    $quote['validity_date'] = $_POST['validity_date'] ?: null;
    $quote['status']        = $_POST['status'] ?? 'Aberto';
    $quote['payment_terms'] = trim($_POST['payment_terms'] ?? '');
    $quote['notes']         = trim($_POST['notes'] ?? '');

    if ($quote['customer_id'] === 0) {
        $erro = 'Selecione um cliente.';
    } elseif ($quote['vehicle_id'] === 0) {
        $erro = 'Selecione um veículo.';
    } elseif ($quote['amount'] === null) {
        $erro = 'Informe o valor do orçamento.';
    } else {
        try {
            if ($id > 0) {
                $sql = "
                    UPDATE quotations SET
                        customer_id   = :customer_id,
                        vehicle_id    = :vehicle_id,
                        amount        = :amount,
                        validity_date = :validity_date,
                        status        = :status,
                        payment_terms = :payment_terms,
                        notes         = :notes
                    WHERE id = :id
                ";
                $stmt = $pdo->prepare($sql);
                $quote['id'] = $id;
                $stmt->execute($quote);
            } else {
                $sql = "
                    INSERT INTO quotations (
                        customer_id, vehicle_id, amount, validity_date,
                        status, payment_terms, notes, created_by
                    ) VALUES (
                        :customer_id, :vehicle_id, :amount, :validity_date,
                        :status, :payment_terms, :notes, :created_by
                    )
                ";
                $stmt = $pdo->prepare($sql);
                $quote['created_by'] = $_SESSION['user_id'] ?? null;
                $stmt->execute($quote);
                $id = (int)$pdo->lastInsertId();
            }

            header('Location: quote_view.php?id=' . $id);
            exit;

        } catch (PDOException $e) {
            $erro = 'Erro ao gravar no banco: ' . $e->getMessage();
        }
    }
}

$page_title = $id > 0 ? 'Editar orçamento' : 'Novo orçamento';
include 'layout/top.php';
?>

<?php if ($erro): ?>
  <div class="alert alert-danger py-2"><?php echo htmlspecialchars($erro); ?></div>
<?php endif; ?>

<div class="card shadow-sm border-0">
  <div class="card-body">
    <form method="post" class="row g-3">
      <div class="col-md-6">
        <label class="form-label">Cliente *</label>
        <select name="customer_id" class="form-select" required>
          <option value="">Selecione</option>
          <?php foreach ($clientes as $cli): ?>
            <option value="<?php echo $cli['id']; ?>"
              <?php echo $quote['customer_id'] == $cli['id'] ? 'selected' : ''; ?>>
              <?php echo htmlspecialchars($cli['name']); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-6">
        <label class="form-label">Veículo *</label>
        <select name="vehicle_id" class="form-select" required>
          <option value="">Selecione</option>
          <?php foreach ($veiculos as $v): ?>
            <option value="<?php echo $v['id']; ?>"
              <?php echo $quote['vehicle_id'] == $v['id'] ? 'selected' : ''; ?>>
              <?php echo htmlspecialchars($v['model']); ?>
              <?php if (!empty($v['plate'])): ?>
                (<?php echo htmlspecialchars($v['plate']); ?>)
              <?php endif; ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="col-md-4">
        <label class="form-label">Valor do orçamento (€) *</label>
        <input type="text" name="amount" class="form-control"
               value="<?php echo $quote['amount'] !== '' ? htmlspecialchars($quote['amount']) : ''; ?>">
      </div>
      <div class="col-md-4">
        <label class="form-label">Validade até</label>
        <input type="date" name="validity_date" class="form-control"
               value="<?php echo htmlspecialchars($quote['validity_date']); ?>">
      </div>
      <div class="col-md-4">
        <label class="form-label">Status</label>
        <select name="status" class="form-select">
          <?php
          $statuses = ['Aberto','Aprovado','Recusado','Expirado','Convertido'];
          foreach ($statuses as $s):
          ?>
            <option value="<?php echo $s; ?>" <?php echo $quote['status'] === $s ? 'selected' : ''; ?>>
              <?php echo $s; ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="col-12">
        <label class="form-label">Condições de pagamento</label>
        <input type="text" name="payment_terms" class="form-control"
               placeholder="Ex: Entrada + 24x financiamento..."
               value="<?php echo htmlspecialchars($quote['payment_terms']); ?>">
      </div>

      <div class="col-12">
        <label class="form-label">Observações</label>
        <textarea name="notes" class="form-control" rows="3"><?php
          echo htmlspecialchars($quote['notes']);
        ?></textarea>
      </div>

      <div class="col-12 mt-3">
        <button class="btn btn-dark">Gravar orçamento</button>
        <a href="quotes.php" class="btn btn-outline-secondary">Voltar</a>
      </div>
    </form>
  </div>
</div>

<?php include 'layout/bottom.php'; ?>
