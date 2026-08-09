<?php
/**
 * Confirmação do pedido — tela T13 do FSD.
 *
 * O bloco de Pix só aparece quando a chave ou o QR Code estão configurados.
 * Faltando os dois, a tela orienta o contato pelo WhatsApp (FSD 12.1, T13).
 */

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

use App\Core\StatusPedido;
use App\Core\Upload;
use App\Models\Pedido;

/** @var array<string, mixed> $pedido */
/** @var list<array<string, mixed>> $itens */
/** @var bool $ehRetirada */
/** @var string $chavePix */
/** @var string $qrCodePix */
/** @var string $linkWhatsapp */
/** @var bool $podeCancelar */
/** @var string $csrfToken */

$status = (string) $pedido['status'];
$cancelado = $status === StatusPedido::CANCELADO;

// Pedido cancelado não tem pagamento a combinar: o bloco do Pix e o botão de
// comprovante deixam de fazer sentido.
$ehPix = $pedido['forma_pagamento'] === Pedido::PAGAMENTO_PIX && !$cancelado;
$temDadosPix = $chavePix !== '' || $qrCodePix !== '';
?>
<section class="container-app secao">
    <div class="cartao cartao-grande confirmacao">
        <?php if ($cancelado): ?>
            <p class="confirmacao__selo confirmacao__selo--cancelado">
                <i class="bi bi-x-circle-fill" aria-hidden="true"></i>
                Pedido cancelado
            </p>
        <?php else: ?>
            <p class="confirmacao__selo">
                <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                Pedido recebido!
            </p>
        <?php endif; ?>

        <h1 class="texto-headline-lg">Pedido nº <?= (int) $pedido['id'] ?></h1>

        <p class="texto-body-lg">
            <span class="<?= e(StatusPedido::classeCss($status)) ?>"><?= e(StatusPedido::rotulo($status)) ?></span>
        </p>

        <?php if ($cancelado): ?>
            <p class="texto-body-md">
                Este pedido foi cancelado
                <?= $pedido['cancelado_por_perfil'] === StatusPedido::PERFIL_CLIENTE
                    ? 'por você' : 'pela loja' ?>.
                <?php if (!empty($pedido['motivo_cancelamento'])): ?>
                    <br><strong>Motivo:</strong> <?= e((string) $pedido['motivo_cancelamento']) ?>
                <?php endif; ?>
            </p>
        <?php else: ?>
            <p class="texto-body-md">
                <?php if ($ehRetirada): ?>
                    <i class="bi bi-shop" aria-hidden="true"></i>
                    Retirada no local. Ficará pronto em cerca de
                <?php else: ?>
                    <i class="bi bi-scooter" aria-hidden="true"></i>
                    Entrega prevista em cerca de
                <?php endif; ?>
                <strong><?= (int) $pedido['tempo_estimado_min'] ?> minutos</strong>.
            </p>
        <?php endif; ?>

        <?php // Desistir só vale enquanto a loja não começou a preparar (FSD 14.7). ?>
        <?php if ($podeCancelar): ?>
            <form method="post" action="<?= url('pedido/cancelar') ?>" class="confirmacao__cancelar"
                  onsubmit="return confirm('Cancelar este pedido?');">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="id" value="<?= (int) $pedido['id'] ?>">

                <label class="rotulo-oculto" for="motivo_cancelamento">Motivo do cancelamento</label>
                <input type="text" id="motivo_cancelamento" name="motivo_cancelamento"
                       class="form-control" maxlength="300" placeholder="Motivo (opcional)">

                <button type="submit" class="botao-acao botao-acao--perigo">Cancelar pedido</button>
            </form>

            <p class="texto-body-sm estado-vazio__texto">
                O cancelamento só é possível enquanto a loja não começa a preparar.
            </p>
        <?php endif; ?>
    </div>

    <div class="confirmacao__grade">
        <article class="cartao cartao-grande">
            <h2 class="texto-headline-md">Resumo</h2>

            <ul class="checkout__itens">
                <?php foreach ($itens as $item): ?>
                    <li>
                        <span>
                            <?= (int) $item['quantidade'] ?>× <?= e((string) $item['produto_nome']) ?>
                            <?php if ($item['adicionais'] !== []): ?>
                                <small class="confirmacao__adicionais">
                                    <?php foreach ($item['adicionais'] as $adicional): ?>
                                        + <?= e((string) $adicional['adicional_nome']) ?>
                                    <?php endforeach; ?>
                                </small>
                            <?php endif; ?>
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

            <p class="texto-body-sm">
                Pagamento: <strong><?= e(Pedido::rotuloFormaPagamento((string) $pedido['forma_pagamento'])) ?></strong>
                — <?= $pedido['situacao_pagamento'] === Pedido::PAGAMENTO_CONFIRMADO ? 'confirmado' : 'aguardando confirmação da loja' ?>
            </p>

            <?php if ($ehRetirada): ?>
                <p class="texto-body-sm"><strong>Retirada no local.</strong></p>
            <?php else: ?>
                <p class="texto-body-sm">
                    <strong>Entrega em:</strong><br>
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

            <?php if (!empty($pedido['observacao_geral'])): ?>
                <p class="texto-body-sm">
                    <strong>Observação:</strong> <?= e((string) $pedido['observacao_geral']) ?>
                </p>
            <?php endif; ?>
        </article>

        <article class="cartao cartao-grande">
            <h2 class="texto-headline-md">Pagamento</h2>

            <?php if ($cancelado): ?>
                <p class="texto-body-md">
                    Não há nada a pagar: este pedido foi cancelado.
                </p>
            <?php elseif ($ehPix && $temDadosPix): ?>
                <?php if ($chavePix !== ''): ?>
                    <p class="rotulo">Chave Pix</p>
                    <div class="chave-pix">
                        <code id="chave-pix"><?= e($chavePix) ?></code>
                        <button type="button" class="btn btn-secundario btn-pequeno" data-copiar="#chave-pix">
                            <i class="bi bi-clipboard" aria-hidden="true"></i> Copiar
                        </button>
                    </div>
                <?php endif; ?>

                <?php if ($qrCodePix !== ''): ?>
                    <p class="rotulo">QR Code</p>
                    <img class="qrcode-pix" src="<?= e(Upload::url('loja', $qrCodePix)) ?>"
                         alt="QR Code do Pix da loja">
                <?php endif; ?>
            <?php elseif ($ehPix): ?>
                <p class="aviso aviso--atencao">
                    <i class="bi bi-info-circle" aria-hidden="true"></i>
                    <span>A loja ainda não cadastrou a chave Pix. Entre em contato pelo WhatsApp para combinar o pagamento.</span>
                </p>
            <?php else: ?>
                <p class="texto-body-md">
                    Pagamento em <strong><?= e(Pedido::rotuloFormaPagamento((string) $pedido['forma_pagamento'])) ?></strong>,
                    combinado diretamente com a loja
                    <?= $ehRetirada ? 'na retirada.' : 'na entrega.' ?>
                </p>
            <?php endif; ?>

            <?php if ($linkWhatsapp !== ''): ?>
                <?php // Link wa.me: abre o aplicativo, não envia nada sozinho (FSD 23). ?>
                <a class="btn <?= $cancelado ? 'btn-secundario' : 'btn-primario' ?> btn-bloco"
                   href="<?= e($linkWhatsapp) ?>" target="_blank" rel="noopener noreferrer">
                    <i class="bi bi-whatsapp" aria-hidden="true"></i>
                    <?= $ehPix ? 'Enviar comprovante pelo WhatsApp' : 'Falar com a loja no WhatsApp' ?>
                </a>
            <?php elseif (!$cancelado): ?>
                <p class="texto-body-sm">A loja ainda não cadastrou o número de WhatsApp.</p>
            <?php endif; ?>

            <a class="btn btn-secundario btn-bloco" href="<?= url('cardapio') ?>">Voltar ao cardápio</a>
        </article>
    </div>
</section>
