<?php
/**
 * Solicitação de recuperação de senha — tela T07 do FSD.
 *
 * A resposta é sempre a mesma, exista ou não a conta.
 */

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

/** @var string $email */
/** @var string $erro */
/** @var string $csrfToken */
?>
<section class="container-app secao">
    <div class="cartao cartao-grande formulario-cartao">
        <h1 class="texto-headline-lg">Recuperar senha</h1>
        <p class="texto-body-md formulario-cartao__apoio">
            Informe o e-mail do seu cadastro. Enviaremos um link para você definir uma nova senha.
        </p>

        <form method="post" action="<?= url('recuperar-senha') ?>" class="formulario" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

            <div class="campo">
                <label for="email">E-mail</label>
                <input type="email" id="email" name="email" class="form-control"
                       value="<?= e($email) ?>" autocomplete="email" required>
                <?php if ($erro !== ''): ?>
                    <p class="campo__erro"><?= e($erro) ?></p>
                <?php endif; ?>
            </div>

            <button type="submit" class="btn btn-primario btn-bloco">Enviar instruções</button>
        </form>

        <div class="formulario-rodape">
            <a href="<?= url('entrar') ?>">Voltar ao login</a>
        </div>
    </div>
</section>
