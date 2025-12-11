

<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// só admin acessa
if (empty($_SESSION['usuario']) || ($_SESSION['usuario']['tipo'] ?? '') !== 'admin') {
    header('Location: /barber/sim/html/login.php');
    exit;
}

require_once __DIR__ . '/include/db.php';
require_once __DIR__ . '/include/log_helper.php'; // <-- adicionar

$usuarioLogado = $_SESSION['usuario'];

// --- tratamento de ações (alterar status / cancelar) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao'], $_POST['agendamento_id'])) {
    $acao          = $_POST['acao'];
    $agendamentoId = (int)$_POST['agendamento_id'];

    $statusMap = [
        'marcar_marcado'   => 'marcado',
        'marcar_concluido' => 'concluido',
        'marcar_cancelado' => 'cancelado',
        'marcar_atrasado'  => 'atrasado',
        'marcar_nao_comp'  => 'não compareceu',
    ];

    if ($agendamentoId > 0 && isset($statusMap[$acao])) {
        $novoStatus = $statusMap[$acao];

        $stmtUpd = $con->prepare("UPDATE agendamentos SET status = ? WHERE id = ?");
        if ($stmtUpd) {
            $stmtUpd->bind_param('si', $novoStatus, $agendamentoId);
            $stmtUpd->execute();
            $stmtUpd->close();

            // Log de auditoria
            $desc = sprintf(
                'Admin alterou status do agendamento #%d para "%s".',
                $agendamentoId,
                $novoStatus
            );
            registrar_log($con, 'atualizar_agendamento', $desc);
        }
    }

    header('Location: /barber/admin_agendamentos.php');
    exit;
}

// --- filtros ---
$filtroBarbeiro = (int)($_GET['barbeiro_id'] ?? 0);
$filtroStatus   = trim($_GET['status'] ?? '');
$filtroDe       = trim($_GET['de'] ?? '');
$filtroAte      = trim($_GET['ate'] ?? '');

// carrega lista de barbeiros (usuarios tipo barbeiro)
$barbeiros = [];
$resBarb = $con->query("SELECT id, nome FROM usuarios WHERE tipo = 'barbeiro' AND ativo = 1 ORDER BY nome");
if ($resBarb) {
    $barbeiros = $resBarb->fetch_all(MYSQLI_ASSOC);
}

// monta SQL base
$sql = "
    SELECT a.id,
           a.cliente_id,
           a.barbeiro_id,
           a.barbeiro_nome,
           a.data_hora,
           a.servico,
           a.status,
           u.nome AS cliente_nome
    FROM agendamentos a
    LEFT JOIN usuarios u ON u.id = a.cliente_id
    WHERE 1=1
";
$params = [];
$types  = "";

// aplica filtros
if ($filtroBarbeiro > 0) {
    $sql    .= " AND a.barbeiro_id = ? ";
    $params[] = $filtroBarbeiro;
    $types   .= "i";
}

if ($filtroStatus !== '') {
    $sql    .= " AND a.status = ? ";
    $params[] = $filtroStatus;
    $types   .= "s";
}

if ($filtroDe !== '') {
    // espera formato Y-m-d
    $sql    .= " AND DATE(a.data_hora) >= ? ";
    $params[] = $filtroDe;
    $types   .= "s";
}

if ($filtroAte !== '') {
    $sql    .= " AND DATE(a.data_hora) <= ? ";
    $params[] = $filtroAte;
    $types   .= "s";
}

$sql .= " ORDER BY a.data_hora DESC LIMIT 200";

