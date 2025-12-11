<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// só admin
if (empty($_SESSION['usuario']) || ($_SESSION['usuario']['tipo'] ?? '') !== 'admin') {
    header('Location: /barber/sim/html/login.php');
    exit;
}

require_once __DIR__ . '/include/db.php';

$usuarioLogado   = $_SESSION['usuario'];
$mensagemSucesso = '';
$mensagemErro    = '';

/**
 * Lê uma config da tabela configuracoes
 */
function get_config(mysqli $con, string $chave, $default = '')
{
    $stmt = $con->prepare('SELECT valor FROM configuracoes WHERE chave = ? LIMIT 1');
    if (!$stmt) {
        return $default;
    }
    $stmt->bind_param('s', $chave);
    $stmt->execute();
    $stmt->bind_result($valor);
    if ($stmt->fetch()) {
        $stmt->close();
        return $valor;
    }
    $stmt->close();
    return $default;
}

/**
 * Salva uma config (insert/update)
 */
function set_config(mysqli $con, string $chave, string $valor): void
{
    $stmt = $con->prepare('INSERT INTO configuracoes (chave, valor) VALUES (?, ?) ON DUPLICATE KEY UPDATE valor = VALUES(valor)');
    if (!$stmt) {
        return;
    }
    $stmt->bind_param('ss', $chave, $valor);
    $stmt->execute();
    $stmt->close();
}

// --- POST: salvar configurações ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $horarioAbertura     = trim($_POST['horario_abertura'] ?? '');
    $horarioFechamento   = trim($_POST['horario_fechamento'] ?? '');
    $diasFuturoMax       = (int)($_POST['dias_futuro_max'] ?? 30);
    $antecedenciaMinutos = (int)($_POST['antecedencia_minutos'] ?? 0);
    $politicaCancel      = trim($_POST['politica_cancelamento'] ?? '');
    $notificaEmail       = isset($_POST['notificar_email']) ? '1' : '0';
    $notificaWhatsapp    = isset($_POST['notificar_whatsapp']) ? '1' : '0';

    // validação simples de horário HH:MM
    $patternHora = '/^\d{2}:\d{2}$/';
    if ($horarioAbertura === '' || $horarioFechamento === '') {
        $mensagemErro = 'Informe o horário de abertura e fechamento.';
    } elseif (!preg_match($patternHora, $horarioAbertura) || !preg_match($patternHora, $horarioFechamento)) {
        $mensagemErro = 'Horários devem estar no formato HH:MM.';
    } elseif ($diasFuturoMax <= 0) {
        $mensagemErro = 'Dias máximos para agendar deve ser maior que zero.';
    } elseif ($antecedenciaMinutos < 0) {
        $mensagemErro = 'Antecedência mínima não pode ser negativa.';
    } else {
        // salva configs
        set_config($con, 'horario_abertura', $horarioAbertura);
        set_config($con, 'horario_fechamento', $horarioFechamento);
        set_config($con, 'dias_futuro_max', (string)$diasFuturoMax);
        set_config($con, 'antecedencia_minutos', (string)$antecedenciaMinutos);
        set_config($con, 'politica_cancelamento', $politicaCancel);
        set_config($con, 'notificar_email', $notificaEmail);
        set_config($con, 'notificar_whatsapp', $notificaWhatsapp);

        $mensagemSucesso = 'Configurações salvas com sucesso.';
    }
}

