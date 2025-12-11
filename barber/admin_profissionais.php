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

$usuarioLogado   = $_SESSION['usuario'];
$mensagemSucesso = '';
$mensagemErro    = '';

// --- carrega barbeiros (usuarios tipo barbeiro) para vincular ---
$usuariosBarbeiros = [];
$resUB = $con->query("SELECT id, nome, email FROM usuarios WHERE tipo = 'barbeiro' ORDER BY nome");
if ($resUB) {
    $usuariosBarbeiros = $resUB->fetch_all(MYSQLI_ASSOC);
}

// --- POST: criar / editar profissional ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao      = $_POST['acao'] ?? '';
    $usuarioId = (int)($_POST['usuario_id'] ?? 0);
    $nome      = trim($_POST['name'] ?? '');
    $especial  = trim($_POST['specialty'] ?? '');
    $expAnos   = (int)($_POST['experience_years'] ?? 0);
    $bio       = trim($_POST['bio'] ?? '');
    $recom     = isset($_POST['is_recommended']) ? 1 : 0;

    if ($usuarioId <= 0 || $nome === '') {
        $mensagemErro = 'Selecione um usuário barbeiro e informe o nome do profissional.';
    } else {
        // garante que usuario_id é barbeiro
        $stmtChk = $con->prepare("SELECT nome FROM usuarios WHERE id = ? AND tipo = 'barbeiro' LIMIT 1");
        if ($stmtChk) {
            $stmtChk->bind_param('i', $usuarioId);
            $stmtChk->execute();
            $stmtChk->store_result();
            if ($stmtChk->num_rows === 0) {
                $mensagemErro = 'Usuário selecionado não é um barbeiro válido.';
            }
            $stmtChk->close();
        }

        if ($mensagemErro === '') {
            if ($acao === 'criar') {
                $stmtIns = $con->prepare("
                    INSERT INTO professionals (usuario_id, name, specialty, experience_years, bio, is_recommended)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                if ($stmtIns) {
                    $stmtIns->bind_param(
                        'issisi',
                        $usuarioId,
                        $nome,
                        $especial,
                        $expAnos,
                        $bio,
                        $recom
                    );
                    if ($stmtIns->execute()) {
                        $mensagemSucesso = 'Profissional cadastrado com sucesso.';
                    } else {
                        $mensagemErro = 'Erro ao cadastrar profissional: ' . $stmtIns->error;
                    }
                    $stmtIns->close();
                } else {
                    $mensagemErro = 'Erro ao preparar inserção de profissional: ' . $con->error;
                }
            } elseif ($acao === 'editar') {
                $id = (int)($_POST['id'] ?? 0);
                if ($id <= 0) {
                    $mensagemErro = 'ID de profissional inválido.';
                } else {
                    $stmtUpd = $con->prepare("
                        UPDATE professionals
                           SET usuario_id = ?, name = ?, specialty = ?, experience_years = ?, bio = ?, is_recommended = ?
                         WHERE id = ?
                    ");
                    if ($stmtUpd) {
                        $stmtUpd->bind_param(
                            'issisii',
                            $usuarioId,
                            $nome,
                            $especial,
                            $expAnos,
                            $bio,
                            $recom,
                            $id
                        );
                        if ($stmtUpd->execute()) {
                            $mensagemSucesso = 'Profissional atualizado com sucesso.';
                        } else {
                            $mensagemErro = 'Erro ao atualizar profissional: ' . $stmtUpd->error;
                        }
                        $stmtUpd->close();
                    } else {
                        $mensagemErro = 'Erro ao preparar atualização de profissional: ' . $con->error;
                    }
                }
            }
        }
    }
}

// --- filtro simples por nome ---
$filtroBusca = trim($_GET['q'] ?? '');

$sqlProf = "
    SELECT p.id,
           p.usuario_id,
           p.name,
           p.specialty,
           p.experience_years,
           p.bio,
           p.is_recommended,
           u.nome  AS usuario_nome,
           u.email AS usuario_email
      FROM professionals p
 LEFT JOIN usuarios u ON u.id = p.usuario_id
";
$paramsP = [];
$typesP  = '';

if ($filtroBusca !== '') {
    $sqlProf .= " WHERE p.name LIKE ? OR p.specialty LIKE ? ";
    $like = '%' . $filtroBusca . '%';
    $paramsP[] = $like;
    $paramsP[] = $like;
    $typesP   .= 'ss';
}
$sqlProf .= " ORDER BY p.is_recommended DESC, p.name ASC";

$stmtP = $con->prepare($sqlProf);
if (!$stmtP) {
    die('Erro ao preparar consulta de profissionais: ' . $con->error);
}
if (!empty($paramsP)) {
    $stmtP->bind_param($typesP, ...$paramsP);
}
$stmtP->execute();
$resP        = $stmtP->get_result();
$profissionais = $resP->fetch_all(MYSQLI_ASSOC);
$stmtP->close();

// profissional selecionado para edição
$profEdicao = null;
$editId = (int)($_GET['id'] ?? 0);
if ($editId > 0) {
    foreach ($profissionais as $p) {
        if ((int)$p['id'] === $editId) {
            $profEdicao = $p;
            break;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Profissionais - Admin</title>
    <link rel="stylesheet" href="/barber/sim/css/index.css">
    <link rel="stylesheet" href="/barber/sim/css/header.css">
    <style>
        body { background:#0f0f10; }
        .admin-prof-page { padding:40px 0 60px; }
        .admin-prof-header h1 { color:#fff; margin-bottom:4px; }
        .admin-prof-header p  { color:#aaa; }

        .flash-msg {
            margin-top:16px;
            padding:10px 12px;
            border-radius:8px;
            font-size:0.9rem;
        }
        .flash-ok {
            background:rgba(34,197,94,0.12);
            border:1px solid rgba(34,197,94,0.5);
            color:#bbf7d0;
        }
        .flash-err {
            background:rgba(220,38,38,0.12);
            border:1px solid rgba(248,113,113,0.5);
            color:#fecaca;
        }

        .forms-grid {
            margin-top:20px;
            display:grid;
            grid-template-columns:minmax(0,1.1fr) minmax(0,1fr);
            gap:18px;
        }
        @media (max-width:900px) {
            .forms-grid { grid-template-columns:1fr; }
        }

        .card {
            background:#18181c;
            border-radius:12px;
            padding:16px 18px;
            border:1px solid rgba(255,255,255,0.06);
        }
        .card h2 {
            font-size:1rem;
            margin-bottom:8px;
            color:#fff;
        }

        .form-grid {
            display:grid;
            grid-template-columns:1.4fr 1.6fr;
            gap:10px 14px;
            margin-top:10px;
        }
        @media (max-width:700px) {
            .form-grid { grid-template-columns:1fr; }
        }

        .form-field {
            display:flex;
            flex-direction:column;
            gap:4px;
        }
        .form-field label {
            font-size:0.82rem;
            color:#ccc;
        }
        .form-field input[type="text"],
        .form-field input[type="number"],
        .form-field select,
        .form-field textarea {
            padding:7px 9px;
            border-radius:6px;
            border:1px solid #33343a;
            background:#111115;
            color:#f5f5f5;
            font-size:0.9rem;
        }
        .form-field textarea {
            resize:vertical;
            min-height:60px;
        }
        .form-inline {
            display:flex;
            align-items:center;
            gap:6px;
            margin-top:6px;
            font-size:0.85rem;
            color:#ccc;
        }

        .btn-primary-small {
            padding:7px 14px;
            border-radius:999px;
            border:none;
            background:linear-gradient(135deg,#f4c76a,#d89a3a);
            color:#050505;
            font-size:0.85rem;
            font-weight:600;
            cursor:pointer;
        }

        .search-bar {
            margin-top:24px;
            margin-bottom:8px;
            display:flex;
            gap:8px;
        }
        .search-bar input[type="text"] {
            flex:1;
            padding:7px 9px;
            border-radius:6px;
            border:1px solid #33343a;
            background:#111115;
            color:#f5f5f5;
            font-size:0.9rem;
        }

        table.prof-table {
            width:100%;
            border-collapse:collapse;
            margin-top:12px;
            font-size:0.86rem;
        }
        table.prof-table th,
        table.prof-table td {
            padding:8px 6px;
            border-bottom:1px solid rgba(255,255,255,0.06);
        }
        table.prof-table th {
            text-align:left;
            color:#e5e5e5;
            font-weight:500;
        }
        table.prof-table tr:nth-child(even) {
            background:rgba(255,255,255,0.02);
        }

        .badge-rec {
            display:inline-flex;
            padding:2px 8px;
            border-radius:999px;
            font-size:0.75rem;
            background:rgba(251,191,36,0.15);
            color:#facc15;
        }

        .btn-link {
            font-size:0.8rem;
            color:#f4c76a;
            text-decoration:none;
        }
        .btn-link:hover { text-decoration:underline; }

        .small-muted {
            font-size:0.8rem;
            color:#999;
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/sim/html/include/header.php'; ?>

    <main class="section admin-prof-page">
        <div class="container">
            <header class="admin-prof-header">
                <h1>Profissionais</h1>
                <p>Gerencie o cadastro dos barbeiros da barbearia.</p>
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
                <!-- Criar profissional -->
                <section class="card">
                    <h2>Novo profissional</h2>
                    <form method="post">
                        <input type="hidden" name="acao" value="criar">
                        <div class="form-grid">
                            <div class="form-field">
                                <label for="novo-usuario">Usuário (barbeiro)</label>
                                <select id="novo-usuario" name="usuario_id" required>
                                    <option value="">Selecione...</option>
                                    <?php foreach ($usuariosBarbeiros as $u): ?>
                                        <option value="<?php echo (int)$u['id']; ?>">
                                            <?php echo htmlspecialchars($u['nome'] . ' - ' . $u['email'], ENT_QUOTES, 'UTF-8'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <span class="small-muted">Este usuário fará login como barbeiro e verá esta agenda.</span>
                            </div>
                            <div class="form-field">
                                <label for="novo-nome">Nome exibido</label>
                                <input type="text" id="novo-nome" name="name" required>
                            </div>
                            <div class="form-field">
                                <label for="novo-especial">Especialidade</label>
                                <input type="text" id="novo-especial" name="specialty" placeholder="Degradê, barba, cortes clássicos...">
                            </div>
                            <div class="form-field">
                                <label for="novo-exp">Anos de experiência</label>
                                <input type="number" id="novo-exp" name="experience_years" min="0" value="0">
                            </div>
                            <div class="form-field">
                                <label for="novo-bio">Bio (breve apresentação)</label>
                                <textarea id="novo-bio" name="bio"></textarea>
                            </div>
                            <div class="form-field">
                                <label>Destaque na home</label>
                                <div class="form-inline">
                                    <input type="checkbox" id="novo-rec" name="is_recommended">
                                    <label for="novo-rec">Marcar como profissional recomendado</label>
                                </div>
                            </div>
                        </div>
                        <div style="margin-top:10px;">
                            <button type="submit" class="btn-primary-small">Criar profissional</button>
                        </div>
                    </form>
                </section>

                <!-- Editar profissional -->
                <section class="card">
                    <h2>Editar profissional</h2>
                    <?php if (!$profEdicao): ?>
                        <p style="font-size:0.85rem;color:#aaa;">
                            Selecione um profissional na lista abaixo para editar (clique em “Editar”).
                        </p>
                    <?php else: ?>
                        <form method="post">
                            <input type="hidden" name="acao" value="editar">
                            <input type="hidden" name="id" value="<?php echo (int)$profEdicao['id']; ?>">
                            <div class="form-grid">
                                <div class="form-field">
                                    <label for="edit-usuario">Usuário (barbeiro)</label>
                                    <select id="edit-usuario" name="usuario_id" required>
                                        <option value="">Selecione...</option>
                                        <?php foreach ($usuariosBarbeiros as $u): ?>
                                            <option value="<?php echo (int)$u['id']; ?>"
                                                <?php echo (int)$u['id'] === (int)$profEdicao['usuario_id'] ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($u['nome'] . ' - ' . $u['email'], ENT_QUOTES, 'UTF-8'); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="form-field">
                                    <label for="edit-nome">Nome exibido</label>
                                    <input
                                        type="text"
                                        id="edit-nome"
                                        name="name"
                                        value="<?php echo htmlspecialchars($profEdicao['name'], ENT_QUOTES, 'UTF-8'); ?>"
                                        required>
                                </div>
                                <div class="form-field">
                                    <label for="edit-especial">Especialidade</label>
                                    <input
                                        type="text"
                                        id="edit-especial"
                                        name="specialty"
                                        value="<?php echo htmlspecialchars($profEdicao['specialty'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                                </div>
                                <div class="form-field">
                                    <label for="edit-exp">Anos de experiência</label>
                                    <input
                                        type="number"
                                        id="edit-exp"
                                        name="experience_years"
                                        min="0"
                                        value="<?php echo (int)$profEdicao['experience_years']; ?>">
                                </div>
                                <div class="form-field">
                                    <label for="edit-bio">Bio</label>
                                    <textarea id="edit-bio" name="bio"><?php
                                        echo htmlspecialchars($profEdicao['bio'] ?? '', ENT_QUOTES, 'UTF-8');
                                    ?></textarea>
                                </div>
                                <div class="form-field">
                                    <label>Destaque na home</label>
                                    <div class="form-inline">
                                        <input
                                            type="checkbox"
                                            id="edit-rec"
                                            name="is_recommended"
                                            <?php echo !empty($profEdicao['is_recommended']) ? 'checked' : ''; ?>>
                                        <label for="edit-rec">Marcar como profissional recomendado</label>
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

            <!-- Lista de profissionais -->
            <section style="margin-top:28px;">
                <form method="get" class="search-bar">
                    <input
                        type="text"
                        name="q"
                        placeholder="Buscar por nome ou especialidade..."
                        value="<?php echo htmlspecialchars($filtroBusca, ENT_QUOTES, 'UTF-8'); ?>">
                    <button class="btn-primary-small" type="submit">Buscar</button>
                </form>

                <?php if (empty($profissionais)): ?>
                    <p style="margin-top:16px;color:#ccc;">Nenhum profissional encontrado.</p>
                <?php else: ?>
                    <table class="prof-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nome exibido</th>
                                <th>Usuário</th>
                                <th>Especialidade</th>
                                <th>Experiência</th>
                                <th>Destaque</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($profissionais as $p): ?>
                                <tr>
                                    <td>#<?php echo (int)$p['id']; ?></td>
                                    <td><?php echo htmlspecialchars($p['name'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td>
                                        <?php
                                        $uNome  = $p['usuario_nome'] ?? ('Usuário #' . (int)$p['usuario_id']);
                                        $uEmail = $p['usuario_email'] ?? '';
                                        echo htmlspecialchars($uNome, ENT_QUOTES, 'UTF-8');
                                        if ($uEmail) {
                                            echo '<br><span class="small-muted">'
                                                . htmlspecialchars($uEmail, ENT_QUOTES, 'UTF-8')
                                                . '</span>';
                                        }
                                        ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($p['specialty'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo (int)$p['experience_years']; ?> anos</td>
                                    <td>
                                        <?php if (!empty($p['is_recommended'])): ?>
                                            <span class="badge-rec">Recomendado</span>
                                        <?php else: ?>
                                            —
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a class="btn-link" href="/barber/admin_profissionais.php?id=<?php echo (int)$p['id']; ?>">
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
