<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Barbeiro: apenas vê a própria agenda e dados dele
if (empty($_SESSION['usuario']) || ($_SESSION['usuario']['tipo'] ?? '') !== 'barbeiro') {
    header('Location: /barber/sim/html/login.php');
    exit;
}

require_once __DIR__ . '/include/db.php';
// adiciona PDO para buscar serviços/tipos/preços
require_once __DIR__ . '/sim/php/controller/connexion.php'; // ajuste o caminho se seu connexion.php estiver em outro lugar

$usuarioLogado = $_SESSION['usuario'];
$barbeiroId    = (int)$usuarioLogado['id'];

// ----------------------------------------------------
// Carrega serviços para saber tipo/valor por nome
// ----------------------------------------------------
$servicesMap = []; // [nome_servico => ['price' => float, 'type' => string|null]]

try {
    $stmtSrv = $pdo->query("SELECT name, price, type FROM services");
    $allSrv  = $stmtSrv->fetchAll(PDO::FETCH_ASSOC);
    foreach ($allSrv as $s) {
        $servicesMap[$s['name']] = [
            'price' => (float)$s['price'],
            'type'  => $s['type'] ?? null,
        ];
    }
} catch (Throwable $e) {
    // em caso de erro, só segue sem map
}

// --- TRATAMENTO DE AÇÕES (atualizar status de agendamento) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'atualizar_status') {
    $agendamentoId = (int)($_POST['agendamento_id'] ?? 0);
    $novoStatus    = trim($_POST['novo_status'] ?? '');

    $validos = [
        'chegou'         => 'chegou',
        'em_atendimento' => 'em_atendimento',
        'concluido'      => 'concluido',
    ];

    if ($agendamentoId > 0 && isset($validos[$novoStatus])) {
        $statusDb = $validos[$novoStatus];

        // Garante que não atualiza se já estiver concluído
        $stmtChk = $con->prepare(
            'SELECT status FROM agendamentos WHERE id = ? AND barbeiro_id = ? LIMIT 1'
        );
        if ($stmtChk) {
            $stmtChk->bind_param('ii', $agendamentoId, $barbeiroId);
            $stmtChk->execute();
            $stmtChk->bind_result($statusAtual);
            $podeAtualizar = false;
            if ($stmtChk->fetch()) {
                $statusAtualLower = strtolower($statusAtual);
                if ($statusAtualLower !== 'concluido') {
                    $podeAtualizar = true;
                }
            }
            $stmtChk->close();

            if ($podeAtualizar) {
                $stmtUpd = $con->prepare(
                    'UPDATE agendamentos
                     SET status = ?
                     WHERE id = ? AND barbeiro_id = ?'
                );
                if ($stmtUpd) {
                    $stmtUpd->bind_param('sii', $statusDb, $agendamentoId, $barbeiroId);
                    $stmtUpd->execute();
                    $stmtUpd->close();
                }
            }
        }
    }

    header('Location: /barber/barbeiro.php');
    exit;
}

// --- CONSULTA AGENDA DO BARBEIRO (a partir de hoje) ---
$hoje = (new DateTime('today'))->format('Y-m-d');

$stmt = $con->prepare(
    'SELECT a.id,
            a.cliente_id,
            a.barbeiro_nome,
            a.data_hora,
            a.servico,
            a.status,
            u.nome AS cliente_nome
     FROM agendamentos a
     LEFT JOIN usuarios u ON u.id = a.cliente_id
     WHERE a.barbeiro_id = ?
       AND DATE(a.data_hora) >= ?
     ORDER BY a.data_hora ASC
     LIMIT 50'
);
if (!$stmt) {
    die('Erro ao preparar consulta: ' . $con->error);
}
$stmt->bind_param('is', $barbeiroId, $hoje);
$stmt->execute();
$res         = $stmt->get_result();
$agendamentos = $res->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Placeholder de comissões (vamos calcular de verdade no loop)
$comissaoDia    = 0.0;
$comissaoSemana = 0.0;

