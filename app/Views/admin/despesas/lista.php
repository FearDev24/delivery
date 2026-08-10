<?php
/**
 * Despesas — listagem da tela A12, com total do período filtrado.
 */

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

/** @var list<array<string, mixed>> $despesas */
/** @var float $total */
/** @var array{de: ?string, ate: ?string, categoria: ?int} $filtros */
/** @var list<array<string, mixed>> $categorias */
/** @var string $csrfToken */

$temFiltro = $filtros['de'] !== null || $filtros['ate'] !== null || $filtros['categoria'] !== null;
?>
<section class="container-app secao">
    <div class="cabecalho-secao">
        <h1 class="texto-headline-lg">Despesas</h1>
        <div class="cabecalho-secao__acoes">
            <a class="btn btn-secundario" href="<?= url('admin/despesas/categorias') ?>">Categorias</a>
            <a class="btn btn-primario" href="<?= url('admin/despesas/novo') ?>">
                <i class="bi bi-plus-lg" aria-hidden="true"></i> Nova despesa
            </a>
        </div>
    </div>

    <form method="get" action="<?= url('admin/despesas') ?>" class="cartao filtros">
        <div class="campo">
            <label for="de">De</label>
            <input type="date" id="de" name="de" class="form-control" value="<?= e((string) $filtros['de']) ?>">
        </div>

        <div class="campo">
            <label for="ate">Até</label>
            <input type="date" id="ate" name="ate" class="form-control" value="<?= e((string) $filtros['ate']) ?>">
        </div>

        <div class="campo">
            <label for="categoria">Categoria</label>
            <select id="categoria" name="categoria" class="form-select">
                <option value="">Todas</option>
                <?php foreach ($categorias as $categoria): ?>
                    <option value="<?= (int) $categoria['id'] ?>"
                        <?= $filtros['categoria'] === (int) $categoria['id'] ? 'selected' : '' ?>>
                        <?= e((string) $categoria['nome']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="campo campo--botao">
            <button type="submit" class="btn btn-primario">Filtrar</button>
            <a class="btn btn-secundario" href="<?= url('admin/despesas') ?>">Limpar</a>
        </div>
    </form>

    <?php if ($despesas === []): ?>
        <div class="cartao cartao-grande estado-vazio">
            <h2 class="texto-headline-md">
                <?= $temFiltro ? 'Nenhuma despesa nesse filtro' : 'Nenhuma despesa registrada' ?>
            </h2>
            <p class="texto-body-md estado-vazio__texto">
                <?php if ($temFiltro): ?>
                    Tente outro período ou outra categoria.
                <?php else: ?>
                    Registre as saídas para o relatório de faturamento mostrar o resultado do período.
                    Antes disso, cadastre ao menos uma categoria.
                <?php endif; ?>
            </p>
            <a class="btn btn-primario" href="<?= url('admin/despesas/novo') ?>">Registrar despesa</a>
        </div>
    <?php else: ?>
        <p class="linha-total linha-total--destaque cartao">
            <span>Total do período filtrado</span>
            <strong><?= e(moeda($total)) ?></strong>
        </p>

        <div class="cartao tabela-rolagem">
            <table class="tabela">
                <thead>
                    <tr>
                        <th>Data</th>
                        <th>Descrição</th>
                        <th>Categoria</th>
                        <th class="coluna-numero">Valor</th>
                        <th class="coluna-acoes">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($despesas as $despesa): ?>
                        <?php $id = (int) $despesa['id']; ?>
                        <tr>
                            <td><?= e(data_br((string) $despesa['data_despesa'])) ?></td>
                            <td><?= e((string) $despesa['descricao']) ?></td>
                            <td><?= e((string) $despesa['categoria_nome']) ?></td>
                            <td class="coluna-numero"><?= e(moeda((float) $despesa['valor'])) ?></td>
                            <td class="coluna-acoes">
                                <a class="botao-acao" href="<?= url('admin/despesas/editar') ?>?id=<?= $id ?>">Editar</a>

                                <form method="post" action="<?= url('admin/despesas/excluir') ?>" class="formulario-inline"
                                      onsubmit="return confirm('Excluir esta despesa?');">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                    <input type="hidden" name="id" value="<?= $id ?>">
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
