<?php
/**
 * Home — tela T01 do FSD.
 *
 * O carrossel usa o componente do Bootstrap, que já vem na cópia local do
 * projeto — nada de biblioteca nova (FSD 3.2).
 *
 * A indicação de loja fechada NÃO bloqueia a navegação: o cliente continua
 * vendo o cardápio e montando o carrinho; quem recusa o pedido é o servidor,
 * no checkout (FSD 12.1, T01).
 */

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

use App\Core\Upload;

/** @var string $nomeLoja */
/** @var list<array<string, mixed>> $banners */
/** @var string $logoArquivo */
/** @var bool $lojaAberta */
/** @var string $horarioDeHoje */
/** @var string $linkWhatsapp */
?>
<?php if ($banners !== []): ?>
    <section class="container-app secao" aria-label="Promoções">
        <div id="carrossel-banners" class="carousel slide carrossel-banners"
             data-bs-ride="carousel">

            <?php // Indicadores só fazem sentido com mais de um banner. ?>
            <?php if (count($banners) > 1): ?>
                <div class="carousel-indicators">
                    <?php foreach ($banners as $indice => $banner): ?>
                        <button type="button" data-bs-target="#carrossel-banners"
                                data-bs-slide-to="<?= (int) $indice ?>"
                                class="<?= $indice === 0 ? 'active' : '' ?>"
                                <?= $indice === 0 ? 'aria-current="true"' : '' ?>
                                aria-label="Banner <?= (int) $indice + 1 ?>"></button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="carousel-inner">
                <?php foreach ($banners as $indice => $banner): ?>
                    <div class="carousel-item <?= $indice === 0 ? 'active' : '' ?>">
                        <?php // O título é o texto alternativo da imagem (FSD 14.6). ?>
                        <img class="carrossel-banners__imagem"
                             src="<?= e(Upload::url('banners', (string) $banner['imagem_arquivo'])) ?>"
                             alt="<?= e((string) $banner['titulo']) ?>">
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if (count($banners) > 1): ?>
                <button class="carousel-control-prev" type="button"
                        data-bs-target="#carrossel-banners" data-bs-slide="prev">
                    <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                    <span class="visually-hidden">Anterior</span>
                </button>
                <button class="carousel-control-next" type="button"
                        data-bs-target="#carrossel-banners" data-bs-slide="next">
                    <span class="carousel-control-next-icon" aria-hidden="true"></span>
                    <span class="visually-hidden">Próximo</span>
                </button>
            <?php endif; ?>
        </div>
    </section>
<?php endif; ?>

<section class="container-app secao">
    <div class="cartao cartao-grande destaque-home">
        <?php if ($logoArquivo !== ''): ?>
            <img class="destaque-home__logo"
                 src="<?= e(Upload::url('loja', $logoArquivo)) ?>"
                 alt="Logo de <?= e($nomeLoja) ?>">
        <?php endif; ?>

        <h1 class="texto-headline-lg">Bem-vindo ao <?= e($nomeLoja) ?></h1>

        <?php // A cor nunca é a única informação: o texto acompanha (DESIGN). ?>
        <p class="destaque-home__horario">
            <span class="status <?= $lojaAberta ? 'status-entregue' : 'status-cancelado' ?>">
                <?= $lojaAberta ? 'Aberto agora' : 'Fechado agora' ?>
            </span>
            <span class="texto-body-sm"><?= e($horarioDeHoje) ?></span>
        </p>

        <p class="texto-body-lg destaque-home__texto">
            Escolha seus lanches no cardápio e receba em casa ou retire na loja.
        </p>

        <div class="destaque-home__acoes">
            <a class="btn btn-primario" href="<?= url('cardapio') ?>">
                <i class="bi bi-list-ul" aria-hidden="true"></i>
                Ver o cardápio
            </a>

            <?php if ($linkWhatsapp !== ''): ?>
                <?php // Link wa.me: abre o aplicativo, não envia nada sozinho (FSD 23). ?>
                <a class="btn btn-secundario" href="<?= e($linkWhatsapp) ?>"
                   target="_blank" rel="noopener noreferrer">
                    <i class="bi bi-whatsapp" aria-hidden="true"></i>
                    Falar com a loja
                </a>
            <?php endif; ?>
        </div>
    </div>
</section>