// --- Carrega valores atuais (ou padrão) ---
$cfgHorarioAbertura   = get_config($con, 'horario_abertura', '09:00');
$cfgHorarioFechamento = get_config($con, 'horario_fechamento', '18:00');
$cfgDiasFuturoMax     = (int)get_config($con, 'dias_futuro_max', '30');
$cfgAntecedenciaMin   = (int)get_config($con, 'antecedencia_minutos', '0');
$cfgPoliticaCancel    = get_config($con, 'politica_cancelamento', 'Cancelamentos devem ser feitos com pelo menos 2 horas de antecedência.');
$cfgNotificaEmail     = get_config($con, 'notificar_email', '1') === '1';
$cfgNotificaWhats     = get_config($con, 'notificar_whatsapp', '1') === '1';
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <title>Configurações Gerais - Admin</title>
    <link rel="stylesheet" href="/barber/sim/css/index.css">
    <link rel="stylesheet" href="/barber/sim/css/header.css">
    <style>
        body {
            background: #0f0f10;
        }

        .config-page {
            padding: 40px 0 60px;
        }

        .config-header h1 {
            color: #fff;
            margin-bottom: 4px;
        }

        .config-header p {
            color: #aaa;
        }

        .config-card {
            margin-top: 20px;
            background: #18181c;
            border-radius: 12px;
            padding: 16px 18px;
            border: 1px solid rgba(255, 255, 255, 0.06);
        }

        .config-card h2 {
            font-size: 1rem;
            margin-bottom: 8px;
            color: #fff;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1.2fr 1.2fr;
            gap: 12px 18px;
            margin-top: 10px;
        }

        @media (max-width:800px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
        }

        .form-field {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .form-field label {
            font-size: 0.82rem;
            color: #ccc;
        }

        .form-field input[type="time"],
        .form-field input[type="number"],
        .form-field textarea {
            padding: 7px 9px;
            border-radius: 6px;
            border: 1px solid #33343a;
            background: #111115;
            color: #f5f5f5;
            font-size: 0.9rem;
        }

        .form-field textarea {
            min-height: 80px;
            resize: vertical;
        }

        .form-inline {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 0.85rem;
            color: #ccc;
        }

        .btn-primary-small {
            padding: 7px 16px;
            border-radius: 999px;
            border: none;
            background: linear-gradient(135deg, #f4c76a, #d89a3a);
            color: #050505;
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
            margin-top: 14px;
        }

        .flash-msg {
            margin-top: 16px;
            padding: 10px 12px;
            border-radius: 8px;
            font-size: 0.9rem;
        }

        .flash-ok {
            background: rgba(34, 197, 94, 0.12);
            border: 1px solid rgba(34, 197, 94, 0.5);
            color: #bbf7d0;
        }

        .flash-err {
            background: rgba(220, 38, 38, 0.12);
            border: 1px solid rgba(248, 113, 113, 0.5);
            color: #fecaca;
        }

        .small-muted {
            font-size: 0.8rem;
            color: #999;
        }
    </style>
</head>

<body>
    <?php include __DIR__ . '/sim/html/include/header.php'; ?>

    <main class="section config-page">
        <div class="container">
            <header class="config-header">
                <h1>Configurações Gerais</h1>
                <p>Defina horário de funcionamento, limites de agenda e regras de atendimento.</p>
            </header>

            <p>
                <a href="/barber/admin.php" class="btn-primary-small" style="text-decoration:none;display:inline-block;margin-bottom:8px;">
                    ← Voltar ao painel do admin
                </a>
            </p>

            <?php if ($mensagemSucesso): ?>
                <div class="flash-msg flash-ok">
                    <?php echo htmlspecialchars($mensagemSucesso, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>

            <?php if ($mensagemErro): ?>
                <div class="flash-msg flash-err">
                    <?php echo htmlspecialchars($mensagemErro, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>

            <section class="config-card">
                <h2>Horário de funcionamento e agenda</h2>
                <form method="post">
                    <div class="form-grid">
                        <div class="form-field">
                            <label for="cfg-abertura">Horário de abertura (segunda a sábado)</label>
                            <input
                                type="time"
                                id="cfg-abertura"
                                name="horario_abertura"
                                value="<?php echo htmlspecialchars($cfgHorarioAbertura, ENT_QUOTES, 'UTF-8'); ?>"
                                required>
                            <span class="small-muted">Ex.: 09:00</span>
                        </div>

                        <div class="form-field">
                            <label for="cfg-fechamento">Horário de fechamento (segunda a sábado)</label>
                            <input
                                type="time"
                                id="cfg-fechamento"
                                name="horario_fechamento"
                                value="<?php echo htmlspecialchars($cfgHorarioFechamento, ENT_QUOTES, 'UTF-8'); ?>"
                                required>
                            <span class="small-muted">Ex.: 18:00</span>
                        </div>

                        <div class="form-field">
                            <label for="cfg-dias-max">Dias máximos para agendar no futuro</label>
                            <input
                                type="number"
                                id="cfg-dias-max"
                                name="dias_futuro_max"
                                min="1"
                                value="<?php echo (int)$cfgDiasFuturoMax; ?>"
                                required>
                            <span class="small-muted">Ex.: 30 (clientes só conseguem agendar até 30 dias à frente).</span>
                        </div>

                        <div class="form-field">
                            <label for="cfg-antecedencia">Antecedência mínima de agendamento (minutos)</label>
                            <input
                                type="number"
                                id="cfg-antecedencia"
                                name="antecedencia_minutos"
                                min="0"
                                value="<?php echo (int)$cfgAntecedenciaMin; ?>">
                            <span class="small-muted">Ex.: 60 (não permite agendar para daqui a menos de 1 hora).</span>
                        </div>

                        <div class="form-field" style="grid-column:1 / -1;">
                            <label for="cfg-politica">Política de cancelamento</label>
                            <textarea
                                id="cfg-politica"
                                name="politica_cancelamento"><?php
                                                                echo htmlspecialchars($cfgPoliticaCancel, ENT_QUOTES, 'UTF-8');
                                                                ?></textarea>
                            <span class="small-muted">Texto exibido em comunicações ou página de termos.</span>
                        </div>

                        <div class="form-field">
                            <label>Notificações</label>
                            <div class="form-inline">
                                <input
                                    type="checkbox"
                                    id="cfg-notif-email"
                                    name="notificar_email"
                                    <?php echo $cfgNotificaEmail ? 'checked' : ''; ?>>
                                <label for="cfg-notif-email">Enviar lembrete por e-mail (quando implementado)</label>
                            </div>
                            <div class="form-inline">
                                <input
                                    type="checkbox"
                                    id="cfg-notif-whats"
                                    name="notificar_whatsapp"
                                    <?php echo $cfgNotificaWhats ? 'checked' : ''; ?>>
                                <label for="cfg-notif-whats">Enviar lembrete por WhatsApp (manual/integração futura)</label>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn-primary-small">Salvar configurações</button>
                </form>
            </section>
        </div>
    </main>

    <?php include __DIR__ . '/sim/html/include/footer.php'; ?>
</body>

</html>