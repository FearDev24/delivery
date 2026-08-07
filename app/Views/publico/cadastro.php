<?php
/**
 * Cadastro de cliente — tela T05 do FSD.
 *
 * Os campos voltam preenchidos quando a validação falha, exceto as senhas.
 */

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

/** @var array<string, string> $dados */
/** @var array<string, string> $erros */
/** @var string $csrfToken */

$valor = static fn (string $campo): string => e($dados[$campo] ?? '');
$erroDe = static fn (string $campo): string => $erros[$campo] ?? '';
?>
<section class="container-app secao">
    <div class="cartao cartao-grande formulario-cartao">
        <h1 class="texto-headline-lg">Criar conta</h1>
        <p class="texto-body-md formulario-cartao__apoio">
            Os campos marcados com <span aria-hidden="true">*</span> são obrigatórios.
        </p>

        <form method="post" action="<?= url('cadastro') ?>" class="formulario" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

            <div class="campo">
                <label for="nome">Nome <span aria-hidden="true">*</span></label>
                <input type="text" id="nome" name="nome" class="form-control"
                       value="<?= $valor('nome') ?>" maxlength="120" autocomplete="name" required>
                <?php if ($erroDe('nome') !== ''): ?>
                    <p class="campo__erro"><?= e($erroDe('nome')) ?></p>
                <?php endif; ?>
            </div>

            <div class="campo">
                <label for="email">E-mail <span aria-hidden="true">*</span></label>
                <input type="email" id="email" name="email" class="form-control"
                       value="<?= $valor('email') ?>" maxlength="180" autocomplete="email" required>
                <?php if ($erroDe('email') !== ''): ?>
                    <p class="campo__erro"><?= e($erroDe('email')) ?></p>
                <?php endif; ?>
            </div>

            <div class="campo">
                <label for="telefone">Telefone com DDD <span aria-hidden="true">*</span></label>
                <input type="tel" id="telefone" name="telefone" class="form-control"
                       value="<?= $valor('telefone') ?>" maxlength="20" autocomplete="tel" required>
                <?php if ($erroDe('telefone') !== ''): ?>
                    <p class="campo__erro"><?= e($erroDe('telefone')) ?></p>
                <?php endif; ?>
            </div>

            <div class="campo">
                <label for="senha">Senha <span aria-hidden="true">*</span></label>
                <input type="password" id="senha" name="senha" class="form-control"
                       autocomplete="new-password" required>
                <p class="campo__ajuda">Pelo menos 8 caracteres, com uma letra e um número.</p>
                <?php if ($erroDe('senha') !== ''): ?>
                    <p class="campo__erro"><?= e($erroDe('senha')) ?></p>
                <?php endif; ?>
            </div>

            <div class="campo">
                <label for="confirmacao_senha">Confirmar senha <span aria-hidden="true">*</span></label>
                <input type="password" id="confirmacao_senha" name="confirmacao_senha" class="form-control"
                       autocomplete="new-password" required>
                <?php if ($erroDe('confirmacao_senha') !== ''): ?>
                    <p class="campo__erro"><?= e($erroDe('confirmacao_senha')) ?></p>
                <?php endif; ?>
            </div>

            <div class="campo">
                <label for="cpf">CPF (opcional)</label>
                <input type="text" id="cpf" name="cpf" class="form-control"
                       value="<?= $valor('cpf') ?>" maxlength="14" inputmode="numeric">
                <?php if ($erroDe('cpf') !== ''): ?>
                    <p class="campo__erro"><?= e($erroDe('cpf')) ?></p>
                <?php endif; ?>
            </div>

            <div class="campo">
                <label for="data_nascimento">Data de nascimento (opcional)</label>
                <input type="date" id="data_nascimento" name="data_nascimento" class="form-control"
                       value="<?= $valor('data_nascimento') ?>">
                <?php if ($erroDe('data_nascimento') !== ''): ?>
                    <p class="campo__erro"><?= e($erroDe('data_nascimento')) ?></p>
                <?php endif; ?>
            </div>

            <button type="submit" class="btn btn-primario btn-bloco">Cadastrar</button>
        </form>

        <div class="formulario-rodape">
            <a href="<?= url('entrar') ?>">Já tenho conta</a>
        </div>
    </div>
</section>
