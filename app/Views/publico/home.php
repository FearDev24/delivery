<?php
/**
 * Home — tela T01 do FSD (versão da Fase 3).
 *
 * Carrossel de banners (Fase 9), indicação de loja aberta ou fechada e botão
 * de WhatsApp (Fase 13) ainda não existem: dependem de dados que só passam a
 * ser cadastrados nessas fases.
 */

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

/** @var string $nomeLoja */
?>
<section class="container-app secao">
    <div class="cartao cartao-grande destaque-home">
        <h1 class="texto-headline-lg">Bem-vindo ao <?= e($nomeLoja) ?></h1>
        <p class="texto-body-lg destaque-home__texto">
            Escolha seus lanches no cardápio e receba em casa ou retire na loja.
        </p>
        <a class="btn btn-primario" href="<?= url('cardapio') ?>">
            <i class="bi bi-list-ul" aria-hidden="true"></i>
            Ver o cardápio
        </a>
    </div>
</section>
