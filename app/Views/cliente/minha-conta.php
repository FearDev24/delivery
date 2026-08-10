<?php
/**
 * Minha conta — tela T09 do FSD.
 *
 * Dois formulários separados de propósito: mudar o telefone não deveria exigir
 * digitar a senha, e trocar a senha exige a senha atual. Juntar os dois faria
 * uma coisa depender da outra sem necessidade.
 *
 * O e-mail é exibido, não editado: ele identifica a conta e é a chave da
 * recuperação de senha.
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
    <h1 class="texto-headline-lg">Minha conta</h1>

    <div class="conta">
        <div class="cartao cartao-grande formulario-cartao">
            <h2 class="texto-headline-md">Meus dados</h2>

            <form method="post" action="<?= url('minha-conta/salvar') ?>" class="formulario" novalidate>
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

                <div class="campo">
                    <label for="email">E-mail</label>
                    <input type="email" id="email" class="form-control" value="<?= $valor('email') ?>" disabled>
                    <p class="campo__ajuda">
                        O e-mail identifica sua conta e não pode ser alterado por aqui.
                    </p>
                </div>

                <div class="campo">
                    <label for="nome">Nome <span aria-hidden="true">*</span></label>
                    <input type="text" id="nome" name="nome" class="form-control"
                           value="<?= $valor('nome') ?>" maxlength="120" required>
                    <?php if ($erroDe('nome') !== ''): ?>
                        <p class="campo__erro"><?= e($erroDe('nome')) ?></p>
                    <?php endif; ?>
                </div>

                <div class="campo">
                    <label for="telefone">Telefone <span aria-hidden="true">*</span></label>
                    <input type="text" id="telefone" name="telefone" class="form-control"
                           value="<?= $valor('telefone') ?>" maxlength="15" inputmode="numeric" required>
                    <p class="campo__ajuda">Com DDD, somente números. É por ele que a loja fala com você.</p>
                    <?php if ($erroDe('telefone') !== ''): ?>
                        <p class="campo__erro"><?= e($erroDe('telefone')) ?></p>
                    <?php endif; ?>
                </div>

                <div class="campos-lado-a-lado">
                    <div class="campo">
                        <label for="cpf">CPF</label>
                        <input type="text" id="cpf" name="cpf" class="form-control"
                               value="<?= $valor('cpf') ?>" maxlength="14" inputmode="numeric">
                        <p class="campo__ajuda">Opcional.</p>
                        <?php if ($erroDe('cpf') !== ''): ?>
                            <p class="campo__erro"><?= e($erroDe('cpf')) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="campo">
                        <label for="data_nascimento">Data de nascimento</label>
                        <input type="date" id="data_nascimento" name="data_nascimento" class="form-control"
                               value="<?= $valor('data_nascimento') ?>">
                        <p class="campo__ajuda">Opcional.</p>
                        <?php if ($erroDe('data_nascimento') !== ''): ?>
                            <p class="campo__erro"><?= e($erroDe('data_nascimento')) ?></p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="formulario-botoes">
                    <button type="submit" class="btn btn-primario">Salvar dados</button>
                </div>
            </form>
        </div>

        <div class="cartao cartao-grande formulario-cartao">
            <h2 class="texto-headline-md">Trocar senha</h2>

            <form method="post" action="<?= url('minha-conta/senha') ?>" class="formulario" novalidate>
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

                <div class="campo">
                    <label for="senha_atual">Senha atual <span aria-hidden="true">*</span></label>
                    <input type="password" id="senha_atual" name="senha_atual" class="form-control"
                           autocomplete="current-password" required>
                    <?php if ($erroDe('senha_atual') !== ''): ?>
                        <p class="campo__erro"><?= e($erroDe('senha_atual')) ?></p>
                    <?php endif; ?>
                </div>

                <div class="campo">
                    <label for="senha">Nova senha <span aria-hidden="true">*</span></label>
                    <input type="password" id="senha" name="senha" class="form-control"
                           autocomplete="new-password" required>
                    <p class="campo__ajuda">Ao menos 8 caracteres, com uma letra e um número.</p>
                    <?php if ($erroDe('senha') !== ''): ?>
                        <p class="campo__erro"><?= e($erroDe('senha')) ?></p>
                    <?php endif; ?>
                </div>

                <div class="campo">
                    <label for="confirmacao_senha">Repita a nova senha <span aria-hidden="true">*</span></label>
                    <input type="password" id="confirmacao_senha" name="confirmacao_senha" class="form-control"
                           autocomplete="new-password" required>
                    <?php if ($erroDe('confirmacao_senha') !== ''): ?>
                        <p class="campo__erro"><?= e($erroDe('confirmacao_senha')) ?></p>
                    <?php endif; ?>
                </div>

                <div class="formulario-botoes">
                    <button type="submit" class="btn btn-primario">Trocar senha</button>
                </div>
            </form>
        </div>
    </div>

    <p class="texto-body-md">
        <a href="<?= url('meus-enderecos') ?>">
            <i class="bi bi-geo-alt" aria-hidden="true"></i> Gerenciar meus endereços
        </a>
    </p>
</section>
