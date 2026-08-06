<?php
/**
 * Página de verificação da Etapa 1 (FSD 25).
 *
 * Existe apenas para confirmar que a estrutura base está de pé: configuração
 * carregada, fuso horário aplicado, assets locais servindo e ordem das folhas
 * de estilo correta. Será substituída pela Home (T01) na Etapa 3/9.
 */

// Verificação de acesso direto — deve ser a primeira instrução executável.
if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../../Helpers/url.php';

$verificacoes = [
    'Arquivo de configuração carregado' => defined('DB_NAME'),
    'Fuso horário da aplicação (' . APP_TIMEZONE . ')' => date_default_timezone_get() === APP_TIMEZONE,
    'Bootstrap em cópia local' => is_file(__DIR__ . '/../../../assets/vendor/bootstrap/bootstrap.min.css'),
    'Bootstrap Icons em cópia local' => is_file(__DIR__ . '/../../../assets/vendor/bootstrap-icons/bootstrap-icons.css'),
    'Fontes locais (Plus Jakarta Sans e Work Sans)' => is_file(__DIR__ . '/../../../assets/fonts/plus-jakarta-sans-latin.woff2')
        && is_file(__DIR__ . '/../../../assets/fonts/work-sans-latin.woff2'),
    'Tokens do design system' => is_file(__DIR__ . '/../../../assets/css/tokens.css'),
    'Pasta de logs gravável' => is_dir(LOG_ARQUIVO_DIR) && is_writable(LOG_ARQUIVO_DIR),
    'Pasta de uploads gravável' => is_writable(__DIR__ . '/../../../uploads'),
];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Devorandos — estrutura base</title>
    <!-- Ordem de carregamento obrigatória (FSD 3.4) -->
    <link rel="stylesheet" href="<?= url_asset('assets/vendor/bootstrap/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= url_asset('assets/vendor/bootstrap-icons/bootstrap-icons.css') ?>">
    <link rel="stylesheet" href="<?= url_asset('assets/css/tokens.css') ?>">
    <link rel="stylesheet" href="<?= url_asset('assets/css/app.css') ?>">
</head>
<body>
    <main class="container-app" style="padding-block: var(--esp-xl);">
        <h1 class="texto-headline-lg">Estrutura base instalada</h1>
        <p class="texto-body-lg" style="color: var(--cor-on-surface-variant);">
            Fase 1 concluída. As funcionalidades entram nas próximas fases, conforme
            <code>docs/PLANO.md</code>.
        </p>

        <div class="cartao cartao-grande" style="margin-block: var(--esp-lg);">
            <h2 class="texto-headline-md">Verificações da Etapa 1</h2>
            <ul class="list-unstyled" style="margin-block: var(--esp-md) 0;">
                <?php foreach ($verificacoes as $rotulo => $ok): ?>
                    <li style="padding-block: var(--esp-xs);">
                        <?php if ($ok): ?>
                            <i class="bi bi-check-circle-fill" style="color: var(--cor-status-entregue-texto);" aria-hidden="true"></i>
                            <span class="visually-hidden">OK:</span>
                        <?php else: ?>
                            <i class="bi bi-x-circle-fill" style="color: var(--cor-error);" aria-hidden="true"></i>
                            <span class="visually-hidden">Pendente:</span>
                        <?php endif; ?>
                        <?= e($rotulo) ?>
                    </li>
                <?php endforeach; ?>
            </ul>
            <p class="texto-body-sm" style="margin: var(--esp-md) 0 0; color: var(--cor-on-surface-variant);">
                Data e hora da aplicação: <?= e(date('d/m/Y H:i:s (T)')) ?> — URL base:
                <?= e(url_base()) ?>
            </p>
        </div>

        <div class="cartao" style="margin-block: var(--esp-lg);">
            <h2 class="texto-headline-md">Amostra dos tokens de status</h2>
            <p style="display: flex; flex-wrap: wrap; gap: var(--esp-sm); margin: var(--esp-md) 0 0;">
                <span class="status status-recebido">Recebido</span>
                <span class="status status-em-preparo">Em preparo</span>
                <span class="status status-saiu-entrega">Saiu para entrega</span>
                <span class="status status-entregue">Entregue</span>
                <span class="status status-retirado">Retirado</span>
                <span class="status status-cancelado">Cancelado</span>
            </p>
        </div>
    </main>

    <script src="<?= url_asset('assets/vendor/bootstrap/bootstrap.bundle.min.js') ?>"></script>
    <script src="<?= url_asset('assets/js/app.js') ?>"></script>
</body>
</html>
