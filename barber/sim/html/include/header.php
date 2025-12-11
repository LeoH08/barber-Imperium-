<?php
// Garante sessão ativa
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Define $usuario a partir da sessão ou null se não existir
$usuario = $_SESSION['usuario'] ?? null;
?>
<header class="main-header">
    <div class="container">
        <div class="header-inner">
            <a class="logo" href="/barber/sim/html/index.php">
                <img src="/barber/sim/img/logo.png" alt="Logo Barbearia Imperium">
            </a>
            <nav class="main-nav">
                <ul>
                    <li><a href="/barber/sim/html/index.php">Início</a></li>
                    <li><a href="/barber/sim/html/servicos.php">Serviços</a></li>
                    <li><a href="/barber/sim/html/profissionais.php">Profissionais</a></li>
                    <li><a href="/barber/sim/html/agendamento.php">Agendar</a></li>
                    <li><a href="/barber/sim/html/contatos.php">Contatos</a></li>
                    <?php if ($usuario): ?>
                        <li>
                            <span class="user-greeting">
                                Olá, <?php echo htmlspecialchars($usuario['nome'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
                            </span>
                        </li>

                        <?php if (($usuario['tipo'] ?? '') === 'cliente'): ?>
                            <li><a href="/barber/meus_agendamentos.php">Meus Cortes</a></li>
                        <?php endif; ?>

                        <?php if (($usuario['tipo'] ?? '') === 'barbeiro'): ?>
                            <li><a href="/barber/barbeiro.php">Painel do Barbeiro</a></li>
                        <?php endif; ?>

                        <?php if (($usuario['tipo'] ?? '') === 'admin'): ?>
                            <li><a href="/barber/admin.php">Admin</a></li>
                        <?php endif; ?>

                        <li><a href="/barber/sim/html/logout.php">Sair</a></li>
                    <?php else: ?>
                        <li><a href="/barber/sim/html/login.php">Entrar</a></li>
                        <li><a href="/barber/sim/html/registro.php">Registrar</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
    </div>
</header>