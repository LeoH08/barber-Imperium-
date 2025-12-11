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
// para pegar preço dos serviços
require_once __DIR__ . '/sim/php/controller/connexion.php'; // ajuste se o caminho do connexion.php for diferente

$usuarioLogado = $_SESSION['usuario'];

// -------- filtros de período --------
$hoje = new DateTime('today');
$defaultDe  = (clone $hoje)->modify('-7 days')->format('Y-m-d');
$defaultAte = $hoje->format('Y-m-d');

$filtroDe  = trim($_GET['de'] ?? $defaultDe);
$filtroAte = trim($_GET['ate'] ?? $defaultAte);

// -------- carrega preços dos serviços --------
$servicesMap = []; // [servico_nome => price]
try {
    $stmtSrv = $pdo->query("SELECT name, price FROM services");
    if ($stmtSrv) {
        $allSrv  = $stmtSrv->fetchAll(PDO::FETCH_ASSOC);
        foreach ($allSrv as $s) {
            // evita índices nulos
            if (!isset($s['name'])) {
                continue;
            }
            $servicesMap[$s['name']] = isset($s['price']) ? (float)$s['price'] : 0.0;
        }
    }
} catch (Throwable $e) {
    // em desenvolvimento você pode descomentar pra ver o erro:
    // error_log('Erro ao carregar services no financeiro: ' . $e->getMessage());
    $servicesMap = [];
}

// -------- busca agendamentos no período --------
$sql = "
    SELECT a.id,
           a.cliente_id,
           a.barbeiro_id,
           a.barbeiro_nome,
           a.data_hora,
           a.servico,
           a.status
    FROM agendamentos a
    WHERE DATE(a.data_hora) BETWEEN ? AND ?
    ORDER BY a.data_hora DESC
";
$stmt = $con->prepare($sql);
if (!$stmt) {
    die('Erro ao preparar consulta financeira: ' . $con->error);
}
$stmt->bind_param('ss', $filtroDe, $filtroAte);
$stmt->execute();
$res       = $stmt->get_result();
$agends    = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
$stmt->close();

// -------- calcula métricas financeiras --------
$totalAgendamentos       = count($agends);
$totalConcluidos         = 0;
$totalCancelados         = 0;
$totalOutros             = 0;

$receitaBruta            = 0.0; // soma de todos serviços concluídos
$comissaoTotalBarbeiros  = 0.0; // 40% da receita concluída
$receitaBarbearia        = 0.0; // 60% da receita concluída

foreach ($agends as $a) {
    $status = strtolower($a['status'] ?? '');
    $servicoNome = $a['servico'] ?? '';
    $preco  = $servicesMap[$servicoNome] ?? 0.0;

    if ($status === 'concluido' || $status === 'concluído') {
        $totalConcluidos++;
        if ($preco > 0) {
            $receitaBruta           += $preco;
            $comissaoTotalBarbeiros += $preco * 0.40; // 40% barbeiro
        }
    } elseif ($status === 'cancelado') {
        $totalCancelados++;
    } else {
        $totalOutros++;
    }
}

// 60% fica com a barbearia
$receitaBarbearia = $receitaBruta - $comissaoTotalBarbeiros;
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <title>Financeiro - Barbearia Imperium</title>
    <link rel="stylesheet" href="/barber/sim/css/index.css">
    <link rel="stylesheet" href="/barber/sim/css/header.css">
    <style>
        body {
            background: #0f0f10;
        }

        .fin-page {
            padding: 40px 0 60px;
        }

        .fin-header h1 {
            color: #fff;
            margin-bottom: 4px;
        }

        .fin-header p {
            color: #aaa;
        }

        .fin-filter {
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

        .fin-group {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .fin-group label {
            font-size: 0.8rem;
            color: #ccc;
        }

        .fin-group input[type="date"] {
            padding: 6px 8px;
            border-radius: 6px;
            border: 1px solid #33343a;
            background: #111115;
            color: #f5f5f5;
            font-size: 0.9rem;
        }

        .fin-filter-actions {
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

        .fin-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 18px;
            margin-top: 10px;
        }

        .fin-card {
            background: #18181c;
            border-radius: 12px;
            padding: 16px 18px;
            border: 1px solid rgba(255, 255, 255, 0.06);
        }

        .fin-card h2 {
            font-size: 1rem;
            margin-bottom: 8px;
            color: #fff;
        }

        .kpi-number {
            font-size: 1.6rem;
            font-weight: 700;
            color: #f4c76a;
        }

        .kpi-label {
            font-size: 0.9rem;
            color: #aaaaaa;
        }

        .fin-table-wrap {
            margin-top: 24px;
        }

        table.fin-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.86rem;
        }

        table.fin-table th,
        table.fin-table td {
            padding: 8px 6px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.06);
        }

        table.fin-table th {
            text-align: left;
            color: #e5e5e5;
            font-weight: 500;
        }

        table.fin-table tr:nth-child(even) {
            background: rgba(255, 255, 255, 0.02);
        }
    </style>