// calcula intervalo da semana (segunda até domingo da semana atual)
$hojeDt      = new DateTime('today');
$inicioSemana = (clone $hojeDt)->modify('monday this week')->setTime(0, 0, 0);
$fimSemana    = (clone $inicioSemana)->modify('sunday this week')->setTime(23, 59, 59);
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <title>Painel do Barbeiro - Barbearia Imperium</title>
    <link rel="stylesheet" href="/barber/sim/css/index.css">
    <link rel="stylesheet" href="/barber/sim/css/header.css">
    <style>
        body {
            background: #0f0f10;
        }

        .barbeiro-page {
            padding: 40px 0 60px;
        }

        .barbeiro-header h1 {
            color: #fff;
            margin-bottom: 4px;
        }

        .barbeiro-header p {
            color: #aaa;
        }

        .barbeiro-grid {
            margin-top: 24px;
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 18px;
        }

        @media (max-width: 900px) {
            .barbeiro-grid {
                grid-template-columns: 1fr;
            }
        }

        .card {
            background: #18181c;
            border-radius: 12px;
            padding: 16px 18px;
            border: 1px solid rgba(255, 255, 255, 0.06);
        }

        .card h2 {
            font-size: 1rem;
            margin-bottom: 8px;
        }

        .agenda-list {
            display: flex;
            flex-direction: column;
            gap: 10px;
            margin-top: 8px;
        }

        .agenda-item {
            padding: 10px 12px;
            border-radius: 10px;
            background: #111116;
            border: 1px solid rgba(255, 255, 255, 0.05);
            font-size: 0.9rem;
        }

        .agenda-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 4px;
        }

        .agenda-servico {
            font-weight: 600;
            color: #fff;
        }

        .agenda-hora {
            color: #ccc;
        }

        .badge-status {
            font-size: 0.75rem;
            padding: 2px 8px;
            border-radius: 999px;
            text-transform: uppercase;
        }

        .badge-confirmado {
            background: rgba(59, 130, 246, 0.15);
            color: #93c5fd;
        }

        .badge-aguardando {
            background: rgba(234, 179, 8, 0.15);
            color: #facc15;
        }

        .badge-chegou {
            background: rgba(34, 197, 94, 0.15);
            color: #bbf7d0;
        }

        .badge-em_atendimento {
            background: rgba(251, 191, 36, 0.15);
            color: #fbbf24;
        }

        .badge-concluido {
            background: rgba(22, 163, 74, 0.15);
            color: #bbf7d0;
        }

        /* Botões de gerenciamento de status */
        .agenda-actions {
            margin-top: 8px;
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
        }

        .agenda-actions form {
            margin: 0;
        }

        .btn-status {
            font-size: 0.75rem;
            padding: 4px 10px;
            border-radius: 999px;
            border: 1px solid rgba(255, 255, 255, 0.16);
            background: transparent;
            color: #f5f5f5;
            cursor: pointer;
        }

        .btn-status:hover {
            background: rgba(255, 255, 255, 0.06);
        }

        .btn-status-chegou {
            border-color: rgba(34, 197, 94, 0.5);
            color: #bbf7d0;
        }

        .btn-status-iniciar {
            border-color: rgba(59, 130, 246, 0.5);
            color: #93c5fd;
        }

        .btn-status-finalizar {
            border-color: rgba(234, 179, 8, 0.5);
            color: #fde68a;
        }

        .card p {
            color: #ccc;
            font-size: 0.9rem;
        }

        .kpi-number {
            font-size: 1.4rem;
            color: #f4c76a;
            font-weight: 600;
        }

        .comissao-modelo {
            margin-top: 10px;
            padding-top: 10px;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
            font-size: 0.88rem;
            color: #dddddd;
        }

        .comissao-modelo strong {
            color: #f4c76a;
        }

        .comissao-modelo ul {
            margin: 6px 0 0;
            padding-left: 18px;
            list-style: disc;
            color: #bbbbbb;
            font-size: 0.85rem;
        }
    </style>
</head>

