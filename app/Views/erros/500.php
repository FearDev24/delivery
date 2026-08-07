<?php
/**
 * Tela 500 — erro inesperado (tela A21 do FSD).
 *
 * A mensagem é a definida na seção 19.1 do FSD, acompanhada do código de
 * referência que liga a tela ao registro no log.
 */

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

$icone        = 'bi-exclamation-triangle';
$titulo       = 'Ocorreu um erro inesperado';
$mensagem     = 'Por favor, tente novamente. Se o problema continuar, avise a loja.';

require __DIR__ . '/../parciais/tela-erro.php';
