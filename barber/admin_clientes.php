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
require_once __DIR__ . '/include/log_helper.php';

$usuarioLogado = $_SESSION['usuario'];
$mensagemSucesso = '';
$mensagemErro    = '';

// --- tratamento de POST: criar / editar cliente ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao   = $_POST['acao'] ?? '';
    $nome   = trim($_POST['nome'] ?? '');
    $email  = trim($_POST['email'] ?? '');
    $ativo  = isset($_POST['ativo']) ? 1 : 0;
    $senha  = trim($_POST['senha'] ?? '');

    if ($nome === '' || $email === '') {
        $mensagemErro = 'Nome e e-mail são obrigatórios.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $mensagemErro = 'Informe um e-mail válido.';
    } else {
        if ($acao === 'criar') {
            // verifica duplicidade de e-mail
            $stmt = $con->prepare("SELECT id FROM usuarios WHERE email = ? LIMIT 1");
            if ($stmt) {
                $stmt->bind_param('s', $email);
                $stmt->execute();
                $stmt->store_result();
                if ($stmt->num_rows > 0) {
                    $mensagemErro = 'Já existe um usuário com esse e-mail.';
                }
                $stmt->close();
            }

            if ($mensagemErro === '') {
                if ($senha === '' || strlen($senha) < 6) {
                    $mensagemErro = 'Informe uma senha com pelo menos 6 caracteres para o novo cliente.';
                } else {
                    $hash = password_hash($senha, PASSWORD_DEFAULT);
                    $tipo = 'cliente';

                    $stmtIns = $con->prepare(
                        "INSERT INTO usuarios (nome, email, senha_hash, tipo, ativo)
                         VALUES (?, ?, ?, ?, ?)"
                    );
                    if ($stmtIns) {
                        $stmtIns->bind_param('ssssi', $nome, $email, $hash, $tipo, $ativo);
                        if ($stmtIns->execute()) {
                            $novoId = $stmtIns->insert_id;
                            $mensagemSucesso = 'Cliente criado com sucesso.';

                            // Log
                            $desc = sprintf(
                                'Admin criou cliente #%d - Nome: "%s", E-mail: "%s", Ativo: %s',
                                $novoId,
                                $nome,
                                $email,
                                $ativo ? 'sim' : 'não'
                            );
                            registrar_log($con, 'criar_cliente', $desc);
                        } else {
                            $mensagemErro = 'Erro ao criar cliente: ' . $stmtIns->error;
                        }
                        $stmtIns->close();
                    } else {
                        $mensagemErro = 'Erro ao preparar inserção de cliente: ' . $con->error;
                    }
                }
            }
        } elseif ($acao === 'editar') {
            $id = (int)($_POST['id'] ?? 0);
            if ($id <= 0) {
                $mensagemErro = 'ID de cliente inválido.';
            } else {
                // verifica se o e-mail já pertence a outro usuário
                $stmt = $con->prepare("SELECT id FROM usuarios WHERE email = ? AND id <> ? LIMIT 1");
                if ($stmt) {
                    $stmt->bind_param('si', $email, $id);
                    $stmt->execute();
                    $stmt->store_result();
                    if ($stmt->num_rows > 0) {
                        $mensagemErro = 'Já existe outro usuário com esse e-mail.';
                    }
                    $stmt->close();
                }

                if ($mensagemErro === '') {
                    if ($senha !== '') {
                        if (strlen($senha) < 6) {
                            $mensagemErro = 'A nova senha deve ter pelo menos 6 caracteres.';
                        } else {
                            $hash = password_hash($senha, PASSWORD_DEFAULT);
                            $stmtUpd = $con->prepare(
                                "UPDATE usuarios
                                 SET nome = ?, email = ?, senha_hash = ?, ativo = ?
                                 WHERE id = ? AND tipo = 'cliente'"
                            );
                            if ($stmtUpd) {
                                $stmtUpd->bind_param('sssii', $nome, $email, $hash, $ativo, $id);
                                if ($stmtUpd->execute()) {
                                    $mensagemSucesso = 'Cliente atualizado com sucesso (com nova senha).';

                                    // Log
                                    $desc = sprintf(
                                        'Admin editou cliente #%d - Nome: "%s", E-mail: "%s", Ativo: %s (senha alterada)',
                                        $id,
                                        $nome,
                                        $email,
                                        $ativo ? 'sim' : 'não'
                                    );
                                    registrar_log($con, 'editar_cliente', $desc);
                                } else {
                                    $mensagemErro = 'Erro ao atualizar cliente: ' . $stmtUpd->error;
                                }
                                $stmtUpd->close();
                            } else {
                                $mensagemErro = 'Erro ao preparar atualização de cliente: ' . $con->error;
                            }
                        }
                    } else {
                        // sem troca de senha
                        $stmtUpd = $con->prepare(
                            "UPDATE usuarios
                             SET nome = ?, email = ?, ativo = ?
                             WHERE id = ? AND tipo = 'cliente'"
                        );
                        if ($stmtUpd) {
                            $stmtUpd->bind_param('ssii', $nome, $email, $ativo, $id);
                            if ($stmtUpd->execute()) {
                                $mensagemSucesso = 'Cliente atualizado com sucesso.';

                                // Log
                                $desc = sprintf(
                                    'Admin editou cliente #%d - Nome: "%s", E-mail: "%s", Ativo: %s',
                                    $id,
                                    $nome,
                                    $email,
                                    $ativo ? 'sim' : 'não'
                                );
                                registrar_log($con, 'editar_cliente', $desc);
                            } else {
                                $mensagemErro = 'Erro ao atualizar cliente: ' . $stmtUpd->error;
                            }
                            $stmtUpd->close();
                        } else {
                            $mensagemErro = 'Erro ao preparar atualização de cliente: ' . $con->error;
                        }
                    }
                }
            }
        }
    }
}

