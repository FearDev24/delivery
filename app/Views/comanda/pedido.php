<?php
/**
 * Conteúdo da comanda — tela A05 do FSD.
 *
 * O conteúdo é o da seção 12.2: nome da loja, número do pedido, data e hora,
 * nome e telefone do cliente, tipo de entrega, endereço completo ou indicação
 * de retirada, itens com quantidade, adicionais e observações, observação
 * geral, forma e situação do pagamento, taxa de entrega e total.
 *
 * Atenção redobrada no escape: observações e nomes vêm do cliente e aparecem
 * aqui e no painel, que são telas de alta visibilidade (FSD 24.4).
 */

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

use App\Core\StatusPedido;
use App\Models\Pedido;

/** @var array<string, mixed> $pedido */
/** @var list<array<string, mixed>> $itens */
/** @var string $nomeLoja */

$ehRetirada = $pedido['tipo_entrega'] === StatusPedido::TIPO_RETIRADA;
$pago = $pedido['situacao_pagamento'] === Pedido::PAGAMENTO_CONFIRMADO;
?>
<h1><?= e($nomeLoja) ?></h1>

<p class="centro grande forte">PEDIDO Nº <?= (int) $pedido['id'] ?></p>
<p class="centro"><?= e(data_br((string) $pedido['criado_em'], true)) ?></p>

<div class="separador"></div>

<p class="forte"><?= $ehRetirada ? 'RETIRADA NO LOCAL' : 'ENTREGA' ?></p>

<p>
    <span class="forte">Cliente:</span> <?= e((string) $pedido['cliente_nome']) ?><br>
    <span class="forte">Telefone:</span> <?= e((string) $pedido['cliente_telefone']) ?>
</p>

<?php if (!$ehRetirada): ?>
    <p>
        <span class="forte">Endereço:</span><br>
        <?= e((string) $pedido['endereco_logradouro']) ?>, <?= e((string) $pedido['endereco_numero']) ?>
        <?php if (!empty($pedido['endereco_complemento'])): ?>
            <br><?= e((string) $pedido['endereco_complemento']) ?>
        <?php endif; ?>
        <br><?= e((string) $pedido['endereco_bairro']) ?>
        <br><?= e((string) $pedido['endereco_cidade']) ?>/<?= e((string) $pedido['endereco_uf']) ?>
        <?php if (!empty($pedido['endereco_cep'])): ?>
            <br>CEP <?= e((string) $pedido['endereco_cep']) ?>
        <?php endif; ?>
        <?php if (!empty($pedido['endereco_referencia'])): ?>
            <br>Ref.: <?= e((string) $pedido['endereco_referencia']) ?>
        <?php endif; ?>
    </p>
<?php endif; ?>

<div class="separador"></div>

<h2>Itens</h2>

<?php foreach ($itens as $item): ?>
    <div class="item">
        <div class="linha item__titulo">
            <span><?= (int) $item['quantidade'] ?>x <?= e((string) $item['produto_nome']) ?></span>
            <span><?= e(moeda((float) $item['subtotal_item'])) ?></span>
        </div>

        <?php foreach ($item['adicionais'] as $adicional): ?>
            <div class="item__detalhe">
                + <?= e((string) $adicional['adicional_nome']) ?>
                <?php if ((float) $adicional['preco_unitario'] > 0): ?>
                    (<?= e(moeda((float) $adicional['preco_unitario'])) ?>)
                <?php endif; ?>
            </div>
        <?php endforeach; ?>

        <?php if (!empty($item['observacao_item'])): ?>
            <div class="item__detalhe forte">
                OBS: <?= e((string) $item['observacao_item']) ?>
            </div>
        <?php endif; ?>
    </div>
<?php endforeach; ?>

<?php if (!empty($pedido['observacao_geral'])): ?>
    <div class="separador"></div>
    <p class="forte">OBSERVAÇÃO DO PEDIDO:</p>
    <p><?= e((string) $pedido['observacao_geral']) ?></p>
<?php endif; ?>

<div class="separador"></div>

<div class="linha">
    <span>Subtotal</span>
    <span><?= e(moeda((float) $pedido['subtotal'])) ?></span>
</div>

<?php if (!$ehRetirada): ?>
    <div class="linha">
        <span>Taxa de entrega</span>
        <span><?= e(moeda((float) $pedido['valor_taxa_entrega'])) ?></span>
    </div>
<?php endif; ?>

<div class="linha total">
    <span>TOTAL</span>
    <span><?= e(moeda((float) $pedido['valor_total'])) ?></span>
</div>

<div class="separador"></div>

<p>
    <span class="forte">Pagamento:</span>
    <?= e(Pedido::rotuloFormaPagamento((string) $pedido['forma_pagamento'])) ?>
    — <?= $pago ? 'PAGO' : 'A RECEBER' ?>
</p>

<p>
    <span class="forte">Situação:</span>
    <?= e(StatusPedido::rotulo((string) $pedido['status'])) ?>
</p>

<p><span class="forte">Tempo estimado:</span> <?= (int) $pedido['tempo_estimado_min'] ?> min</p>

<?php if ((int) $pedido['qtd_impressoes'] > 0): ?>
    <?php // Deixa claro no papel que aquela via é uma reimpressão. ?>
    <p class="centro">** REIMPRESSÃO (via <?= (int) $pedido['qtd_impressoes'] + 1 ?>) **</p>
<?php endif; ?>

<div class="rodape">
    <?= e($nomeLoja) ?><br>
    Impresso em <?= e(date('d/m/Y H:i')) ?>
</div>
