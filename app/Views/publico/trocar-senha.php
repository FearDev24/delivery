<?php
/**
 * Troca obrigatória da senha provisória (FSD 15.2, passo 7).
 *
 * Enquanto a senha não for trocada, nenhuma outra tela do sistema é
 * alcançável.
 */

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

/** @var array<string, string> $erros */
/** @var string $csrfToken */
?>
<section class="container-app secao">
    <div class="cartao cartao-grande formulario-cartao">
        <h1 class="texto-headline-lg">Troque sua senha</h1>
        <p class="texto-body-md formulario-cartao__apoio">
            Sua senha atual é provisória. Escolha uma senha nova para continuar.
        </p>

        <form method="post" action="<?= url('trocar-senha') ?>" class="formulario" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

            <div class="campo">
                <label for="senha">Nova senha</label>
                <input type="password" id="senha" name="senha" class="form-control"
                       autocomplete="new-password" required autofocus>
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
    </div>
</section>
