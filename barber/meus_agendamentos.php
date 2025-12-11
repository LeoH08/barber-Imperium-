<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// exige login
if (empty($_SESSION['usuario']['id'])) {
?>
    <!DOCTYPE html>
    <html lang="pt-BR">

    <head>
        <meta charset="UTF-8">
        <title>Redirecionando para Login - Barbearia Imperium</title>
        <!-- de 2 para 5 segundos -->
        <meta http-equiv="refresh" content="5;url=/barber/sim/html/login.php">
        <link rel="stylesheet" href="/barber/sim/css/index.css">
        <link rel="stylesheet" href="/barber/sim/css/header.css">
        <style>
            body {
                background: #0f0f10;
                color: #f5f5f5;
            }

            .redirect-page {
                min-height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 24px;
            }

            .redirect-card {
                max-width: 420px;
                width: 100%;
                background: #18181c;
                border-radius: 12px;
                padding: 24px 20px;
                text-align: center;
                box-shadow: 0 18px 45px rgba(0, 0, 0, 0.55);
                border: 1px solid rgba(255, 255, 255, 0.04);
            }

            .redirect-card h1 {
                font-size: 1.4rem;
                margin-bottom: 8px;
            }

            .redirect-card p {
                font-size: 0.95rem;
                color: #cccccc;
                margin-bottom: 16px;
            }
        </style>
    </head>

    <body>
        <?php include __DIR__ . '/sim/html/include/header.php'; ?>
        <main class="redirect-page">
            <div class="redirect-card">
                <h1>Login necessário</h1>
                <p>Entre na sua conta para visualizar seus cortes marcados.</p>
                <p>Você será redirecionado para a página de login em até 5 segundos.</p>
                <a class="btn btn-primary" href="/barber/sim/html/login.php">Ir para o Login agora</a>
            </div>
        </main>
        <?php include __DIR__ . '/sim/html/include/footer.php'; ?>
    </body>

    </html>
<?php
    exit;
}

// conecta ao banco (usa mysqli $con)
require_once __DIR__ . '/include/db.php';

$usuarioId = (int) $_SESSION['usuario']['id'];

// tabela `agendamentos`: id, cliente_id, barbeiro_id, data_hora, servico, status
$stmt = $con->prepare(
    'SELECT id, cliente_id, barbeiro_nome, data_hora, servico, status
     FROM agendamentos
     WHERE cliente_id = ?
     ORDER BY data_hora DESC'
);
if (!$stmt) {
    die('Erro ao preparar consulta de agendamentos: ' . $con->error);
}

