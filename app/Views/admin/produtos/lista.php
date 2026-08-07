<?php
/**
 * Produtos — listagem da tela A07, com filtros por categoria,
 * disponibilidade e texto.
 */

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

use App\Core\Upload;
use App\Models\Produto;

/** @var list<array<string, mixed>> $produtos */
/** @var list<array<string, mixed>> $categorias */
/** @var int $filtroCategoria */
/** @var string $filtroDisponivel */
/** @var string $busca */
/** @var string $csrfToken */
?>
<section class="container-app secao">
    <div class="cabecalho-secao">
        <h1 class="texto-headline-lg">Produtos</h1>
        <a class="btn btn-primario" href="<?= url('admin/produtos/novo') ?>">
            <i class="bi bi-plus-lg" aria-hidden="true"></i> Novo produto
        </a>
    </div>

    <form method="get" action="<?= url('admin/produtos') ?>" class="cartao filtros">
        <div class="campo">
            <label for="categoria">Categoria</label>
            <select id="categoria" name="categoria" class="form-select">
                <option value="">Todas</option>
                <?php foreach ($categorias as $categoria): ?>
                    <option value="<?= (int) $categoria['id'] ?>"
                        <?= $filtroCategoria === (int) $categoria['id'] ? 'selected' : '' ?>>
                        <?= e((string) $categoria['nome']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="campo">
            <label for="disponivel">Disponibilidade</label>
            <select id="disponivel" name="disponivel" class="form-select">
                <option value="">Todas</option>
                <option value="1" <?= $filtroDisponivel === '1' ? 'selected' : '' ?>>Disponíveis</option>
                <option value="0" <?= $filtroDisponivel === '0' ? 'selected' : '' ?>>Indisponíveis</option>
            </select>
        </div>

        <div class="campo">
            <label for="busca">Buscar pelo nome</label>
            <input type="search" id="busca" name="busca" class="form-control"
                   value="<?= e($busca) ?>" maxlength="80">
        </div>

        <div class="campo campo--botao">
            <button type="submit" class="btn btn-secundario">Filtrar</button>
        </div>
    </form>

    <?php if ($produtos === []): ?>
        <div class="cartao cartao-grande estado-vazio">
            <h2 class="texto-headline-md">Nenhum produto encontrado</h2>
            <p class="texto-body-md estado-vazio__texto">
                <?php if ($busca !== '' || $filtroCategoria > 0 || $filtroDisponivel !== ''): ?>
                    Nenhum produto atende aos filtros escolhidos. Tente limpar a busca.
                <?php else: ?>
                    Cadastre o primeiro produto para o cardápio aparecer para os clientes.
                <?php endif; ?>
            </p>
            <a class="btn btn-primario" href="<?= url('admin/produtos/novo') ?>">Cadastrar produto</a>
        </div>
    <?php else: ?>
        <div class="cartao tabela-rolagem">
            <table class="tabela">
                <thead>
                    <tr>
                        <th>Foto</th>
                        <th>Produto</th>
                        <th>Categoria</th>
                        <th class="coluna-numero">Preço</th>
                        <th>Disponibilidade</th>
                        <th class="coluna-acoes">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($produtos as $produto): ?>
                        <tr>
                            <td>
                                <img class="miniatura"
                                     src="<?= e(Upload::url('produtos', $produto['imagem_arquivo'] === null ? null : (string) $produto['imagem_arquivo'])) ?>"
                                     alt="">
                            </td>
                            <td><?= e((string) $produto['nome']) ?></td>
                            <td><?= e((string) $produto['categoria_nome']) ?></td>
                            <td class="coluna-numero">
                                <?php if (Produto::emPromocao($produto)): ?>
                                    <span class="preco-original"><?= e(moeda((float) $produto['preco'])) ?></span><br>
                                    <strong class="preco-promocional"><?= e(moeda((float) $produto['preco_promocional'])) ?></strong>
                                <?php else: ?>
                                    <?= e(moeda((float) $produto['preco'])) ?>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="status <?= (int) $produto['disponivel'] === 1 ? 'status-entregue' : 'status-cancelado' ?>">
                                    <?= (int) $produto['disponivel'] === 1 ? 'Disponível' : 'Indisponível' ?>
                                </span>
                            </td>
                            <td class="coluna-acoes">
                                <a class="botao-acao" href="<?= url('admin/produtos/editar') ?>?id=<?= (int) $produto['id'] ?>">Editar</a>

                                <form method="post" action="<?= url('admin/produtos/alternar') ?>" class="formulario-inline">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                    <input type="hidden" name="id" value="<?= (int) $produto['id'] ?>">
                                    <button type="submit" class="botao-acao">
                                        <?= (int) $produto['disponivel'] === 1 ? 'Tornar indisponível' : 'Tornar disponível' ?>
                                    </button>
                                </form>

                                <form method="post" action="<?= url('admin/produtos/excluir') ?>" class="formulario-inline"
                                      onsubmit="return confirm('Excluir este produto do cardápio?');">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                    <input type="hidden" name="id" value="<?= (int) $produto['id'] ?>">
                                    <button type="submit" class="botao-acao botao-acao--perigo">Excluir</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
