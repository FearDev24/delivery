<?php
/**
 * Layout base da área administrativa.
 *
 * A densidade é maior que a da área pública, com a mesma paleta de tokens
 * (FSD 12). O menu completo da seção 16.2 vai sendo montado conforme as
 * telas nascem, uma fase por vez.
 */

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

/** @var string $conteudo */
/** @var string $nomeLoja */
/** @var array<string, mixed>|null $adminLogado */
$tituloPagina = $tituloPagina ?? '';
$adminLogado = $adminLogado ?? null;
$csrfToken = $csrfToken ?? '';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $tituloPagina !== '' ? e($tituloPagina) . ' — ' : '' ?><?= e($nomeLoja) ?> · Administração</title>

    <link rel="stylesheet" href="<?= url_asset('assets/vendor/bootstrap/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= url_asset('assets/vendor/bootstrap-icons/bootstrap-icons.css') ?>">
    <link rel="stylesheet" href="<?= url_asset('assets/css/tokens.css') ?>">
    <link rel="stylesheet" href="<?= url_asset('assets/css/app.css') ?>">
</head>
<body>
    <header class="cabecalho-admin">
        <div class="container-app cabecalho-publico__interno">
            <a class="cabecalho-publico__marca" href="<?= url('admin') ?>">
                <i class="bi bi-speedometer2" aria-hidden="true"></i>
                <span><?= e($nomeLoja) ?></span>
            </a>

            <?php if ($adminLogado !== null): ?>
                <?php // O menu cresce conforme as telas nascem (FSD 16.2). ?>
                <?php // O menu segue os agrupamentos da seção 16.2 do FSD. ?>
                <nav class="cabecalho-publico__menu menu-admin" aria-label="Menu administrativo">
                    <a href="<?= url('admin') ?>"
                       class="menu-item<?= ($menuAtivo ?? '') === 'painel' ? ' menu-item--ativo' : '' ?>">Dashboard</a>
                    <a href="<?= url('admin/pedidos') ?>"
                       class="menu-item<?= ($menuAtivo ?? '') === 'pedidos' ? ' menu-item--ativo' : '' ?>">Pedidos</a>
                    <a href="<?= url('admin/categorias') ?>"
                       class="menu-item<?= ($menuAtivo ?? '') === 'categorias' ? ' menu-item--ativo' : '' ?>">Categorias</a>
                    <a href="<?= url('admin/produtos') ?>"
                       class="menu-item<?= ($menuAtivo ?? '') === 'produtos' ? ' menu-item--ativo' : '' ?>">Produtos</a>
                    <a href="<?= url('admin/adicionais') ?>"
                       class="menu-item<?= ($menuAtivo ?? '') === 'adicionais' ? ' menu-item--ativo' : '' ?>">Adicionais</a>
                    <a href="<?= url('admin/banners') ?>"
                       class="menu-item<?= ($menuAtivo ?? '') === 'banners' ? ' menu-item--ativo' : '' ?>">Banners</a>
                    <a href="<?= url('admin/estoque') ?>"
                       class="menu-item<?= ($menuAtivo ?? '') === 'estoque' ? ' menu-item--ativo' : '' ?>">Estoque</a>
                    <a href="<?= url('admin/despesas') ?>"
                       class="menu-item<?= ($menuAtivo ?? '') === 'despesas' ? ' menu-item--ativo' : '' ?>">Despesas</a>
                    <a href="<?= url('admin/faturamento') ?>"
                       class="menu-item<?= ($menuAtivo ?? '') === 'faturamento' ? ' menu-item--ativo' : '' ?>">Faturamento</a>
                    <a href="<?= url('admin/clientes') ?>"
                       class="menu-item<?= ($menuAtivo ?? '') === 'clientes' ? ' menu-item--ativo' : '' ?>">Clientes</a>
                    <a href="<?= url('admin/avaliacoes') ?>"
                       class="menu-item<?= ($menuAtivo ?? '') === 'avaliacoes' ? ' menu-item--ativo' : '' ?>">Avaliações</a>
                    <a href="<?= url('admin/taxas') ?>"
                       class="menu-item<?= ($menuAtivo ?? '') === 'taxas' ? ' menu-item--ativo' : '' ?>">Taxas</a>
                    <a href="<?= url('admin/horarios') ?>"
                       class="menu-item<?= ($menuAtivo ?? '') === 'horarios' ? ' menu-item--ativo' : '' ?>">Horários</a>
                    <a href="<?= url('admin/configuracoes') ?>"
                       class="menu-item<?= ($menuAtivo ?? '') === 'configuracoes' ? ' menu-item--ativo' : '' ?>">Configurações</a>
                    <a href="<?= url('admin/logs/erros') ?>"
                       class="menu-item<?= ($menuAtivo ?? '') === 'logs' ? ' menu-item--ativo' : '' ?>">Logs</a>
                </nav>

                <div class="cabecalho-publico__menu">
                    <span class="menu-usuario">
                        <i class="bi bi-person-badge" aria-hidden="true"></i>
                        <?= e($adminLogado['nome']) ?>
                    </span>
                    <form method="post" action="<?= url('admin/sair') ?>" class="formulario-inline">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <button type="submit" class="menu-item menu-item--botao">Sair</button>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </header>

    <?php require __DIR__ . '/../parciais/mensagem.php'; ?>

    <main id="conteudo">
        <?= $conteudo ?>
    </main>

    <script src="<?= url_asset('assets/vendor/bootstrap/bootstrap.bundle.min.js') ?>"></script>
    <script src="<?= url_asset('assets/js/app.js') ?>"></script>
</body>
</html>
