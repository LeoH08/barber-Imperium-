<?php
require_once __DIR__ . '../../../config.php';
?>

<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../include/db.php';
require_once __DIR__ . '/../php/controller/connexion.php'; // PDO $pdo

// Datas base (mês atual)
$inicioMes = (new DateTime('first day of this month'))->format('Y-m-d');
$fimMes    = (new DateTime('last day of this month'))->format('Y-m-d');

// 1) Mapa de preços por serviço
$precosServicos = []; // [nome_servico => price]
try {
    $stmt = $pdo->query("SELECT name, price FROM services");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $row) {
        if (!isset($row['name'])) continue;
        $precosServicos[$row['name']] = isset($row['price']) ? (float)$row['price'] : 0.0;
    }
} catch (Throwable $e) {
    $precosServicos = [];
}

// 2) Coleta atendimentos concluídos por barbeiro
$ranking = []; // [barbeiro_id => ['nome','atendimentos','receita','servicos'=>[nome=>qtd]]]

$stmt = $con->prepare("
    SELECT a.barbeiro_id,
           a.barbeiro_nome,
           a.servico
      FROM agendamentos a
     WHERE DATE(a.data_hora) BETWEEN ? AND ?
       AND LOWER(a.status) IN ('concluido','concluído')
       AND a.barbeiro_id IS NOT NULL
");
if ($stmt) {
    $stmt->bind_param('ss', $inicioMes, $fimMes);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $bid   = (int)$row['barbeiro_id'];
        $bNome = $row['barbeiro_nome'] ?: ('Barbeiro #' . $bid);
        $serv  = $row['servico'] ?? '';

        if (!isset($ranking[$bid])) {
            $ranking[$bid] = [
                'nome'        => $bNome,
                'atendimentos' => 0,
                'receita'     => 0.0,
                'servicos'    => [],
            ];
        }

        $ranking[$bid]['atendimentos']++;

        $price = $precosServicos[$serv] ?? 0.0;
        $ranking[$bid]['receita'] += $price;

        if ($serv !== '') {
            if (!isset($ranking[$bid]['servicos'][$serv])) {
                $ranking[$bid]['servicos'][$serv] = 0;
            }
            $ranking[$bid]['servicos'][$serv]++;
        }
    }
    $stmt->close();
}

// Helpers
$topPorAtendimentos = null;
$topPorReceita      = null;
$listaOrdenada      = [];

if (!empty($ranking)) {
    // copia e ordena por atendimentos
    $byAtend = array_values($ranking);
    usort($byAtend, function ($a, $b) {
        return $b['atendimentos'] <=> $a['atendimentos'];
    });
    $topPorAtendimentos = $byAtend[0];
    $listaOrdenada      = $byAtend; // usaremos esta para a tabela

    // top por receita
    $byRec = array_values($ranking);
    usort($byRec, function ($a, $b) {
        return $b['receita'] <=> $a['receita'];
    });
    $topPorReceita = $byRec[0];
}

function top_servicos_barb_public(array $dadosBarbeiro, int $limit = 3): array
{
    if (empty($dadosBarbeiro['servicos']) || !is_array($dadosBarbeiro['servicos'])) {
        return [];
    }
    $s = $dadosBarbeiro['servicos'];
    arsort($s);
    return array_slice($s, 0, $limit, true);
}
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <title>Ranking de Profissionais - Barbearia Imperium</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="/barber/sim/css/index.css">
    <link rel="stylesheet" href="/barber/sim/css/header.css">
    <style>
        body {
            background: #0f0f10;
        }

        .ranking-page {
            padding: 40px 0 60px;
        }

        .ranking-header h1 {
            color: #fff;
            margin-bottom: 4px;
        }

        .ranking-header p {
            color: #aaa;
        }

        .ranking-grid {
            margin-top: 24px;
            display: grid;
            grid-template-columns: minmax(0, 1.1fr) minmax(0, 1fr);
            gap: 18px;
        }

        @media (max-width:900px) {
            .ranking-grid {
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
            color: #fff;
        }

        .kpi-number {
            font-size: 1.4rem;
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

        table.rank-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.86rem;
            margin-top: 10px;
        }

        table.rank-table th,
        table.rank-table td {
            padding: 8px 6px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.06);
        }

        table.rank-table th {
            text-align: left;
            color: #e5e5e5;
            font-weight: 500;
        }

        table.rank-table tr:nth-child(even) {
            background: rgba(255, 255, 255, 0.02);
        }

        .badge-pos {
            font-size: 0.78rem;
            padding: 2px 8px;
            border-radius: 999px;
            background: rgba(244, 199, 106, 0.15);
            color: #f4c76a;
        }

        .btn-back-home {
            display: inline-block;
            margin-top: 10px;
            font-size: 0.85rem;
            color: #f4c76a;
            text-decoration: none;
        }

        .btn-back-home:hover {
            text-decoration: underline;
        }
    </style>
