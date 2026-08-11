<?php
/**
 * Taxas de entrega por bairro — formulário da tela A17.
 */

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

/** @var array<string, string> $taxa */
/** @var array<string, string> $erros */
/** @var string $csrfToken */

$valor = static fn (string $campo, string $padrao = ''): string => e($taxa[$campo] ?? $padrao);
$erroDe = static fn (string $campo): string => $erros[$campo] ?? '';
$edicao = ($taxa['id'] ?? '') !== '' && (int) $taxa['id'] > 0;
?>
<section class="container-app secao">
    <div class="cartao cartao-grande formulario-cartao">
        <h1 class="texto-headline-lg"><?= $edicao ? 'Editar bairro' : 'Novo bairro' ?></h1>

        <form method="post" action="<?= url('admin/taxas/salvar') ?>" class="formulario" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="id" value="<?= $valor('id', '0') ?>">

            <div class="campo">
                <label for="bairro">Bairro <span aria-hidden="true">*</span></label>
                <input type="text" id="bairro" name="bairro" class="form-control"
                       value="<?= $valor('bairro') ?>" maxlength="120" required autofocus>
                <?php if ($erroDe('bairro') !== ''): ?>
                    <p class="campo__erro"><?= e($erroDe('bairro')) ?></p>
                <?php endif; ?>
            </div>

            <div class="campo">
                <label for="cidade">Cidade <span aria-hidden="true">*</span></label>
                <input type="text" id="cidade" name="cidade" class="form-control"
                       value="<?= $valor('cidade') ?>" maxlength="120" required>
                <?php if ($erroDe('cidade') !== ''): ?>
                    <p class="campo__erro"><?= e($erroDe('cidade')) ?></p>
                <?php endif; ?>
            </div>

            <div class="campo">
                <label for="uf">UF <span aria-hidden="true">*</span></label>
                <input type="text" id="uf" name="uf" class="form-control campo--curto"
                       value="<?= $valor('uf') ?>" maxlength="2" required>
                <p class="campo__ajuda">Duas letras, por exemplo RS.</p>
                <?php if ($erroDe('uf') !== ''): ?>
                    <p class="campo__erro"><?= e($erroDe('uf')) ?></p>
                <?php endif; ?>
            </div>

            <div class="campo">
                <label for="valor_taxa">Valor da taxa <span aria-hidden="true">*</span></label>
                <input type="text" id="valor_taxa" name="valor_taxa" class="form-control"
                       value="<?= $valor('valor_taxa', '0,00') ?>" inputmode="decimal" required>
                <p class="campo__ajuda">
                    Em reais, por exemplo 8,50. Zero significa entrega grátis neste bairro.
                </p>
                <?php if ($erroDe('valor_taxa') !== ''): ?>
                    <p class="campo__erro"><?= e($erroDe('valor_taxa')) ?></p>
                <?php endif; ?>
            </div>

            <div class="campo campo--marcacao">
                <label>
                    <input type="checkbox" name="ativo" value="1"
                           <?= ($taxa['ativo'] ?? '1') === '1' ? 'checked' : '' ?>>
                    Atende este bairro (aceita pedidos com entrega)
                </label>
            </div>

            <?php if ($edicao): ?>
                <p class="aviso aviso--neutro">
                    O novo valor vale para os próximos pedidos. Os pedidos já registrados
                    guardam a taxa cobrada na hora da compra e não mudam.
                </p>
            <?php endif; ?>

            <div class="formulario-botoes">
                <button type="submit" class="btn btn-primario">Salvar</button>
                <a class="btn btn-secundario" href="<?= url('admin/taxas') ?>">Cancelar</a>
            </div>
        </form>
    </div>
</section>
