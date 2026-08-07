<?php
/**
 * Produtos — formulário da tela A07, com upload de imagem e seleção dos
 * adicionais oferecidos.
 */

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

use App\Core\Upload;

/** @var array<string, string> $produto */
/** @var array<string, string> $erros */
/** @var list<array<string, mixed>> $categorias */
/** @var list<array<string, mixed>> $adicionais */
/** @var list<int> $adicionaisMarcados */
/** @var string $csrfToken */

$valor = static fn (string $campo, string $padrao = ''): string => e($produto[$campo] ?? $padrao);
$erroDe = static fn (string $campo): string => $erros[$campo] ?? '';
$edicao = ($produto['id'] ?? '') !== '' && (int) $produto['id'] > 0;
$imagemAtual = $produto['imagem_arquivo'] ?? '';
?>
<section class="container-app secao">
    <div class="cartao cartao-grande formulario-cartao formulario-cartao--largo">
        <h1 class="texto-headline-lg"><?= $edicao ? 'Editar produto' : 'Novo produto' ?></h1>

        <?php // enctype é obrigatório para o arquivo chegar ao servidor. ?>
        <form method="post" action="<?= url('admin/produtos/salvar') ?>" class="formulario"
              enctype="multipart/form-data" novalidate>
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

            <div class="campo">
                <label for="categoria_id">Categoria <span aria-hidden="true">*</span></label>
                <select id="categoria_id" name="categoria_id" class="form-select" required>
                    <option value="">Escolha uma categoria</option>
                    <?php foreach ($categorias as $categoria): ?>
                        <option value="<?= (int) $categoria['id'] ?>"
                            <?= ($produto['categoria_id'] ?? '') === (string) $categoria['id'] ? 'selected' : '' ?>>
                            <?= e((string) $categoria['nome']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if ($categorias === []): ?>
                    <p class="campo__ajuda">
                        Nenhuma categoria ativa.
                        <a href="<?= url('admin/categorias/novo') ?>">Cadastre uma categoria</a> antes do produto.
                    </p>
                <?php endif; ?>
                <?php if ($erroDe('categoria_id') !== ''): ?>
                    <p class="campo__erro"><?= e($erroDe('categoria_id')) ?></p>
                <?php endif; ?>
            </div>

            <div class="campo">
                <label for="descricao">Descrição</label>
                <textarea id="descricao" name="descricao" class="form-control" rows="3"
                          maxlength="500"><?= $valor('descricao') ?></textarea>
                <p class="campo__ajuda">Aparece no cardápio, abaixo do nome. Até 500 caracteres.</p>
                <?php if ($erroDe('descricao') !== ''): ?>
                    <p class="campo__erro"><?= e($erroDe('descricao')) ?></p>
                <?php endif; ?>
            </div>

            <div class="campos-lado-a-lado">
                <div class="campo">
                    <label for="preco">Preço <span aria-hidden="true">*</span></label>
                    <input type="text" id="preco" name="preco" class="form-control"
                           value="<?= $valor('preco') ?>" inputmode="decimal" required>
                    <p class="campo__ajuda">Exemplo: 29,90</p>
                    <?php if ($erroDe('preco') !== ''): ?>
                        <p class="campo__erro"><?= e($erroDe('preco')) ?></p>
                    <?php endif; ?>
                </div>

                <div class="campo">
                    <label for="preco_promocional">Preço promocional</label>
                    <input type="text" id="preco_promocional" name="preco_promocional" class="form-control"
                           value="<?= $valor('preco_promocional') ?>" inputmode="decimal">
                    <p class="campo__ajuda">Deixe em branco se não houver promoção.</p>
                    <?php if ($erroDe('preco_promocional') !== ''): ?>
                        <p class="campo__erro"><?= e($erroDe('preco_promocional')) ?></p>
                    <?php endif; ?>
                </div>

                <div class="campo">
                    <label for="ordem">Ordem</label>
                    <input type="number" id="ordem" name="ordem" class="form-control"
                           value="<?= $valor('ordem', '0') ?>" min="0" max="9999">
                    <?php if ($erroDe('ordem') !== ''): ?>
                        <p class="campo__erro"><?= e($erroDe('ordem')) ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="campo">
                <label for="imagem">Foto do produto</label>
                <?php if ($imagemAtual !== ''): ?>
                    <img class="miniatura miniatura--grande"
                         src="<?= e(Upload::url('produtos', $imagemAtual)) ?>" alt="Foto atual do produto">
                    <p class="campo__ajuda">Escolher um novo arquivo substitui a foto atual.</p>
                <?php endif; ?>
                <input type="file" id="imagem" name="imagem" class="form-control"
                       accept="image/jpeg,image/png,image/webp">
                <p class="campo__ajuda">JPG, PNG ou WebP, até 2 MB. Sem foto, o cardápio mostra uma imagem padrão.</p>
                <?php if ($erroDe('imagem') !== ''): ?>
                    <p class="campo__erro"><?= e($erroDe('imagem')) ?></p>
                <?php endif; ?>
            </div>

            <div class="campo">
                <span class="campo__titulo">Adicionais oferecidos neste produto</span>
                <?php if ($adicionais === []): ?>
                    <p class="campo__ajuda">
                        Nenhum adicional ativo cadastrado.
                        <a href="<?= url('admin/adicionais/novo') ?>">Cadastre adicionais</a> para oferecê-los aqui.
                    </p>
                <?php else: ?>
                    <div class="lista-marcacoes">
                        <?php foreach ($adicionais as $adicional): ?>
                            <label class="marcacao">
                                <input type="checkbox" name="adicionais[]" value="<?= (int) $adicional['id'] ?>"
                                    <?= in_array((int) $adicional['id'], $adicionaisMarcados, true) ? 'checked' : '' ?>>
                                <?= e((string) $adicional['nome']) ?>
                                <span class="marcacao__preco"><?= e(moeda((float) $adicional['preco'])) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="campo campo--marcacao">
                <label>
                    <input type="checkbox" name="disponivel" value="1"
                           <?= ($produto['disponivel'] ?? '1') === '1' ? 'checked' : '' ?>>
                    Produto disponível para pedido
                </label>
            </div>

            <div class="formulario-botoes">
                <button type="submit" class="btn btn-primario">Salvar</button>
                <a class="btn btn-secundario" href="<?= url('admin/produtos') ?>">Cancelar</a>
            </div>
        </form>
    </div>
</section>