</head>

<body>
    <?php include 'include/header.php'; ?>

    <main class="section ranking-page">
        <div class="container">
            <header class="ranking-header">
                <h1>Ranking de Profissionais</h1>
                <p>Desempenho dos barbeiros no mês atual (atendimentos concluídos e receita estimada).</p>
                <a href="/barber/sim/html/index.php#profissionais" class="btn-back-home">← Voltar para a página inicial</a>
            </header>

            <?php if (empty($ranking)): ?>
                <p style="margin-top:20px;color:#ccc;">
                    Ainda não há atendimentos concluídos neste mês para gerar o ranking.
                </p>
            <?php else: ?>
                <section class="ranking-grid">
                    <article class="card">
                        <h2>Destaques do mês</h2>
                        <?php if ($topPorAtendimentos): ?>
                            <p class="kpi-label">
                                <strong>Top por atendimentos:</strong><br>
                                <span class="kpi-number">
                                    <?php echo htmlspecialchars($topPorAtendimentos['nome'], ENT_QUOTES, 'UTF-8'); ?>
                                </span><br>
                                <?php echo (int)$topPorAtendimentos['atendimentos']; ?> atendimentos concluídos.
                            </p>
                        <?php endif; ?>

                        <?php if ($topPorReceita): ?>
                            <p class="kpi-label" style="margin-top:10px;">
                                <strong>Top por receita:</strong><br>
                                <span class="kpi-number" style="font-size:1.2rem;">
                                    <?php echo htmlspecialchars($topPorReceita['nome'], ENT_QUOTES, 'UTF-8'); ?>
                                </span><br>
                                Receita estimada: R$
                                <?php echo number_format($topPorReceita['receita'], 2, ',', '.'); ?>
                            </p>
                        <?php endif; ?>

                        <?php
                        $topServicos = top_servicos_barb_public($topPorAtendimentos ?? []);
                        ?>
                        <?php if (!empty($topServicos)): ?>
                            <p class="kpi-label" style="margin-top:12px;margin-bottom:4px;">
                                <strong>Serviços mais realizados por
                                    <?php echo htmlspecialchars($topPorAtendimentos['nome'], ENT_QUOTES, 'UTF-8'); ?>:
                                </strong>
                            </p>
                            <ul class="admin-list">
                                <?php foreach ($topServicos as $nomeServ => $qtdServ): ?>
                                    <li>
                                        <?php echo htmlspecialchars($nomeServ, ENT_QUOTES, 'UTF-8'); ?>
                                        — <?php echo (int)$qtdServ; ?> atendimentos
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </article>

                    <article class="card">
                        <h2>Top 5 por atendimentos</h2>
                        <ul class="admin-list">
                            <?php
                            $top5 = array_slice($listaOrdenada, 0, 5);
                            foreach ($top5 as $pos => $b):
                            ?>
                                <li>
                                    <span class="badge-pos"><?php echo ($pos + 1) . 'º'; ?></span>
                                    <?php echo ' ' . htmlspecialchars($b['nome'], ENT_QUOTES, 'UTF-8'); ?>
                                    — <?php echo (int)$b['atendimentos']; ?> atds
                                    · R$ <?php echo number_format($b['receita'], 2, ',', '.'); ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </article>
                </section>

                <section style="margin-top:28px;">
                    <h2 style="font-size:1rem;color:#fff;margin-bottom:8px;">
                        Ranking completo por atendimentos (mês)
                    </h2>
                    <table class="rank-table">
                        <thead>
                            <tr>
                                <th>Posição</th>
                                <th>Profissional</th>
                                <th>Atendimentos</th>
                                <th>Receita estimada</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($listaOrdenada as $idx => $b): ?>
                                <tr>
                                    <td><?php echo ($idx + 1) . 'º'; ?></td>
                                    <td><?php echo htmlspecialchars($b['nome'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo (int)$b['atendimentos']; ?></td>
                                    <td>R$ <?php echo number_format($b['receita'], 2, ',', '.'); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </section>
            <?php endif; ?>
        </div>
    </main>

    <?php include 'include/footer.php'; ?>
</body>

</html>