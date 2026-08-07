<?php
/**
 * Categorias de produto — formulário da tela A06.
 */

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

/** @var array<string, string> $categoria */
/** @var array<string, string> $erros */
/** @var string $csrfToken */

$valor = static fn (string $campo, string $padrao = ''): string => e($categoria[$campo] ?? $padrao);
$erroDe = static fn (string $campo): string => $erros[$campo] ?? '';
$edicao = ($categoria['id'] ?? '') !== '' && (int) $categoria['id'] > 0;
?>
<section class="container-app secao">
    <div class="cartao cartao-grande formulario-cartao">
        <h1 class="texto-headline-lg"><?= $edicao ? 'Editar categoria' : 'Nova categoria' ?></h1>

        <form method="post" action="<?= url('admin/categorias/salvar') ?>" class="formulario" novalidate>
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
                <label for="ordem">Ordem de exibição</label>
                <input type="number" id="ordem" name="ordem" class="form-control"
                       value="<?= $valor('ordem', '0') ?>" min="0" max="9999">
                <p class="campo__ajuda">Menor número aparece primeiro no cardápio.</p>
                <?php if ($erroDe('ordem') !== ''): ?>
                    <p class="campo__erro"><?= e($erroDe('ordem')) ?></p>
                <?php endif; ?>
            </div>

            <div class="campo campo--marcacao">
                <label>
                    <input type="checkbox" name="ativo" value="1"
                           <?= ($categoria['ativo'] ?? '1') === '1' ? 'checked' : '' ?>>
                    Categoria ativa (aparece no cardápio)
                </label>
            </div>

            <div class="formulario-botoes">
                <button type="submit" class="btn btn-primario">Salvar</button>
                <a class="btn btn-secundario" href="<?= url('admin/categorias') ?>">Cancelar</a>
            </div>
        </form>
    </div>
</section>
