<?php
/**
 * Carrinho — tela T04 do FSD.
 *
 * Os valores exibidos já vêm calculados pelo servidor. A view apenas mostra,
 * com escape em todo conteúdo do usuário (FSD 24.4).
 */

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

use App\Core\Upload;

/** @var array{itens: list<array<string, mixed>>, subtotal: float, temImpedimento: bool, impedimentos: list<string>} $resumo */
/** @var string $observacaoGeral */
/** @var float $valorMinimo */
/** @var float $faltaParaMinimo */
/** @var bool $lojaAberta */
/** @var string $horarioDeHoje */
/** @var string $csrfToken */

$vazio = $resumo['itens'] === [];
$abaixoDoMinimo = $valorMinimo > 0 && $resumo['subtotal'] < $valorMinimo;
?>
<section class="container-app secao">
    <h1 class="texto-headline-lg">Carrinho</h1>

    <?php if ($vazio): ?>
        <div class="cartao cartao-grande estado-vazio">
            <img src="<?= url_asset('assets/img/placeholder.svg') ?>" alt="" class="estado-vazio__imagem">
            <h2 class="texto-headline-md">Seu carrinho está vazio</h2>
            <p class="texto-body-md estado-vazio__texto">
                Escolha os lanches no cardápio e eles aparecem aqui.
            </p>
            <a class="btn btn-primario" href="<?= url('cardapio') ?>">Ver o cardápio</a>
        </div>
    <?php else: ?>

        <?php if (!$lojaAberta): ?>
            <p class="aviso aviso--atencao">
                <i class="bi bi-clock-history" aria-hidden="true"></i>
                <span>No momento estamos fechados. <?= e($horarioDeHoje) ?></span>
            </p>
        <?php endif; ?>

        <?php // Item que ficou indisponível bloqueia a finalização (FSD 12.1, T04). ?>
        <?php foreach ($resumo['impedimentos'] as $impedimento): ?>
            <p class="aviso aviso--erro">
                <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
                <span><?= e($impedimento) ?> Remova o item para continuar.</span>
            </p>
        <?php endforeach; ?>

        <div class="carrinho">
            <div class="carrinho__itens">
                <?php foreach ($resumo['itens'] as $item): ?>
                    <?php $bloqueado = $item['impedimento'] !== null; ?>
                    <article class="cartao item-carrinho<?= $bloqueado ? ' item-carrinho--bloqueado' : '' ?>">
                        <img class="item-carrinho__foto"
                             src="<?= e(Upload::url('produtos', $item['imagem_arquivo'])) ?>"
                             alt="<?= e((string) $item['produto_nome']) ?>">

                        <div class="item-carrinho__dados">
                            <h2 class="texto-headline-md"><?= e((string) $item['produto_nome']) ?></h2>

                            <?php if ($bloqueado): ?>
                                <p><span class="status status-cancelado">Indisponível</span></p>
                            <?php else: ?>
                                <p class="texto-body-sm"><?= e(moeda((float) $item['preco_unitario'])) ?> a unidade</p>
                            <?php endif; ?>

                            <?php if ($item['adicionais'] !== []): ?>
                                <ul class="lista-adicionais lista-adicionais--compacta">
                                    <?php foreach ($item['adicionais'] as $adicional): ?>
                                        <li>
                                            <span>+ <?= e((string) $adicional['nome']) ?></span>
                                            <?php if ((float) $adicional['preco'] > 0): ?>
                                                <span class="lista-adicionais__preco">
                                                    <?= e(moeda((float) $adicional['preco'])) ?>
                                                </span>
                                            <?php endif; ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>

                            <?php if ($item['observacao'] !== ''): ?>
                                <p class="texto-body-sm item-carrinho__observacao">
                                    <i class="bi bi-chat-left-text" aria-hidden="true"></i>
                                    <?= e((string) $item['observacao']) ?>
                                </p>
                            <?php endif; ?>

                            <div class="item-carrinho__acoes">
                                <?php if (!$bloqueado): ?>
                                    <form method="post" action="<?= url('carrinho/atualizar') ?>" class="formulario-inline">
                                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                        <input type="hidden" name="assinatura" value="<?= e((string) $item['assinatura']) ?>">
                                        <label class="rotulo-oculto" for="qtd-<?= e((string) $item['assinatura']) ?>">
                                            Quantidade de <?= e((string) $item['produto_nome']) ?>
                                        </label>
                                        <input class="form-control campo-quantidade" type="number"
                                               id="qtd-<?= e((string) $item['assinatura']) ?>"
                                               name="quantidade" value="<?= (int) $item['quantidade'] ?>"
                                               min="1" max="99" step="1">
                                        <button type="submit" class="botao-acao">Atualizar</button>
                                    </form>
                                <?php endif; ?>

                                <form method="post" action="<?= url('carrinho/remover') ?>" class="formulario-inline">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                    <input type="hidden" name="assinatura" value="<?= e((string) $item['assinatura']) ?>">
                                    <button type="submit" class="botao-acao botao-acao--perigo">
                                        <i class="bi bi-trash" aria-hidden="true"></i> Remover
                                    </button>
                                </form>
                            </div>
                        </div>

                        <p class="item-carrinho__subtotal">
                            <?= $bloqueado ? '—' : e(moeda((float) $item['subtotal_item'])) ?>
                        </p>
                    </article>
                <?php endforeach; ?>

                <form method="post" action="<?= url('carrinho/esvaziar') ?>" class="carrinho__esvaziar">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <button type="submit" class="botao-acao botao-acao--perigo">Esvaziar carrinho</button>
                </form>
            </div>

            <aside class="cartao cartao-grande carrinho__resumo">
                <h2 class="texto-headline-md">Resumo</h2>

                <form method="post" action="<?= url('carrinho/observacao') ?>" class="formulario">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <div class="campo">
                        <label for="observacao_geral">Observação do pedido</label>
                        <textarea id="observacao_geral" name="observacao_geral" class="form-control" rows="3"
                                  maxlength="500"
                                  placeholder="Ex.: sem cebola, entregar na portaria"><?= e($observacaoGeral) ?></textarea>
                    </div>
                    <button type="submit" class="botao-acao">Salvar observação</button>
                </form>

                <p class="linha-total">
                    <span>Subtotal</span>
                    <strong><?= e(moeda($resumo['subtotal'])) ?></strong>
                </p>

                <p class="texto-body-sm estado-vazio__texto">
                    A taxa de entrega é calculada na próxima etapa, conforme o bairro.
                </p>

                <?php if ($abaixoDoMinimo): ?>
                    <p class="aviso aviso--atencao">
                        <i class="bi bi-info-circle" aria-hidden="true"></i>
                        <span>
                            O pedido mínimo é de <?= e(moeda($valorMinimo)) ?>.
                            Faltam <?= e(moeda($faltaParaMinimo)) ?>.
                        </span>
                    </p>
                <?php endif; ?>

                <?php if ($resumo['temImpedimento'] || $abaixoDoMinimo): ?>
                    <button type="button" class="btn btn-primario btn-bloco" disabled>Finalizar pedido</button>
                <?php else: ?>
                    <a class="btn btn-primario btn-bloco" href="<?= url('checkout') ?>">Finalizar pedido</a>
                <?php endif; ?>

                <a class="btn btn-secundario btn-bloco" href="<?= url('cardapio') ?>">Continuar comprando</a>
            </aside>
        </div>
    <?php endif; ?>
</section>