</head>

<body>
    <?php include __DIR__ . '/sim/html/include/header.php'; ?>

    <main class="section fin-page">
        <div class="container">
            <header class="fin-header">
                <h1>Financeiro</h1>
                <p>Resumo financeiro baseado nos agendamentos concluídos.</p>
            </header>

            <p>
                <a href="/barber/admin.php" class="btn-small" style="text-decoration:none;display:inline-block;margin-bottom:8px;">
                    ← Voltar ao painel do admin
                </a>
            </p>

            <form method="get" class="fin-filter">
                <div class="fin-group">
                    <label for="fin-de">De (data)</label>
                    <input type="date" id="fin-de" name="de"
                        value="<?php echo htmlspecialchars($filtroDe, ENT_QUOTES, 'UTF-8'); ?>">
                </div>
                <div class="fin-group">
                    <label for="fin-ate">Até (data)</label>
                    <input type="date" id="fin-ate" name="ate"
                        value="<?php echo htmlspecialchars($filtroAte, ENT_QUOTES, 'UTF-8'); ?>">
                </div>
                <div class="fin-filter-actions">
                    <button type="submit" class="btn-small">Aplicar</button>
                    <a href="/barber/admin_financeiro.php" class="btn-small">Hoje -7 dias</a>
                </div>
            </form>

            <section class="fin-grid" aria-label="Resumo financeiro">
                <article class="fin-card">
                    <h2>Agendamentos no período</h2>
                    <p class="kpi-number"><?php echo (int)$totalAgendamentos; ?></p>
                    <p class="kpi-label">
                        Concluídos: <?php echo (int)$totalConcluidos; ?> ·
                        Cancelados: <?php echo (int)$totalCancelados; ?> ·
                        Outros: <?php echo (int)$totalOutros; ?>
                    </p>
                </article>

                <article class="fin-card">
                    <h2>Receita estimada (bruta)</h2>
                    <p class="kpi-number">
                        R$ <?php echo number_format($receitaBruta, 2, ',', '.'); ?>
                    </p>
                    <p class="kpi-label">
                        Baseada nos serviços concluídos e valores em <code>services</code>.
                    </p>
                </article>

                <article class="fin-card">
                    <h2>Comissões dos barbeiros (40%)</h2>
                    <p class="kpi-number">
                        R$ <?php echo number_format($comissaoTotalBarbeiros, 2, ',', '.'); ?>
                    </p>
                    <p class="kpi-label">
                        Modelo: 40% barbeiro, 60% barbearia, sem considerar bônus de metas.
                    </p>
                </article>

                <article class="fin-card">
                    <h2>Receita da barbearia (60%)</h2>
                    <p class="kpi-number">
                        R$ <?php echo number_format($receitaBarbearia, 2, ',', '.'); ?>
                    </p>
                    <p class="kpi-label">
                        Estimativa de entrada líquida antes de despesas fixas.
                    </p>
                </article>
            </section>

            <section class="fin-table-wrap" aria-label="Detalhamento de agendamentos">
                <?php if (empty($agends)): ?>
                    <p style="margin-top:16px;color:#ccc;">
                        Nenhum agendamento encontrado para o período selecionado.
                    </p>
                <?php else: ?>
                    <table class="fin-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Data/Hora</th>
                                <th>Cliente</th>
                                <th>Barbeiro</th>
                                <th>Serviço</th>
                                <th>Status</th>
                                <th>Valor (estimado)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($agends as $a): ?>
                                <?php
                                $preco = $servicesMap[$a['servico']] ?? 0.0;
                                ?>
                                <tr>
                                    <td>#<?php echo (int)$a['id']; ?></td>
                                    <td><?php echo htmlspecialchars($a['data_hora'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo 'Cliente #' . (int)$a['cliente_id']; ?></td>
                                    <td><?php echo htmlspecialchars($a['barbeiro_nome'] ?? ('Barbeiro #' . (int)$a['barbeiro_id']), ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($a['servico'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($a['status'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td>
                                        R$ <?php echo number_format($preco, 2, ',', '.'); ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </section>
        </div>
    </main>

    <?php include __DIR__ . '/sim/html/include/footer.php'; ?>
</body>

</html>