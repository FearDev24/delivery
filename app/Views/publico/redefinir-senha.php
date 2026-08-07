<?php
/**
 * Redefinição de senha por link — tela T08 do FSD.
 *
 * Token inválido, expirado ou já usado caem no mesmo estado: a tela não diz
 * qual dos três aconteceu.
 */

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

/** @var string $token */
/** @var bool $tokenValido */
/** @var array<string, string> $erros */
/** @var string $csrfToken */
?>
<section class="container-app secao">
    <div class="cartao cartao-grande formulario-cartao">
        <h1 class="texto-headline-lg">Definir nova senha</h1>

        <?php if (!$tokenValido): ?>
            <div class="aviso aviso--erro" role="alert">
                <i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i>
                <span>Este link não é mais válido. Peça um novo link de recuperação.</span>
            </div>

            <a class="btn btn-primario btn-bloco" href="<?= url('recuperar-senha') ?>">
                Pedir um novo link
            </a>
        <?php else: ?>
            <p class="texto-body-md formulario-cartao__apoio">
                Escolha a senha que você vai usar a partir de agora.
            </p>

            <form method="post" action="<?= url('redefinir-senha') ?>" class="formulario" novalidate>
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="token" value="<?= e($token) ?>">

                <div class="campo">
                    <label for="senha">Nova senha</label>
                    <input type="password" id="senha" name="senha" class="form-control"
                           autocomplete="new-password" required>
                    <p class="campo__ajuda">Pelo menos 8 caracteres, com uma letra e um número.</p>
                    <?php if (isset($erros['senha'])): ?>
                        <p class="campo__erro"><?= e($erros['senha']) ?></p>
                    <?php endif; ?>
                </div>

                <div class="campo">
                    <label for="confirmacao_senha">Confirmar nova senha</label>
                    <input type="password" id="confirmacao_senha" name="confirmacao_senha" class="form-control"
                           autocomplete="new-password" required>
                    <?php if (isset($erros['confirmacao_senha'])): ?>
                        <p class="campo__erro"><?= e($erros['confirmacao_senha']) ?></p>
                    <?php endif; ?>
                </div>

                <button type="submit" class="btn btn-primario btn-bloco">Salvar nova senha</button>
            </form>
        <?php endif; ?>
    </div>
</section>
