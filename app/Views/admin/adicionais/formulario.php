<?php
/**
 * Adicionais — formulário da tela A08.
 */

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

/** @var array<string, string> $adicional */
/** @var array<string, string> $erros */
/** @var string $csrfToken */

$valor = static fn (string $campo, string $padrao = ''): string => e($adicional[$campo] ?? $padrao);
$erroDe = static fn (string $campo): string => $erros[$campo] ?? '';
$edicao = ($adicional['id'] ?? '') !== '' && (int) $adicional['id'] > 0;
?>
<section class="container-app secao">
    <div class="cartao cartao-grande formulario-cartao">
        <h1 class="texto-headline-lg"><?= $edicao ? 'Editar adicional' : 'Novo adicional' ?></h1>

        <form method="post" action="<?= url('admin/adicionais/salvar') ?>" class="formulario" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="id" value="<?= $valor('id', '0') ?>">

            <div class="campo">
                <label for="nome">Nome <span aria-hidden="true">*</span></label>
                <input type="text" id="nome" name="nome" class="form-control"
                       value="<?= $valor('nome') ?>" maxlength="80" required autofocus>
                <?php if ($erroDe('nome') !== ''): ?>
                    <p class="campo__erro"><?= e($erroDe('nome')) ?></p>
                <?php endif; ?>
            </div>

            <div class="campo">
                <label for="preco">Preço <span aria-hidden="true">*</span></label>
                <input type="text" id="preco" name="preco" class="form-control"
                       value="<?= $valor('preco') ?>" inputmode="decimal" required>
                <p class="campo__ajuda">Use vírgula para os centavos, por exemplo 3,50. Zero é permitido.</p>
                <?php if ($erroDe('preco') !== ''): ?>
                    <p class="campo__erro"><?= e($erroDe('preco')) ?></p>
                <?php endif; ?>
            </div>

            <div class="campo campo--marcacao">
                <label>
                    <input type="checkbox" name="ativo" value="1"
                           <?= ($adicional['ativo'] ?? '1') === '1' ? 'checked' : '' ?>>
                    Adicional ativo (pode ser oferecido nos produtos)
                </label>
            </div>

            <div class="formulario-botoes">
                <button type="submit" class="btn btn-primario">Salvar</button>
                <a class="btn btn-secundario" href="<?= url('admin/adicionais') ?>">Cancelar</a>
            </div>
        </form>
    </div>
</section>
