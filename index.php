<?php
/**
 * Devorandos — arquivo de entrada único da aplicação.
 *
 * Toda requisição pública passa por aqui (FSD 5.3, item 1). Nenhum arquivo
 * interno pode ser executado diretamente: eles verificam a constante
 * APP_INICIADA definida logo abaixo.
 */

declare(strict_types=1);

// 1) Constante de inicialização — guarda interna das pastas internas (FSD 5.3).
define('APP_INICIADA', true);

// 2) Configuração do ambiente. Sem .env por decisão do FSD (seção 20.2).
$arquivoConfig = __DIR__ . '/config/config.php';

if (!is_file($arquivoConfig)) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=UTF-8');
    // Mensagem sem detalhe técnico de caminho (FSD 24.5).
    exit('Aplicação não configurada. Contate o responsável técnico.');
}

require $arquivoConfig;

// 3) Fuso horário — primeira decisão de ambiente, antes de qualquer outra
//    inicialização (FSD 20.3). Nunca herdar o fuso do servidor.
date_default_timezone_set(APP_TIMEZONE);

// 4) Exibição de erros conforme o ambiente (FSD 20.2). Mesmo em
//    desenvolvimento a saída passa pelo tratador, para que nenhuma mensagem
//    do PHP escape direto para a tela.
ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

// 5) Cabeçalhos HTTP de segurança em todas as respostas (FSD 24.8).
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');

// 6) Sessão. A separação entre sessão de cliente e de administrador
//    (FSD 15.9) é tratada na camada de autenticação, na Fase 4.
if (session_status() === PHP_SESSION_NONE) {
    // Definido pela aplicação, nunca herdado do php.ini da hospedagem (FSD 15.6).
    // Recusa identificador de sessão não gerado pelo servidor (fixação de sessão).
    ini_set('session.use_strict_mode', '1');

    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
    ]);
    session_start();
}

// 7) Carregamento de classes e funções de apoio.
require __DIR__ . '/app/Core/Autoload.php';
registrarAutoload();

require __DIR__ . '/app/Helpers/url.php';
require __DIR__ . '/app/Helpers/formato.php';
// whatsapp.php usa moeda(), de formato.php — por isso vem depois dele.
require __DIR__ . '/app/Helpers/whatsapp.php';

// 8) Tratamento global de erros — a partir daqui, nenhum erro chega cru à
//    tela: todos passam pelas telas 403, 404 e 500 (FSD 19.1 e 24.5).
App\Core\TratadorErros::registrar();

// 9) Rotas e despacho da requisição.
$roteador = new App\Core\Roteador();

$registrarRotas = require __DIR__ . '/app/rotas.php';
$registrarRotas($roteador);

$roteador->despachar(
    $_SERVER['REQUEST_METHOD'] ?? 'GET',
    (string) ($_GET['rota'] ?? '')
);
