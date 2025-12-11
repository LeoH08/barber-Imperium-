<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// só admin acessa
if (empty($_SESSION['usuario']) || ($_SESSION['usuario']['tipo'] ?? '') !== 'admin') {
    header('Location: /barber/sim/html/login.php');
    exit;
}

require_once __DIR__ . '/include/db.php';
// se quiser logar ações de serviços depois:
// require_once __DIR__ . '/include/log_helper.php';

$usuarioLogado    = $_SESSION['usuario'];
$mensagemSucesso  = '';
$mensagemErro     = '';

// --- tratamento de POST: criar / editar serviço ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao      = $_POST['acao'] ?? '';
    $nome      = trim($_POST['name'] ?? '');
    $precoStr  = trim($_POST['price'] ?? '');
    $duracao   = (int)($_POST['duration_minutes'] ?? 0);
    $tipo      = trim($_POST['type'] ?? '');
    $descricao = trim($_POST['description'] ?? '');
    $icon      = trim($_POST['icon'] ?? '');
    $ativo     = isset($_POST['is_active']) ? 1 : 0;

    // converte "50,00" ou "50.00" para float
    $precoStrNorm = str_replace(['.', ','], ['', '.'], $precoStr);
    $preco        = (float)$precoStrNorm;

    if ($nome === '' || $preco <= 0 || $duracao <= 0) {
        $mensagemErro = 'Nome, preço (> 0) e duração (> 0) são obrigatórios.';
    } else {
        if ($acao === 'criar') {
            $stmtIns = $con->prepare("
                INSERT INTO services (name, price, duration_minutes, type, description, icon, is_active)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            if ($stmtIns) {
                $stmtIns->bind_param(
                    'sdisssi',
                    $nome,
                    $preco,
                    $duracao,
                    $tipo,
                    $descricao,
                    $icon,
                    $ativo
                );
                if ($stmtIns->execute()) {
                    $mensagemSucesso = 'Serviço criado com sucesso.';
                    // opcional: registrar_log(...)
                } else {
                    $mensagemErro = 'Erro ao criar serviço: ' . $stmtIns->error;
                }
                $stmtIns->close();
            } else {
                $mensagemErro = 'Erro ao preparar inserção de serviço: ' . $con->error;
            }
        } elseif ($acao === 'editar') {
            $id = (int)($_POST['id'] ?? 0);
            if ($id <= 0) {
                $mensagemErro = 'ID de serviço inválido.';
            } else {
                $stmtUpd = $con->prepare("
                    UPDATE services
                    SET name = ?, price = ?, duration_minutes = ?, type = ?, description = ?, icon = ?, is_active = ?
                    WHERE id = ?
                ");
                if ($stmtUpd) {
                    $stmtUpd->bind_param(
                        'sdisssii',
                        $nome,
                        $preco,
                        $duracao,
                        $tipo,
                        $descricao,
                        $icon,
                        $ativo,
                        $id
                    );
                    if ($stmtUpd->execute()) {
                        $mensagemSucesso = 'Serviço atualizado com sucesso.';
                        // opcional: registrar_log(...)
                    } else {
                        $mensagemErro = 'Erro ao atualizar serviço: ' . $stmtUpd->error;
                    }
                    $stmtUpd->close();
                } else {
                    $mensagemErro = 'Erro ao preparar atualização de serviço: ' . $con->error;
                }
            }
        }
    }
}

// --- filtro simples por nome ---
$filtroBusca = trim($_GET['q'] ?? '');

$sqlServ = "SELECT id, name, price, duration_minutes, type, description, icon FROM services";
$paramsS = [];
$typesS  = '';

if ($filtroBusca !== '') {
    $sqlServ .= " WHERE name LIKE ? OR type LIKE ?";
    $like = '%' . $filtroBusca . '%';
    $paramsS[] = $like;
    $paramsS[] = $like;
    $typesS   .= 'ss';
}
// se não existir coluna is_active, ordena só por nome
$sqlServ .= " ORDER BY name ASC";

$stmtS = $con->prepare($sqlServ);
if (!$stmtS) {
    die('Erro ao preparar consulta de serviços: ' . $con->error);
}
if (!empty($paramsS)) {
    $stmtS->bind_param($typesS, ...$paramsS);
}
$stmtS->execute();
$resS     = $stmtS->get_result();
$servicos = $resS->fetch_all(MYSQLI_ASSOC);
$stmtS->close();

// serviço selecionado para edição
$servicoEdicao = null;
$editId = (int)($_GET['id'] ?? 0);
if ($editId > 0) {
    foreach ($servicos as $s) {
        if ((int)$s['id'] === $editId) {
            $servicoEdicao = $s;
            break;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <title>Serviços - Admin</title>
    <link rel="stylesheet" href="/barber/sim/css/index.css">
    <link rel="stylesheet" href="/barber/sim/css/header.css">
    <style>
        body {
            background: #0f0f10;
        }

        .admin-servicos-page {
            padding: 40px 0 60px;
        }

        .admin-servicos-header h1 {
            color: #fff;
            margin-bottom: 4px;
        }

        .admin-servicos-header p {
            color: #aaa;
        }

        .flash-msg {
            margin-top: 16px;
            padding: 10px 12px;
            border-radius: 8px;
            font-size: 0.9rem;
        }

        .flash-ok {
            background: rgba(34, 197, 94, 0.12);
            border: 1px solid rgba(34, 197, 94, 0.5);
            color: #bbf7d0;
        }

        .flash-err {
            background: rgba(220, 38, 38, 0.12);
            border: 1px solid rgba(248, 113, 113, 0.5);
            color: #fecaca;
        }

        .forms-grid {
            margin-top: 20px;
            display: grid;
            grid-template-columns: minmax(0, 1.1fr) minmax(0, 1fr);
            gap: 18px;
        }

        @media (max-width:900px) {
            .forms-grid {
                grid-template-columns: 1fr;
            }
        }

        .card {
            background: #18181c;
            border-radius: 12px;
            padding: 16px 18px;
            border: 1px solid rgba(255, 255, 255, 0.06);
        }

        .card h2 {
            font-size: 1rem;
            margin-bottom: 8px;
            color: #fff;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1.4fr 1.6fr;
            gap: 10px 14px;
            margin-top: 10px;
        }

        @media (max-width:700px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
        }

        .form-field {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .form-field label {
            font-size: 0.82rem;
            color: #ccc;
        }

        .form-field input[type="text"],
        .form-field input[type="number"],
        .form-field textarea {
            padding: 7px 9px;
            border-radius: 6px;
            border: 1px solid #33343a;
            background: #111115;
            color: #f5f5f5;
            font-size: 0.9rem;
        }

        .form-field textarea {
            resize: vertical;
            min-height: 60px;
        }

        .form-inline {
            display: flex;
            align-items: center;
            gap: 6px;
            margin-top: 6px;
            font-size: 0.85rem;
            color: #ccc;
        }

        .btn-primary-small {
            padding: 7px 14px;
            border-radius: 999px;
            border: none;
            background: linear-gradient(135deg, #f4c76a, #d89a3a);
            color: #050505;
            font-size: 0.85rem;
            font-weight: 600;
            cursor: pointer;
        }

        .search-bar {
            margin-top: 24px;
            margin-bottom: 8px;
            display: flex;
            gap: 8px;
        }

        .search-bar input[type="text"] {
            flex: 1;
            padding: 7px 9px;
            border-radius: 6px;
            border: 1px solid #33343a;
            background: #111115;
            color: #f5f5f5;
            font-size: 0.9rem;
        }

        table.servicos-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 12px;
            font-size: 0.86rem;
        }

        table.servicos-table th,
        table.servicos-table td {
            padding: 8px 6px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.06);
        }

        table.servicos-table th {
            text-align: left;
            color: #e5e5e5;
            font-weight: 500;
        }

        table.servicos-table tr:nth-child(even) {
            background: rgba(255, 255, 255, 0.02);
        }

        .badge-ativo,
        .badge-inativo {
            display: inline-flex;
            padding: 2px 8px;
            border-radius: 999px;
            font-size: 0.75rem;
        }

        .badge-ativo {
            background: rgba(34, 197, 94, 0.15);
            color: #bbf7d0;
        }

        .badge-inativo {
            background: rgba(107, 114, 128, 0.4);
            color: #e5e7eb;
        }

        .btn-link {
            font-size: 0.8rem;
            color: #f4c76a;
            text-decoration: none;
        }

        .btn-link:hover {
            text-decoration: underline;
        }

        .small-muted {
            font-size: 0.8rem;
            color: #999;
        }
    </style>
</head>

<body>
    <?php include __DIR__ . '/sim/html/include/header.php'; ?>

    <main class="section admin-servicos-page">
        <div class="container">
            <header class="admin-servicos-header">
                <h1>Serviços</h1>
                <p>Gerencie os serviços oferecidos pela barbearia.</p>
            </header>

            <p>
                <a href="/barber/admin.php" class="btn-primary-small" style="text-decoration:none;display:inline-block;margin-bottom:8px;">
                    ← Voltar ao painel do admin
                </a>
            </p>

            <?php if ($mensagemSucesso): ?>
                <div class="flash-msg flash-ok">
                    <?php echo htmlspecialchars($mensagemSucesso, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>

            <?php if ($mensagemErro): ?>
                <div class="flash-msg flash-err">
                    <?php echo htmlspecialchars($mensagemErro, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>

            <div class="forms-grid">
                <!-- Criar serviço -->
                <section class="card">
                    <h2>Novo serviço</h2>
                    <form method="post">
                        <input type="hidden" name="acao" value="criar">
                        <div class="form-grid">
                            <div class="form-field">
                                <label for="novo-nome">Nome</label>
                                <input type="text" id="novo-nome" name="name" required>
                            </div>
                            <div class="form-field">
                                <label for="novo-preco">Preço (R$)</label>
                                <input type="text" id="novo-preco" name="price" required placeholder="ex: 50,00">
                            </div>
                            <div class="form-field">
                                <label for="novo-duracao">Duração (minutos)</label>
                                <input type="number" id="novo-duracao" name="duration_minutes" required min="1">
                            </div>
                            <div class="form-field">
                                <label for="novo-tipo">Tipo (ex.: cabelo, barba, combo)</label>
                                <input type="text" id="novo-tipo" name="type">
                            </div>
                            <div class="form-field">
                                <label for="novo-icon">Ícone (scissors, razor, brow, combo, crown)</label>
                                <input type="text" id="novo-icon" name="icon">
                                <span class="small-muted">Usado apenas para visual no agendamento.</span>
                            </div>
                            <div class="form-field">
                                <label for="novo-desc">Descrição</label>
                                <textarea id="novo-desc" name="description"></textarea>
                            </div>
                            <div class="form-field">
                                <label>Ativo</label>
                                <div class="form-inline">
                                    <input type="checkbox" id="novo-ativo" name="is_active" checked>
                                    <label for="novo-ativo">Serviço disponível para agendamento</label>
                                </div>
                            </div>
                        </div>
                        <div style="margin-top:10px;">
                            <button type="submit" class="btn-primary-small">Criar serviço</button>
                        </div>
                    </form>
                </section>

                <!-- Editar serviço -->
                <section class="card">
                    <h2>Editar serviço</h2>
                    <?php if (!$servicoEdicao): ?>
                        <p style="font-size:0.85rem;color:#aaa;">
                            Selecione um serviço na lista abaixo para editar (clique em “Editar”).
                        </p>
                    <?php else: ?>
                        <form method="post">
                            <input type="hidden" name="acao" value="editar">
                            <input type="hidden" name="id" value="<?php echo (int)$servicoEdicao['id']; ?>">
                            <div class="form-grid">
                                <div class="form-field">
                                    <label for="edit-nome">Nome</label>
                                    <input
                                        type="text"
                                        id="edit-nome"
                                        name="name"
                                        value="<?php echo htmlspecialchars($servicoEdicao['name'], ENT_QUOTES, 'UTF-8'); ?>"
                                        required>
                                </div>
                                <div class="form-field">
                                    <label for="edit-preco">Preço (R$)</label>
                                    <input
                                        type="text"
                                        id="edit-preco"
                                        name="price"
                                        value="<?php echo htmlspecialchars(number_format($servicoEdicao['price'], 2, ',', '.'), ENT_QUOTES, 'UTF-8'); ?>"
                                        required>
                                </div>
                                <div class="form-field">
                                    <label for="edit-duracao">Duração (minutos)</label>
                                    <input
                                        type="number"
                                        id="edit-duracao"
                                        name="duration_minutes"
                                        value="<?php echo (int)$servicoEdicao['duration_minutes']; ?>"
                                        min="1"
                                        required>
                                </div>
                                <div class="form-field">
                                    <label for="edit-tipo">Tipo</label>
                                    <input
                                        type="text"
                                        id="edit-tipo"
                                        name="type"
                                        value="<?php echo htmlspecialchars($servicoEdicao['type'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                                </div>
                                <div class="form-field">
                                    <label for="edit-icon">Ícone</label>
                                    <input
                                        type="text"
                                        id="edit-icon"
                                        name="icon"
                                        value="<?php echo htmlspecialchars($servicoEdicao['icon'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                                </div>
                                <div class="form-field">
                                    <label for="edit-desc">Descrição</label>
                                    <textarea id="edit-desc" name="description"><?php
                                                                                echo htmlspecialchars($servicoEdicao['description'] ?? '', ENT_QUOTES, 'UTF-8');
                                                                                ?></textarea>
                                </div>
                                <div class="form-field">
                                    <label>Ativo</label>
                                    <div class="form-inline">
                                        <input
                                            type="checkbox"
                                            id="edit-ativo"
                                            name="is_active"
                                            <?php echo !empty($servicoEdicao['is_active']) ? 'checked' : ''; ?>>
                                        <label for="edit-ativo">Serviço disponível para agendamento</label>
                                    </div>
                                </div>
                            </div>
                            <div style="margin-top:10px;">
                                <button type="submit" class="btn-primary-small">Salvar alterações</button>
                            </div>
                        </form>
                    <?php endif; ?>
                </section>
            </div>

            <!-- Lista de serviços -->
            <section style="margin-top:28px;">
                <form method="get" class="search-bar">
                    <input
                        type="text"
                        name="q"
                        placeholder="Buscar por nome ou tipo..."
                        value="<?php echo htmlspecialchars($filtroBusca, ENT_QUOTES, 'UTF-8'); ?>">
                    <button class="btn-primary-small" type="submit">Buscar</button>
                </form>

                <?php if (empty($servicos)): ?>
                    <p style="margin-top:16px;color:#ccc;">Nenhum serviço encontrado.</p>
                <?php else: ?>
                    <table class="servicos-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nome</th>
                                <th>Tipo</th>
                                <th>Preço</th>
                                <th>Duração</th>
                                <th>Status</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($servicos as $s): ?>
                                <tr>
                                    <td>#<?php echo (int)$s['id']; ?></td>
                                    <td><?php echo htmlspecialchars($s['name'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($s['type'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td>R$ <?php echo number_format($s['price'], 2, ',', '.'); ?></td>
                                    <td><?php echo (int)$s['duration_minutes']; ?> min</td>
                                    <td>
                                        <!-- Como a coluna is_active ainda não existe, consideramos tudo como Ativo -->
                                        <span class="badge-ativo">Ativo</span>
                                    </td>
                                    <td>
                                        <a class="btn-link" href="/barber/admin_servicos.php?id=<?php echo (int)$s['id']; ?>">
                                            Editar
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </section>
        </div>
    </main>

    <?php include __DIR__ . '/sim/html/include/footer.php'; ?>
</body>

</html>