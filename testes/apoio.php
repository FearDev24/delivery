<?php
/**
 * Base comum das suítes de teste.
 *
 * SOMENTE linha de comando. Assim como o executor de migrations, este arquivo
 * recusa qualquer execução vinda do navegador antes de carregar configuração
 * ou abrir conexão.
 *
 * Define os dois pontos que variam de máquina para máquina:
 *   RAIZ — pasta do projeto, deduzida da própria localização deste arquivo.
 *   BASE — URL da aplicação, lida de APP_URL. Nenhum caminho fixo.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

if (function_exists('sapi_windows_cp_set')) {
    @sapi_windows_cp_set(65001);
}

if (!defined('APP_INICIADA')) {
    define('APP_INICIADA', true);
}

$raizDoProjeto = dirname(__DIR__);
$arquivoConfig = $raizDoProjeto . '/config/config.php';

if (!is_file($arquivoConfig)) {
    fwrite(STDERR, "ERRO: config/config.php não encontrado.\n");
    exit(1);
}

require_once $arquivoConfig;

date_default_timezone_set(APP_TIMEZONE);

if (!defined('RAIZ')) {
    define('RAIZ', $raizDoProjeto);
}

if (!defined('BASE')) {
    define('BASE', rtrim(APP_URL, '/') . '/');
}
