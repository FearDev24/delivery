<?php
/**
 * Abas da tela A20. As duas listas de log usam esta mesma parcial.
 */

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

/** @var string $abaAtiva 'erros' ou 'seguranca' */
?>
<nav class="abas" aria-label="Tipo de log">
    <a class="abas__item<?= $abaAtiva === 'erros' ? ' abas__item--ativo' : '' ?>"
       href="<?= url('admin/logs/erros') ?>"
       <?= $abaAtiva === 'erros' ? 'aria-current="page"' : '' ?>>
        Erros
    </a>
    <a class="abas__item<?= $abaAtiva === 'seguranca' ? ' abas__item--ativo' : '' ?>"
       href="<?= url('admin/logs/seguranca') ?>"
       <?= $abaAtiva === 'seguranca' ? 'aria-current="page"' : '' ?>>
        Segurança
    </a>
</nav>
