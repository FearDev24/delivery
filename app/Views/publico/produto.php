<?php
/**
 * Detalhe do produto — tela T03 do FSD.
 *
 * O seletor de quantidade, a observação do item e o botão de adicionar ao
 * carrinho entram na Fase 6, junto com o carrinho em si.
 */

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

use App\Core\Upload;
use App\Models\Produto;

/** @var array<string, mixed> $produto */
/** @var list<array<string, mixed>> $adicionais */

$indisponivel = (int) $produto['disponivel'] !== 1;
?>
<section class="container-app secao">
    <p class="caminho-volta">
        <a href="<?= url('cardapio') ?>?categoria=<?= (int) $produto['categoria_id'] ?>">
            <i class="bi bi-arrow-left" aria-hidden="true"></i>
            <?= e((string) $produto['categoria_nome']) ?>
        </a>
    </p>

    <article class="cartao cartao-grande detalhe-produto">
        <img class="detalhe-produto__foto"
             src="<?= e(Upload::url('produtos', $produto['imagem_arquivo'] === null ? null : (string) $produto['imagem_arquivo'])) ?>"
             alt="<?= e((string) $produto['nome']) ?>">

        <div class="detalhe-produto__dados">
            <h1 class="texto-headline-lg"><?= e((string) $produto['nome']) ?></h1>

            <?php if (!empty($produto['descricao'])): ?>
                <p class="texto-body-lg detalhe-produto__descricao"><?= e((string) $produto['descricao']) ?></p>
            <?php endif; ?>

            <p class="detalhe-produto__preco">
                <?php if (Produto::emPromocao($produto)): ?>
                    <span class="preco-original"><?= e(moeda((float) $produto['preco'])) ?></span>
                    <strong class="preco-promocional texto-headline-md">
                        <?= e(moeda(Produto::precoPraticado($produto))) ?>
                    </strong>
                <?php else: ?>
                    <strong class="texto-headline-md"><?= e(moeda(Produto::precoPraticado($produto))) ?></strong>
                <?php endif; ?>
            </p>

            <?php if ($indisponivel): ?>
                <p><span class="status status-cancelado">Indisponível no momento</span></p>
            <?php endif; ?>

            <?php // Seção some quando o produto não tem adicionais vinculados (FSD 12.1, T03). ?>
            <?php if ($adicionais !== []): ?>
                <h2 class="texto-headline-md detalhe-produto__titulo-adicionais">Adicionais</h2>
                <ul class="lista-adicionais">
                    <?php foreach ($adicionais as $adicional): ?>
                        <li>
                            <span><?= e((string) $adicional['nome']) ?></span>
                            <span class="lista-adicionais__preco">
                                <?= (float) $adicional['preco'] > 0 ? '+ ' . e(moeda((float) $adicional['preco'])) : 'sem custo' ?>
                            </span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <p class="aviso aviso--neutro">
                <i class="bi bi-info-circle" aria-hidden="true"></i>
                <span>O carrinho e a finalização do pedido entram na próxima etapa do projeto.</span>
            </p>

            <a class="btn btn-secundario" href="<?= url('cardapio') ?>">Voltar ao cardápio</a>
        </div>
    </article>
</section>
