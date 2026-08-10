<?php
/**
 * Meus pedidos — tela T14 do FSD.
 *
 * A informação corresponde ao momento em que a tela foi aberta: não há
 * atualização automática (FSD 12.1, T14).
 */

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

use App\Core\StatusPedido;
use App\Models\Pedido;

/** @var list<array<string, mixed>> $pedidos */
/** @var list<int> $avaliados */
/** @var array{status: ?string, de: ?string, ate: ?string} $filtros */
/** @var array<string, string> $statusPossiveis */

$temFiltro = $filtros['status'] !== null || $filtros['de'] !== null || $filtros['ate'] !== null;
?>
<section class="container-app secao">
    <h1 class="texto-headline-lg">Meus pedidos</h1>

    <form method="get" action="<?= url('meus-pedidos') ?>" class="cartao filtros">
        <div class="campo">
            <label for="status">Status</label>
            <select id="status" name="status" class="form-select">
                <option value="">Todos</option>
                <?php foreach ($statusPossiveis as $valor => $rotulo): ?>
                    <option value="<?= e($valor) ?>" <?= $filtros['status'] === $valor ? 'selected' : '' ?>>
                        <?= e($rotulo) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="campo">
            <label for="de">De</label>
            <input type="date" id="de" name="de" class="form-control" value="<?= e((string) $filtros['de']) ?>">
        </div>

        <div class="campo">
            <label for="ate">Até</label>
            <input type="date" id="ate" name="ate" class="form-control" value="<?= e((string) $filtros['ate']) ?>">
        </div>

        <div class="campo campo--botao">
            <button type="submit" class="btn btn-primario">Filtrar</button>
            <a class="btn btn-secundario" href="<?= url('meus-pedidos') ?>">Limpar</a>
        </div>
    </form>

    <?php if ($pedidos === []): ?>
        <div class="cartao cartao-grande estado-vazio">
            <h2 class="texto-headline-md">
                <?= $temFiltro ? 'Nenhum pedido nesse filtro' : 'Você ainda não fez pedidos' ?>
            </h2>
            <p class="texto-body-md estado-vazio__texto">
                <?php if ($temFiltro): ?>
                    Tente outro período ou outro status.
                <?php else: ?>
                    Quando você fizer o primeiro pedido, ele aparece aqui com o acompanhamento do status.
                <?php endif; ?>
            </p>
            <a class="btn btn-primario" href="<?= url('cardapio') ?>">Ver o cardápio</a>
        </div>
    <?php else: ?>
        <div class="lista-pedidos">
            <?php foreach ($pedidos as $pedido): ?>
                <?php
                $id = (int) $pedido['id'];
                $status = (string) $pedido['status'];
                $concluido = StatusPedido::concluido($status);
                $jaAvaliado = in_array($id, $avaliados, true);
                ?>
                <article class="cartao pedido-resumo">
                    <div class="pedido-resumo__dados">
                        <h2 class="texto-headline-md">Pedido nº <?= $id ?></h2>

                        <p class="texto-body-sm">
                            <?= e(data_br((string) $pedido['criado_em'], true)) ?>
                            ·
                            <?= $pedido['tipo_entrega'] === StatusPedido::TIPO_RETIRADA ? 'Retirada' : 'Entrega' ?>
                            ·
                            <?= e(Pedido::rotuloFormaPagamento((string) $pedido['forma_pagamento'])) ?>
                            <?= $pedido['situacao_pagamento'] === Pedido::PAGAMENTO_CONFIRMADO
                                ? '(pago)' : '(pagamento pendente)' ?>
                        </p>

                        <p>
                            <span class="<?= e(StatusPedido::classeCss($status)) ?>">
                                <?= e(StatusPedido::rotulo($status)) ?>
                            </span>
                        </p>
                    </div>

                    <div class="pedido-resumo__lado">
                        <p class="pedido-resumo__total"><?= e(moeda((float) $pedido['valor_total'])) ?></p>

                        <a class="btn btn-secundario btn-pequeno"
                           href="<?= url('meus-pedidos/detalhe') ?>?pedido=<?= $id ?>">
                            Ver detalhe
                        </a>

                        <?php // Avaliar só aparece em pedido concluído e ainda não avaliado (FSD 14.8). ?>
                        <?php if ($concluido && !$jaAvaliado): ?>
                            <a class="btn btn-primario btn-pequeno"
                               href="<?= url('meus-pedidos/avaliar') ?>?pedido=<?= $id ?>">
                                Avaliar
                            </a>
                        <?php elseif ($concluido): ?>
                            <span class="texto-body-sm estado-vazio__texto">Avaliado</span>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
