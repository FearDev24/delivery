<?php
/**
 * Relatório de faturamento — tela A13 do FSD.
 *
 * Apenas em tela: **não há exportação** na primeira versão (FSD 22.2). Por
 * isso não existe botão de CSV, PDF nem Excel aqui.
 */

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

/** @var string $de */
/** @var string $ate */
/** @var array{quantidade: int, total: float, confirmado: float, pendente: float} $vendas */
/** @var float $totalDespesas */
/** @var float $resultado */
/** @var float $ticketMedio */
/** @var list<array<string, mixed>> $despesasPorCategoria */

$lucro = $resultado >= 0;
?>
<section class="container-app secao">
    <h1 class="texto-headline-lg">Faturamento</h1>

    <form method="get" action="<?= url('admin/faturamento') ?>" class="cartao filtros">
        <div class="campo">
            <label for="de">De <span aria-hidden="true">*</span></label>
            <input type="date" id="de" name="de" class="form-control" value="<?= e($de) ?>" required>
        </div>

        <div class="campo">
            <label for="ate">Até <span aria-hidden="true">*</span></label>
            <input type="date" id="ate" name="ate" class="form-control" value="<?= e($ate) ?>" required>
        </div>

        <div class="campo campo--botao">
            <button type="submit" class="btn btn-primario">Consultar</button>
        </div>
    </form>

    <p class="texto-body-sm estado-vazio__texto">
        Período de <?= e(data_br($de)) ?> a <?= e(data_br($ate)) ?>.
        As vendas contam os pedidos <strong>concluídos</strong>, pela data de conclusão.
        Pedido cancelado não entra.
    </p>

    <div class="resultado">
        <article class="cartao cartao-grande resultado__cartao">
            <h2 class="texto-headline-md">Vendas</h2>
            <p class="resultado__valor"><?= e(moeda($vendas['total'])) ?></p>
            <p class="texto-body-sm">
                <?= (int) $vendas['quantidade'] ?> pedido(s) concluído(s)
            </p>
        </article>

        <article class="cartao cartao-grande resultado__cartao">
            <h2 class="texto-headline-md">Despesas</h2>
            <p class="resultado__valor"><?= e(moeda($totalDespesas)) ?></p>
            <p class="texto-body-sm">lançadas no período</p>
        </article>

        <?php // A cor não é a única informação: o rótulo diz lucro ou prejuízo. ?>
        <article class="cartao cartao-grande resultado__cartao resultado__cartao--destaque">
            <h2 class="texto-headline-md">Resultado</h2>
            <p class="resultado__valor <?= $lucro ? 'resultado__valor--positivo' : 'resultado__valor--negativo' ?>">
                <?= e(moeda($resultado)) ?>
            </p>
            <p class="texto-body-sm"><?= $lucro ? 'Lucro no período' : 'Prejuízo no período' ?></p>
        </article>
    </div>

    <div class="resultado">
        <article class="cartao cartao-grande resultado__cartao">
            <h2 class="texto-headline-md">Ticket médio</h2>
            <p class="resultado__valor"><?= e(moeda($ticketMedio)) ?></p>
            <p class="texto-body-sm">por pedido concluído</p>
        </article>

        <article class="cartao cartao-grande resultado__cartao">
            <h2 class="texto-headline-md">Situação do pagamento</h2>

            <p class="linha-total">
                <span>Confirmado</span>
                <strong><?= e(moeda($vendas['confirmado'])) ?></strong>
            </p>

            <p class="linha-total linha-total--sutil">
                <span>Ainda pendente</span>
                <strong><?= e(moeda($vendas['pendente'])) ?></strong>
            </p>

            <?php if ($vendas['pendente'] > 0): ?>
                <p class="aviso aviso--atencao">
                    <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
                    <span>Parte do faturamento ainda não teve o pagamento confirmado.</span>
                </p>
            <?php endif; ?>
        </article>
    </div>

    <?php if ($despesasPorCategoria !== []): ?>
        <article class="cartao cartao-grande">
            <h2 class="texto-headline-md">Despesas por categoria</h2>

            <div class="tabela-rolagem">
                <table class="tabela">
                    <thead>
                        <tr>
                            <th>Categoria</th>
                            <th class="coluna-numero">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($despesasPorCategoria as $linha): ?>
                            <tr>
                                <td><?= e((string) $linha['categoria_nome']) ?></td>
                                <td class="coluna-numero"><?= e(moeda((float) $linha['total'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </article>
    <?php endif; ?>

    <p class="texto-body-sm estado-vazio__texto">
        Este relatório existe apenas em tela. A exportação de dados não faz parte desta versão.
    </p>
</section>
