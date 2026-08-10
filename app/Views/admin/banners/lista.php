<?php
/**
 * Banners — listagem da tela A09.
 *
 * A ordem da coluna "Ordem" é a mesma do carrossel na home: menor primeiro.
 */

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

use App\Core\Upload;

/** @var list<array<string, mixed>> $banners */
/** @var string $csrfToken */

$ativos = 0;

foreach ($banners as $banner) {
    $ativos += (int) $banner['ativo'] === 1 ? 1 : 0;
}
?>
<section class="container-app secao">
    <div class="cabecalho-secao">
        <h1 class="texto-headline-lg">Banners</h1>
        <a class="btn btn-primario" href="<?= url('admin/banners/novo') ?>">
            <i class="bi bi-plus-lg" aria-hidden="true"></i> Novo banner
        </a>
    </div>

    <?php if ($banners === []): ?>
        <div class="cartao cartao-grande estado-vazio">
            <h2 class="texto-headline-md">Nenhum banner cadastrado</h2>
            <p class="texto-body-md estado-vazio__texto">
                Os banners aparecem em carrossel no topo da página inicial, na ordem que você definir.
                Enquanto não houver nenhum ativo, o carrossel simplesmente não é exibido.
            </p>
            <a class="btn btn-primario" href="<?= url('admin/banners/novo') ?>">Cadastrar banner</a>
        </div>
    <?php else: ?>
        <p class="texto-body-sm estado-vazio__texto">
            <?= $ativos ?> de <?= count($banners) ?> banner(s) ativo(s) no carrossel.
            Não há expiração automática: desative quando a promoção acabar.
        </p>

        <div class="cartao tabela-rolagem">
            <table class="tabela">
                <thead>
                    <tr>
                        <th>Imagem</th>
                        <th>Título</th>
                        <th class="coluna-numero">Ordem</th>
                        <th>Situação</th>
                        <th class="coluna-acoes">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($banners as $banner): ?>
                        <?php $id = (int) $banner['id']; ?>
                        <tr>
                            <td>
                                <img class="miniatura miniatura--grande"
                                     src="<?= e(Upload::url('banners', (string) $banner['imagem_arquivo'])) ?>"
                                     alt="<?= e((string) $banner['titulo']) ?>">
                            </td>
                            <td><?= e((string) $banner['titulo']) ?></td>
                            <td class="coluna-numero"><?= (int) $banner['ordem'] ?></td>
                            <td>
                                <span class="status <?= (int) $banner['ativo'] === 1 ? 'status-entregue' : 'status-cancelado' ?>">
                                    <?= (int) $banner['ativo'] === 1 ? 'Ativo' : 'Inativo' ?>
                                </span>
                            </td>
                            <td class="coluna-acoes">
                                <a class="botao-acao" href="<?= url('admin/banners/editar') ?>?id=<?= $id ?>">Editar</a>

                                <form method="post" action="<?= url('admin/banners/alternar') ?>" class="formulario-inline">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                    <input type="hidden" name="id" value="<?= $id ?>">
                                    <button type="submit" class="botao-acao">
                                        <?= (int) $banner['ativo'] === 1 ? 'Desativar' : 'Ativar' ?>
                                    </button>
                                </form>

                                <form method="post" action="<?= url('admin/banners/excluir') ?>" class="formulario-inline"
                                      onsubmit="return confirm('Excluir este banner?');">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                    <input type="hidden" name="id" value="<?= $id ?>">
                                    <button type="submit" class="botao-acao botao-acao--perigo">Excluir</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
