<?php
/**
 * Dashboard — tela A02 do FSD.
 *
 * Cada indicador leva ao painel de pedidos já filtrado, para o administrador
 * ir direto ao que precisa resolver.
 *
 * Atenção à base de data: os cartões de fila contam por data de CRIAÇÃO; os
 * dois últimos, por data de CONCLUSÃO — é o que faz o faturamento do dia bater
 * com o relatório A13 filtrado pelo mesmo dia (FSD 12.2).
 */

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

/** @var array<string, mixed> $administrador */
/** @var string $hoje */
/** @var array<string, int|float> $indicadores */
/** @var bool $lojaAberta */
/** @var string $horarioDeHoje */
/** @var string $statusRecebido */
/** @var string $statusEmPreparo */
/** @var string $statusSaiuEntrega */

$painel = url('admin/pedidos');
?>
<section class="container-app secao">
    <div class="cabecalho-secao">
        <h1 class="texto-headline-lg">Resumo de hoje</h1>
        <p class="destaque-home__horario">
            <span class="status <?= $lojaAberta ? 'status-entregue' : 'status-cancelado' ?>">
                <?= $lojaAberta ? 'Aberto agora' : 'Fechado agora' ?>
            </span>
            <span class="texto-body-sm"><?= e($horarioDeHoje) ?></span>
        </p>
    </div>

    <p class="texto-body-sm estado-vazio__texto">
        Olá, <?= e((string) $administrador['nome']) ?>. Números de <?= e(data_br($hoje)) ?>.
    </p>

    <div class="indicadores">
        <a class="cartao indicador" href="<?= $painel ?>?status=<?= e($statusRecebido) ?>">
            <span class="indicador__numero"><?= (int) $indicadores['recebidos'] ?></span>
            <span class="indicador__rotulo">Aguardando ação</span>
            <span class="indicador__nota">pedidos novos de hoje</span>
        </a>

        <a class="cartao indicador" href="<?= $painel ?>?status=<?= e($statusEmPreparo) ?>">
            <span class="indicador__numero"><?= (int) $indicadores['em_preparo'] ?></span>
            <span class="indicador__rotulo">Em preparo</span>
            <span class="indicador__nota">na cozinha agora</span>
        </a>

        <a class="cartao indicador" href="<?= $painel ?>?status=<?= e($statusSaiuEntrega) ?>">
            <span class="indicador__numero"><?= (int) $indicadores['saiu_entrega'] ?></span>
            <span class="indicador__rotulo">Saíram para entrega</span>
            <span class="indicador__nota">a caminho do cliente</span>
        </a>

        <a class="cartao indicador<?= (int) $indicadores['nao_impressos'] > 0 ? ' indicador--alerta' : '' ?>"
           href="<?= $painel ?>">
            <span class="indicador__numero"><?= (int) $indicadores['nao_impressos'] ?></span>
            <span class="indicador__rotulo">Sem comanda impressa</span>
            <span class="indicador__nota">
                <?= (int) $indicadores['nao_impressos'] > 0 ? 'precisa de atenção' : 'tudo impresso' ?>
            </span>
        </a>

        <a class="cartao indicador" href="<?= $painel ?>">
            <span class="indicador__numero"><?= (int) $indicadores['pagamento_pendente'] ?></span>
            <span class="indicador__rotulo">Pagamento pendente</span>
            <span class="indicador__nota">de pedidos de hoje</span>
        </a>

        <a class="cartao indicador" href="<?= $painel ?>?status=entregue">
            <span class="indicador__numero"><?= (int) $indicadores['concluidos'] ?></span>
            <span class="indicador__rotulo">Concluídos hoje</span>
            <span class="indicador__nota">entregues e retirados</span>
        </a>

        <?php // O faturamento usa concluido_em, igual ao relatório A13. ?>
        <a class="cartao indicador indicador--destaque"
           href="<?= url('admin/faturamento') ?>?de=<?= e($hoje) ?>&amp;ate=<?= e($hoje) ?>">
            <span class="indicador__numero"><?= e(moeda((float) $indicadores['faturamento'])) ?></span>
            <span class="indicador__rotulo">Faturamento de hoje</span>
            <span class="indicador__nota">pedidos concluídos hoje</span>
        </a>
    </div>

    <p class="texto-body-sm estado-vazio__texto">
        Os pedidos concluídos e o faturamento contam pela data de conclusão. Os demais
        indicadores contam pela data em que o pedido entrou.
    </p>
</section>
