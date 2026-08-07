<?php
/**
 * Corpo compartilhado das telas de erro (tela A21 do FSD).
 *
 * Recebe $icone, $titulo e $mensagem da view que o incluiu. Nunca exibe
 * caminho de arquivo, nome de tabela, SQL ou pilha de chamadas — o detalhe
 * técnico só aparece em desenvolvimento, num bloco separado e identificado.
 */

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

/** @var string $icone */
/** @var string $titulo */
/** @var string $mensagem */
/** @var int $codigo */
$referencia = $referencia ?? null;
$tecnico    = $tecnico ?? null;
?>
<div class="cartao cartao-grande tela-erro">
    <i class="bi <?= e($icone) ?> tela-erro__icone" aria-hidden="true"></i>

    <p class="texto-label-md tela-erro__codigo">Erro <?= e((string) $codigo) ?></p>
    <h1 class="texto-headline-lg"><?= e($titulo) ?></h1>
    <p class="texto-body-lg tela-erro__mensagem"><?= e($mensagem) ?></p>

    <?php if ($referencia !== null): ?>
        <p class="texto-body-sm tela-erro__referencia">
            Código de referência: <strong><?= e($referencia) ?></strong><br>
            Informe este código ao responsável técnico se o problema continuar.
        </p>
    <?php endif; ?>

    <a class="btn btn-primario" href="<?= url() ?>">Voltar ao início</a>

    <?php if ($tecnico !== null): ?>
        <?php // Bloco visível apenas com APP_DEBUG ligado, em desenvolvimento (FSD 20.2). ?>
        <div class="tela-erro__tecnico">
            <p class="texto-label-md">Detalhe técnico — visível somente em desenvolvimento</p>
            <p class="texto-body-sm"><?= e($tecnico['mensagem']) ?></p>
            <p class="texto-body-sm"><?= e($tecnico['origem']) ?></p>
            <pre><?= e($tecnico['pilha']) ?></pre>
        </div>
    <?php endif; ?>
</div>
