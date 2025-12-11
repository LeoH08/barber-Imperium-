<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/include/db.php';

// Garante que o usuário esteja logado
require_auth('/barber/sim/html/login.php');

// Checagem extra de permissão de admin (mantendo sua regra original)
if (($_SESSION['usuario']['tipo'] ?? '') !== 'admin') {
    header('Location: /barber/sim/html/login.php');
    exit;
}

$usuarioLogado = $_SESSION['usuario'];

// ====== DADOS BÁSICOS PARA DASHBOARD ======

// Datas base
$hoje       = (new DateTime('today'))->format('Y-m-d');
$inicioMes  = (new DateTime('first day of this month'))->format('Y-m-d');
$fimMes     = (new DateTime('last day of this month'))->format('Y-m-d');

// 1) Agendamentos do dia por status
$agendamentosHoje = [
    'total'     => 0,
    'marcado'   => 0,
    'concluido' => 0,
    'cancelado' => 0,
    'atrasado'  => 0,
];

$stmt = $con->prepare("
    SELECT status, COUNT(*) AS qtd
    FROM agendamentos
    WHERE DATE(data_hora) = ?
    GROUP BY status
");
if ($stmt) {
    $stmt->bind_param('s', $hoje);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $status = strtolower($row['status']);
        $qtd    = (int)$row['qtd'];
        $agendamentosHoje['total'] += $qtd;
        if ($status === 'marcado')   $agendamentosHoje['marcado']   = $qtd;
        if ($status === 'concluido' || $status === 'concluído') $agendamentosHoje['concluido'] = $qtd;
        if ($status === 'cancelado') $agendamentosHoje['cancelado'] = $qtd;
        if ($status === 'atrasado' || $status === 'não compareceu') $agendamentosHoje['atrasado'] += $qtd;
    }
    $stmt->close();
}

// 1.1) Profissionais disponíveis x ocupados (no dia de hoje)
// Aqui consideramos "ocupado" se tiver ao menos 1 agendamento hoje.
$profissionaisHoje = [
    'total'      => 0,
    'ocupados'   => 0,
    'livres'     => 0,
];

