<?php
/**
 * Categorias de despesa — listagem da tela A11.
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
        <h1 class="texto-headline-lg">Categorias de despesa</h1>
        <div class="cabecalho-secao__acoes">
            <a class="btn btn-secundario" href="<?= url('admin/despesas') ?>">Ver despesas</a>
            <a class="btn btn-primario" href="<?= url('admin/despesas/categorias/novo') ?>">
                <i class="bi bi-plus-lg" aria-hidden="true"></i> Nova categoria
            </a>
        </div>
    </div>

    <?php if ($categorias === []): ?>
        <div class="cartao cartao-grande estado-vazio">
            <h2 class="texto-headline-md">Nenhuma categoria cadastrada</h2>
            <p class="texto-body-md estado-vazio__texto">
                As categorias classificam as despesas e aparecem separadas no relatório de faturamento.
                Exemplos: insumos, embalagens, aluguel, energia, entregador.
            </p>
            <a class="btn btn-primario" href="<?= url('admin/despesas/categorias/novo') ?>">Cadastrar categoria</a>
        </div>
    <?php else: ?>
        <div class="cartao tabela-rolagem">
            <table class="tabela">
                <thead>
                    <tr>
                        <th>Nome</th>
                        <th class="coluna-numero">Despesas</th>
                        <th>Situação</th>
                        <th class="coluna-acoes">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categorias as $categoria): ?>
                        <?php
                        $id = (int) $categoria['id'];
                        $temDespesas = (int) $categoria['total_despesas'] > 0;
                        ?>
                        <tr>
                            <td><?= e((string) $categoria['nome']) ?></td>
                            <td class="coluna-numero"><?= (int) $categoria['total_despesas'] ?></td>
                            <td>
                                <span class="status <?= (int) $categoria['ativo'] === 1 ? 'status-entregue' : 'status-cancelado' ?>">
                                    <?= (int) $categoria['ativo'] === 1 ? 'Ativa' : 'Inativa' ?>
                                </span>
                            </td>
                            <td class="coluna-acoes">
                                <a class="botao-acao" href="<?= url('admin/despesas/categorias/editar') ?>?id=<?= $id ?>">Editar</a>

                                <form method="post" action="<?= url('admin/despesas/categorias/alternar') ?>" class="formulario-inline">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                    <input type="hidden" name="id" value="<?= $id ?>">
                                    <button type="submit" class="botao-acao">
                                        <?= (int) $categoria['ativo'] === 1 ? 'Desativar' : 'Ativar' ?>
                                    </button>
                                </form>

                                <?php // Categoria com despesas não pode ser excluída (FSD 18.7). ?>
                                <?php if (!$temDespesas): ?>
                                    <form method="post" action="<?= url('admin/despesas/categorias/excluir') ?>" class="formulario-inline"
                                          onsubmit="return confirm('Excluir esta categoria?');">
                                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                        <input type="hidden" name="id" value="<?= $id ?>">
                                        <button type="submit" class="botao-acao botao-acao--perigo">Excluir</button>
                                    </form>
                                <?php else: ?>
                                    <span class="texto-body-sm estado-vazio__texto" title="Tem despesas lançadas">
                                        em uso
                                    </span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
