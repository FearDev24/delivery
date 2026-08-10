<?php
/**
 * Avaliação do pedido — tela T16 do FSD.
 *
 * A avaliação é enviada uma vez e não pode ser alterada depois. Ela é visível
 * APENAS ao administrador: o cliente não volta a vê-la nem na própria tela de
 * pedidos (FSD 8.2 e 14.8) — por isso o texto avisa isso antes do envio.
 */

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

/** @var array<string, mixed> $pedido */
/** @var array<string, string> $erros */
/** @var string $csrfToken */

$id = (int) $pedido['id'];
$erroNota = $erros['nota'] ?? '';
?>
<section class="container-app secao">
    <p class="caminho-volta">
        <a href="<?= url('meus-pedidos/detalhe') ?>?pedido=<?= $id ?>">
            <i class="bi bi-arrow-left" aria-hidden="true"></i> Voltar ao pedido
        </a>
    </p>

    <div class="cartao cartao-grande formulario-cartao">
        <h1 class="texto-headline-lg">Avaliar pedido nº <?= $id ?></h1>
        <p class="texto-body-md estado-vazio__texto">
            Sua opinião vai direto para a loja. A avaliação é enviada uma vez só e não pode ser alterada depois.
        </p>

        <form method="post" action="<?= url('meus-pedidos/avaliar') ?>" class="formulario" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="pedido" value="<?= $id ?>">

            <fieldset class="campo">
                <legend>Sua nota <span aria-hidden="true">*</span></legend>

                <?php // Estrelas com botão de rádio de verdade: funcionam sem
                      // JavaScript e são acessíveis pelo teclado. ?>
                <div class="notas">
                    <?php foreach ([1, 2, 3, 4, 5] as $nota): ?>
                        <label class="nota">
                            <input type="radio" name="nota" value="<?= $nota ?>" required>
                            <span class="nota__valor"><?= $nota ?></span>
                            <span class="nota__texto">
                                <?= match ($nota) {
                                    1 => 'Ruim',
                                    2 => 'Fraco',
                                    3 => 'Regular',
                                    4 => 'Bom',
                                    5 => 'Ótimo',
                                } ?>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>

                <?php if ($erroNota !== ''): ?>
                    <p class="campo__erro"><?= e($erroNota) ?></p>
                <?php endif; ?>
            </fieldset>

            <div class="campo">
                <label for="comentario">Comentário</label>
                <textarea id="comentario" name="comentario" class="form-control" rows="4" maxlength="500"
                          placeholder="Conte como foi o pedido. Opcional."></textarea>
                <p class="campo__ajuda">Até 500 caracteres.</p>
            </div>

            <div class="formulario-botoes">
                <button type="submit" class="btn btn-primario">Enviar avaliação</button>
                <a class="btn btn-secundario" href="<?= url('meus-pedidos/detalhe') ?>?pedido=<?= $id ?>">Cancelar</a>
            </div>
        </form>
    </div>
</section>