$stmt = $con->prepare("
    SELECT COUNT(DISTINCT barbeiro_id) AS total
    FROM agendamentos
");
if ($stmt) {
    $stmt->execute();
    $stmt->bind_result($totalBarbeiros);
    if ($stmt->fetch()) {
        $profissionaisHoje['total'] = (int)$totalBarbeiros;
    }
    $stmt->close();
}

$stmt = $con->prepare("
    SELECT COUNT(DISTINCT barbeiro_id) AS ocupados
    FROM agendamentos
    WHERE DATE(data_hora) = ?
");
if ($stmt) {
    $stmt->bind_param('s', $hoje);
    $stmt->execute();
    $stmt->bind_result($ocupados);
    if ($stmt->fetch()) {
        $profissionaisHoje['ocupados'] = (int)$ocupados;
    }
    $stmt->close();
}
$profissionaisHoje['livres'] = max(0, $profissionaisHoje['total'] - $profissionaisHoje['ocupados']);

// 2) Serviços mais vendidos no mês (simples contagem por nome)
$servicosMaisVendidos = [];
$stmt = $con->prepare("
    SELECT servico, COUNT(*) AS qtd
    FROM agendamentos
    WHERE DATE(data_hora) BETWEEN ? AND ?
      AND status IN ('marcado','concluido','concluído')
    GROUP BY servico
    ORDER BY qtd DESC
    LIMIT 5
");
if ($stmt) {
    $stmt->bind_param('ss', $inicioMes, $fimMes);
    $stmt->execute();
    $res = $stmt->get_result();
    $servicosMaisVendidos = $res->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

// 3) Receita diária / semanal / mensal (placeholder – precisa de coluna `valor` em agendamentos)
$receitaDiaria  = 0.0;
$receitaSemanal = 0.0;
$receitaMensal  = 0.0;
// Quando adicionar a coluna `valor` em `agendamentos`, adapte as queries:
// - diária: WHERE DATE(data_hora) = ? AND status IN ('concluido','concluído')
// - semanal: BETWEEN inícioSemana e fimSemana
// - mensal: BETWEEN $inicioMes e $fimMes

// 4) Horários com maior demanda (top horários do mês)
$horariosMaisDemandados = [];
$stmt = $con->prepare("
    SELECT DATE_FORMAT(data_hora, '%H:00') AS hora, COUNT(*) AS qtd
    FROM agendamentos
    WHERE DATE(data_hora) BETWEEN ? AND ?
      AND status IN ('marcado','concluido','concluído')
    GROUP BY hora
    ORDER BY qtd DESC
    LIMIT 5
");
if ($stmt) {
    $stmt->bind_param('ss', $inicioMes, $fimMes);
    $stmt->execute();
    $res = $stmt->get_result();
    $horariosMaisDemandados = $res->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

// 5) Avisos importantes simples (clientes que não compareceram hoje)
$avisosImportantes = [];
$stmt = $con->prepare("
    SELECT a.id, a.cliente_id, a.servico, a.data_hora, u.nome AS cliente_nome
    FROM agendamentos a
    LEFT JOIN usuarios u ON u.id = a.cliente_id
    WHERE DATE(a.data_hora) = ?
      AND LOWER(a.status) IN ('atrasado','não compareceu','nao compareceu')
    ORDER BY a.data_hora DESC
    LIMIT 5
");
if ($stmt) {
    $stmt->bind_param('s', $hoje);
    $stmt->execute();
    $res = $stmt->get_result();
    $avisosImportantes = $res->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <title>Painel Admin - Barbearia Imperium</title>
    <link rel="stylesheet" href="/barber/sim/css/index.css">
    <link rel="stylesheet" href="/barber/sim/css/header.css">
    <style>
        body {
            background: #0f0f10;
        }

        .admin-page {
            padding: 40px 0 60px;
        }

        .admin-header h1 {
            color: #fff;
            margin-bottom: 4px;
        }

        .admin-header p {
            color: #aaa;
        }

        .admin-grid {
            margin-top: 24px;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 18px;
        }

        .admin-card {
            background: #18181c;
            border-radius: 12px;
            padding: 16px 18px;
            border: 1px solid rgba(255, 255, 255, 0.06);
        }

        .admin-card h2 {
            font-size: 1rem;
            margin-bottom: 8px;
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

        .admin-list {
            list-style: none;
            padding: 0;
            margin: 8px 0 0;
            font-size: 0.9rem;
            color: #ddd;
        }

        .admin-list li {
            margin-bottom: 4px;
        }

        /* Módulos do sistema */
        .modules-grid {
            margin-top: 32px;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 16px;
        }

        .module-card {
            background: #14141a;
            border-radius: 10px;
            padding: 14px 16px;
            border: 1px solid rgba(255, 255, 255, 0.06);
        }

        .module-card h3 {
            font-size: 0.98rem;
            margin-bottom: 4px;
            color: #f4c76a;
        }

        .module-card p {
            font-size: 0.86rem;
            color: #c5c5c5;
            margin-bottom: 8px;
        }

        .module-card a {
            font-size: 0.82rem;
            color: #f4c76a;
            text-decoration: none;
        }

        .module-card a:hover {
            text-decoration: underline;
        }
    </style>
</head>

<body>
    <?php include __DIR__ . '/sim/html/include/header.php'; ?>

    <main class="section admin-page">
        <div class="container">
            <header class="admin-header">
                <h1>Painel do Administrador</h1>
                <p>Bem-vindo, <?php echo esc($usuarioLogado['nome'] ?? ''); ?>.</p>
            </header>

            <!-- DASHBOARD CRÍTICA -->
            <section class="admin-grid" aria-label="Resumo crítico do dia e do mês">
                <!-- Agendamentos do dia -->
                <article class="admin-card">
                    <h2>Agendamentos de Hoje (<?php echo esc($hoje); ?>)</h2>
                    <p class="kpi-number"><?php echo (int)$agendamentosHoje['total']; ?></p>
                    <p class="kpi-label">
                        Marcados: <?php echo (int)$agendamentosHoje['marcado']; ?> ·
                        Concluídos: <?php echo (int)$agendamentosHoje['concluido']; ?> ·
                        Cancelados: <?php echo (int)$agendamentosHoje['cancelado']; ?> ·
                        Atrasados / não compareceram: <?php echo (int)$agendamentosHoje['atrasado']; ?>
                    </p>
                </article>

                <!-- Profissionais disponíveis x ocupados -->
                <article class="admin-card">
                    <h2>Profissionais hoje</h2>
                    <p class="kpi-number"><?php echo (int)$profissionaisHoje['total']; ?></p>
                    <p class="kpi-label">
                        Ocupados: <?php echo (int)$profissionaisHoje['ocupados']; ?> ·
                        Livres: <?php echo (int)$profissionaisHoje['livres']; ?>
                    </p>
                </article>

                <!-- Serviços mais vendidos -->
                <article class="admin-card">
                    <h2>Serviços mais vendidos (mês)</h2>
                    <?php if (empty($servicosMaisVendidos)): ?>
                        <p class="kpi-label">Sem dados no período.</p>
                    <?php else: ?>
                        <ul class="admin-list">
                            <?php foreach ($servicosMaisVendidos as $s): ?>
                                <li>
                                    <?php echo esc($s['servico']); ?>
                                    — <?php echo (int)$s['qtd']; ?> agendamentos
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </article>

                <!-- Receita (placeholder) -->
                <article class="admin-card">
                    <h2>Receita (placeholder)</h2>
                    <p class="kpi-label">Adicione a coluna <code>valor</code> em <code>agendamentos</code> para ativar.</p>
                    <p class="kpi-label">
                        Diária: R$ <?php echo number_format($receitaDiaria, 2, ',', '.'); ?><br>
                        Semanal: R$ <?php echo number_format($receitaSemanal, 2, ',', '.'); ?><br>
                        Mensal: R$ <?php echo number_format($receitaMensal, 2, ',', '.'); ?>
                    </p>
                </article>

                <!-- Horários de maior demanda -->
                <article class="admin-card">
                    <h2>Horários com maior demanda (mês)</h2>
                    <?php if (empty($horariosMaisDemandados)): ?>
                        <p class="kpi-label">Sem dados no período.</p>
                    <?php else: ?>
                        <ul class="admin-list">
                            <?php foreach ($horariosMaisDemandados as $h): ?>
                                <li>
                                    <?php echo esc($h['hora']); ?>
                                    — <?php echo (int)$h['qtd']; ?> agendamentos
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </article>

                <!-- Avisos importantes -->
                <article class="admin-card">
                    <h2>Avisos importantes (hoje)</h2>
                    <?php if (empty($avisosImportantes)): ?>
                        <p class="kpi-label">Nenhum cliente marcado como atrasado/não compareceu hoje.</p>
                    <?php else: ?>
                        <ul class="admin-list">
                            <?php foreach ($avisosImportantes as $a): ?>
                                <li>
                                    <?php
                                    $nomeCliente = $a['cliente_nome'] ?? ('Cliente #' . (int)$a['cliente_id']);
                                    echo esc($nomeCliente);
                                    ?>
                                    — <?php echo esc($a['servico']); ?>
                                    (<?php echo esc($a['data_hora']); ?>)
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </article>
            </section>

            <!-- MÓDULOS DO SISTEMA (links para o que você descreveu) -->
            <section class="modules-grid" aria-label="Módulos de gestão">
                <article class="module-card">
                    <h3>Gestão de Agendamentos</h3>
                    <p>Criar, editar, cancelar e reagendar horários. Filtro por profissional, serviço e status.</p>
                    <a href="/barber/admin_agendamentos.php">Abrir módulo de agendamentos</a>
                </article>

                <article class="module-card">
                    <h3>Clientes</h3>
                    <p>Cadastro completo, histórico de visitas, preferências e notas internas.</p>
                    <a href="/barber/admin_clientes.php">Gerenciar clientes</a>
                </article>

                <article class="module-card">
                    <h3>Profissionais</h3>
                    <p>Cadastro de barbeiros, fotos, especialidades, agenda e desempenho.</p>
                    <a href="/barber/admin_profissionais.php">Gerenciar profissionais</a>
                </article>

                <article class="module-card">
                    <h3>Serviços</h3>
                    <p>Lista de serviços, preços, duração, descrição e quais barbeiros atendem cada um.</p>
                    <a href="/barber/admin_servicos.php">Gerenciar serviços</a>
                </article>

                <article class="module-card">
                    <h3>Financeiro</h3>
                    <p>Caixa diário, formas de pagamento, relatórios e comissões automáticas dos barbeiros.</p>
                    <a href="/barber/admin_financeiro.php">Abrir financeiro</a>
                </article>

                <article class="module-card">
                    <h3>Configurações Gerais</h3>
                    <p>Horário de funcionamento, limites de agenda, políticas de cancelamento e notificações.</p>
                    <a href="/barber/admin_configuracoes.php">Abrir configurações</a>
                </article>

                <article class="module-card">
                    <h3>Logs e Auditoria</h3>
                    <p>Registro de quem apagou agendamento, alterou preços, adicionou clientes e fechou o caixa.</p>
                    <a href="/barber/admin_logs.php">Ver logs</a>
                </article>

                <article class="module-card">
                    <h3>Ranking</h3>
                    <p>Ranking dos profissionais atuais.</p>
                    <a href="/barber/sim/html/ranking.php">Ver logs</a>
                </article>

            </section>
        </div>
    </main>

    <?php include __DIR__ . '/sim/html/include/footer.php'; ?>
</body>

</html>