$stmt = $con->prepare($sql);
if (!$stmt) {
    die('Erro ao preparar consulta de agendamentos (admin): ' . $con->error);
}

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$resAg   = $stmt->get_result();
$agends  = $resAg->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// lista de status possíveis para filtro
$listaStatus = ['marcado', 'concluido', 'cancelado', 'atrasado', 'não compareceu'];
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <title>Gestão de Agendamentos - Admin</title>
    <link rel="stylesheet" href="/barber/sim/css/index.css">
    <link rel="stylesheet" href="/barber/sim/css/header.css">
    <style>
        body {
            background: #0f0f10;
        }

        .admin-agend-page {
            padding: 40px 0 60px;
        }

        .admin-agend-header h1 {
            color: #fff;
            margin-bottom: 4px;
        }

        .admin-agend-header p {
            color: #aaa;
        }

        .filter-bar {
            margin-top: 18px;
            margin-bottom: 18px;
            background: #18181c;
            border-radius: 10px;
            padding: 12px 14px;
            border: 1px solid rgba(255, 255, 255, 0.06);
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            align-items: flex-end;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 4px;
            min-width: 140px;
        }

        .filter-group label {
            font-size: 0.8rem;
            color: #ccc;
        }

        .filter-group select,
        .filter-group input[type="date"] {
            padding: 6px 8px;
            border-radius: 6px;
            border: 1px solid #33343a;
            background: #111115;
            color: #f5f5f5;
            font-size: 0.9rem;
        }

        .filter-actions {
            margin-left: auto;
            display: flex;
            gap: 8px;
        }

        .btn-small {
            padding: 6px 12px;
            font-size: 0.8rem;
            border-radius: 999px;
            border: 1px solid rgba(244, 199, 106, 0.7);
            background: transparent;
            color: #f4c76a;
            cursor: pointer;
        }

        .btn-small:hover {
            background: rgba(244, 199, 106, 0.12);
        }

        table.agend-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 12px;
            font-size: 0.86rem;
        }

        table.agend-table th,
        table.agend-table td {
            padding: 8px 6px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.06);
        }

        table.agend-table th {
            text-align: left;
            color: #e5e5e5;
            font-weight: 500;
        }

        table.agend-table tr:nth-child(even) {
            background: rgba(255, 255, 255, 0.02);
        }

        .status-pill {
            display: inline-flex;
            padding: 2px 8px;
            border-radius: 999px;
            font-size: 0.75rem;
            text-transform: uppercase;
        }

        .status-marcado {
            background: rgba(59, 130, 246, 0.15);
            color: #93c5fd;
        }

        .status-concluido {
            background: rgba(22, 163, 74, 0.15);
            color: #bbf7d0;
        }

        .status-cancelado {
            background: rgba(220, 38, 38, 0.15);
            color: #fecaca;
        }

        .status-atrasado {
            background: rgba(234, 179, 8, 0.15);
            color: #facc15;
        }

        .status-nao-comp {
            background: rgba(127, 29, 29, 0.4);
            color: #fee2e2;
        }

        .actions-cell form {
            display: inline-block;
            margin-right: 4px;
        }

        .btn-status-admin {
            font-size: 0.72rem;
            padding: 3px 8px;
            border-radius: 999px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            background: transparent;
            color: #f5f5f5;
            cursor: pointer;
        }

        .btn-status-admin:hover {
            background: rgba(255, 255, 255, 0.08);
        }
    </style>
</head>

