<?php
// Espera $con (mysqli) já conectado e $_SESSION opcional
function registrar_log(mysqli $con, string $acao, string $descricao): void
{
    $usuarioId   = $_SESSION['usuario']['id']   ?? null;
    $usuarioTipo = $_SESSION['usuario']['tipo'] ?? null;

    $stmt = @$con->prepare(
        "INSERT INTO logs (usuario_id, usuario_tipo, acao, descricao)
         VALUES (?, ?, ?, ?)"
    );
    if (!$stmt) {
        // Se a tabela não existir ou der qualquer erro, não interrompe o fluxo
        return;
    }

    // i s s s → usuario_id pode ser null (mysqli trata 0 como null se bind_param com i e valor null)
    $uid = $usuarioId !== null ? (int)$usuarioId : null;
    $stmt->bind_param('isss', $uid, $usuarioTipo, $acao, $descricao);
    $stmt->execute();
    $stmt->close();
}
