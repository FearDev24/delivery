<?php
/**
 * Login do cliente — tela T06 do FSD.
 *
 * A mensagem de erro é sempre a mesma, qualquer que seja a falha: e-mail
 * inexistente, senha errada ou perfil incompatível.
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
        <h1 class="texto-headline-lg">Entrar</h1>
        <p class="texto-body-md formulario-cartao__apoio">
            Use o e-mail e a senha do seu cadastro.
        </p>

        <?php if ($erro !== ''): ?>
            <div class="aviso aviso--erro" role="alert">
                <i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i>
                <span><?= e($erro) ?></span>
            </div>
        <?php endif; ?>

        <form method="post" action="<?= url('entrar') ?>" class="formulario" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

            <div class="campo">
                <label for="email">E-mail</label>
                <input type="email" id="email" name="email" class="form-control"
                       value="<?= e($email) ?>" autocomplete="email" required>
            </div>

            <div class="campo">
                <label for="senha">Senha</label>
                <input type="password" id="senha" name="senha" class="form-control"
                       autocomplete="current-password" required>
            </div>

            <button type="submit" class="btn btn-primario btn-bloco">Entrar</button>
        </form>

        <div class="formulario-rodape">
            <a href="<?= url('recuperar-senha') ?>">Esqueci minha senha</a>
            <a href="<?= url('cadastro') ?>">Criar uma conta</a>
        </div>
    </div>
</section>
