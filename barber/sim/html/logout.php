<?php
require_once __DIR__ . '../../../config.php';
?>

<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// limpa array de sessão
$_SESSION = [];

// destrói o cookie de sessão, se existir
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

// encerra a sessão
session_destroy();

// redireciona para a página inicial da aplicação
header('Location: /barber/sim/html/index.php');
exit;
