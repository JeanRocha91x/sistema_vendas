<?php
require 'config/auth.php';
require 'config/conexao.php';

// ATIVAR ERROS ENQUANTO TESTA (pode comentar depois)
// ini_set('display_errors', 1);
// error_reporting(E_ALL);

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$marcas = $pdo->query("SELECT id, name FROM brands ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);

$veiculo = [
    'name'            => '',
    'brand_id'        => '',
    'model'           => '',
    'year'            => date('Y'),
    'color'           => '',
    'fuel_type'       => '',
    'type'            => '',
    'engine_capacity' => '',
    'horsepower'      => '',
    'origin'          => '',
    'mileage'         => '',
    'plate'           => '',
    'purchase_price'  => '',
    'purchase_date'   => '',
    'sale_price'      => '',
    'sale_date'       => '',
    'vat_rate'        => '23.00',
    'vat_deductible'  => 'Não',
    'status'          => 'Estoque',
    'notes'           => '',
];

if ($id > 0) {
    $stmt = $pdo->prepare("SELECT * FROM vehicles WHERE id = ? AND deleted_at IS NULL");
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($row) {
        foreach ($row as $k => $v) {
            if (array_key_exists($k, $veiculo)) {
                $veiculo[$k] = $v;
            }
        }
    } else {
        header('Location: vehicles.php');
        exit;
    }
}

$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $veiculo['name']            = trim($_POST['name'] ?? '');
    $veiculo['brand_id']        = (int)($_POST['brand_id'] ?? 0);
    $veiculo['model']           = trim($_POST['model'] ?? '');
    $veiculo['year']            = (int)($_POST['year'] ?? date('Y'));
    $veiculo['color']           = trim($_POST['color'] ?? '');
    $veiculo['fuel_type']       = trim($_POST['fuel_type'] ?? '');
    $veiculo['type']            = trim($_POST['type'] ?? '');
    $veiculo['engine_capacity'] = trim($_POST['engine_capacity'] ?? '');
    $veiculo['horsepower']      = $_POST['horsepower'] !== '' ? (int)$_POST['horsepower'] : null;
    $veiculo['origin']          = trim($_POST['origin'] ?? '');
    $veiculo['mileage']         = $_POST['mileage'] !== '' ? (int)$_POST['mileage'] : null;
    $veiculo['plate']           = trim($_POST['plate'] ?? '');
    $veiculo['purchase_price']  = $_POST['purchase_price'] !== '' ? (float)str_replace(',', '.', $_POST['purchase_price']) : null;
    $veiculo['purchase_date']   = $_POST['purchase_date'] ?: null;
    $veiculo['sale_price']      = $_POST['sale_price'] !== '' ? (float)str_replace(',', '.', $_POST['sale_price']) : null;
    $veiculo['sale_date']       = $_POST['sale_date'] ?: null;
    $veiculo['vat_rate']        = $_POST['vat_rate'] !== '' ? (float)str_replace(',', '.', $_POST['vat_rate']) : 23.00;
    $veiculo['vat_deductible']  = $_POST['vat_deductible'] ?? 'Não';
    $veiculo['status']          = $_POST['status'] ?? 'Estoque';
    $veiculo['notes']           = trim($_POST['notes'] ?? '');

    if ($veiculo['name'] === '' || $veiculo['brand_id'] === 0 || $veiculo['model'] === '') {
        $erro = 'Preencha pelo menos nome, marca e modelo.';
    } else {
        try {
            if ($id > 0) {
                $sql = "
                  UPDATE vehicles SET
                    name = :name,
                    brand_id = :brand_id,
                    model = :model,
                    year = :year,
                    color = :color,
                    fuel_type = :fuel_type,
                    type = :type,
                    engine_capacity = :engine_capacity,
                    horsepower = :horsepower,
                    origin = :origin,
                    mileage = :mileage,
                    plate = :plate,
                    purchase_price = :purchase_price,
                    purchase_date = :purchase_date,
                    sale_price = :sale_price,
                    sale_date = :sale_date,
                    vat_rate = :vat_rate,
                    vat_deductible = :vat_deductible,
                    status = :status,
                    notes = :notes
                  WHERE id = :id
                ";
                $stmt = $pdo->prepare($sql);
                $veiculo['id'] = $id;
                $stmt->execute($veiculo);
            } else {
                $sql = "
                  INSERT INTO vehicles (
                    name, brand_id, model, year, color, fuel_type, type,
                    engine_capacity, horsepower, origin, mileage, plate,
                    purchase_price, purchase_date, sale_price, sale_date,
                    vat_rate, vat_deductible, status, notes, created_by
                  ) VALUES (
                    :name, :brand_id, :model, :year, :color, :fuel_type, :type,
                    :engine_capacity, :horsepower, :origin, :mileage, :plate,
                    :purchase_price, :purchase_date, :sale_price, :sale_date,
                    :vat_rate, :vat_deductible, :status, :notes, :created_by
                  )
                ";
                $stmt = $pdo->prepare($sql);
                $veiculo['created_by'] = $_SESSION['user_id'];
                $stmt->execute($veiculo);
                $id = (int)$pdo->lastInsertId();
            }

            header('Location: vehicle_view.php?id=' . $id);
            exit;

        } catch (PDOException $e) {
            $erro = 'Erro ao gravar no banco: ' . $e->getMessage();
        }
    }
}

$page_title = $id > 0 ? 'Editar veículo' : 'Novo veículo';
include 'layout/top.php';
?>

<?php if ($erro): ?>
  <div class="alert alert-danger py-2"><?php echo htmlspecialchars($erro); ?></div>
