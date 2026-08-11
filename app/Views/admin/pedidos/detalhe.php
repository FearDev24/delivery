<?php
/**
 * Detalhe do pedido — tela A04 do FSD.
 *
 * Reúne todas as ações da seção 12.2: avançar status, cancelar com motivo,
 * ajustar o tempo estimado, confirmar o pagamento, reimprimir a comanda,
 * abrir o WhatsApp e registrar observação interna.
 */

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

use App\Core\StatusPedido;
use App\Models\Pedido;

/** @var array<string, mixed> $pedido */
/** @var list<array<string, mixed>> $itens */
/** @var list<array{para: string, rotulo: string}> $proximos */
/** @var bool $podeCancelar */
/** @var bool $podeConfirmarPagamento */
/** @var string $linkWhatsapp */
/** @var array<string, mixed>|null $avaliacao */
/** @var string $csrfToken */

$id = (int) $pedido['id'];
$ehRetirada = $pedido['tipo_entrega'] === StatusPedido::TIPO_RETIRADA;
$status = (string) $pedido['status'];
?>
<section class="container-app secao">
    <p class="caminho-volta">
        <a href="<?= url('admin/pedidos') ?>">
            <i class="bi bi-arrow-left" aria-hidden="true"></i> Voltar ao painel
        </a>
    </p>

    <div class="cabecalho-secao">
        <h1 class="texto-headline-lg">Pedido #<?= $id ?></h1>
        <span class="<?= e(StatusPedido::classeCss($status)) ?>"><?= e(StatusPedido::rotulo($status)) ?></span>
    </div>

    <div class="detalhe-pedido">
        <div class="detalhe-pedido__coluna">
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
                                        <strong>Obs.:</strong> <?= e((string) $item['observacao_item']) ?>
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
                    <p class="aviso aviso--neutro">
                        <i class="bi bi-chat-left-text" aria-hidden="true"></i>
                        <span><strong>Observação do cliente:</strong> <?= e((string) $pedido['observacao_geral']) ?></span>
                    </p>
                <?php endif; ?>
            </article>

            <article class="cartao cartao-grande">
                <h2 class="texto-headline-md">Cliente e entrega</h2>

                <p class="texto-body-md">
                    <strong><?= e((string) $pedido['cliente_nome']) ?></strong><br>
                    <?= e((string) $pedido['cliente_telefone']) ?>
                </p>

                <?php if ($ehRetirada): ?>
                    <p class="texto-body-md"><strong>Retirada no local.</strong></p>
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
                        ? 'confirmado' : 'aguardando confirmação' ?>
                </p>

                <?php if ($linkWhatsapp !== ''): ?>
                    <?php // Link wa.me: abre o aplicativo. Não há envio automático (FSD 23). ?>
                    <a class="btn btn-secundario" href="<?= e($linkWhatsapp) ?>"
                       target="_blank" rel="noopener noreferrer">
                        <i class="bi bi-whatsapp" aria-hidden="true"></i> Falar com o cliente
                    </a>
                <?php endif; ?>
            </article>

            <?php // A avaliação só existe depois do pedido concluído (FSD 14.8). ?>
            <?php if ($avaliacao !== null): ?>
                <article class="cartao cartao-grande">
                    <h2 class="texto-headline-md">Avaliação do cliente</h2>

                    <p class="avaliacao__nota">
                        <span class="avaliacao__valor"><?= (int) $avaliacao['nota'] ?></span>
                        <span class="avaliacao__estrelas" aria-hidden="true">
                            <?= str_repeat('★', (int) $avaliacao['nota'])
                                . str_repeat('☆', 5 - (int) $avaliacao['nota']) ?>
                        </span>
                        <span class="rotulo-oculto"><?= (int) $avaliacao['nota'] ?> de 5</span>
                    </p>

                    <?php if (!empty($avaliacao['comentario'])): ?>
                        <p class="avaliacao__comentario"><?= e((string) $avaliacao['comentario']) ?></p>
                    <?php else: ?>
                        <p class="texto-body-sm estado-vazio__texto">Sem comentário.</p>
                    <?php endif; ?>

                    <p class="texto-body-sm estado-vazio__texto">
                        Enviada em <?= e(data_br((string) $avaliacao['criado_em'], true)) ?>.
                        O cliente não vê esta avaliação.
                    </p>
                </article>
            <?php endif; ?>

            <article class="cartao cartao-grande">
                <h2 class="texto-headline-md">Observação interna</h2>
                <p class="texto-body-sm estado-vazio__texto">
                    Só a loja vê. Não aparece para o cliente nem na comanda.
                </p>

                <form method="post" action="<?= url('admin/pedidos/observacao') ?>" class="formulario">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="id" value="<?= $id ?>">

                    <div class="campo">
                        <label class="rotulo-oculto" for="observacao_interna">Observação interna</label>
                        <textarea id="observacao_interna" name="observacao_interna" class="form-control"
                                  rows="3" maxlength="500"
                                  placeholder="Ex.: cliente pediu para ligar ao chegar"><?= e((string) ($pedido['observacao_interna'] ?? '')) ?></textarea>
                    </div>

                    <button type="submit" class="botao-acao">Salvar observação</button>
                </form>
            </article>
        </div>

        <aside class="detalhe-pedido__acoes">
            <article class="cartao cartao-grande">
                <h2 class="texto-headline-md">Situação</h2>

                <?php if ($proximos === []): ?>
                    <p class="texto-body-sm estado-vazio__texto">
                        <?= StatusPedido::concluido($status) || $status === StatusPedido::CANCELADO
                            ? 'Este pedido está encerrado.'
                            : 'Nenhum avanço disponível.' ?>
                    </p>
                <?php else: ?>
                    <?php foreach ($proximos as $destino): ?>
                        <form method="post" action="<?= url('admin/pedidos/status') ?>">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="id" value="<?= $id ?>">
                            <input type="hidden" name="status" value="<?= e($destino['para']) ?>">
                            <button type="submit" class="btn btn-primario btn-bloco">
                                Marcar como <?= e($destino['rotulo']) ?>
                            </button>
                        </form>
                    <?php endforeach; ?>
                <?php endif; ?>

                <?php if ($pedido['status'] === StatusPedido::CANCELADO): ?>
                    <p class="texto-body-sm">
                        Cancelado em <?= e(data_br((string) $pedido['cancelado_em'], true)) ?>
                        <?= $pedido['cancelado_por_perfil'] === StatusPedido::PERFIL_CLIENTE
                            ? 'pelo cliente' : 'pela loja' ?>.
                        <?php if (!empty($pedido['motivo_cancelamento'])): ?>
                            <br><strong>Motivo:</strong> <?= e((string) $pedido['motivo_cancelamento']) ?>
                        <?php endif; ?>
                    </p>
                <?php endif; ?>
            </article>

            <article class="cartao cartao-grande">
                <h2 class="texto-headline-md">Pagamento</h2>

                <?php if ($pedido['situacao_pagamento'] === Pedido::PAGAMENTO_CONFIRMADO): ?>
                    <p class="texto-body-sm">
                        <span class="status status-entregue">Confirmado</span><br>
                        em <?= e(data_br((string) $pedido['pagamento_confirmado_em'], true)) ?>.
                    </p>
                <?php elseif ($podeConfirmarPagamento): ?>
                    <p class="texto-body-sm estado-vazio__texto">
                        Confira o comprovante fora do sistema antes de confirmar.
                        O sistema não verifica pagamento.
                    </p>

                    <form method="post" action="<?= url('admin/pedidos/pagamento') ?>"
                          onsubmit="return confirm('Confirmar o recebimento do pagamento deste pedido?');">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="id" value="<?= $id ?>">
                        <button type="submit" class="btn btn-primario btn-bloco">
                            <i class="bi bi-cash-coin" aria-hidden="true"></i> Confirmar pagamento
                        </button>
                    </form>
                <?php else: ?>
                    <p class="texto-body-sm estado-vazio__texto">
                        Pedido cancelado: não há pagamento a confirmar.
                    </p>
                <?php endif; ?>
            </article>

            <?php if ($podeCancelar): ?>
                <article class="cartao cartao-grande">
                    <h2 class="texto-headline-md">Cancelar</h2>

                    <form method="post" action="<?= url('admin/pedidos/cancelar') ?>" class="formulario"
                          onsubmit="return confirm('Cancelar este pedido? A ação não pode ser desfeita.');">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="id" value="<?= $id ?>">

                        <div class="campo">
                            <label for="motivo_cancelamento">Motivo (opcional)</label>
                            <input type="text" id="motivo_cancelamento" name="motivo_cancelamento"
                                   class="form-control" maxlength="300"
                                   placeholder="Ex.: faltou ingrediente">
                        </div>

                        <button type="submit" class="btn btn-secundario btn-bloco botao-perigo">
                            Cancelar pedido
                        </button>
                    </form>
                </article>
            <?php endif; ?>

            <article class="cartao cartao-grande">
                <h2 class="texto-headline-md">Tempo estimado</h2>

                <form method="post" action="<?= url('admin/pedidos/tempo') ?>" class="formulario">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="id" value="<?= $id ?>">

                    <div class="campo">
                        <label for="tempo_estimado_min">Minutos</label>
                        <input type="number" id="tempo_estimado_min" name="tempo_estimado_min"
                               class="form-control campo-quantidade" min="1" max="600" step="1"
                               value="<?= (int) $pedido['tempo_estimado_min'] ?>">
                    </div>

                    <button type="submit" class="botao-acao">Atualizar tempo</button>
                </form>
            </article>

            <article class="cartao cartao-grande">
                <h2 class="texto-headline-md">Comanda</h2>

                <p class="texto-body-sm">
                    <?php if ((int) $pedido['impresso'] === 1): ?>
                        Impressa pela primeira vez em <?= e(data_br((string) $pedido['impresso_em'], true)) ?>.<br>
                        Total de impressões: <?= (int) $pedido['qtd_impressoes'] ?>.
                    <?php else: ?>
                        <strong>Ainda não impressa.</strong>
                    <?php endif; ?>
                </p>

                <form method="post" action="<?= url('admin/pedidos/reimprimir') ?>">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="id" value="<?= $id ?>">
                    <button type="submit" class="btn btn-secundario btn-bloco">
                        <i class="bi bi-printer" aria-hidden="true"></i> Imprimir comanda
                    </button>
                </form>
            </article>

            <article class="cartao cartao-grande">
                <h2 class="texto-headline-md">Registro</h2>
                <p class="texto-body-sm">
                    Criado em <?= e(data_br((string) $pedido['criado_em'], true)) ?><br>
                    <?php if (!empty($pedido['atualizado_em'])): ?>
                        Última alteração em <?= e(data_br((string) $pedido['atualizado_em'], true)) ?><br>
                    <?php endif; ?>
                    <?php if (!empty($pedido['concluido_em'])): ?>
                        Concluído em <?= e(data_br((string) $pedido['concluido_em'], true)) ?>
                    <?php endif; ?>
                </p>
            </article>
        </aside>
    </div>
</section>
