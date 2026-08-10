<?php
/**
 * Estoque — formulário da tela A10.
 */

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

/** @var array<string, string> $item */
/** @var array<string, string> $erros */
/** @var string $csrfToken */

$valor = static fn (string $campo, string $padrao = ''): string => e($item[$campo] ?? $padrao);
$erroDe = static fn (string $campo): string => $erros[$campo] ?? '';
$edicao = ($item['id'] ?? '') !== '' && (int) $item['id'] > 0;
?>
<section class="container-app secao">
    <div class="cartao cartao-grande formulario-cartao">
        <h1 class="texto-headline-lg"><?= $edicao ? 'Editar item de estoque' : 'Novo item de estoque' ?></h1>

        <form method="post" action="<?= url('admin/estoque/salvar') ?>" class="formulario" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="id" value="<?= $valor('id', '0') ?>">

            <div class="campo">
                <label for="nome">Nome <span aria-hidden="true">*</span></label>
                <input type="text" id="nome" name="nome" class="form-control"
                       value="<?= $valor('nome') ?>" maxlength="120" required autofocus>
                <?php if ($erroDe('nome') !== ''): ?>
                    <p class="campo__erro"><?= e($erroDe('nome')) ?></p>
                <?php endif; ?>
            </div>

            <div class="campos-lado-a-lado">
                <div class="campo">
                    <label for="unidade">Unidade <span aria-hidden="true">*</span></label>
                    <input type="text" id="unidade" name="unidade" class="form-control"
                           value="<?= $valor('unidade') ?>" maxlength="20" required
                           placeholder="un, kg, L, pct" list="unidades-comuns">
                    <datalist id="unidades-comuns">
                        <option value="un"></option>
                        <option value="kg"></option>
                        <option value="g"></option>
                        <option value="L"></option>
                        <option value="ml"></option>
                        <option value="pct"></option>
                        <option value="cx"></option>
                    </datalist>
                    <?php if ($erroDe('unidade') !== ''): ?>
                        <p class="campo__erro"><?= e($erroDe('unidade')) ?></p>
                    <?php endif; ?>
                </div>

                <div class="campo">
                    <label for="quantidade">Quantidade <span aria-hidden="true">*</span></label>
                    <input type="text" id="quantidade" name="quantidade" class="form-control"
                           value="<?= $valor('quantidade', '0') ?>" inputmode="decimal" required>
                    <p class="campo__ajuda">Use vírgula para os decimais, por exemplo 2,500. Zero é permitido.</p>
                    <?php if ($erroDe('quantidade') !== ''): ?>
                        <p class="campo__erro"><?= e($erroDe('quantidade')) ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="campo">
                <label for="observacao">Observação</label>
                <textarea id="observacao" name="observacao" class="form-control" rows="3"
                          maxlength="300" placeholder="Marca, fornecedor, onde fica guardado..."><?= $valor('observacao') ?></textarea>
                <?php if ($erroDe('observacao') !== ''): ?>
                    <p class="campo__erro"><?= e($erroDe('observacao')) ?></p>
                <?php endif; ?>
            </div>

            <div class="formulario-botoes">
                <button type="submit" class="btn btn-primario">Salvar</button>
                <a class="btn btn-secundario" href="<?= url('admin/estoque') ?>">Cancelar</a>
            </div>
        </form>
    </div>
</section>
