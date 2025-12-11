<?php
$host = 'localhost';
$usuarioDb = 'root';      // ajuste se for outro usuário
$senhaDb   = '';          // ajuste se tiver senha

// ATENÇÃO: coloque aqui o nome EXATO do banco onde está a tabela `usuarios`
$banco     = 'barbearia_imperium';    // ex.: 'barbearia_imperium'

// cria conexão
$con = new mysqli($host, $usuarioDb, $senhaDb, $banco);

// se o banco não existir ou o nome estiver errado, cai aqui
if ($con->connect_error) {
    // em desenvolvimento, pode mostrar o erro completo:
    die('Erro na conexão com o banco: ' . $con->connect_error);

    // em produção, algo mais simples, tipo:
    // die('Erro ao conectar ao banco de dados.');
}

$con->set_charset('utf8mb4');
