<?php
/**
 * Checkout — tela T12 do FSD.
 *
 * A tela impede o que dá para impedir aqui, mas quem decide é o servidor:
 * todas as validações são refeitas no `confirmar()` (FSD 12.1, T12).
 */

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

/** @var array{itens: list<array<string, mixed>>, subtotal: float} $resumo */
/** @var list<array<string, mixed>> $enderecos */
/** @var bool $temBairroAtendido */
/** @var string $observacaoGeral */
/** @var float $valorMinimo */
/** @var float $faltaParaMinimo */
/** @var int $tempoEstimado */
/** @var array<string, string> $formasPagamento */
/** @var bool $lojaAberta */
/** @var string $horarioDeHoje */
/** @var string $csrfToken */

$abaixoDoMinimo = $valorMinimo > 0 && $resumo['subtotal'] < $valorMinimo;

// Só endereços com bairro ainda ativo podem receber entrega (FSD 14.7).
$enderecosDisponiveis = array_values(array_filter(
    $enderecos,
    static fn (array $endereco): bool => (int) $endereco['bairro_ativo'] === 1
));

$podeEntregar = $enderecosDisponiveis !== [];
$bloqueado = !$lojaAberta || $abaixoDoMinimo;
?>
<section class="container-app secao">
    <h1 class="texto-headline-lg">Finalizar pedido</h1>

    <?php if (!$lojaAberta): ?>
        <p class="aviso aviso--erro">
            <i class="bi bi-clock-history" aria-hidden="true"></i>
            <span>No momento estamos fechados. <?= e($horarioDeHoje) ?></span>
        </p>
    <?php endif; ?>

    <?php if ($abaixoDoMinimo): ?>
        <p class="aviso aviso--erro">
            <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
            <span>
                O pedido mínimo é de <?= e(moeda($valorMinimo)) ?>.
                Faltam <?= e(moeda($faltaParaMinimo)) ?>.
            </span>
        </p>
    <?php endif; ?>

    <form method="post" action="<?= url('checkout/confirmar') ?>" class="checkout">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

        <div class="checkout__coluna">
            <fieldset class="cartao cartao-grande">
                <legend class="texto-headline-md">Como você quer receber?</legend>

                <label class="opcao">
                    <input type="radio" name="tipo_entrega" value="entrega"
                           <?= $podeEntregar ? 'checked' : 'disabled' ?>>
                    <span>
                        <strong>Entrega</strong>
                        <small>A taxa depende do bairro escolhido.</small>
                    </span>
                </label>

                <label class="opcao">
                    <input type="radio" name="tipo_entrega" value="retirada"
                           <?= $podeEntregar ? '' : 'checked' ?>>
                    <span>
                        <strong>Retirada no local</strong>
                        <small>Sem taxa de entrega.</small>
                    </span>
                </label>

                <?php if (!$temBairroAtendido): ?>
                    <p class="aviso aviso--atencao">
                        <i class="bi bi-info-circle" aria-hidden="true"></i>
                        <span>A loja ainda não cadastrou bairros atendidos. Por enquanto só é possível retirar no local.</span>
                    </p>
                <?php elseif (!$podeEntregar): ?>
                    <p class="aviso aviso--atencao">
                        <i class="bi bi-geo-alt" aria-hidden="true"></i>
                        <span>
                            Você ainda não tem endereço em um bairro atendido.
                            <a href="<?= url('meus-enderecos/novo') ?>">Cadastrar endereço</a>
                        </span>
                    </p>
                <?php endif; ?>
            </fieldset>

            <?php if ($podeEntregar): ?>
                <fieldset class="cartao cartao-grande" id="bloco-endereco">
                    <legend class="texto-headline-md">Endereço de entrega</legend>

                    <?php foreach ($enderecosDisponiveis as $indice => $endereco): ?>
                        <label class="opcao">
                            <input type="radio" name="endereco_id" value="<?= (int) $endereco['id'] ?>"
                                   <?= $indice === 0 ? 'checked' : '' ?>
                                   data-taxa="<?= e(number_format((float) $endereco['valor_taxa'], 2, '.', '')) ?>">
                            <span>
                                <strong>
                                    <?= $endereco['apelido'] !== null && $endereco['apelido'] !== ''
                                        ? e((string) $endereco['apelido'])
                                        : e((string) $endereco['logradouro']) ?>
                                </strong>
                                <small>
                                    <?= e((string) $endereco['logradouro']) ?>, <?= e((string) $endereco['numero']) ?>
                                    <?php if (!empty($endereco['complemento'])): ?>
                                        — <?= e((string) $endereco['complemento']) ?>
                                    <?php endif; ?>
                                    <br>
                                    <?= e((string) $endereco['bairro']) ?>,
                                    <?= e((string) $endereco['cidade']) ?>/<?= e((string) $endereco['uf']) ?>
                                    — taxa <?= e(moeda((float) $endereco['valor_taxa'])) ?>
                                </small>
                            </span>
                        </label>
                    <?php endforeach; ?>

                    <a class="botao-acao" href="<?= url('meus-enderecos/novo') ?>">
                        <i class="bi bi-plus-circle" aria-hidden="true"></i> Cadastrar outro endereço
                    </a>
                </fieldset>
            <?php endif; ?>

            <fieldset class="cartao cartao-grande">
                <legend class="texto-headline-md">Forma de pagamento</legend>

                <?php $primeira = true; ?>
                <?php foreach ($formasPagamento as $valor => $rotulo): ?>
                    <label class="opcao">
                        <input type="radio" name="forma_pagamento" value="<?= e($valor) ?>"
                               <?= $primeira ? 'checked' : '' ?>>
                        <span><strong><?= e($rotulo) ?></strong></span>
                    </label>
                    <?php $primeira = false; ?>
                <?php endforeach; ?>

                <p class="texto-body-sm estado-vazio__texto">
                    O pagamento é combinado com a loja. O sistema apenas registra a forma escolhida.
                </p>
            </fieldset>

            <fieldset class="cartao cartao-grande">
                <legend class="texto-headline-md">Observação</legend>
                <div class="campo">
                    <label for="observacao_geral">Alguma instrução para a loja?</label>
                    <textarea id="observacao_geral" name="observacao_geral" class="form-control" rows="3"
                              maxlength="500"
                              placeholder="Ex.: sem cebola, entregar na portaria"><?= e($observacaoGeral) ?></textarea>
                </div>
            </fieldset>
        </div>

        <aside class="cartao cartao-grande checkout__resumo">
            <h2 class="texto-headline-md">Seu pedido</h2>

            <ul class="checkout__itens">
                <?php foreach ($resumo['itens'] as $item): ?>
                    <li>
                        <span><?= (int) $item['quantidade'] ?>× <?= e((string) $item['produto_nome']) ?></span>
                        <span><?= e(moeda((float) $item['subtotal_item'])) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>

            <p class="linha-total">
                <span>Subtotal</span>
                <strong><?= e(moeda($resumo['subtotal'])) ?></strong>
            </p>

            <p class="linha-total linha-total--sutil">
                <span>Taxa de entrega</span>
                <strong data-taxa-entrega>—</strong>
            </p>

            <p class="linha-total linha-total--destaque">
                <span>Total</span>
                <strong data-total-pedido><?= e(moeda($resumo['subtotal'])) ?></strong>
            </p>

            <p class="texto-body-sm">Tempo estimado: <?= (int) $tempoEstimado ?> minutos.</p>

            <button type="submit" class="btn btn-primario btn-bloco" <?= $bloqueado ? 'disabled' : '' ?>>
                Confirmar pedido
            </button>

            <a class="btn btn-secundario btn-bloco" href="<?= url('carrinho') ?>">Voltar ao carrinho</a>

            <p class="texto-body-sm estado-vazio__texto">
                Os valores são conferidos pelo servidor no momento da confirmação.
            </p>
        </aside>
    </form>
</section>

<?php
// O subtotal vai ao JavaScript apenas para atualizar o total exibido enquanto
// o cliente escolhe. O valor que vale é o recalculado no servidor.
?>
<script>
    window.checkoutSubtotal = <?= json_encode($resumo['subtotal'], JSON_THROW_ON_ERROR) ?>;
</script>
