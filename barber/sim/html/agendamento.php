<?php
require_once __DIR__ . '../../../config.php';
?>

<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// garante que só clientes autenticados possam agendar
if (empty($_SESSION['usuario']) || ($_SESSION['usuario']['tipo'] ?? '') !== 'cliente') {
    // Mostra mensagem rápida e depois redireciona para login
?>
    <!DOCTYPE html>
    <html lang="pt-BR">

    <head>
        <meta charset="UTF-8">
        <title>Redirecionando para Login - Barbearia Imperium</title>
        <!-- de 2 para 5 segundos -->
        <meta http-equiv="refresh" content="5;url=login.php">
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
        <?php include 'include/header.php'; ?>
        <main class="redirect-page">
            <div class="redirect-card">
                <h1>Login necessário</h1>
                <p>Você precisa estar logado como cliente para agendar um horário.</p>
                <p>Você será redirecionado para a página de login em até 5 segundos.</p>
                <a class="btn btn-primary" href="login.php">Ir para o Login agora</a>
            </div>
        </main>
        <?php include 'include/footer.php'; ?>
    </body>

    </html>
<?php
    exit;
}

require_once __DIR__ . '/../php/controller/connexion.php';
require_once __DIR__ . '/../../include/db.php';

// Carrega serviços e profissionais do banco
$services = $pdo->query("SELECT * FROM services ORDER BY id")->fetchAll();

