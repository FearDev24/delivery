<?php
/**
 * Categorias de despesa — formulário da tela A11.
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
        <h1 class="texto-headline-lg">
            <?= $edicao ? 'Editar categoria de despesa' : 'Nova categoria de despesa' ?>
        </h1>

        <form method="post" action="<?= url('admin/despesas/categorias/salvar') ?>" class="formulario" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="id" value="<?= $valor('id', '0') ?>">

            <div class="campo">
                <label for="nome">Nome <span aria-hidden="true">*</span></label>
                <input type="text" id="nome" name="nome" class="form-control"
                       value="<?= $valor('nome') ?>" maxlength="80" required autofocus>
                <p class="campo__ajuda">Exemplos: insumos, embalagens, aluguel, energia, entregador.</p>
                <?php if ($erroDe('nome') !== ''): ?>
                    <p class="campo__erro"><?= e($erroDe('nome')) ?></p>
                <?php endif; ?>
            </div>

            <div class="campo campo--marcacao">
                <label>
                    <input type="checkbox" name="ativo" value="1"
                           <?= ($categoria['ativo'] ?? '1') === '1' ? 'checked' : '' ?>>
                    Categoria ativa (aparece ao lançar uma despesa)
                </label>
            </div>

            <div class="formulario-botoes">
                <button type="submit" class="btn btn-primario">Salvar</button>
                <a class="btn btn-secundario" href="<?= url('admin/despesas/categorias') ?>">Cancelar</a>
            </div>
        </form>
    </div>
</section>
