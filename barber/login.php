<?php
require_once __DIR__ . '/include/auth.php';

$erro = '';

// Se já estiver logado, manda para o lugar certo
if (estaLogado()) {
    $u = usuarioAtual();
    if ($u['tipo'] === 'barbeiro') {
        header('Location: /barber/admin.php');
    } else {
        header('Location: /barber/sim/html/index.php');
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';

    if (login($email, $senha)) {
        $u = usuarioAtual();
        if ($u['tipo'] === 'barbeiro') {
            header('Location: /barber/admin.php');
        } else {
            header('Location: /barber/sim/html/index.php');
        }
        exit;
    } else {
        $erro = 'Email ou senha inválidos.';
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <title>Login - Barbearia Imperium</title>
    <!-- ...link CSS se quiser... -->
</head>

<body>
    <?php include __DIR__ . '/include/header.php'; ?>
    <main>
        <h1>Login</h1>
        <?php if ($erro): ?>
            <p style="color:red;"><?php echo htmlspecialchars($erro, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>
        <form method="post">
            <label>Email:
                <input type="email" name="email" required>
            </label>
            <br>
            <label>Senha:
                <input type="password" name="senha" required>
            </label>
            <br>
            <button type="submit">Entrar</button>
        </form>
    </main>
</body>

</html>