// IMPORTANTE: agora traz também usuario_id do barbeiro
$professionals = $pdo->query("
    SELECT id, usuario_id, name, specialty, experience_years, bio, is_recommended
    FROM professionals
    ORDER BY is_recommended DESC, name
")->fetchAll();

// Configuração simples de horário de funcionamento (pode ajustar aqui)
$openingTime  = '09:00';
$closingTime  = '18:00';
$timeStepMins = 30;

// Gera array de horários entre abertura e fechamento
function generateTimeSlots(string $start, string $end, int $stepMinutes): array
{
    $slots = [];
    $current = new DateTime($start);
    $limit   = new DateTime($end);

    while ($current < $limit) {
        $slots[] = $current->format('H:i');
        $current->modify("+{$stepMinutes} minutes");
    }
    return $slots;
}

$timeSlots = generateTimeSlots($openingTime, $closingTime, $timeStepMins);

// PROCESSAMENTO DO FORM
$bookingResult = null; // 'success' | 'conflict' | null
$bookingData   = [];
$syncError     = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $serviceId  = (int)($_POST['service_id'] ?? 0);
    $proId      = (int)($_POST['professional_id'] ?? 0);
    $date       = $_POST['date'] ?? '';
    $time       = $_POST['time'] ?? '';
    $name       = trim($_POST['customer_name'] ?? '');
    $phone      = trim($_POST['customer_phone'] ?? '');
    $email      = trim($_POST['customer_email'] ?? '');
    $notes      = trim($_POST['notes'] ?? '');

    if ($serviceId && $proId && $date && $time && $name && $phone && $email) {
        $stmtService = $pdo->prepare("SELECT * FROM services WHERE id = ?");
        $stmtService->execute([$serviceId]);
        $service = $stmtService->fetch();

        // agora buscamos também usuario_id do barbeiro
        $stmtPro = $pdo->prepare("SELECT id, usuario_id, name FROM professionals WHERE id = ?");
        $stmtPro->execute([$proId]);
        $professional = $stmtPro->fetch();

        if ($service && $professional) {
            $duration = (int)$service['duration_minutes'];
            $price    = (float)$service['price'];

            $startDateTime = new DateTime($date . ' ' . $time);
            $endDateTime   = clone $startDateTime;
            $endDateTime->modify('+' . $duration . ' minutes');

            $startTime = $startDateTime->format('H:i:s');
            $endTime   = $endDateTime->format('H:i:s');

            $stmtConflict = $pdo->prepare("
                SELECT COUNT(*) AS total
                  FROM appointments
                 WHERE professional_id = ?
                   AND date = ?
                   AND status <> 'cancelled'
                   AND time < ?
                   AND end_time > ?
            ");
            $stmtConflict->execute([$proId, $date, $endTime, $startTime]);
            $conflict = (int)$stmtConflict->fetchColumn();

            if ($conflict === 0) {
                // 1) INSERE EM appointments (fluxo antigo com PDO)
                $stmtIns = $pdo->prepare("
                    INSERT INTO appointments
                        (service_id, professional_id, customer_name, customer_phone, customer_email,
                         notes, date, time, end_time, duration_minutes, price, status)
                    VALUES
                        (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'confirmed')
                ");
                $stmtIns->execute([
                    $serviceId,
                    $proId,
                    $name,
                    $phone,
                    $email,
                    $notes ?: null,
                    $date,
                    $startTime,
                    $endTime,
                    $duration,
                    $price,
                ]);

                // 2) SINCRONIZA COM TABELA agendamentos (usada em meus_agendamentos.php)
                $clienteId         = (int)($_SESSION['usuario']['id'] ?? 0);
                $dataHora          = $startDateTime->format('Y-m-d H:i:00');
                $servicoTxt        = $service['name'];
                $statusAg          = 'marcado';
                $barbeiroUsuarioId = isset($professional['usuario_id']) ? (int)$professional['usuario_id'] : 0;
                $barbeiroNome      = $professional['name'];

                // Verifica se existe um usuário com esse ID e tipo 'barbeiro'
                if ($clienteId > 0 && $barbeiroUsuarioId > 0) {
                    $stmtCheck = $con->prepare(
                        'SELECT id FROM usuarios WHERE id = ? AND tipo = "barbeiro" AND ativo = 1 LIMIT 1'
                    );
                    if ($stmtCheck) {
                        $stmtCheck->bind_param('i', $barbeiroUsuarioId);
                        $stmtCheck->execute();
                        $stmtCheck->store_result();

                        if ($stmtCheck->num_rows > 0) {
                            $stmtCheck->close();

                            $stmtAg = $con->prepare(
                                'INSERT INTO agendamentos (cliente_id, barbeiro_id, barbeiro_nome, data_hora, servico, status)
                                 VALUES (?, ?, ?, ?, ?, ?)'
                            );
                            if ($stmtAg) {
                                $stmtAg->bind_param(
                                    'iissss',
                                    $clienteId,
                                    $barbeiroUsuarioId,
                                    $barbeiroNome,
                                    $dataHora,
                                    $servicoTxt,
                                    $statusAg
                                );
                                if (!$stmtAg->execute()) {
                                    $syncError = 'Seu horário foi reservado, mas não foi possível registrar em "Meus cortes".';
                                }
                                $stmtAg->close();
                            } else {
                                $syncError = 'Erro interno ao registrar seu agendamento para consulta posterior.';
                            }
                        } else {
                            $stmtCheck->close();
                            $syncError = 'Barbeiro associado ao serviço não foi encontrado. Avise a barbearia.';
                        }
                    } else {
                        $syncError = 'Erro interno ao validar o barbeiro responsável.';
                    }
                }

                // 3) monta dados para tela de confirmação (layout antigo)
                $bookingResult = 'success';
                $bookingData = [
                    'name'          => $name,
                    'service'       => $service['name'],
                    'professional'  => $professional['name'],
                    'date'          => $startDateTime->format('d/m/Y'),
                    'time_range'    => $startDateTime->format('H:i') . ' às ' . $endDateTime->format('H:i'),
                    'duration'      => $duration,
                    'price'         => number_format($price, 2, ',', '.'),
                    'phone_clean'   => preg_replace('/\D/', '', $phone),
                ];
            } else {
                $bookingResult = 'conflict';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agendamento - Barbearia Imperium</title>

    <!-- favicon opcional para evitar 404 em /favicon.ico -->
    <link rel="icon" type="image/png" href="../img/logo.png">
    <link rel="stylesheet" href="/barber/sim/css/index.css">
    <link rel="stylesheet" href="/barber/sim/css/header.css">
    <link rel="stylesheet" href="/barber/sim/css/agendamento.css">

    <!-- Flatpickr CSS (tema dark) -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/themes/dark.css">

    <script src="/barber/sim/js/main.js" defer></script>
    <script src="/barber/sim/js/agendamento.js" defer></script>
</head>

<body>
    <?php include 'include/header.php'; ?>

    <main>
        <section class="section booking-section">
            <div class="container">
                <header class="booking-header">
                    <h1>Agende seu horário</h1>
                    <p>Selecione o serviço, o profissional, o melhor horário e confirme seus dados.</p>
                </header>

                <?php if ($bookingResult === 'success'): ?>
                    <section class="booking-confirmation">
                        <div class="booking-confirmation-card">
                            <div class="booking-confirmation-icon" aria-hidden="true">✓</div>
                            <h2>Agendamento Confirmado</h2>
                            <p class="booking-confirmation-text">
                                Seu horário foi reservado com sucesso. Em breve você receberá a confirmação pelo WhatsApp ou e-mail.
                            </p>

                            <?php if ($syncError): ?>
                                <p style="color:#fca5a5;font-size:0.9rem;margin-bottom:8px;">
                                    <?php echo htmlspecialchars($syncError, ENT_QUOTES, 'UTF-8'); ?>
                                </p>
                            <?php endif; ?>

                            <div class="booking-confirmation-summary" aria-label="Resumo do agendamento">
                                <ul>
                                    <li><strong>Nome:</strong> <span><?php echo htmlspecialchars($bookingData['name']); ?></span></li>
                                    <li><strong>Serviço:</strong> <span><?php echo htmlspecialchars($bookingData['service']); ?></span></li>
                                    <li><strong>Profissional:</strong> <span><?php echo htmlspecialchars($bookingData['professional']); ?></span></li>
                                    <li><strong>Data:</strong> <span><?php echo $bookingData['date']; ?></span></li>
                                    <li><strong>Horário:</strong> <span><?php echo $bookingData['time_range']; ?></span></li>
                                    <li><strong>Duração:</strong> <span><?php echo $bookingData['duration']; ?> min</span></li>
                                    <li><strong>Valor:</strong> <span>R$ <?php echo $bookingData['price']; ?></span></li>
                                </ul>
                            </div>
                            <div class="booking-confirmation-actions">
                                <a class="btn btn-primary btn-large" href="index.php">Voltar à Página Inicial</a>
                                <a class="btn btn-outline btn-large"
                                    href="https://wa.me/55<?php echo $bookingData['phone_clean']; ?>"
                                    target="_blank" rel="noopener">
                                    Enviar detalhes no WhatsApp
                                </a>
                            </div>
                        </div>
                    </section>
                <?php else: ?>

                    <?php if ($bookingResult === 'conflict'): ?>
                        <section class="booking-error" aria-live="polite">
                            <div class="booking-error-card">
                                <div class="booking-error-icon" aria-hidden="true">!</div>
                                <h3>Horário indisponível</h3>
                                <p>Este intervalo já está ocupado para o profissional escolhido.</p>
                                <p>Selecione outro horário ou altere o profissional para continuar.</p>
                            </div>
                        </section>
                    <?php endif; ?>

                    <section aria-label="Formulário de agendamento">
                        <form id="booking-form" method="post" action="agendamento.php" class="booking-form">
                            <!-- SERVIÇO -->
                            <fieldset class="booking-fieldset">
                                <legend>1. Escolha o serviço</legend>
                                <div class="booking-services-grid">
                                    <?php foreach ($services as $service): ?>
                                        <label class="booking-service-card">
                                            <input
                                                type="radio"
                                                name="service_id"
                                                value="<?php echo htmlspecialchars($service['id']); ?>"
                                                data-duration="<?php echo (int)$service['duration_minutes']; ?>"
                                                data-price="<?php echo htmlspecialchars($service['price']); ?>"
                                                required>
                                            <div class="booking-service-content">
                                                <div class="booking-service-icon" aria-hidden="true">
                                                    <?php
                                                    $icon = $service['icon'] ?? '';
                                                    echo $icon === 'scissors' ? '✂' : ($icon === 'razor' ? '🪒' : ($icon === 'brow' ? '👁' : ($icon === 'combo' ? '⚙' : ($icon === 'crown' ? '👑' : '✂'))));
                                                    ?>
                                                </div>
                                                <div class="booking-service-info">
                                                    <h3><?php echo htmlspecialchars($service['name']); ?></h3>
                                                    <p class="booking-service-meta">
                                                        <span><?php echo (int)$service['duration_minutes']; ?> min</span>
                                                        <span>R$ <?php echo number_format($service['price'], 2, ',', '.'); ?></span>
                                                    </p>
                                                </div>
                                            </div>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </fieldset>

                            <!-- PROFISSIONAL -->
                            <fieldset class="booking-fieldset">
                                <legend>2. Selecione o profissional</legend>
                                <div class="booking-professionals-grid">
                                    <?php foreach ($professionals as $pro): ?>
                                        <label class="booking-professional-card">
                                            <input
                                                type="radio"
                                                name="professional_id"
                                                value="<?php echo htmlspecialchars($pro['id']); ?>"
                                                required
                                                <?php echo $pro['is_recommended'] ? 'data-recommended="1"' : ''; ?>>
                                            <div class="booking-professional-content">
                                                <div class="booking-professional-photo">
                                                    <img src="/barber/sim/img/prof-<?php echo $pro['id']; ?>.png"
                                                        alt="<?php echo htmlspecialchars('Foto de ' . $pro['name']); ?>">
                                                </div>
                                                <div class="booking-professional-info">
                                                    <div class="booking-professional-header">
                                                        <h3><?php echo htmlspecialchars($pro['name']); ?></h3>
                                                        <?php if ($pro['is_recommended']): ?>
                                                            <span class="badge-recommended"></span>
                                                        <?php endif; ?>
                                                    </div>
                                                    <p class="booking-professional-specialty">
                                                        <?php echo htmlspecialchars($pro['specialty']); ?>
                                                    </p>
                                                    <p class="booking-professional-experience">
                                                        <?php echo (int)$pro['experience_years']; ?> anos de experiência
                                                    </p>
                                                </div>
                                            </div>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </fieldset>

                            <!-- DATA & HORA -->
                            <fieldset class="booking-fieldset">
                                <legend>3. Data e horário</legend>
                                <div class="booking-step-3-layout">
                                    <div class="booking-schedule">
                                        <div class="booking-calendar">
                                            <label for="date-visible">Escolha a data</label>
                                            <?php
                                            $today = new DateTime('today');
                                            $minDateStr = $today->format('Y-m-d');
                                            $maxDate = (clone $today)->modify('+90 days');
                                            $maxDateStr = $maxDate->format('Y-m-d');
                                            ?>
                                            <!-- Campo visível controlado pelo Flatpickr -->
                                            <input
                                                type="text"
                                                id="date-visible"
                                                class="booking-date-input"
                                                placeholder="Selecione o dia"
                                                autocomplete="off"
                                                required>

                                            <!-- Campo hidden enviado para o PHP (Y-m-d) -->
                                            <input
                                                type="hidden"
                                                id="date"
                                                name="date"
                                                value="">

                                            <small>Atendemos de segunda a sábado, dentro dos próximos 90 dias.</small>
                                            <small id="date-error" style="color:#fca5a5;display:block;margin-top:4px;"></small>
                                        </div>

                                        <div class="booking-times">
                                            <span>Selecione um horário</span>
                                            <div class="booking-times-grid" id="time-buttons">
                                                <?php foreach ($timeSlots as $t): ?>
                                                    <button
                                                        type="button"
                                                        class="time-slot"
                                                        data-time="<?php echo $t; ?>"
                                                        data-available="1">
                                                        <?php echo $t; ?>
                                                    </button>
                                                <?php endforeach; ?>
                                            </div>
                                            <input type="hidden" name="time" id="time" required>
                                        </div>
                                    </div>

                                    <div class="booking-customer">
                                        <div class="booking-customer-form">
                                            <h3>Seus dados</h3>
                                            <div class="form-group">
                                                <label for="customer_name">Nome completo</label>
                                                <input type="text" id="customer_name" name="customer_name" required>
                                            </div>
                                            <div class="form-group">
                                                <label for="customer_phone">Telefone (WhatsApp)</label>
                                                <input type="tel" id="customer_phone" name="customer_phone" required>
                                            </div>
                                            <div class="form-group">
                                                <label for="customer_email">E-mail</label>
                                                <input type="email" id="customer_email" name="customer_email" required>
                                            </div>
                                            <div class="form-group">
                                                <label for="notes">Observações (opcional)</label>
                                                <textarea id="notes" name="notes" rows="3"></textarea>
                                            </div>
                                        </div>

                                        <div class="booking-summary" aria-label="Resumo do agendamento">
                                            <h3>Resumo</h3>
                                            <ul>
                                                <li><strong>Serviço:</strong> <span id="summary-service">—</span></li>
                                                <li><strong>Profissional:</strong> <span id="summary-professional">—</span></li>
                                                <li><strong>Data:</strong> <span id="summary-date">—</span></li>
                                                <li><strong>Horário:</strong> <span id="summary-time">—</span></li>
                                                <li><strong>Duração:</strong> <span id="summary-duration">—</span></li>
                                                <li><strong>Valor:</strong> <span id="summary-price">—</span></li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </fieldset>

                            <div class="booking-actions booking-actions-bottom">
                                <button type="submit" class="btn btn-primary btn-large">
                                    Confirmar Agendamento
                                </button>
                            </div>
                        </form>
                    </section>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <?php include 'include/footer.php'; ?>

    <!-- Flatpickr JS + locale PT (apenas imports, sem inline script) -->
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/pt.js"></script>

    <!-- main.js e agendamento.js já estão no <head> com defer, ok -->
</body>

</html>