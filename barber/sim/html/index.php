<?php
require_once __DIR__ . '/../../config.php';
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Barbearia Imperium</title>
    <link rel="stylesheet" href="/barber/sim/css/index.css">
    <link rel="stylesheet" href="/barber/sim/css/header.css">
</head>

<body>
    <?php include 'include/header.php'; ?>

    <main>
        <!-- HERO -->
        <section class="hero section">
            <div class="container hero-inner">
                <div class="hero-text">
                    <h1>Corte de Alto Nível. Experiência Exclusiva.</h1>
                    <p>Agende seu horário online em poucos segundos.</p>
                    <a class="btn btn-primary" href="<?php echo esc($agendarUrl); ?>">Agendar Agora</a>
                </div>
                <div class="hero-image">
                    <img src="../img/barbeiro.png" alt="Barbeiro em ambiente premium">
                </div>
            </div>
        </section>

        <!-- SERVIÇOS -->
        <section class="services section" id="servicos">
            <div class="container">
                <header class="section-header">
                    <h2>Serviços em Destaque</h2>
                    <p>Escolha o serviço ideal para o seu estilo.</p>
                </header>

                <div class="services-grid">
                    <article class="service-card">
                        <img src="../img/cortem.png" alt="Corte Masculino">
                        <h3>Corte Masculino</h3>
                        <p>Duração: 30 min</p>
                        <p class="price">R$ 50,00</p>
                        <a class="btn btn-outline" href="<?php echo esc($agendarUrl); ?>">Agendar</a>
                    </article>

                    <article class="service-card">
                        <img src="https://imgs.search.brave.com/T7Aj6xuv11crWgJqfP8JB7ctn_sr-0cqI1yoijQhloc/rs:fit:860:0:0:0/g:ce/aHR0cHM6Ly9hc3Nl/dHMuaW5zdGl0dXRv/ZW1iZWxsZXplLmNv/bS9pbWFnZXMvc2l0/ZS12MDQvcHQtYnIv/Y3Vyc29zL2JhcmJl/aXJvLWVzc2VuY2lh/bC1jb3J0ZS1lLWJh/cmJhL2Nhcm91c2Vs/LzAyLW1vYmlsZS5q/cGc" alt="Barba">
                        <h3>Barba</h3>
                        <p>Duração: 20 min</p>
                        <p class="price">R$ 35,00</p>
                        <a class="btn btn-outline" href="<?php echo esc($agendarUrl); ?>">Agendar</a>
                    </article>

                    <article class="service-card">
                        <img src="../img/sobrancelha.webp" alt="Sobrancelha">
                        <h3>Sobrancelha</h3>
                        <p>Duração: 10 min</p>
                        <p class="price">R$ 20,00</p>
                        <a class="btn btn-outline" href="<?php echo esc($agendarUrl); ?>">Agendar</a>
                    </article>

                    <article class="service-card">
                        <img src="../img/corteebarba.webp" alt="Corte + Barba">
                        <h3>Corte + Barba</h3>
                        <p>Duração: 45 min</p>
                        <p class="price">R$ 75,00</p>
                        <a class="btn btn-outline" href="<?php echo esc($agendarUrl); ?>">Agendar</a>
                    </article>

                    <article class="service-card">
                        <img src="../img/premium.webp" alt="Combo Premium">
                        <h3>Combo Premium</h3>
                        <p>Duração: 60 min</p>
                        <p class="price">R$ 110,00</p>
                        <a class="btn btn-outline" href="<?php echo esc($agendarUrl); ?>">Agendar</a>
                    </article>
                </div>
            </div>
        </section>

        <!-- SOBRE A BARBEARIA -->
        <section class="about section" id="sobre">
            <div class="container about-inner">
                <div class="about-text">
                    <h2>Sobre a Barbearia Imperium</h2>
                    <p>
                        A Imperium é uma barbearia premium, focada em entregar muito mais do que um simples corte.
                        Nossos profissionais são experientes, atualizados com as últimas tendências e preparados
                        para oferecer uma experiência exclusiva, com atendimento diferenciado em um ambiente sofisticado.
                    </p>
                    <a class="btn btn-secondary" href="servicos.php">Saiba Mais</a>
                </div>
                <div class="about-image">
                    <img src="https://imgs.search.brave.com/Nng2PgWy0BfxT6d-bVZ8jfPtiZgNQHxME64um29Z0IQ/rs:fit:860:0:0:0/g:ce/aHR0cHM6Ly9jYW50/b2Vjb3IuY29tLmJy/L3dwLWNvbnRlbnQv/Z2FsbGVyeS9kZXNp/Z24tZGUtaW50ZXJp/b3Jlcy1wYXJhLWJh/cmJlYXJpYS9EZXNp/Z24tRGUtSW50ZXJp/b3Jlcy1QYXJhLUJh/cmJlYXJpYS0xNy5q/cGc" alt="Interior da Barbearia Imperium">
                </div>
            </div>
        </section>

        <!-- DEPOIMENTOS -->
        <section class="testimonials section" id="depoimentos">
            <div class="container">
                <header class="section-header">
                    <h2>O que dizem nossos clientes</h2>
                    <p>Experiências reais de quem já viveu o padrão Imperium.</p>
                </header>

                <div class="testimonials-grid">
                    <article class="testimonial-card">
                        <h3>João Silva</h3>
                        <p class="rating">★★★★★</p>
                        <p>"Melhor corte da região, atendimento excelente."</p>
                    </article>

                    <article class="testimonial-card">
                        <h3>Marcos Oliveira</h3>
                        <p class="rating">★★★★★</p>
                        <p>"Ambiente top, profissionais educados e pontuais."</p>
                    </article>

                    <article class="testimonial-card">
                        <h3>Carlos Andrade</h3>
                        <p class="rating">★★★★☆</p>
                        <p>"Experiência muito boa, recomendo o combo premium."</p>
                    </article>

                    <article class="testimonial-card">
                        <h3>Rafael Lima</h3>
                        <p class="rating">★★★★★</p>
                        <p>"Já virei cliente fiel, nunca saio insatisfeito."</p>
                    </article>
                </div>
            </div>
        </section>

        <!-- PROFISSIONAIS (RESUMO) -->
        <section class="team-preview section" id="profissionais">
            <div class="container">
                <header class="section-header">
                    <h2>Nossos Profissionais</h2>
                    <p>Conheça parte da equipe que cuida do seu visual.</p>
                </header>

                <div class="team-grid">
                    <article class="team-card">
                        <img src="../img/prof-2.png" alt="Barbeiro 1">
                        <h3>Felipe Moura</h3>
                        <p>Felipe é conhecido pela precisão no degradê e atenção aos detalhes. Profissional ágil e altamente técnico, entrega resultados impecáveis para qualquer estilo, do clássico ao mais ousado.</p>
                    </article>

                    <article class="team-card">
                        <img src="../img/prof-1.png" alt="Barbeiro 2">
                        <h3>Rafael Costa</h3>
                        <p>Rafael domina técnicas modernas de barbearia e oferece um ritual completo com foco em relaxamento e acabamento perfeito. Ideal para quem valoriza uma barba impecável e bem cuidada.</p>
                    </article>

                    <article class="team-card">
                        <img src="../img/prof-3.png" alt="Barbeiro 3">
                        <h3>Daniel Rocha</h3>
                        <p>Mestre em cortes tradicionais, João entrega um visual limpo, elegante e sofisticado. Perfeito para clientes que buscam um estilo mais formal e atemporal, com alto padrão de acabamento.</p>
                    </article>
                </div>
            </div>
        </section>

        <!-- LOCALIZAÇÃO -->
        <section class="location section" id="localizacao">
            <div class="container">
                <header class="section-header">
                    <h2>Onde estamos</h2>
                    <p>Rua m, 61 – Jardim Primavera, Coronel Fabriciano – MG</p>
                </header>

                <div class="location-map">
                    <iframe
                        src="https://www.google.com/maps/embed?pb=!1m14!1m12!1m3!1d604.9832400203586!2d-42.646723639997724!3d-19.474586361480778!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!5e0!3m2!1spt-BR!2sbr!4v1765147707064!5m2!1spt-BR!2sbr"
                        style="border:0;"
                        allowfullscreen=""
                        loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade">
                    </iframe>
                </div>
            </div>
        </section>

        <!-- HORÁRIO DE FUNCIONAMENTO -->
        <section class="hours section" id="horario">
            <div class="container">
                <header class="section-header">
                    <h2>Horário de Funcionamento</h2>
                    <p>Confira nossos dias e horários de atendimento.</p>
                </header>

                <div class="hours-wrapper">
                    <div class="hours-table">
                        <div class="hours-row">
                            <span>Segunda a Sexta</span>
                            <span>09h às 20h</span>
                        </div>
                        <div class="hours-row">
                            <span>Sábado</span>
                            <span>09h às 18h</span>
                        </div>
                        <div class="hours-row closed">
                            <span>Domingo</span>
                            <span>Fechado</span>
                        </div>
                    </div>

                    <div class="hours-highlight">
                        <p class="hours-today-title">Atendemos hoje!</p>
                        <p class="hours-today-text">
                            Agende seu horário e garanta seu atendimento no melhor horário para você.
                        </p>
                        <a class="btn btn-primary" href="<?php echo esc($agendarUrl); ?>">Agendar agora</a>
                    </div>
                </div>
            </div>
        </section>

        <!-- CHAMADA FINAL -->

    </main>

    <?php include 'include/footer.php'; ?>
</body>

</html>