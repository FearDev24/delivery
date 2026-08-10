<?php
/**
 * Despesas — formulário da tela A12.
 *
 * A data é a da DESPESA, não a do lançamento, e pode ser retroativa: uma conta
 * de julho paga em agosto pertence a julho (FSD 14.10).
 */

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

/** @var array<string, string> $despesa */
/** @var array<string, string> $erros */
/** @var list<array<string, mixed>> $categorias */
/** @var string $csrfToken */

$valor = static fn (string $campo, string $padrao = ''): string => e($despesa[$campo] ?? $padrao);
$erroDe = static fn (string $campo): string => $erros[$campo] ?? '';
$edicao = ($despesa['id'] ?? '') !== '' && (int) $despesa['id'] > 0;
?>
<section class="container-app secao">
    <div class="cartao cartao-grande formulario-cartao">
        <h1 class="texto-headline-lg"><?= $edicao ? 'Editar despesa' : 'Nova despesa' ?></h1>

        <?php if ($categorias === []): ?>
            <p class="aviso aviso--atencao">
                <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
                <span>
                    Não há categoria de despesa ativa.
                    <a href="<?= url('admin/despesas/categorias/novo') ?>">Cadastre uma primeiro</a>.
                </span>
            </p>
            <a class="btn btn-secundario" href="<?= url('admin/despesas') ?>">Voltar</a>
        <?php else: ?>
            <form method="post" action="<?= url('admin/despesas/salvar') ?>" class="formulario" novalidate>
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="id" value="<?= $valor('id', '0') ?>">

                <div class="campo">
                    <label for="descricao">Descrição <span aria-hidden="true">*</span></label>
                    <input type="text" id="descricao" name="descricao" class="form-control"
                           value="<?= $valor('descricao') ?>" maxlength="200" required autofocus>
                    <?php if ($erroDe('descricao') !== ''): ?>
                        <p class="campo__erro"><?= e($erroDe('descricao')) ?></p>
                    <?php endif; ?>
                </div>

                <div class="campo">
                    <label for="categoria_despesa_id">Categoria <span aria-hidden="true">*</span></label>
                    <select id="categoria_despesa_id" name="categoria_despesa_id" class="form-select" required>
                        <option value="">Selecione</option>
                        <?php foreach ($categorias as $categoria): ?>
                            <option value="<?= (int) $categoria['id'] ?>"
                                <?= ($despesa['categoria_despesa_id'] ?? '') === (string) $categoria['id'] ? 'selected' : '' ?>>
                                <?= e((string) $categoria['nome']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if ($erroDe('categoria_despesa_id') !== ''): ?>
                        <p class="campo__erro"><?= e($erroDe('categoria_despesa_id')) ?></p>
                    <?php endif; ?>
                </div>

                <div class="campos-lado-a-lado">
                    <div class="campo">
                        <label for="valor">Valor <span aria-hidden="true">*</span></label>
                        <input type="text" id="valor" name="valor" class="form-control"
                               value="<?= $valor('valor') ?>" inputmode="decimal" required>
                        <p class="campo__ajuda">Use vírgula para os centavos, por exemplo 149,90.</p>
                        <?php if ($erroDe('valor') !== ''): ?>
                            <p class="campo__erro"><?= e($erroDe('valor')) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="campo">
                        <label for="data_despesa">Data da despesa <span aria-hidden="true">*</span></label>
                        <input type="date" id="data_despesa" name="data_despesa" class="form-control"
                               value="<?= $valor('data_despesa') ?>" required>
                        <p class="campo__ajuda">Pode ser retroativa. É esta data que o relatório usa.</p>
                        <?php if ($erroDe('data_despesa') !== ''): ?>
                            <p class="campo__erro"><?= e($erroDe('data_despesa')) ?></p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="formulario-botoes">
                    <button type="submit" class="btn btn-primario">Salvar</button>
                    <a class="btn btn-secundario" href="<?= url('admin/despesas') ?>">Cancelar</a>
                </div>
            </form>
        <?php endif; ?>
    </div>
</section>
