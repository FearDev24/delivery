<?php
/**
 * Aviso de sucesso ou de erro vindo da tela anterior.
 *
 * A cor nunca é a única informação: o ícone e o texto acompanham sempre o
 * aviso, como o design exige para os indicadores de status.
 */

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

$mensagem = $mensagem ?? null;

if (!is_array($mensagem)) {
    return;
}

$sucesso = ($mensagem['tipo'] ?? '') === 'sucesso';
?>
<div class="container-app">
    <div class="aviso <?= $sucesso ? 'aviso--sucesso' : 'aviso--erro' ?>" role="alert">
        <i class="bi <?= $sucesso ? 'bi-check-circle-fill' : 'bi-exclamation-circle-fill' ?>" aria-hidden="true"></i>
        <span><?= e((string) ($mensagem['texto'] ?? '')) ?></span>
    </div>
</div>
