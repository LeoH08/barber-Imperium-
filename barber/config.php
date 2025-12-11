<?php
// -------- CONFIG GERAL / AMBIENTE --------

// Ambiente: defina APP_ENV=production no servidor quando for pra produção
define('APP_ENV', getenv('APP_ENV') ?: 'development'); // 'production' recomendado
define('CSRF_TOKEN_KEY', 'csrf_token_v1');
define('RATE_LIMIT_DIR', sys_get_temp_dir() . '/rate_limit_barber');
@mkdir(RATE_LIMIT_DIR, 0700, true);

date_default_timezone_set('America/Sao_Paulo');


// -------- SESSÃO SEGURA --------

function session_start_secure(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on')
            || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');

        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'domain'   => null,
            'secure'   => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        session_start();
    }
}

// iniciar sessão imediatamente ao incluir config.php
session_start_secure();


// -------- HEADERS DE SEGURANÇA --------

function send_security_headers(): void
{
    header_remove('X-Powered-By');

    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: no-referrer-when-downgrade');

    header(
        "Content-Security-Policy: "
            . "default-src 'self'; "
            . "img-src 'self' data: https:; "
            . "style-src 'self' 'unsafe-inline' https:; "
            . "script-src 'self' https://cdn.jsdelivr.net https:; "
            . "frame-src 'self' https://www.google.com https://www.google.com.br; "
    );

    // HSTS apenas em produção + HTTPS
    if (APP_ENV === 'production' && (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on')) {
        header("Strict-Transport-Security: max-age=31536000; includeSubDomains; preload");
    }
}

// enviar headers ao incluir config.php
send_security_headers();


// -------- HELPERS DE ESCAPE / SANITIZAÇÃO --------

function esc(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function sanitize_input($value)
{
    if (is_string($value)) {
        $v = trim($value);
        $v = filter_var($v, FILTER_UNSAFE_RAW, FILTER_FLAG_STRIP_LOW);
        return $v;
    }
    return $value;
}

function normalize_email(?string $email): ?string
{
    if (!$email) return null;
    $email = filter_var($email, FILTER_SANITIZE_EMAIL);
    return filter_var($email, FILTER_VALIDATE_EMAIL) ?: null;
}


// -------- CSRF --------

function csrf_get_token(): string
{
    if (empty($_SESSION[CSRF_TOKEN_KEY]) || !is_array($_SESSION[CSRF_TOKEN_KEY])) {
        $_SESSION[CSRF_TOKEN_KEY] = [
            'value'      => bin2hex(random_bytes(32)),
            'created_at' => time(),
        ];
    }
    return $_SESSION[CSRF_TOKEN_KEY]['value'];
}

function csrf_validate(string $tokenFromRequest): bool
{
    if (empty($_SESSION[CSRF_TOKEN_KEY]['value'])) {
        return false;
    }
    $valid = hash_equals($_SESSION[CSRF_TOKEN_KEY]['value'], $tokenFromRequest);
    // if ($valid) { unset($_SESSION[CSRF_TOKEN_KEY]); } // opcional
    return $valid;
}

function csrf_input_field(): string
{
    $token = csrf_get_token();
    return '<input type="hidden" name="_csrf" value="' . esc($token) . '">';
}


// -------- RATE LIMIT --------

function rate_limit_check(string $key, int $maxAttempts = 5, int $decaySeconds = 300): array
{
    $file = RATE_LIMIT_DIR . '/rl_' . preg_replace('/[^a-z0-9_\-]/i', '_', $key) . '.json';
    $now  = time();

    $data = ['timestamps' => []];
    if (file_exists($file)) {
        $content = @file_get_contents($file);
        if ($content !== false) {
            $decoded = json_decode($content, true);
            if (is_array($decoded) && isset($decoded['timestamps'])) {
                $data = $decoded;
            }
        }
    }

    $windowStart = $now - $decaySeconds;
    $timestamps  = array_filter($data['timestamps'], function ($t) use ($windowStart) {
        return ($t >= $windowStart);
    });

    $attempts  = count($timestamps);
    $allowed   = ($attempts < $maxAttempts);
    $remaining = max(0, $maxAttempts - $attempts);

    if (!$allowed) {
        $retry_after = ($timestamps ? (min($timestamps) + $decaySeconds - $now) : $decaySeconds);
        return ['allowed' => false, 'remaining' => 0, 'retry_after' => max(0, $retry_after)];
    }

    $timestamps[]       = $now;
    $data['timestamps'] = $timestamps;
    $tmp                = $file . '.tmp';
    @file_put_contents($tmp, json_encode($data));
    @rename($tmp, $file);

    $remaining = max(0, $maxAttempts - count($timestamps));
    return ['allowed' => true, 'remaining' => $remaining, 'retry_after' => 0];
}


// -------- AUTH HELPERS --------

function is_user_logged(): bool
{
    if (empty($_SESSION['usuario']) || !is_array($_SESSION['usuario'])) {
        return false;
    }
    $u = $_SESSION['usuario'];
    if (empty($u['id']) || !is_numeric($u['id'])) {
        return false;
    }
    if (!empty($u['user_agent']) && $u['user_agent'] !== ($_SERVER['HTTP_USER_AGENT'] ?? '')) {
        // política opcional: return false;
    }
    return true;
}

function require_auth(string $loginPath = '/barber/sim/html/login.php'): void
{
    if (!is_user_logged()) {
        header('Location: ' . $loginPath);
        exit;
    }
}

function session_login_user(array $userData): void
{
    session_regenerate_id(true);

    $_SESSION['usuario'] = [
        'id'         => (int)($userData['id'] ?? 0),
        'name'       => $userData['name'] ?? '',
        'role'       => $userData['role'] ?? 'user',
        'logged_at'  => time(),
        'ip'         => $_SERVER['REMOTE_ADDR'] ?? '',
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
    ];
}

function session_logout(): void
{
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params["path"],
            $params["domain"],
            $params["secure"],
            $params["httponly"]
        );
    }
    session_destroy();
}


// -------- LÓGICA ESPECÍFICA DO SEU SITE --------

// Decide o link de agendamento conforme login (mantendo o que você já usa)
$usuario    = $_SESSION['usuario'] ?? null;
$agendarUrl = $usuario ? '/barber/sim/html/agendamento.php' : '/barber/sim/html/login.php';

// Em páginas com formulário POST, lembre de usar csrf_input_field() no form
// e csrf_validate($_POST['_csrf'] ?? '') no processamento.
