<?php
/**
 * Layout base da área pública e do cliente.
 *
 * Recebe da Visao: $conteudo, $nomeLoja, $tituloPagina e $menuAtivo.
 * Só exibe — nenhuma consulta, nenhuma regra.
 */

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

/** @var string $conteudo */
/** @var string $nomeLoja */
$tituloPagina = $tituloPagina ?? '';
$menuAtivo    = $menuAtivo ?? '';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $tituloPagina !== '' ? e($tituloPagina) . ' — ' : '' ?><?= e($nomeLoja) ?></title>

    <?php // Ordem de carregamento obrigatória (FSD 3.4). ?>
    <link rel="stylesheet" href="<?= url_asset('assets/vendor/bootstrap/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= url_asset('assets/vendor/bootstrap-icons/bootstrap-icons.css') ?>">
    <link rel="stylesheet" href="<?= url_asset('assets/css/tokens.css') ?>">
    <link rel="stylesheet" href="<?= url_asset('assets/css/app.css') ?>">

    <?php
    // Instalação do aplicativo no celular — acréscimo ao escopo, fora do FSD.
    // O manifesto é rota, não arquivo: o .htaccess bloqueia .json e os
    // endereços precisam sair de url() para funcionar em subpasta.
    ?>
    <link rel="manifest" href="<?= url('manifesto') ?>">
    <meta name="theme-color" content="#bb001b">
    <link rel="apple-touch-icon" href="<?= url_asset('assets/img/icone-192.png') ?>">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="<?= e($nomeLoja) ?>">
</head>
<?php
// O caminho do trabalhador de serviço vai por atributo porque o JavaScript é
// arquivo estático e não sabe em que subpasta o sistema está.
?>
<body data-trabalhador="<?= url_asset('sw.js') ?>"
      data-icone-app="<?= url_asset('assets/img/icone-192.png') ?>">
    <?php require __DIR__ . '/../parciais/cabecalho-publico.php'; ?>

    <main id="conteudo">
        <?= $conteudo ?>
    </main>

    <?php require __DIR__ . '/../parciais/rodape-publico.php'; ?>

    <script src="<?= url_asset('assets/vendor/bootstrap/bootstrap.bundle.min.js') ?>"></script>
    <script src="<?= url_asset('assets/js/app.js') ?>"></script>
    <script src="<?= url_asset('assets/js/instalar-app.js') ?>" defer></script>
</body>
</html>
