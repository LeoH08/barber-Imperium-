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

$usuarioLogado = $_SESSION['usuario'];

// filtros
$filtroAcao  = trim($_GET['acao'] ?? '');
$filtroUser  = (int)($_GET['usuario_id'] ?? 0);
$filtroDe    = trim($_GET['de'] ?? '');
$filtroAte   = trim($_GET['ate'] ?? '');

// carrega lista de usuários (para filtro por responsável)
$usuarios = [];
$resU = $con->query("SELECT id, nome, tipo FROM usuarios ORDER BY nome");
if ($resU) {
    $usuarios = $resU->fetch_all(MYSQLI_ASSOC);
}

// monta SQL de logs
$sql = "
    SELECT l.id,
           l.usuario_id,
           l.usuario_tipo,
           l.acao,
           l.descricao,
           l.criado_em,
           u.nome AS usuario_nome
    FROM logs l
    LEFT JOIN usuarios u ON u.id = l.usuario_id
    WHERE 1=1
";
$params = [];
$types  = "";

// aplica filtros
if ($filtroAcao !== '') {
    $sql    .= " AND l.acao = ? ";
    $params[] = $filtroAcao;
    $types   .= "s";
}

if ($filtroUser > 0) {
    $sql    .= " AND l.usuario_id = ? ";
    $params[] = $filtroUser;
    $types   .= "i";
}

if ($filtroDe !== '') {
    $sql    .= " AND DATE(l.criado_em) >= ? ";
    $params[] = $filtroDe;
    $types   .= "s";
}

if ($filtroAte !== '') {
    $sql    .= " AND DATE(l.criado_em) <= ? ";
    $params[] = $filtroAte;
    $types   .= "s";
}

$sql .= " ORDER BY l.criado_em DESC LIMIT 300";

$stmt = $con->prepare($sql);
if (!$stmt) {
    die('Erro ao preparar consulta de logs: ' . $con->error);
}
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$resLogs = $stmt->get_result();
$logs    = $resLogs->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// lista de ações conhecidas para filtro
$acoesConhecidas = [
    'atualizar_agendamento' => 'Atualização de agendamento',
    'criar_cliente'         => 'Criação de cliente',
    'editar_cliente'        => 'Edição de cliente',
];
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <title>Logs e Auditoria - Admin</title>
    <link rel="stylesheet" href="/barber/sim/css/index.css">
    <link rel="stylesheet" href="/barber/sim/css/header.css">
    <style>
        body {
            background: #0f0f10;
        }

        .logs-page {
            padding: 40px 0 60px;
        }

        .logs-header h1 {
            color: #fff;
            margin-bottom: 4px;
        }

        .logs-header p {
            color: #aaa;
        }

        .logs-filter {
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

        .logs-group {
            display: flex;
            flex-direction: column;
            gap: 4px;
            min-width: 160px;
        }

        .logs-group label {
            font-size: 0.8rem;
            color: #ccc;
        }

        .logs-group select,
        .logs-group input[type="date"] {
            padding: 6px 8px;
            border-radius: 6px;
            border: 1px solid #33343a;
            background: #111115;
            color: #f5f5f5;
            font-size: 0.9rem;
        }

        .logs-actions {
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

        table.logs-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.86rem;
            margin-top: 12px;
        }

        table.logs-table th,
        table.logs-table td {
            padding: 8px 6px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.06);
        }

        table.logs-table th {
            text-align: left;
            color: #e5e5e5;
            font-weight: 500;
        }

        table.logs-table tr:nth-child(even) {
            background: rgba(255, 255, 255, 0.02);
        }

        .log-acao {
            font-weight: 600;
            color: #f4c76a;
            font-size: 0.82rem;
        }

        .log-meta {
            font-size: 0.78rem;
            color: #9ca3af;
        }
    </style>
</head>

<body>
    <?php include __DIR__ . '/sim/html/include/header.php'; ?>

    <main class="section logs-page">
        <div class="container">
            <header class="logs-header">
                <h1>Logs e Auditoria</h1>
                <p>Acompanhe as ações realizadas por usuários no sistema.</p>
            </header>

            <p>
                <a href="/barber/admin.php" class="btn-small" style="text-decoration:none;display:inline-block;margin-bottom:8px;">
                    ← Voltar ao painel do admin
                </a>
            </p>

            <form method="get" class="logs-filter">
                <div class="logs-group">
                    <label for="f-acao">Ação</label>
                    <select id="f-acao" name="acao">
                        <option value="">Todas</option>
                        <?php foreach ($acoesConhecidas as $k => $label): ?>
                            <option value="<?php echo htmlspecialchars($k, ENT_QUOTES, 'UTF-8'); ?>"
                                <?php echo $filtroAcao === $k ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="logs-group">
                    <label for="f-user">Usuário</label>
                    <select id="f-user" name="usuario_id">
                        <option value="0">Todos</option>
                        <?php foreach ($usuarios as $u): ?>
                            <option value="<?php echo (int)$u['id']; ?>"
                                <?php echo $filtroUser === (int)$u['id'] ? 'selected' : ''; ?>>
                                <?php
                                echo htmlspecialchars(
                                    $u['nome'] . ' (' . $u['tipo'] . ')',
                                    ENT_QUOTES,
                                    'UTF-8'
                                );
                                ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="logs-group">
                    <label for="f-de">De (data)</label>
                    <input type="date" id="f-de" name="de"
                        value="<?php echo htmlspecialchars($filtroDe, ENT_QUOTES, 'UTF-8'); ?>">
                </div>

                <div class="logs-group">
                    <label for="f-ate">Até (data)</label>
                    <input type="date" id="f-ate" name="ate"
                        value="<?php echo htmlspecialchars($filtroAte, ENT_QUOTES, 'UTF-8'); ?>">
                </div>

                <div class="logs-actions">
                    <button class="btn-small" type="submit">Filtrar</button>
                    <a class="btn-small" href="/barber/admin_logs.php">Limpar</a>
                </div>
            </form>

            <?php if (empty($logs)): ?>
                <p style="margin-top:16px;color:#ccc;">
                    Nenhum registro de log encontrado para os filtros atuais.
                </p>
            <?php else: ?>
                <table class="logs-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Data/Hora</th>
                            <th>Usuário</th>
                            <th>Ação</th>
                            <th>Descrição</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($logs as $l): ?>
                            <tr>
                                <td>#<?php echo (int)$l['id']; ?></td>
                                <td><?php echo htmlspecialchars($l['criado_em'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td>
                                    <?php
                                    $nome = $l['usuario_nome'] ?? ('Usuário #' . (int)$l['usuario_id']);
                                    echo htmlspecialchars($nome, ENT_QUOTES, 'UTF-8');
                                    ?>
                                    <div class="log-meta">
                                        Tipo: <?php echo htmlspecialchars($l['usuario_tipo'] ?? 'n/d', ENT_QUOTES, 'UTF-8'); ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="log-acao">
                                        <?php echo htmlspecialchars($l['acao'], ENT_QUOTES, 'UTF-8'); ?>
                                    </span>
                                </td>
                                <td><?php echo nl2br(htmlspecialchars($l['descricao'], ENT_QUOTES, 'UTF-8')); ?></td>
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