<?php
require_once __DIR__ . '/auth.php';
$usuario = usuarioAtual();
?>
<header class="site-header">
    <div class="header-inner">
        <div class="logo">
            <a href="/barber/sim/html/index.php">Barbearia Imperium</a>
        </div>

        <nav class="main-nav">
            <a href="/barber/sim/html/index.php#servicos">Serviços</a>
            <a href="/barber/sim/html/index.php#sobre">Sobre</a>
            <a href="/barber/sim/html/index.php#depoimentos">Depoimentos</a>
            <a href="/barber/sim/html/index.php#profissionais">Profissionais</a>
            <a href="/barber/sim/html/index.php#localizacao">Localização</a>
            <a href="/barber/sim/html/agendamento.php">Agendar</a>
        </nav>

        <nav class="user-nav">
            <?php if (!$usuario): ?>
                <a href="/barber/login.php">Login</a>
                <a href="/barber/registro.php">Registrar</a>
            <?php else: ?>
                <span class="user-greeting">
                    Olá, <?php echo htmlspecialchars($usuario['nome'], ENT_QUOTES, 'UTF-8'); ?>
                </span>

                <?php if ($usuario['tipo'] === 'cliente'): ?>
                    <a href="/barber/meus_agendamentos.php">Meus Cortes</a>
                <?php endif; ?>

                <?php if ($usuario['tipo'] === 'barbeiro'): ?>
                    <a href="/barber/admin.php">Admin</a>
                <?php endif; ?>

                <a href="/barber/logout.php">Sair</a>
            <?php endif; ?>
        </nav>
    </div>
</header>