<?php
/**
 * Detalhe do pedido — tela T15 do FSD.
 *
 * A tela NÃO se atualiza sozinha. Ela diz de quando é a informação e oferece
 * um botão de atualizar (FSD 12.1, T15).
 */

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

use App\Core\StatusPedido;
use App\Models\Pedido;

/** @var array<string, mixed> $pedido */
/** @var list<array<string, mixed>> $itens */
/** @var bool $ehRetirada */
/** @var list<array{rotulo: string, momento: ?string, alcancada: bool, atual: bool}> $linhaDoTempo */
/** @var bool $podeCancelar */
/** @var bool $podeAvaliar */
/** @var string $linkWhatsapp */
/** @var string $consultadoEm */
/** @var string $csrfToken */

$id = (int) $pedido['id'];
$status = (string) $pedido['status'];
$cancelado = $status === StatusPedido::CANCELADO;
?>
<section class="container-app secao">
    <p class="caminho-volta">
        <a href="<?= url('meus-pedidos') ?>">
            <i class="bi bi-arrow-left" aria-hidden="true"></i> Meus pedidos
        </a>
    </p>

    <div class="cabecalho-secao">
        <h1 class="texto-headline-lg">Pedido nº <?= $id ?></h1>
        <span class="<?= e(StatusPedido::classeCss($status)) ?>"><?= e(StatusPedido::rotulo($status)) ?></span>
    </div>

    <?php // A informação não muda sozinha: o cliente precisa saber disso. ?>
    <p class="aviso aviso--neutro">
        <i class="bi bi-clock" aria-hidden="true"></i>
        <span>
            Informação de <?= e($consultadoEm) ?>. Esta tela não se atualiza sozinha.
            <a href="<?= url('meus-pedidos/detalhe') ?>?pedido=<?= $id ?>">Atualizar agora</a>
        </span>
    </p>

    <div class="detalhe-pedido">
        <div class="detalhe-pedido__coluna">
            <article class="cartao cartao-grande">
                <h2 class="texto-headline-md">Acompanhamento</h2>

                <ol class="linha-tempo">
                    <?php foreach ($linhaDoTempo as $etapa): ?>
                        <li class="linha-tempo__etapa<?= $etapa['alcancada'] ? ' linha-tempo__etapa--feita' : '' ?><?= $etapa['atual'] ? ' linha-tempo__etapa--atual' : '' ?>">
                            <span class="linha-tempo__marca" aria-hidden="true"></span>
                            <span class="linha-tempo__texto">
                                <strong><?= e($etapa['rotulo']) ?></strong>
                                <?php if ($etapa['momento'] !== null): ?>
                                    <small><?= e(data_br($etapa['momento'], true)) ?></small>
                                <?php endif; ?>
                                <?php // A cor nunca é a única informação (DESIGN). ?>
                                <?php if ($etapa['atual']): ?>
                                    <small>situação atual</small>
                                <?php endif; ?>
                            </span>
                        </li>
                    <?php endforeach; ?>
                </ol>

                <?php if ($cancelado && !empty($pedido['motivo_cancelamento'])): ?>
                    <p class="aviso aviso--erro">
                        <i class="bi bi-x-circle" aria-hidden="true"></i>
                        <span>
                            <strong>Motivo do cancelamento:</strong>
                            <?= e((string) $pedido['motivo_cancelamento']) ?>
                        </span>
                    </p>
                <?php elseif (!$cancelado): ?>
                    <p class="texto-body-sm estado-vazio__texto">
                        Tempo estimado: <?= (int) $pedido['tempo_estimado_min'] ?> minutos a partir do pedido.
                    </p>
                <?php endif; ?>
            </article>

            <article class="cartao cartao-grande">
                <h2 class="texto-headline-md">Itens</h2>

                <ul class="checkout__itens">
                    <?php foreach ($itens as $item): ?>
                        <li>
                            <span>
                                <?= (int) $item['quantidade'] ?>× <?= e((string) $item['produto_nome']) ?>
                                <?php foreach ($item['adicionais'] as $adicional): ?>
                                    <small class="confirmacao__adicionais">
                                        + <?= e((string) $adicional['adicional_nome']) ?>
                                        <?php if ((float) $adicional['preco_unitario'] > 0): ?>
                                            (<?= e(moeda((float) $adicional['preco_unitario'])) ?>)
                                        <?php endif; ?>
                                    </small>
                                <?php endforeach; ?>
                                <?php if (!empty($item['observacao_item'])): ?>
                                    <small class="confirmacao__observacao">
                                        <?= e((string) $item['observacao_item']) ?>
                                    </small>
                                <?php endif; ?>
                            </span>
                            <span><?= e(moeda((float) $item['subtotal_item'])) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <p class="linha-total">
                    <span>Subtotal</span>
                    <strong><?= e(moeda((float) $pedido['subtotal'])) ?></strong>
                </p>

                <?php if (!$ehRetirada): ?>
                    <p class="linha-total linha-total--sutil">
                        <span>Taxa de entrega</span>
                        <strong><?= e(moeda((float) $pedido['valor_taxa_entrega'])) ?></strong>
                    </p>
                <?php endif; ?>

                <p class="linha-total linha-total--destaque">
                    <span>Total</span>
                    <strong><?= e(moeda((float) $pedido['valor_total'])) ?></strong>
                </p>

                <?php if (!empty($pedido['observacao_geral'])): ?>
                    <p class="texto-body-sm">
                        <strong>Sua observação:</strong> <?= e((string) $pedido['observacao_geral']) ?>
                    </p>
                <?php endif; ?>
            </article>
        </div>

        <aside class="detalhe-pedido__acoes">
            <article class="cartao cartao-grande">
                <h2 class="texto-headline-md"><?= $ehRetirada ? 'Retirada' : 'Entrega' ?></h2>

                <?php if ($ehRetirada): ?>
                    <p class="texto-body-md">Retirada no local.</p>
                <?php else: ?>
                    <p class="texto-body-md">
                        <?= e((string) $pedido['endereco_logradouro']) ?>, <?= e((string) $pedido['endereco_numero']) ?>
                        <?php if (!empty($pedido['endereco_complemento'])): ?>
                            — <?= e((string) $pedido['endereco_complemento']) ?>
                        <?php endif; ?>
                        <br>
                        <?= e((string) $pedido['endereco_bairro']) ?>,
                        <?= e((string) $pedido['endereco_cidade']) ?>/<?= e((string) $pedido['endereco_uf']) ?>
                        <?php if (!empty($pedido['endereco_referencia'])): ?>
                            <br><small><?= e((string) $pedido['endereco_referencia']) ?></small>
                        <?php endif; ?>
                    </p>
                <?php endif; ?>

                <p class="texto-body-sm">
                    Pagamento: <strong><?= e(Pedido::rotuloFormaPagamento((string) $pedido['forma_pagamento'])) ?></strong>
                    — <?= $pedido['situacao_pagamento'] === Pedido::PAGAMENTO_CONFIRMADO
                        ? 'confirmado pela loja' : 'aguardando confirmação da loja' ?>
                </p>
            </article>

            <?php if ($podeAvaliar || $podeCancelar || $linkWhatsapp !== ''): ?>
                <article class="cartao cartao-grande">
                    <h2 class="texto-headline-md">Ações</h2>

                    <?php if ($podeAvaliar): ?>
                        <a class="btn btn-primario btn-bloco"
                           href="<?= url('meus-pedidos/avaliar') ?>?pedido=<?= $id ?>">
                            <i class="bi bi-star" aria-hidden="true"></i> Avaliar pedido
                        </a>
                    <?php endif; ?>

                    <?php if ($linkWhatsapp !== ''): ?>
                        <a class="btn btn-secundario btn-bloco" href="<?= e($linkWhatsapp) ?>"
                           target="_blank" rel="noopener noreferrer">
                            <i class="bi bi-whatsapp" aria-hidden="true"></i> Falar com a loja
                        </a>
                    <?php endif; ?>

                    <?php if ($podeCancelar): ?>
                        <form method="post" action="<?= url('pedido/cancelar') ?>" class="formulario"
                              onsubmit="return confirm('Cancelar este pedido?');">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="id" value="<?= $id ?>">

                            <div class="campo">
                                <label for="motivo_cancelamento">Motivo (opcional)</label>
                                <input type="text" id="motivo_cancelamento" name="motivo_cancelamento"
                                       class="form-control" maxlength="300">
                            </div>

                            <button type="submit" class="btn btn-secundario btn-bloco botao-perigo">
                                Cancelar pedido
                            </button>
                        </form>

                        <p class="texto-body-sm estado-vazio__texto">
                            O cancelamento só é possível enquanto a loja não começa a preparar.
                        </p>
                    <?php endif; ?>
                </article>
            <?php endif; ?>
        </aside>
    </div>
</section>
