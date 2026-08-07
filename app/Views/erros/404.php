<?php
/**
 * Tela 404 — não encontrado (tela A21 do FSD).
 *
 * Também é a resposta para recurso que existe mas que o usuário não pode nem
 * saber que existe (FSD 16.4).
 */

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

$icone        = 'bi-compass';
$titulo       = 'Página não encontrada';
$mensagem     = 'O endereço acessado não existe ou não está mais disponível.';

require __DIR__ . '/../parciais/tela-erro.php';
