<?php
require_once __DIR__ . '../../../config.php';
?>

<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Se já estiver logado, manda pra home
if (!empty($_SESSION['usuario'])) {
    header('Location: index.php');
    exit;
}

// conecta ao banco
require_once __DIR__ . '/../../include/db.php';

$erro = '';
$sucesso = '';
$nome  = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome      = trim($_POST['nome'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $senha     = trim($_POST['senha'] ?? '');
    $confirma  = trim($_POST['confirma_senha'] ?? '');

    if ($nome === '' || $email === '' || $senha === '' || $confirma === '') {
        $erro = 'Preencha todos os campos.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erro = 'Informe um e-mail válido.';
    } elseif (strlen($senha) < 6) {
        $erro = 'A senha deve ter ao menos 6 caracteres.';
    } elseif ($senha !== $confirma) {
        $erro = 'As senhas não conferem.';
    } else {
        // verifica se e-mail já existe
        $stmt = $con->prepare('SELECT id FROM usuarios WHERE email = ? LIMIT 1');
        if (!$stmt) {
            $erro = 'Erro ao preparar consulta (email). Detalhes: ' . $con->error;
        } else {
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $stmt->store_result();

            if ($stmt->num_rows > 0) {
                $erro = 'Já existe um usuário cadastrado com esse e-mail.';
                $stmt->close();
            } else {
                $stmt->close();

                $senhaHash = password_hash($senha, PASSWORD_DEFAULT);
                // sua coluna `tipo` é enum(...) + 'admin' se você incluir
                $tipo = 'cliente';

                // colunas: id, nome, email, senha_hash, tipo, ativo
                $stmtIns = $con->prepare(
                    'INSERT INTO usuarios (nome, email, senha_hash, tipo) VALUES (?, ?, ?, ?)'
                );
                if (!$stmtIns) {
                    $erro = 'Erro ao preparar registro do usuário. Detalhes: ' . $con->error;
                } else {
                    $stmtIns->bind_param('ssss', $nome, $email, $senhaHash, $tipo);

                    if ($stmtIns->execute()) {
                        $id = $stmtIns->insert_id;
                        $stmtIns->close();

                        $_SESSION['usuario'] = [
                            'id'    => $id,
                            'nome'  => $nome,
                            'email' => $email,
                            'tipo'  => $tipo,
                        ];

                        header('Location: index.php');
                        exit;
                    } else {
                        // MOSTRA o erro exato do MySQL (se ainda não estiver gravando)
                        $erro = 'Erro ao registrar usuário. Detalhes: ' . $stmtIns->error;
                        $stmtIns->close();
                    }
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <title>Registrar - Barbearia Imperium</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="/barber/sim/css/index.css">
    <link rel="stylesheet" href="/barber/sim/css/header.css">
    <style>
        /* Reaproveita ideia visual do login */

        body {
            background: #0f0f10;
        }

        .auth-page {
            min-height: calc(100vh - 80px);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 16px;
        }

        .auth-wrapper {
            max-width: 480px;
            width: 100%;
            margin: 0 auto;
        }

        .auth-card {
            background: #18181c;
            border-radius: 12px;
            padding: 32px 28px;
            box-shadow: 0 18px 45px rgba(0, 0, 0, 0.55);
            border: 1px solid rgba(255, 255, 255, 0.04);
        }

        .auth-card h1 {
            margin: 0 0 8px;
            font-size: 1.8rem;
            color: #ffffff;
            text-align: center;
        }

        .auth-subtitle {
            margin: 0 0 24px;
            font-size: 0.95rem;
            color: #aaaaaa;
            text-align: center;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            margin-bottom: 6px;
            font-size: 0.9rem;
            color: #dddddd;
        }

        .form-group input {
            width: 100%;
            padding: 10px 12px;
            border-radius: 8px;
            border: 1px solid #33343a;
            background: #111115;
            color: #f5f5f5;
            font-size: 0.95rem;
            outline: none;
            box-sizing: border-box;
            transition: border-color 0.2s, box-shadow 0.2s, background 0.2s;
        }

        .form-group input::placeholder {
            color: #666a73;
        }

        .form-group input:focus {
            border-color: #e3b35f;
            box-shadow: 0 0 0 1px rgba(227, 179, 95, 0.5);
            background: #121219;
        }

        .auth-actions {
            margin-top: 10px;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .auth-actions .btn-primary {
            width: 100%;
            padding: 10px 16px;
            border-radius: 999px;
            border: none;
            cursor: pointer;
            font-weight: 600;
            font-size: 0.95rem;
        }

        .auth-footer-text {
            margin-top: 18px;
            font-size: 0.9rem;
            color: #bbbbbb;
            text-align: center;
        }

        .auth-footer-text a {
            color: #e3b35f;
            text-decoration: none;
            font-weight: 500;
        }

        .auth-footer-text a:hover {
            text-decoration: underline;
        }

        .alert.alert-error {
            margin-bottom: 16px;
            padding: 10px 12px;
            border-radius: 8px;
            background: rgba(220, 38, 38, 0.1);
            border: 1px solid rgba(248, 113, 113, 0.4);
            color: #fecaca;
            font-size: 0.9rem;
        }

        @media (max-width: 480px) {
            .auth-card {
                padding: 24px 20px;
            }
        }
    </style>
</head>

<body>
    <?php include 'include/header.php'; ?>

    <main class="section auth-page">
        <div class="container auth-wrapper">
            <div class="auth-card">
                <h1>Criar conta</h1>
                <p class="auth-subtitle">Registre-se para agendar seus horários com facilidade.</p>

                <?php if ($erro): ?>
                    <div class="alert alert-error">
                        <?php echo htmlspecialchars($erro, ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                <?php endif; ?>

                <form method="post" action="registro.php">
                    <div class="form-group">
                        <label for="nome">Nome completo</label>
                        <input
                            type="text"
                            id="nome"
                            name="nome"
                            required
                            placeholder="Seu nome"
                            value="<?php echo htmlspecialchars($nome, ENT_QUOTES, 'UTF-8'); ?>">
                    </div>

                    <div class="form-group">
                        <label for="email">E-mail</label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            required
                            placeholder="seuemail@exemplo.com"
                            value="<?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>">
                    </div>

                    <div class="form-group">
                        <label for="senha">Senha</label>
                        <input
                            type="password"
                            id="senha"
                            name="senha"
                            required
                            placeholder="Mínimo 6 caracteres">
                    </div>

                    <div class="form-group">
                        <label for="confirma_senha">Confirmar senha</label>
                        <input
                            type="password"
                            id="confirma_senha"
                            name="confirma_senha"
                            required
                            placeholder="Repita a senha">
                    </div>

                    <div class="auth-actions">
                        <button type="submit" class="btn btn-primary">Registrar</button>
                    </div>
                </form>

                <p class="auth-footer-text">
                    Já tem conta?
                    <a href="/barber/sim/html/login.php">Entrar</a>
                </p>
            </div>
        </div>
    </main>

    <?php include 'include/footer.php'; ?>
</body>

</html>