<body>
    <?php include __DIR__ . '/sim/html/include/header.php'; ?>

    <main class="section barbeiro-page">
        <div class="container">
            <header class="barbeiro-header">
                <h1>Painel do Barbeiro</h1>
                <p>Olá, <?php echo htmlspecialchars($usuarioLogado['nome'], ENT_QUOTES, 'UTF-8'); ?>. Aqui está sua agenda.</p>
            </header>

            <div class="barbeiro-grid">
                <section class="card">
                    <h2>Próximos atendimentos</h2>
                    <?php if (empty($agendamentos)): ?>
                        <p>Você não possui agendamentos a partir de hoje.</p>
                    <?php else: ?>
                        <div class="agenda-list">
                            <?php foreach ($agendamentos as $a): ?>
                                <?php
                                $dataHora   = new DateTime($a['data_hora']);
                                $status     = strtolower($a['status']);
                                $badgeClass = 'badge-confirmado';
                                if ($status === 'aguardando')        $badgeClass = 'badge-aguardando';
                                elseif ($status === 'chegou')        $badgeClass = 'badge-chegou';
                                elseif ($status === 'em_atendimento') $badgeClass = 'badge-em_atendimento';
                                elseif ($status === 'concluido')     $badgeClass = 'badge-concluido';

                                // Nome do cliente
                                $clienteNome = $a['cliente_nome'] ?? null;
                                $clienteNomeEsc = htmlspecialchars(
                                    $clienteNome !== null && $clienteNome !== ''
                                        ? $clienteNome
                                        : 'Cliente #' . (int)$a['cliente_id'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                );

                                // Tipo de corte e preço a partir do nome do serviço
                                $servNome = $a['servico'];
                                $servInfo = $servicesMap[$servNome] ?? ['price' => 0.0, 'type' => null];
                                $servPrice = $servInfo['price'];
                                $servType  = $servInfo['type'];

                                $servNomeEsc = htmlspecialchars($servNome, ENT_QUOTES, 'UTF-8');
                                $servTypeEsc = $servType ? htmlspecialchars($servType, ENT_QUOTES, 'UTF-8') : null;

                                // Comissão: 40% para o barbeiro, 60% barbearia
                                // Se status concluido, soma na comissão do dia/semana
                                if ($status === 'concluido' && $servPrice > 0) {
                                    $valorComissaoBarbeiro = $servPrice * 0.40; // 40%

                                    // dia (todos os concluidos listados já são "a partir de hoje")
                                    $comissaoDia += $valorComissaoBarbeiro;

                                    // semana (se cair dentro do intervalo)
                                    if ($dataHora >= $inicioSemana && $dataHora <= $fimSemana) {
                                        $comissaoSemana += $valorComissaoBarbeiro;
                                    }
                                }

                                $agendamentoConcluido = ($status === 'concluido');
                                ?>
                                <article class="agenda-item">
                                    <div class="agenda-top">
                                        <span class="agenda-servico">
                                            <?php echo $servNomeEsc; ?>
                                            <?php if ($servTypeEsc): ?>
                                                <small style="display:block;color:#9ca3af;font-size:0.8rem;">
                                                    Tipo: <?php echo $servTypeEsc; ?>
                                                </small>
                                            <?php endif; ?>
                                        </span>
                                        <span class="agenda-hora">
                                            <?php echo $dataHora->format('d/m H:i'); ?>
                                        </span>
                                    </div>
                                    <div>
                                        Cliente: <?php echo $clienteNomeEsc; ?>
                                        (ID: #<?php echo (int)$a['cliente_id']; ?>)
                                    </div>
                                    <span class="badge-status <?php echo $badgeClass; ?>">
                                        <?php echo htmlspecialchars($a['status'], ENT_QUOTES, 'UTF-8'); ?>
                                    </span>

                                    <div class="agenda-actions">
                                        <?php if (!$agendamentoConcluido): ?>
                                            <!-- Atualiza para 'chegou' -->
                                            <form method="post" action="/barber/barbeiro.php">
                                                <input type="hidden" name="action" value="atualizar_status">
                                                <input type="hidden" name="agendamento_id" value="<?php echo (int)$a['id']; ?>">
                                                <input type="hidden" name="novo_status" value="chegou">
                                                <button
                                                    class="btn-status btn-status-chegou"
                                                    type="submit"
                                                    onclick="return confirm('Confirmar que o cliente chegou para este atendimento?');">
                                                    Cliente chegou
                                                </button>
                                            </form>

                                            <!-- Atualiza para 'em_atendimento' -->
                                            <form method="post" action="/barber/barbeiro.php">
                                                <input type="hidden" name="action" value="atualizar_status">
                                                <input type="hidden" name="agendamento_id" value="<?php echo (int)$a['id']; ?>">
                                                <input type="hidden" name="novo_status" value="em_atendimento">
                                                <button
                                                    class="btn-status btn-status-iniciar"
                                                    type="submit"
                                                    onclick="return confirm('Iniciar atendimento agora para este cliente?');">
                                                    Iniciar atendimento
                                                </button>
                                            </form>

                                            <!-- Atualiza para 'concluido' -->
                                            <form method="post" action="/barber/barbeiro.php">
                                                <input type="hidden" name="action" value="atualizar_status">
                                                <input type="hidden" name="agendamento_id" value="<?php echo (int)$a['id']; ?>">
                                                <input type="hidden" name="novo_status" value="concluido">
                                                <button
                                                    class="btn-status btn-status-finalizar"
                                                    type="submit"
                                                    onclick="return confirm('Tem certeza que deseja encerrar este atendimento como CONCLUÍDO? Depois não será possível voltar.');">
                                                    Finalizar atendimento
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <small style="font-size:0.8rem;color:#9ca3af;">
                                                Atendimento concluído. Status não pode mais ser alterado.
                                            </small>
                                        <?php endif; ?>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </section>

                <aside class="card">
                    <h2>Minhas comissões</h2>
                    <p>Comissão de hoje:</p>
                    <p class="kpi-number">
                        R$ <?php echo number_format($comissaoDia, 2, ',', '.'); ?>
                    </p>
                    <p>Comissão da semana:</p>
                    <p class="kpi-number">
                        R$ <?php echo number_format($comissaoSemana, 2, ',', '.'); ?>
                    </p>

                    <div class="comissao-modelo">
                        <p><strong>Modelo de comissão</strong></p>
                        <ul>
                            <li>40% comissão para o barbeiro</li>
                            <li>60% para a barbearia</li>
                            <li>Bônus de +5% em metas (a combinar)</li>
                            <li>Sem aluguel de cadeira</li>
                        </ul>
                    </div>
                </aside>
            </div>
        </div>
    </main>

    <?php include __DIR__ . '/sim/html/include/footer.php'; ?>
</body>

</html>