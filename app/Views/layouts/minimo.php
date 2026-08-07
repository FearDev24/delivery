<?php
/**
 * Layout enxuto, usado pelas telas de erro (tela A21 do FSD).
 *
 * Não depende de menu, de sessão nem de banco de dados: ele precisa
 * conseguir renderizar justamente quando alguma dessas coisas falhou.
 */

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

/** @var string $conteudo */
/** @var string $nomeLoja */
$tituloPagina = $tituloPagina ?? '';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $tituloPagina !== '' ? e($tituloPagina) . ' — ' : '' ?><?= e($nomeLoja) ?></title>

    <link rel="stylesheet" href="<?= url_asset('assets/vendor/bootstrap/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= url_asset('assets/vendor/bootstrap-icons/bootstrap-icons.css') ?>">
    <link rel="stylesheet" href="<?= url_asset('assets/css/tokens.css') ?>">
    <link rel="stylesheet" href="<?= url_asset('assets/css/app.css') ?>">
</head>
<body class="pagina-centralizada">
    <?php require __DIR__ . '/../parciais/mensagem.php'; ?>

    <main id="conteudo" class="container-app">
        <?= $conteudo ?>
    </main>
</body>
</html>
