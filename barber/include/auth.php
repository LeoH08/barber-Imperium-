<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db.php';

// Retorna usuário logado ou null
function usuarioAtual()
{
    return $_SESSION['usuario'] ?? null;
}

// Usuário está logado?
function estaLogado(): bool
{
    return usuarioAtual() !== null;
}

// Tenta efetuar login
function login($email, $senha)
{
    global $pdo;

    $stmt = $pdo->prepare('SELECT * FROM usuarios WHERE email = :email AND ativo = 1 LIMIT 1');
    $stmt->execute(['email' => $email]);
    $user = $stmt->fetch();

    if (!$user) {
        return false;
    }

    if (!password_verify($senha, $user['senha_hash'])) {
        return false;
    }

    $_SESSION['usuario'] = [
        'id'   => $user['id'],
        'nome' => $user['nome'],
        'email' => $user['email'],
        'tipo' => $user['tipo'],
    ];

    return true;
}

function logout()
{
    $_SESSION = [];
    session_destroy();
}

// Verificações de permissão
function exigirLogin()
{
    if (!usuarioAtual()) {
        header('Location: /barber/login.php');
        exit;
    }
}

function exigirCliente()
{
    $u = usuarioAtual();
    if (!$u || $u['tipo'] !== 'cliente') {
        header('Location: /barber/login.php');
        exit;
    }
}

function exigirBarbeiro()
{
    $u = usuarioAtual();
    if (!$u || $u['tipo'] !== 'barbeiro') {
        header('Location: /barber/login.php');
        exit;
    }
}
