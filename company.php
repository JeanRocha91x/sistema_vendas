<?php
require 'config/auth.php';
require 'config/conexao.php';

$page_title = 'Configuracao da empresa';

// carregar configuracoes existentes (id fixo = 1)
$stmt = $pdo->query("SELECT * FROM company_settings WHERE id = 1");
$settings = $stmt->fetch(PDO::FETCH_ASSOC);

$erro  = '';
$alert = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $company_name    = trim($_POST['company_name'] ?? '');
    $company_nif     = trim($_POST['company_nif'] ?? '');
    $company_address = trim($_POST['company_address'] ?? '');
    $company_city    = trim($_POST['company_city'] ?? '');
    $company_phone   = trim($_POST['company_phone'] ?? '');
    $company_email   = trim($_POST['company_email'] ?? '');
    $logoPath        = $settings['logo_path'] ?? null;

    if ($company_name === '') {
        $erro = 'O nome da empresa e obrigatorio.';
    } else {
        // upload da logo (opcional)
        if (!empty($_FILES['logo']['name']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
            $tmpName = $_FILES['logo']['tmp_name'];
            $origName = $_FILES['logo']['name'];
            $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));

            $allowed = ['jpg','jpeg','png','gif'];
            if (!in_array($ext, $allowed, true)) {
                $erro = 'Formato de logo invalido. Use JPG, PNG ou GIF.';
            } else {
                // garantir pasta uploads
                $uploadDir = __DIR__ . '/uploads';
                if (!is_dir($uploadDir)) {
                    @mkdir($uploadDir, 0777, true);
                }

                $fileName = 'logo_empresa.' . $ext;
                $destPath = $uploadDir . '/' . $fileName;
                if (move_uploaded_file($tmpName, $destPath)) {
                    // caminho relativo para usar no sistema
                    $logoPath = 'uploads/' . $fileName;
                } else {
                    $erro = 'Nao foi possivel salvar o ficheiro de logo.';
                }
            }
        }

        if ($erro === '') {
            try {
                if ($settings) {
                    // UPDATE
                    $sql = "
                        UPDATE company_settings SET
                          company_name    = :company_name,
                          company_nif     = :company_nif,
                          company_address = :company_address,
                          company_city    = :company_city,
                          company_phone   = :company_phone,
                          company_email   = :company_email,
                          logo_path       = :logo_path
                        WHERE id = 1
                    ";
                } else {
                    // INSERT
                    $sql = "
                        INSERT INTO company_settings (
                          id, company_name, company_nif, company_address,
                          company_city, company_phone, company_email, logo_path
                        ) VALUES (
                          1, :company_name, :company_nif, :company_address,
                          :company_city, :company_phone, :company_email, :logo_path
                        )
                    ";
                }

                $stmtSave = $pdo->prepare($sql);
                $stmtSave->execute([
                    ':company_name'    => $company_name,
                    ':company_nif'     => $company_nif,
                    ':company_address' => $company_address,
                    ':company_city'    => $company_city,
                    ':company_phone'   => $company_phone,
                    ':company_email'   => $company_email,
                    ':logo_path'       => $logoPath,
                ]);

                $alert = 'Configuracoes gravadas com sucesso.';

                // recarregar dados atualizados
                $stmt = $pdo->query("SELECT * FROM company_settings WHERE id = 1");
                $settings = $stmt->fetch(PDO::FETCH_ASSOC);
            } catch (PDOException $e) {
                $erro = 'Erro ao gravar no banco: ' . $e->getMessage();
            }
        }
    }
}

include 'layout/top.php';

// garantir que $settings tenha chaves mesmo se estiver vazio
$settings = $settings ?: [
    'company_name'    => '',
    'company_nif'     => '',
    'company_address' => '',
    'company_city'    => '',
    'company_phone'   => '',
    'company_email'   => '',
    'logo_path'       => null,
];
?>

<?php if ($erro): ?>
  <div class="alert alert-danger py-2"><?php echo htmlspecialchars($erro); ?></div>
<?php endif; ?>

<?php if ($alert): ?>
  <div class="alert alert-success py-2"><?php echo htmlspecialchars($alert); ?></div>
<?php endif; ?>

<div class="row g-3">
  <div class="col-md-8">
    <div class="card shadow-sm border-0">
      <div class="card-body">
        <h2 class="h6 mb-3">Dados da empresa</h2>

        <form method="post" enctype="multipart/form-data" class="row g-3">
          <div class="col-12">
            <label class="form-label">Nome da empresa *</label>
            <input type="text" name="company_name" class="form-control" required
                   value="<?php echo htmlspecialchars($settings['company_name']); ?>">
          </div>

          <div class="col-md-6">
            <label class="form-label">NIF</label>
            <input type="text" name="company_nif" class="form-control"
                   value="<?php echo htmlspecialchars($settings['company_nif']); ?>">
          </div>

          <div class="col-md-6">
            <label class="form-label">Telefone</label>
            <input type="text" name="company_phone" class="form-control"
                   value="<?php echo htmlspecialchars($settings['company_phone']); ?>">
          </div>

          <div class="col-12">
            <label class="form-label">Email</label>
            <input type="email" name="company_email" class="form-control"
                   value="<?php echo htmlspecialchars($settings['company_email']); ?>">
          </div>

          <div class="col-12">
            <label class="form-label">Morada</label>
            <input type="text" name="company_address" class="form-control"
                   value="<?php echo htmlspecialchars($settings['company_address']); ?>">
          </div>

          <div class="col-md-6">
            <label class="form-label">Cidade</label>
            <input type="text" name="company_city" class="form-control"
                   value="<?php echo htmlspecialchars($settings['company_city']); ?>">
          </div>

          <div class="col-md-6">
            <label class="form-label">Logo da empresa</label>
            <input type="file" name="logo" class="form-control">
            <div class="form-text">
              Formatos aceitos: JPG, PNG, GIF. A logo sera usada no sistema e nos orcamentos.
            </div>
          </div>

          <div class="col-12 mt-2">
            <button class="btn btn-dark">Gravar configuracoes</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <div class="col-md-4">
    <div class="card shadow-sm border-0">
      <div class="card-body">
        <h2 class="h6 mb-3">Preview da logo</h2>
        <?php if (!empty($settings['logo_path'])): ?>
          <div class="mb-2">
            <img src="<?php echo htmlspecialchars($settings['logo_path']); ?>"
                 alt="Logo da empresa" class="img-fluid border p-2">
          </div>
          <p class="small text-muted mb-0">
            Esta logo esta a ser usada nos orcamentos (impressao/PDF).
          </p>
        <?php else: ?>
          <p class="text-muted small mb-0">
            Nenhuma logo definida ainda. Carregue um ficheiro para definir a logo da empresa.
          </p>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<?php include 'layout/bottom.php'; ?>
