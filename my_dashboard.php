<?php
require 'config/auth.php';
require 'config/conexao.php';

$userId   = $_SESSION['user_id'];
$userName = $_SESSION['user_name'] ?? 'Vendedor';

$page_title = 'Painel do vendedor';
include 'layout/top.php';

$today = date('Y-m-d');

// ---- CONTADORES DE TAREFAS ----
$stmt = $pdo->prepare("
    SELECT 
      SUM(CASE WHEN done = 0 THEN 1 ELSE 0 END) AS open_tasks,
      SUM(CASE WHEN done = 0 AND due_date = :today THEN 1 ELSE 0 END) AS today_tasks,
      SUM(CASE WHEN done = 0 AND due_date IS NOT NULL AND due_date < :today THEN 1 ELSE 0 END) AS overdue_tasks
    FROM tasks
    WHERE assigned_to = :uid
");
$stmt->execute([
    ':today' => $today,
    ':uid'   => $userId,
]);
$taskCounts = $stmt->fetch(PDO::FETCH_ASSOC) ?: [
    'open_tasks'    => 0,
    'today_tasks'   => 0,
    'overdue_tasks' => 0,
];

// ---- CONTADORES DE ORCAMENTOS ----
$stmt = $pdo->prepare("
    SELECT 
      SUM(CASE WHEN status = 'Aberto' THEN 1 ELSE 0 END)     AS q_aberto,
      SUM(CASE WHEN status = 'Aprovado' THEN 1 ELSE 0 END)   AS q_aprovado,
      SUM(CASE WHEN status = 'Convertido' THEN 1 ELSE 0 END) AS q_convertido
    FROM quotations
    WHERE created_by = :uid
");
$stmt->execute([':uid' => $userId]);
$quoteCounts = $stmt->fetch(PDO::FETCH_ASSOC) ?: [
    'q_aberto'      => 0,
    'q_aprovado'    => 0,
    'q_convertido'  => 0,
];

// ---- CONTADORES DE VEICULOS ----
$stmt = $pdo->prepare("
    SELECT 
      SUM(CASE WHEN status = 'Estoque' THEN 1 ELSE 0 END)   AS v_estoque,
      SUM(CASE WHEN status = 'Vendido' THEN 1 ELSE 0 END)   AS v_vendido,
      COUNT(*) AS v_total
    FROM vehicles
    WHERE deleted_at IS NULL
      AND created_by = :uid
");
$stmt->execute([':uid' => $userId]);
$vehCounts = $stmt->fetch(PDO::FETCH_ASSOC) ?: [
    'v_estoque' => 0,
    'v_vendido' => 0,
    'v_total'   => 0,
];

// ---- PROXIMAS TAREFAS ----
$stmt = $pdo->prepare("
    SELECT *
    FROM tasks
    WHERE assigned_to = :uid
      AND done = 0
    ORDER BY 
      due_date IS NULL ASC,
      due_date ASC,
      created_at ASC
    LIMIT 5
");
$stmt->execute([':uid' => $userId]);
$nextTasks = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ---- ULTIMOS ORCAMENTOS ----
$stmt = $pdo->prepare("
    SELECT 
      q.*,
      c.name AS customer_name,
      v.model AS vehicle_model
    FROM quotations q
    LEFT JOIN customers c ON q.customer_id = c.id
    LEFT JOIN vehicles  v ON q.vehicle_id  = v.id
    WHERE q.created_by = :uid
    ORDER BY q.created_at DESC
    LIMIT 5
");
$stmt->execute([':uid' => $userId]);
$lastQuotes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="mb-3">
  <h2 class="h5 mb-1">Ola, <?php echo htmlspecialchars($userName); ?></h2>
  <p class="text-muted small mb-0">Aqui esta o resumo rapido do seu dia.</p>
</div>

<div class="row g-3 mb-3">
  <!-- Tarefas abertas -->
  <div class="col-md-4">
    <div class="card shadow-sm border-0 h-100">
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-1">
          <span class="small text-muted">Tarefas em aberto</span>
          <a href="tasks.php?filter=open" class="small">ver tudo</a>
        </div>
        <div class="h3 mb-1">
          <?php echo (int)$taskCounts['open_tasks']; ?>
        </div>
        <div class="small text-muted">
          Hoje: <?php echo (int)$taskCounts['today_tasks']; ?> &middot;
          Atrasadas: <?php echo (int)$taskCounts['overdue_tasks']; ?>
        </div>
      </div>
    </div>
  </div>

  <!-- Orcamentos -->
  <div class="col-md-4">
    <div class="card shadow-sm border-0 h-100">
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-1">
          <span class="small text-muted">Orcamentos</span>
          <a href="quotes.php" class="small">ver tudo</a>
        </div>
        <div class="h3 mb-1">
          <?php echo (int)$quoteCounts['q_aberto']; ?> <span class="fs-6">abertos</span>
        </div>
        <div class="small text-muted">
          Aprovados: <?php echo (int)$quoteCounts['q_aprovado']; ?> &middot;
          Convertidos: <?php echo (int)$quoteCounts['q_convertido']; ?>
        </div>
      </div>
    </div>
  </div>

  <!-- Veiculos -->
  <div class="col-md-4">
    <div class="card shadow-sm border-0 h-100">
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-1">
          <span class="small text-muted">Veiculos cadastrados por voce</span>
          <a href="vehicles.php" class="small">ver estoque</a>
        </div>
        <div class="h3 mb-1">
          <?php echo (int)$vehCounts['v_total']; ?> <span class="fs-6">total</span>
        </div>
        <div class="small text-muted">
          Em estoque: <?php echo (int)$vehCounts['v_estoque']; ?> &middot;
          Vendidos: <?php echo (int)$vehCounts['v_vendido']; ?>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="row g-3">
  <!-- Proximas tarefas -->
  <div class="col-md-6">
    <div class="card shadow-sm border-0 h-100">
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-2">
          <h3 class="h6 mb-0">Proximas tarefas</h3>
          <a href="tasks.php" class="small">ver todas</a>
        </div>

        <?php if (!$nextTasks): ?>
          <p class="text-muted small mb-0">Nenhuma tarefa pendente.</p>
        <?php else: ?>
          <ul class="list-group list-group-flush small">
            <?php foreach ($nextTasks as $t): ?>
              <li class="list-group-item px-0">
                <div class="d-flex justify-content-between">
                  <div>
                    <strong><?php echo htmlspecialchars($t['title']); ?></strong><br>
                    <?php if (!empty($t['description'])): ?>
                      <span class="text-muted"><?php echo nl2br(htmlspecialchars($t['description'])); ?></span>
                    <?php endif; ?>
                  </div>
                  <div class="text-end">
                    <?php if (!empty($t['due_date'])): ?>
                      <div><?php echo date('d/m', strtotime($t['due_date'])); ?></div>
                    <?php else: ?>
                      <div class="text-muted">sem prazo</div>
                    <?php endif; ?>
                    <a href="task_form.php?id=<?php echo $t['id']; ?>" class="small">editar</a>
                  </div>
                </div>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Ultimos orcamentos -->
  <div class="col-md-6">
    <div class="card shadow-sm border-0 h-100">
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-2">
          <h3 class="h6 mb-0">Ultimos orcamentos</h3>
          <a href="quotes.php" class="small">ver todos</a>
        </div>

        <?php if (!$lastQuotes): ?>
          <p class="text-muted small mb-0">Nenhum orcamento criado ainda.</p>
        <?php else: ?>
          <ul class="list-group list-group-flush small">
            <?php foreach ($lastQuotes as $q): ?>
              <li class="list-group-item px-0">
                <div class="d-flex justify-content-between">
                  <div>
                    <strong><?php echo htmlspecialchars($q['customer_name'] ?? ''); ?></strong><br>
                    <span class="text-muted">
                      <?php echo htmlspecialchars($q['vehicle_model'] ?? ''); ?>
                    </span>
                  </div>
                  <div class="text-end">
                    <div>
                      <?php if ($q['amount'] !== null): ?>
                        &euro; <?php echo number_format($q['amount'], 2, ',', '.'); ?>
                      <?php endif; ?>
                    </div>
                    <div class="text-muted"><?php echo htmlspecialchars($q['status']); ?></div>
                    <a href="quote_view.php?id=<?php echo $q['id']; ?>" class="small">ver</a>
                  </div>
                </div>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<?php include 'layout/bottom.php'; ?>
