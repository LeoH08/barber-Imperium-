<?php
require_once __DIR__ . '../../../config.php';
?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profissionais - Barbearia Imperium</title>
    <link rel="stylesheet" href="/barber/sim/css/index.css">
    <link rel="stylesheet" href="/barber/sim/css/header.css">
    <link rel="stylesheet" href="/barber/sim/css/profissionais.css">
    <script src="/barber/sim/js/main.js" defer></script>
</head>

<body>
    <?php include 'include/header.php'; ?>

    <main>
        <!-- HERO PROFISSIONAIS -->
        <section class="professionals-hero">
            <div class="professionals-hero-overlay"></div>
            <div class="container professionals-hero-inner">
                <div class="professionals-hero-content">
                    <h1>Nossos Profissionais</h1>
                    <p>Conheça os especialistas responsáveis pelo seu novo visual.</p>
                </div>
            </div>
        </section>

        <!-- GRID DE PROFISSIONAIS -->
        <section class="section professionals-grid-section">
            <div class="container">
                <header class="section-header">
                    <h2>Equipe Imperium</h2>
                    <p>Barbeiros selecionados, experientes e focados em excelência.</p>
                </header>

                <div class="professionals-grid">
                    <!-- Felipe Moura -->
                    <article class="professional-card">
                        <div class="professional-photo">
                            <img src="../img/prof-2.png" alt="Barbeiro Felipe Moura em pose séria com máquina de corte">
                        </div>
                        <div class="professional-body">
                            <h3>Felipe Moura</h3>
                            <p class="professional-specialty">
                                Especialista em cortes modernos, fade e navalha.
                            </p>
                            <p class="professional-experience">
                                7 anos de experiência
                            </p>
                            <p class="professional-bio">
                                Felipe é conhecido pela precisão no degradê e atenção aos detalhes.
                                Profissional ágil e altamente técnico, entrega resultados impecáveis
                                para qualquer estilo, do clássico ao mais ousado.
                            </p>
                            <a class="btn btn-primary" href="agendamento.php">Agendar com este profissional</a>
                        </div>
                    </article>

                    <!-- RAFAEL COSTA -->
                    <article class="professional-card">
                        <div class="professional-photo">
                            <img src="../img/prof-1.png" alt="Barbeiro Rafael Gomes ajustando barba de cliente">
                        </div>
                        <div class="professional-body">
                            <h3>Rafael Costa</h3>
                            <p class="professional-specialty">
                                Barba premium, alinhamento e toalha quente.
                            </p>
                            <p class="professional-experience">
                                5 anos de experiência
                            </p>
                            <p class="professional-bio">
                                Rafael domina técnicas modernas de barbearia e oferece um ritual completo
                                com foco em relaxamento e acabamento perfeito. Ideal para quem valoriza
                                uma barba impecável e bem cuidada.
                            </p>
                            <a class="btn btn-primary" href="agendamento.php">Agendar com este profissional</a>
                        </div>
                    </article>

                    <!-- Daniel Rocha -->
                    <article class="professional-card">
                        <div class="professional-photo">
                            <img src="../img/prof-3.png" alt="Barbeiro João Vitor em pose clássica com tesoura">
                        </div>
                        <div class="professional-body">
                            <h3>Daniel Rocha</h3>
                            <p class="professional-specialty">
                                Cortes clássicos, estilo executivo e penteados estruturados.
                            </p>
                            <p class="professional-experience">
                                9 anos de experiência
                            </p>
                            <p class="professional-bio">
                                Mestre em cortes tradicionais, João entrega um visual limpo, elegante
                                e sofisticado. Perfeito para clientes que buscam um estilo mais formal
                                e atemporal, com alto padrão de acabamento.
                            </p>
                            <a class="btn btn-primary" href="agendamento.php">Agendar com este profissional</a>
                        </div>
                    </article>

                    <!-- opcional: mais profissionais depois -->
                    <!-- ...existing code (mais cards, se quiser adicionar futuramente)... -->
                </div>
            </div>
        </section>

        <!-- NOSSA FILOSOFIA -->
        <section class="section professionals-philosophy">
            <div class="container">
                <div class="professionals-philosophy-inner">
                    <h2>Compromisso com Excelência</h2>
                    <p>
                        Todos os nossos barbeiros passam por treinamentos contínuos, utilizam técnicas modernas
                        e seguem rigorosos padrões de qualidade. A Imperium preza pela experiência completa:
                        atendimento, precisão e estilo. Cada cliente é tratado de forma única, com atenção ao
                        detalhe e respeito ao seu tempo.
                    </p>
                </div>
            </div>
        </section>

        <!-- CHAMADA FINAL -->
        <section class="section professionals-final-cta">
            <div class="container professionals-final-inner">
                <h2>Gostou de conhecer nossa equipe?</h2>
                <p>Escolha seu profissional favorito e agende seu horário agora mesmo.</p>
                <a class="btn btn-primary btn-large" href="agendamento.php">Agendar Agora</a>
            </div>
        </section>
    </main>

    <?php include 'include/footer.php'; ?>
</body>

</html>