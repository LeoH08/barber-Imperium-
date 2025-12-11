<?php
require_once __DIR__ . '../../../config.php';
?>

<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Se já estiver logado, redireciona conforme o tipo
if (!empty($_SESSION['usuario'])) {
    $tipo = $_SESSION['usuario']['tipo'] ?? 'cliente';
    if ($tipo === 'admin') {
        header('Location: /barber/admin.php');
    } elseif ($tipo === 'barbeiro') {
        header('Location: /barber/barbeiro.php');
    } else {
        header('Location: index.php');
    }
    exit;
}

// conecta ao banco
require_once __DIR__ . '/../../include/db.php';

$erro = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $senha = trim($_POST['senha'] ?? '');

    if ($email === '' || $senha === '') {
        $erro = 'Preencha todos os campos.';
    } else {
        $stmt = $con->prepare('SELECT id, nome, email, senha_hash, tipo FROM usuarios WHERE email = ? LIMIT 1');
        if (!$stmt) {
            $erro = 'Erro ao preparar consulta de login. Detalhes: ' . $con->error;
        } else {
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $resultado = $stmt->get_result();
            $usuarioDb = $resultado->fetch_assoc();
            $stmt->close();

            if ($usuarioDb && password_verify($senha, $usuarioDb['senha_hash'])) {
                $_SESSION['usuario'] = [
                    'id'    => $usuarioDb['id'],
                    'nome'  => $usuarioDb['nome'],
                    'email' => $usuarioDb['email'],
                    'tipo'  => $usuarioDb['tipo'],
                ];

                // redireciona conforme o tipo de usuário
                $tipo = $usuarioDb['tipo'];
                if ($tipo === 'admin') {
                    header('Location: /barber/admin.php');
                } elseif ($tipo === 'barbeiro') {
                    header('Location: /barber/barbeiro.php');
                } else {
                    header('Location: index.php');
                }
                exit;
            } else {
                $erro = 'E-mail ou senha inválidos.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <title>Login - Barbearia Imperium</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="/barber/sim/css/index.css">
    <link rel="stylesheet" href="/barber/sim/css/header.css">
    <link rel="stylesheet" href="../css/login.css">

</head>

<body>
    <?php include 'include/header.php'; ?>

    <main class="section login-page">
        <div class="container login-wrapper">
            <div class="login-card">
                <h1>Entrar</h1>
                <p class="login-subtitle">Acesse sua conta para gerenciar seus horários.</p>

                <?php if ($erro): ?>
                    <div class="alert alert-error">
                        <?php echo htmlspecialchars($erro, ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                <?php endif; ?>

                <form method="post" action="login.php" class="login-form">
                    <div class="form-group">
                        <label for="email">E-mail</label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            required
                            placeholder="seuemail@exemplo.com"
                            value="<?php echo htmlspecialchars($email ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                    </div>

                    <div class="form-group">
                        <label for="senha">Senha</label>
                        <input
                            type="password"
                            id="senha"
                            name="senha"
                            required
                            placeholder="••••••••">
                    </div>

                    <div class="login-actions">
                        <button type="submit" class="btn btn-primary">Entrar</button>
                    </div>
                </form>

                <p class="login-footer-text">
                    Não tem conta?
                    <a href="/barber/sim/html/registro.php">Registrar</a>
                </p>
            </div>
        </div>
    </main>

    <?php include 'include/footer.php'; ?>
</body>

</html>