<?php endif; ?>

<div class="card shadow-sm border-0">
  <div class="card-body">
    <form method="post" class="row g-3">
      <div class="col-md-6">
        <label class="form-label">Nome interno</label>
        <input type="text" name="name" class="form-control"
               value="<?php echo htmlspecialchars($veiculo['name']); ?>">
      </div>
      <div class="col-md-3">
        <label class="form-label">Marca</label>
        <select name="brand_id" class="form-select" required>
          <option value="">Selecione</option>
          <?php foreach ($marcas as $m): ?>
            <option value="<?php echo $m['id']; ?>" <?php echo $veiculo['brand_id'] == $m['id'] ? 'selected' : ''; ?>>
              <?php echo htmlspecialchars($m['name']); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label">Modelo</label>
        <input type="text" name="model" class="form-control" required
               value="<?php echo htmlspecialchars($veiculo['model']); ?>">
      </div>

      <div class="col-md-2">
        <label class="form-label">Ano</label>
        <input type="number" name="year" class="form-control"
               value="<?php echo htmlspecialchars($veiculo['year']); ?>">
      </div>
      <div class="col-md-2">
        <label class="form-label">Cor</label>
        <input type="text" name="color" class="form-control"
               value="<?php echo htmlspecialchars($veiculo['color']); ?>">
      </div>
      <div class="col-md-3">
        <label class="form-label">Combustível</label>
        <input type="text" name="fuel_type" class="form-control"
               placeholder="Gasolina, Diesel, Híbrido..."
               value="<?php echo htmlspecialchars($veiculo['fuel_type']); ?>">
      </div>
      <div class="col-md-3">
        <label class="form-label">Tipo</label>
        <input type="text" name="type" class="form-control"
               placeholder="SUV, Hatch, Sedan..."
               value="<?php echo htmlspecialchars($veiculo['type']); ?>">
      </div>
      <div class="col-md-2">
        <label class="form-label">Cilindrada</label>
        <input type="text" name="engine_capacity" class="form-control"
               value="<?php echo htmlspecialchars($veiculo['engine_capacity']); ?>">
      </div>

      <div class="col-md-2">
        <label class="form-label">Potência (cv)</label>
        <input type="number" name="horsepower" class="form-control"
               value="<?php echo htmlspecialchars($veiculo['horsepower']); ?>">
      </div>
      <div class="col-md-2">
        <label class="form-label">Origem</label>
        <input type="text" name="origin" class="form-control"
               placeholder="Nacional / Importado"
               value="<?php echo htmlspecialchars($veiculo['origin']); ?>">
      </div>
      <div class="col-md-3">
        <label class="form-label">Quilometragem</label>
        <input type="number" name="mileage" class="form-control"
               value="<?php echo htmlspecialchars($veiculo['mileage']); ?>">
      </div>
      <div class="col-md-3">
        <label class="form-label">Matrícula</label>
        <input type="text" name="plate" class="form-control"
               value="<?php echo htmlspecialchars($veiculo['plate']); ?>">
      </div>

      <div class="col-md-3">
        <label class="form-label">Preço de compra (€)</label>
        <input type="text" name="purchase_price" class="form-control"
               value="<?php echo $veiculo['purchase_price'] !== '' ? htmlspecialchars($veiculo['purchase_price']) : ''; ?>">
      </div>
      <div class="col-md-3">
        <label class="form-label">Data de compra</label>
        <input type="date" name="purchase_date" class="form-control"
               value="<?php echo htmlspecialchars($veiculo['purchase_date']); ?>">
      </div>
      <div class="col-md-3">
        <label class="form-label">Preço de venda (€)</label>
        <input type="text" name="sale_price" class="form-control"
               value="<?php echo $veiculo['sale_price'] !== '' ? htmlspecialchars($veiculo['sale_price']) : ''; ?>">
      </div>
      <div class="col-md-3">
        <label class="form-label">Data de venda</label>
        <input type="date" name="sale_date" class="form-control"
               value="<?php echo htmlspecialchars($veiculo['sale_date']); ?>">
      </div>

      <div class="col-md-2">
        <label class="form-label">IVA (%)</label>
        <input type="text" name="vat_rate" class="form-control"
               value="<?php echo htmlspecialchars($veiculo['vat_rate']); ?>">
      </div>
      <div class="col-md-3">
        <label class="form-label">IVA dedutível?</label>
        <select name="vat_deductible" class="form-select">
          <option value="Não" <?php echo $veiculo['vat_deductible'] === 'Não' ? 'selected' : ''; ?>>Não</option>
          <option value="Sim" <?php echo $veiculo['vat_deductible'] === 'Sim' ? 'selected' : ''; ?>>Sim</option>
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label">Status</label>
        <select name="status" class="form-select">
          <?php
          $statuses = ['Estoque','Em preparação','Reservado','Vendido'];
          foreach ($statuses as $s):
          ?>
            <option value="<?php echo $s; ?>" <?php echo $veiculo['status'] === $s ? 'selected' : ''; ?>>
              <?php echo $s; ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="col-12">
        <label class="form-label">Observações</label>
        <textarea name="notes" class="form-control" rows="3"><?php
          echo htmlspecialchars($veiculo['notes']);
        ?></textarea>
      </div>

      <div class="col-12 mt-3">
        <button class="btn btn-dark">Gravar</button>
        <a href="vehicles.php" class="btn btn-outline-secondary">Voltar</a>
      </div>
    </form>
  </div>
</div>

<?php include 'layout/bottom.php'; ?>