// --- filtro simples por nome/email ---
$filtroBusca = trim($_GET['q'] ?? '');

$sqlClientes = "SELECT id, nome, email, ativo FROM usuarios WHERE tipo = 'cliente'";
$paramsC = [];
$typesC  = '';

if ($filtroBusca !== '') {
    $sqlClientes .= " AND (nome LIKE ? OR email LIKE ?)";
    $like = '%' . $filtroBusca . '%';
    $paramsC[] = $like;
    $paramsC[] = $like;
    $typesC   .= 'ss';
}
$sqlClientes .= " ORDER BY nome ASC LIMIT 200";

$stmtC = $con->prepare($sqlClientes);
if (!$stmtC) {
    die('Erro ao preparar consulta de clientes: ' . $con->error);
}

if (!empty($paramsC)) {
    $stmtC->bind_param($typesC, ...$paramsC);
}
$stmtC->execute();
$resC     = $stmtC->get_result();
$clientes = $resC->fetch_all(MYSQLI_ASSOC);
$stmtC->close();

// cliente selecionado para edição (via GET id)
$clienteEdicao = null;
$editId = (int)($_GET['id'] ?? 0);
if ($editId > 0) {
    foreach ($clientes as $c) {
        if ((int)$c['id'] === $editId) {
            $clienteEdicao = $c;
            break;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <title>Clientes - Admin</title>
    <link rel="stylesheet" href="/barber/sim/css/index.css">
    <link rel="stylesheet" href="/barber/sim/css/header.css">
    <style>
        body {
            background: #0f0f10;
        }

        .admin-clientes-page {
            padding: 40px 0 60px;
        }

        .admin-clientes-header h1 {
            color: #fff;
            margin-bottom: 4px;
        }

        .admin-clientes-header p {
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

        @media (max-width: 900px) {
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

        @media (max-width: 700px) {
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
        .form-field input[type="email"],
        .form-field input[type="password"] {
            padding: 7px 9px;
            border-radius: 6px;
            border: 1px solid #33343a;
            background: #111115;
            color: #f5f5f5;
            font-size: 0.9rem;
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

        table.clientes-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 12px;
            font-size: 0.86rem;
        }

        table.clientes-table th,
        table.clientes-table td {
            padding: 8px 6px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.06);
        }

        table.clientes-table th {
            text-align: left;
            color: #e5e5e5;
            font-weight: 500;
        }

        table.clientes-table tr:nth-child(even) {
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
    </style>
</head>

<body>
    <?php include __DIR__ . '/sim/html/include/header.php'; ?>

    <main class="section admin-clientes-page">
        <div class="container">
            <header class="admin-clientes-header">
                <h1>Clientes</h1>
                <p>Gerencie o cadastro de clientes da barbearia.</p>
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
                <!-- Form de criação de cliente -->
                <section class="card">
                    <h2>Novo cliente</h2>
                    <form method="post">
                        <input type="hidden" name="acao" value="criar">
                        <div class="form-grid">
                            <div class="form-field">
                                <label for="novo-nome">Nome</label>
                                <input type="text" id="novo-nome" name="nome" required>
                            </div>
                            <div class="form-field">
                                <label for="novo-email">E-mail</label>
                                <input type="email" id="novo-email" name="email" required>
                            </div>
                            <div class="form-field">
                                <label for="novo-senha">Senha</label>
                                <input type="password" id="novo-senha" name="senha" required placeholder="mínimo 6 caracteres">
                            </div>
                            <div class="form-field">
                                <label>Ativo</label>
                                <div class="form-inline">
                                    <input type="checkbox" id="novo-ativo" name="ativo" checked>
                                    <label for="novo-ativo">Cliente ativo</label>
                                </div>
                            </div>
                        </div>
                        <div style="margin-top: 10px;">
                            <button type="submit" class="btn-primary-small">Criar cliente</button>
                        </div>
                    </form>
                </section>

                <!-- Form de edição de cliente -->
                <section class="card">
                    <h2>Editar cliente</h2>
                    <?php if (!$clienteEdicao): ?>
                        <p style="font-size:0.85rem;color:#aaa;">
                            Selecione um cliente na lista abaixo para editar (clique em “Editar”).
                        </p>
                    <?php else: ?>
                        <form method="post">
                            <input type="hidden" name="acao" value="editar">
                            <input type="hidden" name="id" value="<?php echo (int)$clienteEdicao['id']; ?>">
                            <div class="form-grid">
                                <div class="form-field">
                                    <label for="edit-nome">Nome</label>
                                    <input
                                        type="text"
                                        id="edit-nome"
                                        name="nome"
                                        value="<?php echo htmlspecialchars($clienteEdicao['nome'], ENT_QUOTES, 'UTF-8'); ?>"
                                        required>
                                </div>
                                <div class="form-field">
                                    <label for="edit-email">E-mail</label>
                                    <input
                                        type="email"
                                        id="edit-email"
                                        name="email"
                                        value="<?php echo htmlspecialchars($clienteEdicao['email'], ENT_QUOTES, 'UTF-8'); ?>"
                                        required>
                                </div>
                                <div class="form-field">
                                    <label for="edit-senha">Nova senha (opcional)</label>
                                    <input
                                        type="password"
                                        id="edit-senha"
                                        name="senha"
                                        placeholder="Deixe em branco para manter a atual">
                                </div>
                                <div class="form-field">
                                    <label>Ativo</label>
                                    <div class="form-inline">
                                        <input
                                            type="checkbox"
                                            id="edit-ativo"
                                            name="ativo"
                                            <?php echo !empty($clienteEdicao['ativo']) ? 'checked' : ''; ?>>
                                        <label for="edit-ativo">Cliente ativo</label>
                                    </div>
                                </div>
                            </div>
                            <div style="margin-top: 10px;">
                                <button type="submit" class="btn-primary-small">Salvar alterações</button>
                            </div>
                        </form>
                    <?php endif; ?>
                </section>
            </div>

            <!-- Lista de clientes -->
            <section style="margin-top: 28px;">
                <form method="get" class="search-bar">
                    <input
                        type="text"
                        name="q"
                        placeholder="Buscar por nome ou e-mail..."
                        value="<?php echo htmlspecialchars($filtroBusca, ENT_QUOTES, 'UTF-8'); ?>">
                    <button class="btn-primary-small" type="submit">Buscar</button>
                </form>

                <?php if (empty($clientes)): ?>
                    <p style="margin-top:16px;color:#ccc;">Nenhum cliente encontrado.</p>
                <?php else: ?>
                    <table class="clientes-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nome</th>
                                <th>E-mail</th>
                                <th>Status</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($clientes as $c): ?>
                                <tr>
                                    <td>#<?php echo (int)$c['id']; ?></td>
                                    <td><?php echo htmlspecialchars($c['nome'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($c['email'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td>
                                        <?php if (!empty($c['ativo'])): ?>
                                            <span class="badge-ativo">Ativo</span>
                                        <?php else: ?>
                                            <span class="badge-inativo">Inativo</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a class="btn-link" href="/barber/admin_clientes.php?id=<?php echo (int)$c['id']; ?>">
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