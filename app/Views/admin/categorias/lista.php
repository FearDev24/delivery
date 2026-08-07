<?php
/**
 * Categorias de produto — listagem da tela A06.
 */

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

/** @var list<array<string, mixed>> $categorias */
/** @var string $csrfToken */
?>
<section class="container-app secao">
    <div class="cabecalho-secao">
        <h1 class="texto-headline-lg">Categorias</h1>
        <a class="btn btn-primario" href="<?= url('admin/categorias/novo') ?>">
            <i class="bi bi-plus-lg" aria-hidden="true"></i> Nova categoria
        </a>
    </div>

    <?php if ($categorias === []): ?>
        <div class="cartao cartao-grande estado-vazio">
            <h2 class="texto-headline-md">Nenhuma categoria cadastrada</h2>
            <p class="texto-body-md estado-vazio__texto">
                As categorias organizam o cardápio. Cadastre a primeira para poder criar produtos.
            </p>
            <a class="btn btn-primario" href="<?= url('admin/categorias/novo') ?>">Cadastrar categoria</a>
        </div>
    <?php else: ?>
        <div class="cartao tabela-rolagem">
            <table class="tabela">
                <thead>
                    <tr>
                        <th>Nome</th>
                        <th class="coluna-numero">Ordem</th>
                        <th class="coluna-numero">Produtos</th>
                        <th>Situação</th>
                        <th class="coluna-acoes">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categorias as $categoria): ?>
                        <tr>
                            <td><?= e((string) $categoria['nome']) ?></td>
                            <td class="coluna-numero"><?= e((string) $categoria['ordem']) ?></td>
                            <td class="coluna-numero"><?= e((string) $categoria['total_produtos']) ?></td>
                            <td>
                                <?php // A cor nunca é a única informação: o texto acompanha sempre. ?>
                                <span class="status <?= (int) $categoria['ativo'] === 1 ? 'status-entregue' : 'status-cancelado' ?>">
                                    <?= (int) $categoria['ativo'] === 1 ? 'Ativa' : 'Inativa' ?>
                                </span>
                            </td>
                            <td class="coluna-acoes">
                                <a class="botao-acao" href="<?= url('admin/categorias/editar') ?>?id=<?= (int) $categoria['id'] ?>">Editar</a>

                                <form method="post" action="<?= url('admin/categorias/alternar') ?>" class="formulario-inline">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                    <input type="hidden" name="id" value="<?= (int) $categoria['id'] ?>">
                                    <button type="submit" class="botao-acao">
                                        <?= (int) $categoria['ativo'] === 1 ? 'Desativar' : 'Ativar' ?>
                                    </button>
                                </form>

                                <form method="post" action="<?= url('admin/categorias/excluir') ?>" class="formulario-inline"
                                      onsubmit="return confirm('Excluir esta categoria?');">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                    <input type="hidden" name="id" value="<?= (int) $categoria['id'] ?>">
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
