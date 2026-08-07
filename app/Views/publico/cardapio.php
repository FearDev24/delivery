<?php
/**
 * Cardápio — tela T02 do FSD (versão da Fase 3).
 *
 * Exibe hoje apenas o estado vazio, um dos estados obrigatórios da seção 12
 * do FSD. Chips de categoria, busca, cards de produto e preço promocional
 * entram na Fase 5.
 */

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

/** @var list<array<string, mixed>> $categorias */
?>
<section class="container-app secao">
    <h1 class="texto-headline-lg">Cardápio</h1>

    <?php if ($categorias === []): ?>
        <div class="cartao cartao-grande estado-vazio">
            <img src="<?= url_asset('assets/img/placeholder.svg') ?>" alt="" class="estado-vazio__imagem">
            <h2 class="texto-headline-md">Cardápio ainda não cadastrado</h2>
            <p class="texto-body-md estado-vazio__texto">
                Nenhum produto foi cadastrado até agora. Assim que a loja montar o cardápio,
                os lanches aparecem aqui.
            </p>
            <a class="btn btn-secundario" href="<?= url() ?>">Voltar ao início</a>
        </div>
    <?php endif; ?>
</section>
