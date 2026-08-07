<?php
/**
 * Cabeçalho da área pública.
 *
 * O menu segue a seção 16.2 do FSD. Os itens "Entrar / Cadastrar-se" e
 * "Carrinho" aparecem quando as telas existirem, nas Fases 4 e 6 — link para
 * rota inexistente daria 404 e confundiria quem está testando.
 */

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

/** @var string $nomeLoja */
/** @var string $menuAtivo */
?>
<header class="cabecalho-publico">
    <div class="container-app cabecalho-publico__interno">
        <a class="cabecalho-publico__marca" href="<?= url() ?>">
            <i class="bi bi-shop" aria-hidden="true"></i>
            <span><?= e($nomeLoja) ?></span>
        </a>

        <nav class="cabecalho-publico__menu" aria-label="Menu principal">
            <a href="<?= url() ?>" class="menu-item<?= $menuAtivo === 'home' ? ' menu-item--ativo' : '' ?>"
               <?= $menuAtivo === 'home' ? 'aria-current="page"' : '' ?>>Início</a>
            <a href="<?= url('cardapio') ?>" class="menu-item<?= $menuAtivo === 'cardapio' ? ' menu-item--ativo' : '' ?>"
               <?= $menuAtivo === 'cardapio' ? 'aria-current="page"' : '' ?>>Cardápio</a>
        </nav>
    </div>
</header>
