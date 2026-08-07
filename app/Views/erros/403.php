<?php
/**
 * Tela 403 — sem permissão (tela A21 do FSD).
 *
 * Mensagem genérica: não revela o que existe do outro lado nem por que o
 * acesso foi negado (FSD 16.4).
 */

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

$icone        = 'bi-shield-lock';
$titulo       = 'Acesso não permitido';
$mensagem     = 'Você não tem permissão para acessar esta página.';

require __DIR__ . '/../parciais/tela-erro.php';
