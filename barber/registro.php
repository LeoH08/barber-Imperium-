<?php
require_once __DIR__ . '/include/db.php';
require_once __DIR__ . '/include/auth.php';

$erro = '';
$sucesso = '';

// Se já estiver logado, redireciona (opcional, mas recomendado)
if (estaLogado()) {
    header('Location: /barber/sim/html/index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome  = trim($_POST['nome'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';
    $senha2 = $_POST['senha2'] ?? '';

    if ($senha !== $senha2) {
        $erro = 'As senhas não conferem.';
    } else {
        // Verifica se email já existe
        $stmt = $pdo->prepare('SELECT id FROM usuarios WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);
        if ($stmt->fetch()) {
            $erro = 'Já existe um usuário com este email.';
        } else {
            $hash = password_hash($senha, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare(
                'INSERT INTO usuarios (nome, email, senha_hash, tipo, ativo) VALUES (:nome, :email, :hash, :tipo, 1)'
            );
            $stmt->execute([
                'nome' => $nome,
                'email' => $email,
                'hash' => $hash,
                'tipo' => 'cliente',
            ]);
            $sucesso = 'Cadastro realizado com sucesso. Você já pode fazer login.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <title>Registrar - Barbearia Imperium</title>
</head>

<body>
    <?php include __DIR__ . '/include/header.php'; ?>
    <main>
        <h1>Registrar</h1>
        <?php if ($erro): ?>
            <p style="color:red;"><?php echo htmlspecialchars($erro, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>
        <?php if ($sucesso): ?>
            <p style="color:green;"><?php echo htmlspecialchars($sucesso, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>
        <form method="post">
            <label>Nome:
                <input type="text" name="nome" required>
            </label>
            <br>
            <label>Email:
                <input type="email" name="email" required>
            </label>
            <br>
            <label>Senha:
                <input type="password" name="senha" required>
            </label>
            <br>
            <label>Confirmar Senha:
                <input type="password" name="senha2" required>
            </label>
            <br>
            <button type="submit">Registrar</button>
        </form>
    </main>
</body>

</html>