$stmt->bind_param('i', $usuarioId);
$stmt->execute();
$result = $stmt->get_result();
$agendamentos = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <title>Meus Cortes - Barbearia Imperium</title>
    <link rel="stylesheet" href="/barber/sim/css/index.css">
    <link rel="stylesheet" href="/barber/sim/css/header.css">
    <style>
        /* Estilo específico da página Meus Agendamentos */
        body {
            background: #0f0f10;
        }

        .my-appointments-page {
            padding: 40px 0 60px;
        }

        .my-appointments-header {
            display: flex;
            flex-direction: column;
            gap: 8px;
            margin-bottom: 24px;
        }

        .my-appointments-header h1 {
            font-size: 1.8rem;
            color: #ffffff;
        }

        .my-appointments-header p {
            color: #aaaaaa;
            font-size: 0.95rem;
        }

        .appointments-empty {
            padding: 24px 20px;
            border-radius: 12px;
            background: #18181c;
            border: 1px dashed rgba(255, 255, 255, 0.1);
            color: #dddddd;
            text-align: center;
        }

        .appointments-empty p {
            margin-bottom: 12px;
        }

        .appointments-list {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .appointment-card {
            background: #18181c;
            border-radius: 12px;
            padding: 16px 18px;
            border: 1px solid rgba(255, 255, 255, 0.06);
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .appointment-main-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
        }

        .appointment-service {
            font-weight: 600;
            color: #ffffff;
            font-size: 1rem;
        }

        .appointment-datetime {
            font-size: 0.9rem;
            color: #b3b3b3;
        }

        .appointment-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 8px;
            font-size: 0.85rem;
            color: #888888;
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 3px 10px;
            border-radius: 999px;
            font-size: 0.8rem;
            font-weight: 600;
            letter-spacing: 0.02em;
            text-transform: uppercase;
        }

        .status-marcado {
            background: rgba(59, 130, 246, 0.15);
            color: #93c5fd;
            border: 1px solid rgba(59, 130, 246, 0.6);
        }

        .status-concluido {
            background: rgba(22, 163, 74, 0.15);
            color: #bbf7d0;
            border: 1px solid rgba(34, 197, 94, 0.6);
        }

        .status-cancelado {
            background: rgba(220, 38, 38, 0.15);
            color: #fecaca;
            border: 1px solid rgba(248, 113, 113, 0.6);
        }

        .btn-outline-small {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 6px 12px;
            border-radius: 999px;
            border: 1px solid rgba(255, 255, 255, 0.24);
            color: #f5f5f5;
            font-size: 0.8rem;
            text-decoration: none;
            transition: background 0.2s, border-color 0.2s;
        }

        .btn-outline-small:hover {
            background: rgba(255, 255, 255, 0.06);
            border-color: rgba(255, 255, 255, 0.5);
        }

        @media (max-width: 640px) {
            .appointment-main-row {
                flex-direction: column;
                align-items: flex-start;
            }

            .appointment-meta {
                flex-direction: column;
                align-items: flex-start;
                gap: 6px;
            }
        }
    </style>
</head>

<body>
    <?php include __DIR__ . '/sim/html/include/header.php'; ?>

    <main class="section my-appointments-page">
        <div class="container">
            <header class="my-appointments-header">
                <h1>Meus Cortes Marcados</h1>
                <p>Acompanhe seus horários e o status de cada agendamento.</p>
            </header>

            <?php if (empty($agendamentos)): ?>
                <div class="appointments-empty">
                    <p>Você ainda não possui agendamentos.</p>
                    <a href="/barber/sim/html/agendamento.php" class="btn btn-primary">
                        Agendar meu primeiro corte
                    </a>
                </div>
            <?php else: ?>
                <div class="appointments-list">
                    <?php foreach ($agendamentos as $a): ?>
                        <?php
                        $status = strtolower($a['status']);
                        $statusClass = 'status-marcado';
                        if ($status === 'concluido' || $status === 'concluído') {
                            $statusClass = 'status-concluido';
                        } elseif ($status === 'cancelado') {
                            $statusClass = 'status-cancelado';
                        }

                        // formata data/hora se quiser (uso direto aqui)
                        $dataHora = htmlspecialchars($a['data_hora'], ENT_QUOTES, 'UTF-8');
                        $servico  = htmlspecialchars($a['servico'], ENT_QUOTES, 'UTF-8');
                        $statusLabel = htmlspecialchars($a['status'], ENT_QUOTES, 'UTF-8');
                        $barbeiroNome = htmlspecialchars($a['barbeiro_nome'] ?? '—', ENT_QUOTES, 'UTF-8');
                        ?>
                        <article class="appointment-card">
                            <div class="appointment-main-row">
                                <div>
                                    <div class="appointment-service"><?php echo $servico; ?></div>
                                    <div class="appointment-datetime"><?php echo $dataHora; ?></div>
                                    <div class="appointment-datetime">
                                        Barbeiro: <?php echo $barbeiroNome; ?>
                                    </div>
                                </div>
                                <span class="status-badge <?php echo $statusClass; ?>">
                                    <?php echo $statusLabel; ?>
                                </span>
                            </div>

                            <div class="appointment-meta">
                                <span>ID do agendamento: #<?php echo (int)$a['id']; ?></span>
                                <a href="/barber/sim/html/agendamento.php" class="btn-outline-small">
                                    Agendar outro horário
                                </a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <?php include __DIR__ . '/sim/html/include/footer.php'; ?>
</body>

</html>