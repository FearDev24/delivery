<?php
/**
 * Login administrativo — tela A01 do FSD.
 *
 * Tela própria, sem menu e sem qualquer indicação de que a conta exista.
 * As mensagens são idênticas às do login do cliente.
 */

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

/** @var string $email */
/** @var string $erro */
/** @var string $nomeLoja */
/** @var string $csrfToken */
?>
<div class="cartao cartao-grande formulario-cartao login-admin">
    <p class="texto-label-md login-admin__marca">
        <i class="bi bi-shop" aria-hidden="true"></i>
        <?= e($nomeLoja) ?>
    </p>

    <h1 class="texto-headline-lg">Acesso administrativo</h1>

    <?php if ($erro !== ''): ?>
        <div class="aviso aviso--erro" role="alert">
            <i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i>
            <span><?= e($erro) ?></span>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= url('admin/entrar') ?>" class="formulario" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

        <div class="campo">
            <label for="email">E-mail</label>
            <input type="email" id="email" name="email" class="form-control"
                   value="<?= e($email) ?>" autocomplete="email" required autofocus>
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
        <a href="<?= url() ?>">Ir para a loja</a>
    </div>
</div>
