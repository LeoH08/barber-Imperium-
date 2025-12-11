<?php
require_once __DIR__ . '../../../config.php';
?>

<?php
$formSuccess = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome    = trim($_POST['nome'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $tel     = trim($_POST['telefone'] ?? '');
    $assunto = trim($_POST['assunto'] ?? '');
    $msg     = trim($_POST['mensagem'] ?? '');

    if ($nome && $email && $tel && $assunto && $msg) {
        $formSuccess = true;
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contato - Barbearia Imperium</title>
    <link rel="stylesheet" href="/barber/sim/css/index.css">
    <link rel="stylesheet" href="/barber/sim/css/header.css">
    <link rel="stylesheet" href="/barber/sim/css/contatos.css">
    <script src="/barber/sim/js/main.js" defer></script>
</head>

<body>
    <?php include 'include/header.php'; ?>

    <main>
        <section class="section contact-hero">
            <div class="container contact-hero-inner">
                <h1>Entre em Contato</h1>
                <p>Tire suas dúvidas, agende pelo WhatsApp ou envie sua mensagem direto para nossa equipe.</p>
            </div>
        </section>

        <section class="section contact-cards-section">
            <div class="container">
                <div class="contact-cards-grid">
                    <article class="contact-card">
                        <div class="contact-card-icon">
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M6.6 10.8c1.1 2.1 2.9 3.9 5 5l1.7-1.8c.2-.2.5-.3.8-.2 1 .3 2 .5 3.1.5.5 0 .9.4.9.9v2.8c0 .5-.4.9-.9.9C9.9 19.8 4.2 14.1 4.2 7.1c0-.5.4-.9.9-.9h2.8c.5 0 .9.4.9.9 0 1.1.2 2.1.5 3.1.1.3 0 .6-.2.8l-1.5 1.8z" />
                            </svg>
                        </div>
                        <h2>Telefone / WhatsApp</h2>
                        <p>Telefone: (11) 91234-5678</p>
                        <p>WhatsApp: clique para falar direto com a barbearia.</p>
                        <a class="btn btn-primary" href="https://wa.me/5511912345678" target="_blank" rel="noopener">
                            Enviar mensagem
                        </a>
                    </article>

                    <article class="contact-card">
                        <div class="contact-card-icon">
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M12 2C8.7 2 6 4.7 6 8c0 4.4 6 12 6 12s6-7.6 6-12c0-3.3-2.7-6-6-6zm0 8.2c-1.2 0-2.2-1-2.2-2.2S10.8 5.8 12 5.8s2.2 1 2.2 2.2S13.2 10.2 12 10.2z" />
                            </svg>
                        </div>
                        <h2>Endereço</h2>
                        <p>Rua Imperial, 278 — Centro, São Paulo – SP</p>
                        <p class="contact-note">Próximo à Praça da República</p>
                        <a class="btn btn-secondary"
                            href="https://www.google.com/maps/search/?api=1&query=Rua+Imperial+278+Centro+Sao+Paulo"
                            target="_blank" rel="noopener">
                            Ver no mapa
                        </a>
                    </article>

                    <article class="contact-card">
                        <div class="contact-card-icon">
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M3 5c-.6 0-1 .4-1 1v12c0 .6.4 1 1 1h18c.6 0 1-.4 1-1V6c0-.6-.4-1-1-1H3zm1.4 2h15.2L12 12.7 4.4 7zM4 9.2l7.6 5.3c.2.1.5.1.8 0L20 9.2V18H4V9.2z" />
                            </svg>
                        </div>
                        <h2>E-mail</h2>
                        <p>contato@imperiumbarbearia.com</p>
                        <a class="btn btn-secondary"
                            href="mailto:contato@imperiumbarbearia.com?subject=Contato%20-%20Barbearia%20Imperium">
                            Enviar e-mail
                        </a>
                    </article>

                    <article class="contact-card">
                        <div class="contact-card-icon">
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M12 2a10 10 0 100 20 10 10 0 000-20zm.8 5H11v6l4.5 2.7.8-1.3-3.5-2.1V7z" />
                            </svg>
                        </div>
                        <h2>Horário de Funcionamento</h2>
                        <p>Segunda a Sexta: 09h às 19h</p>
                        <p>Sábado: 09h às 17h</p>
                        <p>Domingo: Fechado</p>
                    </article>
                </div>
            </div>
        </section>

        <section class="section contact-form-section">
            <div class="container">
                <div class="contact-form-wrapper">
                    <div class="contact-form-header">
                        <h2>Fale com a Imperium</h2>
                        <p>Preencha o formulário abaixo e retornaremos o mais rápido possível.</p>
                    </div>

                    <?php if ($formSuccess): ?>
                        <div class="contact-form-success">
                            Mensagem enviada com sucesso. Retornaremos em breve.
                        </div>
                    <?php endif; ?>

                    <form method="post" action="contatos.php" class="contact-form">
                        <div class="contact-form-grid">
                            <div class="form-group">
                                <label for="nome">Nome completo</label>
                                <input type="text" id="nome" name="nome" required>
                            </div>
                            <div class="form-group">
                                <label for="email">E-mail</label>
                                <input type="email" id="email" name="email" required>
                            </div>
                            <div class="form-group">
                                <label for="telefone">Telefone</label>
                                <input type="tel" id="telefone" name="telefone" required>
                            </div>
                            <div class="form-group">
                                <label for="assunto">Assunto</label>
                                <select id="assunto" name="assunto" required>
                                    <option value="">Selecione...</option>
                                    <option value="Agendamentos">Agendamentos</option>
                                    <option value="Reclamação">Reclamação</option>
                                    <option value="Sugestão">Sugestão</option>
                                    <option value="Parcerias">Parcerias</option>
                                    <option value="Outro">Outro</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="mensagem">Mensagem</label>
                            <textarea id="mensagem" name="mensagem" rows="5" required></textarea>
                        </div>

                        <div class="contact-form-actions">
                            <button type="submit" class="btn btn-primary btn-large">
                                Enviar Mensagem
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </section>

        <section class="section contact-map-section">
            <div class="container">
                <header class="section-header">
                    <h2>Como chegar até nós</h2>
                    <p>Veja nossa localização e trace sua rota até a Barbearia Imperium.</p>
                </header>

                <div class="contact-map-wrapper">
                    <iframe
                        src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3656.587471946064!2d-46.644!3d-23.583!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x0:0x0!2sImperium%20Barbearia!5e0!3m2!1spt-BR!2sbr!4v1700000000000"
                        style="border:0;" allowfullscreen="" loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade">
                    </iframe>
                </div>
            </div>
        </section>

        <section class="section contact-faq-section">
            <div class="container">
                <header class="section-header">
                    <h2>Perguntas Frequentes</h2>
                    <p>Algumas dúvidas que recebemos com frequência.</p>
                </header>

                <div class="faq-accordion">
                    <details class="faq-item">
                        <summary>Preciso agendar?</summary>
                        <p>Sim, recomendamos agendar para evitar espera e garantir o melhor atendimento.</p>
                    </details>

                    <details class="faq-item">
                        <summary>Vocês aceitam cartão?</summary>
                        <p>Sim, aceitamos cartões de crédito, débito e Pix.</p>
                    </details>

                    <details class="faq-item">
                        <summary>Posso remarcar meu horário?</summary>
                        <p>Sim, você pode remarcar até 1 hora antes do atendimento, sujeito à disponibilidade.</p>
                    </details>

                    <details class="faq-item">
                        <summary>Vocês fazem atendimento infantil?</summary>
                        <p>Sim, atendemos crianças a partir de 5 anos.</p>
                    </details>
                </div>
            </div>
        </section>

        <section class="section contact-final-cta">
            <div class="container contact-final-inner">
                <h2>Quer um visual novo? Estamos esperando por você.</h2>
                <a class="btn btn-primary btn-large" href="agendamento.php">Agendar Agora</a>
            </div>
        </section>
    </main>

    <?php include 'include/footer.php'; ?>
</body>

</html>