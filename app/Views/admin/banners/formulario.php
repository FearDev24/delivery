<?php
/**
 * Banners — formulário da tela A09.
 *
 * O título também é o texto alternativo da imagem no carrossel (FSD 14.6),
 * por isso o campo pede uma descrição do que aparece no banner.
 */

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

use App\Core\Upload;

/** @var array<string, string> $banner */
/** @var array<string, string> $erros */
/** @var string $csrfToken */

$valor = static fn (string $campo, string $padrao = ''): string => e($banner[$campo] ?? $padrao);
$erroDe = static fn (string $campo): string => $erros[$campo] ?? '';
$edicao = ($banner['id'] ?? '') !== '' && (int) $banner['id'] > 0;
$imagemAtual = $banner['imagem_arquivo'] ?? '';
?>
<section class="container-app secao">
    <div class="cartao cartao-grande formulario-cartao formulario-cartao--largo">
        <h1 class="texto-headline-lg"><?= $edicao ? 'Editar banner' : 'Novo banner' ?></h1>

        <form method="post" action="<?= url('admin/banners/salvar') ?>" class="formulario"
              enctype="multipart/form-data" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="id" value="<?= $valor('id', '0') ?>">

            <div class="campo">
                <label for="titulo">Título <span aria-hidden="true">*</span></label>
                <input type="text" id="titulo" name="titulo" class="form-control"
                       value="<?= $valor('titulo') ?>" maxlength="120" required autofocus>
                <p class="campo__ajuda">
                    Descreve o banner e serve de texto alternativo da imagem, para quem usa leitor de tela.
                </p>
                <?php if ($erroDe('titulo') !== ''): ?>
                    <p class="campo__erro"><?= e($erroDe('titulo')) ?></p>
                <?php endif; ?>
            </div>

            <div class="campo">
                <label for="imagem">Imagem <?php if (!$edicao): ?><span aria-hidden="true">*</span><?php endif; ?></label>

                <?php if ($imagemAtual !== ''): ?>
                    <img class="miniatura miniatura--grande"
                         src="<?= e(Upload::url('banners', $imagemAtual)) ?>"
                         alt="Imagem atual do banner">
                <?php endif; ?>

                <input type="file" id="imagem" name="imagem" class="form-control"
                       accept="image/jpeg,image/png,image/webp">
                <p class="campo__ajuda">
                    JPG, PNG ou WebP, até 2 MB.
                    <?= $edicao ? 'Deixe vazio para manter a imagem atual.' : '' ?>
                    Prefira imagens largas, porque o carrossel ocupa a faixa inteira da tela.
                </p>
                <?php if ($erroDe('imagem') !== ''): ?>
                    <p class="campo__erro"><?= e($erroDe('imagem')) ?></p>
                <?php endif; ?>
            </div>

            <div class="campo">
                <label for="ordem">Ordem</label>
                <input type="number" id="ordem" name="ordem" class="form-control campo-quantidade"
                       value="<?= $valor('ordem', '0') ?>" min="0" max="9999" step="1">
                <p class="campo__ajuda">Menor número aparece primeiro no carrossel.</p>
                <?php if ($erroDe('ordem') !== ''): ?>
                    <p class="campo__erro"><?= e($erroDe('ordem')) ?></p>
                <?php endif; ?>
            </div>

            <div class="campo campo--marcacao">
                <label>
                    <input type="checkbox" name="ativo" value="1"
                           <?= ($banner['ativo'] ?? '1') === '1' ? 'checked' : '' ?>>
                    Banner ativo (aparece no carrossel da página inicial)
                </label>
            </div>

            <div class="formulario-botoes">
                <button type="submit" class="btn btn-primario">Salvar</button>
                <a class="btn btn-secundario" href="<?= url('admin/banners') ?>">Cancelar</a>
            </div>
        </form>
    </div>
</section>
