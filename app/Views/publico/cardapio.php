<?php
/**
 * Cardápio — tela T02 do FSD.
 *
 * Hierarquia "content-first": a fotografia do produto é o elemento principal.
 * Chips de categoria em pílula, cards com raio grande e sombra difusa.
 */

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

use App\Core\Upload;
use App\Models\Produto;

/** @var list<array<string, mixed>> $categorias */
/** @var int|null $categoriaEscolhida */
/** @var string $busca */
/** @var list<array{nome: string, produtos: list<array<string, mixed>>}> $grupos */
?>
<section class="container-app secao">
    <h1 class="texto-headline-lg">Cardápio</h1>

    <form method="get" action="<?= url('cardapio') ?>" class="barra-busca" role="search">
        <label class="visually-hidden" for="busca">Buscar no cardápio</label>
        <i class="bi bi-search" aria-hidden="true"></i>
        <input type="search" id="busca" name="busca" value="<?= e($busca) ?>"
               maxlength="80" placeholder="Buscar um lanche pelo nome">
        <?php if ($categoriaEscolhida !== null): ?>
            <input type="hidden" name="categoria" value="<?= (int) $categoriaEscolhida ?>">
        <?php endif; ?>
        <button type="submit" class="btn btn-primario">Buscar</button>
    </form>

    <?php if ($categorias !== []): ?>
        <nav class="chips" aria-label="Categorias do cardápio">
            <a class="chip<?= $categoriaEscolhida === null ? ' ativo' : '' ?>"
               href="<?= url('cardapio') ?><?= $busca !== '' ? '?busca=' . urlencode($busca) : '' ?>">Todos</a>
            <?php foreach ($categorias as $categoria): ?>
                <a class="chip<?= $categoriaEscolhida === (int) $categoria['id'] ? ' ativo' : '' ?>"
                   href="<?= url('cardapio') ?>?categoria=<?= (int) $categoria['id'] ?><?= $busca !== '' ? '&busca=' . urlencode($busca) : '' ?>">
                    <?= e((string) $categoria['nome']) ?>
                </a>
            <?php endforeach; ?>
        </nav>
    <?php endif; ?>

    <?php if ($grupos === []): ?>
        <div class="cartao cartao-grande estado-vazio">
            <img src="<?= url_asset('assets/img/placeholder.svg') ?>" alt="" class="estado-vazio__imagem">
            <?php if ($busca !== '' || $categoriaEscolhida !== null): ?>
                <h2 class="texto-headline-md">Nada encontrado</h2>
                <p class="texto-body-md estado-vazio__texto">
                    Não achamos nenhum item com esse filtro. Tente outra busca ou veja o cardápio completo.
                </p>
                <a class="btn btn-secundario" href="<?= url('cardapio') ?>">Ver tudo</a>
            <?php else: ?>
                <h2 class="texto-headline-md">Cardápio ainda não cadastrado</h2>
                <p class="texto-body-md estado-vazio__texto">
                    Nenhum produto foi cadastrado até agora. Assim que a loja montar o cardápio,
                    os lanches aparecem aqui.
                </p>
                <a class="btn btn-secundario" href="<?= url() ?>">Voltar ao início</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <?php foreach ($grupos as $grupo): ?>
            <h2 class="texto-headline-md grupo-cardapio"><?= e($grupo['nome']) ?></h2>

            <ul class="lista-produtos">
                <?php foreach ($grupo['produtos'] as $produto): ?>
                    <?php $indisponivel = (int) $produto['disponivel'] !== 1; ?>
                    <li class="cartao cartao-grande produto<?= $indisponivel ? ' produto--indisponivel' : '' ?>">
                        <a class="produto__link" href="<?= url('produto') ?>?id=<?= (int) $produto['id'] ?>">
                            <img class="produto__foto"
                                 src="<?= e(Upload::url('produtos', $produto['imagem_arquivo'] === null ? null : (string) $produto['imagem_arquivo'])) ?>"
                                 alt="<?= e((string) $produto['nome']) ?>">

                            <div class="produto__dados">
                                <h3 class="produto__nome"><?= e((string) $produto['nome']) ?></h3>

                                <?php if (!empty($produto['descricao'])): ?>
                                    <p class="produto__descricao"><?= e((string) $produto['descricao']) ?></p>
                                <?php endif; ?>

                                <p class="produto__preco">
                                    <?php if (Produto::emPromocao($produto)): ?>
                                        <span class="preco-original"><?= e(moeda((float) $produto['preco'])) ?></span>
                                        <strong class="preco-promocional"><?= e(moeda(Produto::precoPraticado($produto))) ?></strong>
                                    <?php else: ?>
                                        <strong><?= e(moeda(Produto::precoPraticado($produto))) ?></strong>
                                    <?php endif; ?>
                                </p>

                                <?php if ($indisponivel): ?>
                                    <?php // A marcação é texto, não só a opacidade da foto. ?>
                                    <span class="status status-cancelado">Indisponível no momento</span>
                                <?php endif; ?>
                            </div>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endforeach; ?>
    <?php endif; ?>
</section>
