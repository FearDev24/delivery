<?php
/**
 * Estoque — listagem da tela A10.
 *
 * A tela avisa, logo no topo, que o controle é manual: a expectativa natural
 * seria o estoque baixar sozinho a cada pedido, e ele não baixa (FSD 12.2).
 */

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

/** @var list<array<string, mixed>> $itens */
/** @var string $busca */
/** @var string $csrfToken */
?>
<section class="container-app secao">
    <div class="cabecalho-secao">
        <h1 class="texto-headline-lg">Estoque</h1>
        <a class="btn btn-primario" href="<?= url('admin/estoque/novo') ?>">
            <i class="bi bi-plus-lg" aria-hidden="true"></i> Novo item
        </a>
    </div>

    <p class="aviso aviso--neutro">
        <i class="bi bi-info-circle" aria-hidden="true"></i>
        <span>
            <strong>O controle é manual.</strong> As quantidades aqui não têm nenhuma ligação com
            produtos ou pedidos: nada baixa sozinho quando um pedido é feito, e não há alerta de
            estoque baixo. Use esta tela para anotar o que você conta na prateleira.
        </span>
    </p>

    <form method="get" action="<?= url('admin/estoque') ?>" class="cartao filtros">
        <div class="campo">
            <label for="busca">Buscar pelo nome</label>
            <input type="text" id="busca" name="busca" class="form-control"
                   value="<?= e($busca) ?>" maxlength="80">
        </div>

        <div class="campo campo--botao">
            <button type="submit" class="btn btn-primario">Buscar</button>
            <a class="btn btn-secundario" href="<?= url('admin/estoque') ?>">Limpar</a>
        </div>
    </form>

    <?php if ($itens === []): ?>
        <div class="cartao cartao-grande estado-vazio">
            <h2 class="texto-headline-md">
                <?= $busca !== '' ? 'Nenhum item encontrado' : 'Nenhum item cadastrado' ?>
            </h2>
            <p class="texto-body-md estado-vazio__texto">
                <?php if ($busca !== ''): ?>
                    Tente outro termo de busca.
                <?php else: ?>
                    Cadastre os insumos que você quer acompanhar — pão, carne, embalagem, refrigerante.
                <?php endif; ?>
            </p>
            <a class="btn btn-primario" href="<?= url('admin/estoque/novo') ?>">Cadastrar item</a>
        </div>
    <?php else: ?>
        <div class="cartao tabela-rolagem">
            <table class="tabela">
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>Unidade</th>
                        <th class="coluna-numero">Quantidade</th>
                        <th>Atualizado em</th>
                        <th class="coluna-acoes">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($itens as $item): ?>
                        <?php $id = (int) $item['id']; ?>
                        <tr>
                            <td>
                                <?= e((string) $item['nome']) ?>
                                <?php if (!empty($item['observacao'])): ?>
                                    <br><small><?= e((string) $item['observacao']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td><?= e((string) $item['unidade']) ?></td>
                            <td class="coluna-numero">
                                <?php // Ajuste rápido: é a operação do dia a dia. ?>
                                <form method="post" action="<?= url('admin/estoque/ajustar') ?>" class="formulario-inline">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                    <input type="hidden" name="id" value="<?= $id ?>">
                                    <label class="rotulo-oculto" for="qtd-<?= $id ?>">
                                        Quantidade de <?= e((string) $item['nome']) ?>
                                    </label>
                                    <input type="text" id="qtd-<?= $id ?>" name="quantidade"
                                           class="form-control campo-quantidade" inputmode="decimal"
                                           value="<?= e(number_format((float) $item['quantidade'], 3, ',', '')) ?>">
                                    <button type="submit" class="botao-acao">Ajustar</button>
                                </form>
                            </td>
                            <td>
                                <?= $item['atualizado_em'] === null
                                    ? '—'
                                    : e(data_br((string) $item['atualizado_em'], true)) ?>
                            </td>
                            <td class="coluna-acoes">
                                <a class="botao-acao" href="<?= url('admin/estoque/editar') ?>?id=<?= $id ?>">Editar</a>

                                <form method="post" action="<?= url('admin/estoque/excluir') ?>" class="formulario-inline"
                                      onsubmit="return confirm('Excluir este item do estoque?');">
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
