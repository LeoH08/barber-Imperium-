<?php
require_once __DIR__ . '../../../config.php';
?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Serviços - Barbearia Imperium</title>
    <link rel="stylesheet" href="/barber/sim/css/index.css">
    <link rel="stylesheet" href="/barber/sim/css/header.css">
    <link rel="stylesheet" href="/barber/sim/css/servicos.css">
    <script src="/barber/sim/js/main.js" defer></script>
</head>

<body>
    <?php include 'include/header.php'; ?>

    <main>
        <!-- HERO SERVIÇOS -->
        <section class="services-hero">
            <div class="services-hero-overlay"></div>
            <div class="container services-hero-inner">
                <div class="services-hero-content">
                    <h1>Nossos Serviços</h1>
                    <p>Escolha a experiência que combina com você.</p>
                </div>
            </div>
        </section>

        <!-- GRADE DE SERVIÇOS -->
        <section class="section services-page-grid">
            <div class="container">
                <header class="section-header">
                    <h2>Experiências Imperium</h2>
                    <p>Serviços pensados para elevar o seu visual ao máximo nível.</p>
                </header>

                <div class="services-cards-grid">
                    <!-- CORTE MASCULINO -->
                    <article class="service-full-card">
                        <div class="service-full-image">
                            <img src="../img/cortem.png" alt="Corte Masculino estilo fade">
                        </div>
                        <div class="service-full-body">
                            <h3>Corte Masculino</h3>
                            <div class="service-meta">
                                <span class="duration">30 min</span>
                                <span class="price">R$ 50,00</span>
                            </div>
                            <p class="service-desc">
                                Corte moderno ou clássico, acabamento na navalha e finalização com pomada premium.
                            </p>
                            <a class="btn btn-primary" href="agendamento.php">Agendar Agora</a>
                        </div>
                    </article>

                    <!-- BARBA -->
                    <article class="service-full-card">
                        <div class="service-full-image">
                            <img src="../img/barba.webp" alt="Barbeiro alinhando barba com navalha">
                        </div>
                        <div class="service-full-body">
                            <h3>Barba</h3>
                            <div class="service-meta">
                                <span class="duration">20 min</span>
                                <span class="price">R$ 25,00</span>
                            </div>
                            <p class="service-desc">
                                Barba alinhada com navalha, toalha quente e balm hidratante.
                            </p>
                            <a class="btn btn-primary" href="agendamento.php">Agendar Agora</a>
                        </div>
                    </article>

                    <!-- SOBRANCELHA -->
                    <article class="service-full-card">
                        <div class="service-full-image">
                            <img src="../img/sobrancelha.webp" alt="Detalhe de sobrancelha masculina">
                        </div>
                        <div class="service-full-body">
                            <h3>Sobrancelha</h3>
                            <div class="service-meta">
                                <span class="duration">10 min</span>
                                <span class="price">R$ 20,00</span>
                            </div>
                            <p class="service-desc">
                                Limpeza, alinhamento natural e acabamento discreto.
                            </p>
                            <a class="btn btn-primary" href="agendamento.php">Agendar Agora</a>
                        </div>
                    </article>

                    <!-- CORTE + BARBA -->
                    <article class="service-full-card">
                        <div class="service-full-image">
                            <img src="../img/corteebarba.webp" alt="Cliente com cabelo e barba bem feitos">
                        </div>
                        <div class="service-full-body">
                            <h3>Corte + Barba</h3>
                            <div class="service-meta">
                                <span class="duration">45 min</span>
                                <span class="price">R$ 70,00</span>
                            </div>
                            <p class="service-desc">
                                Combinação clássica para visual completo em menos tempo.
                            </p>
                            <a class="btn btn-primary" href="agendamento.php">Agendar Agora</a>
                        </div>
                    </article>

                    <!-- COMBO PREMIUM -->
                    <article class="service-full-card">
                        <div class="service-full-image">
                            <img src="../img/premium.webp" alt="Combo premium em barbearia luxuosa">
                        </div>
                        <div class="service-full-body">
                            <h3>Combo Premium</h3>
                            <div class="service-meta">
                                <span class="duration">60 min</span>
                                <span class="price">R$ 120,00</span>
                            </div>
                            <p class="service-desc">
                                Corte premium + barba premium + sobrancelha + massagem capilar + finalização especial.
                            </p>
                            <a class="btn btn-primary" href="agendamento.php">Agendar Agora</a>
                        </div>
                    </article>
                </div>
            </div>
        </section>

        <!-- POR QUE ESCOLHER A IMPERIUM -->
        <section class="section why-imperium">
            <div class="container">
                <header class="section-header">
                    <h2>Por que escolher a Imperium?</h2>
                    <p>Mais do que um corte, uma experiência completa.</p>
                </header>

                <div class="why-grid">
                    <article class="why-card">
                        <div class="why-icon">★</div>
                        <h3>Profissionais Especializados</h3>
                        <p>Equipe com anos de experiência e domínio das técnicas mais modernas.</p>
                    </article>

                    <article class="why-card">
                        <div class="why-icon">◆</div>
                        <h3>Ambiente Premium</h3>
                        <p>Conforto, estilo e estrutura pensada para proporcionar uma experiência exclusiva.</p>
                    </article>

                    <article class="why-card">
                        <div class="why-icon">⚡</div>
                        <h3>Atendimento Rápido</h3>
                        <p>Pontualidade e eficiência em cada atendimento.</p>
                    </article>

                    <article class="why-card">
                        <div class="why-icon">♛</div>
                        <h3>Produtos de Qualidade</h3>
                        <p>Utilizamos marcas reconhecidas e produtos premium.</p>
                    </article>
                </div>
            </div>
        </section>

        <!-- CHAMADA FINAL -->
        <section class="section services-final-cta">
            <div class="container services-final-inner">
                <h2>Pronto para elevar seu visual ao próximo nível?</h2>
                <p>Reserve seu horário agora e viva a experiência completa Imperium.</p>
                <a class="btn btn-primary btn-large" href="agendamento.php">Agendar Agora</a>
            </div>
        </section>
    </main>

    <?php include 'include/footer.php'; ?>
</body>

</html>