<body>
    <?php include __DIR__ . '/sim/html/include/header.php'; ?>

    <main class="section admin-agend-page">
        <div class="container">
            <header class="admin-agend-header">
                <h1>Gestão de Agendamentos</h1>
                <p>Visualize, filtre e controle todos os agendamentos da barbearia.</p>
            </header>

            <p>
                <a href="/barber/admin.php" class="btn-small" style="text-decoration:none;display:inline-block;margin-bottom:8px;">
                    ← Voltar ao painel do admin
                </a>
            </p>

            <form method="get" class="filter-bar">
                <div class="filter-group">
                    <label for="f-barb">Barbeiro</label>
                    <select id="f-barb" name="barbeiro_id">
                        <option value="0">Todos</option>
                        <?php foreach ($barbeiros as $b): ?>
                            <option value="<?php echo (int)$b['id']; ?>"
                                <?php echo $filtroBarbeiro === (int)$b['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($b['nome'], ENT_QUOTES, 'UTF-8'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="filter-group">
                    <label for="f-status">Status</label>
                    <select id="f-status" name="status">
                        <option value="">Todos</option>
                        <?php foreach ($listaStatus as $st): ?>
                            <option value="<?php echo htmlspecialchars($st, ENT_QUOTES, 'UTF-8'); ?>"
                                <?php echo $filtroStatus === $st ? 'selected' : ''; ?>>
                                <?php echo ucfirst($st); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="filter-group">
                    <label for="f-de">De (data)</label>
                    <input type="date" id="f-de" name="de" value="<?php echo htmlspecialchars($filtroDe, ENT_QUOTES, 'UTF-8'); ?>">
                </div>

                <div class="filter-group">
                    <label for="f-ate">Até (data)</label>
                    <input type="date" id="f-ate" name="ate" value="<?php echo htmlspecialchars($filtroAte, ENT_QUOTES, 'UTF-8'); ?>">
                </div>

                <div class="filter-actions">
                    <button class="btn-small" type="submit">Filtrar</button>
                    <a class="btn-small" href="/barber/admin_agendamentos.php">Limpar</a>
                </div>
            </form>

            <?php if (empty($agends)): ?>
                <p style="margin-top: 16px; color:#ccc;">Nenhum agendamento encontrado para os filtros atuais.</p>
            <?php else: ?>
                <table class="agend-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Data/Hora</th>
                            <th>Cliente</th>
                            <th>Barbeiro</th>
                            <th>Serviço</th>
                            <th>Status</th>
                            <th>Ações rápidas</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($agends as $ag): ?>
                            <?php
                            $stLower = strtolower($ag['status']);
                            $pillClass = 'status-marcado';
                            if ($stLower === 'concluido' || $stLower === 'concluído') $pillClass = 'status-concluido';
                            elseif ($stLower === 'cancelado') $pillClass = 'status-cancelado';
                            elseif ($stLower === 'atrasado') $pillClass = 'status-atrasado';
                            elseif ($stLower === 'não compareceu' || $stLower === 'nao compareceu') $pillClass = 'status-nao-comp';
                            ?>
                            <tr>
                                <td>#<?php echo (int)$ag['id']; ?></td>
                                <td><?php echo htmlspecialchars($ag['data_hora'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($ag['cliente_nome'] ?? ('Cliente #' . (int)$ag['cliente_id']), ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($ag['barbeiro_nome'] ?? ('Barbeiro #' . (int)$ag['barbeiro_id']), ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($ag['servico'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td>
                                    <span class="status-pill <?php echo $pillClass; ?>">
                                        <?php echo htmlspecialchars($ag['status'], ENT_QUOTES, 'UTF-8'); ?>
                                    </span>
                                </td>
                                <td class="actions-cell">
                                    <form method="post">
                                        <input type="hidden" name="agendamento_id" value="<?php echo (int)$ag['id']; ?>">
                                        <button class="btn-status-admin" name="acao" value="marcar_marcado" type="submit">Marcado</button>
                                    </form>
                                    <form method="post">
                                        <input type="hidden" name="agendamento_id" value="<?php echo (int)$ag['id']; ?>">
                                        <button class="btn-status-admin" name="acao" value="marcar_concluido" type="submit">Concluído</button>
                                    </form>
                                    <form method="post">
                                        <input type="hidden" name="agendamento_id" value="<?php echo (int)$ag['id']; ?>">
                                        <button class="btn-status-admin" name="acao" value="marcar_cancelado" type="submit">Cancelar</button>
                                    </form>
                                    <form method="post">
                                        <input type="hidden" name="agendamento_id" value="<?php echo (int)$ag['id']; ?>">
                                        <button class="btn-status-admin" name="acao" value="marcar_atrasado" type="submit">Atrasado</button>
                                    </form>
                                    <form method="post">
                                        <input type="hidden" name="agendamento_id" value="<?php echo (int)$ag['id']; ?>">
                                        <button class="btn-status-admin" name="acao" value="marcar_nao_comp" type="submit">Não veio</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </main>

    <?php include __DIR__ . '/sim/html/include/footer.php'; ?>
</body>

</html>