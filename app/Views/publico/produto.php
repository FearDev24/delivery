<?php
/**
 * Detalhe do produto — tela T03 do FSD.
 *
 * O formulário monta o item e envia ao carrinho: adicionais marcados,
 * observação e quantidade. Nenhum preço é enviado — o servidor recalcula
 * tudo a partir do cadastro (FSD 11.3, item 2).
 */

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

use App\Core\Upload;
use App\Models\Produto;

/** @var array<string, mixed> $produto */
/** @var list<array<string, mixed>> $adicionais */
/** @var string $csrfToken */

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

            <?php if ($indisponivel): ?>
                <?php // Produto indisponível não entra no carrinho. O botão some,
                      // mas quem recusa de verdade é o servidor (FSD 14.4). ?>
                <a class="btn btn-secundario" href="<?= url('cardapio') ?>">Voltar ao cardápio</a>
            <?php else: ?>
                <form method="post" action="<?= url('carrinho/adicionar') ?>" class="form-adicionar">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="produto_id" value="<?= (int) $produto['id'] ?>">

                    <?php // Seção some quando o produto não tem adicionais vinculados (FSD 12.1, T03). ?>
                    <?php if ($adicionais !== []): ?>
                        <fieldset class="form-adicionar__adicionais">
                            <legend class="texto-headline-md">Adicionais</legend>
                            <?php foreach ($adicionais as $adicional): ?>
                                <label class="opcao opcao--simples">
                                    <input type="checkbox" name="adicionais[]"
                                           value="<?= (int) $adicional['id'] ?>"
                                           data-preco="<?= e(number_format((float) $adicional['preco'], 2, '.', '')) ?>">
                                    <span>
                                        <?= e((string) $adicional['nome']) ?>
                                        <span class="lista-adicionais__preco">
                                            <?= (float) $adicional['preco'] > 0
                                                ? '+ ' . e(moeda((float) $adicional['preco']))
                                                : 'sem custo' ?>
                                        </span>
                                    </span>
                                </label>
                            <?php endforeach; ?>
                        </fieldset>
                    <?php endif; ?>

                    <div class="campo">
                        <label for="observacao">Observação do item</label>
                        <input type="text" id="observacao" name="observacao" class="form-control"
                               maxlength="300" placeholder="Ex.: sem cebola, ponto da carne">
                    </div>

                    <div class="form-adicionar__rodape">
                        <div class="campo">
                            <label for="quantidade">Quantidade</label>
                            <input type="number" id="quantidade" name="quantidade"
                                   class="form-control campo-quantidade" value="1" min="1" max="99" step="1">
                        </div>

                        <?php // Total parcial calculado no navegador só para orientar.
                              // O preço cobrado é sempre o do servidor (FSD 11.3, item 2). ?>
                        <p class="form-adicionar__parcial">
                            <span>Total do item</span>
                            <strong data-total-item><?= e(moeda(Produto::precoPraticado($produto))) ?></strong>
                        </p>
                    </div>

                    <button type="submit" class="btn btn-primario btn-bloco">
                        <i class="bi bi-cart-plus" aria-hidden="true"></i> Adicionar ao carrinho
                    </button>
                </form>

                <a class="btn btn-secundario btn-bloco" href="<?= url('cardapio') ?>">Voltar ao cardápio</a>

                <script>
                    window.precoProdutoAtual = <?= json_encode(Produto::precoPraticado($produto), JSON_THROW_ON_ERROR) ?>;
                </script>
            <?php endif; ?>
        </div>
    </article>
</section>
