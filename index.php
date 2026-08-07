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

// 4) Exibição de erros conforme o ambiente (FSD 20.2).
if (APP_ENV === 'producao' || !APP_DEBUG) {
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
}

// 5) Cabeçalhos HTTP de segurança em todas as respostas (FSD 24.8).
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');

// 6) Sessão. A separação entre sessão de cliente e de administrador
//    (FSD 15.9) é tratada na camada de autenticação, na Etapa 4.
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

/*
 * A partir daqui entram o autoload, o Roteador e o Controller base,
 * construídos na Etapa 3 do FSD (seção 25). Enquanto isso, a página abaixo
 * apenas confirma que a estrutura base está de pé — é a verificação da
 * Etapa 1 do FSD.
 */
require __DIR__ . '/app/Views/publico/base-instalada.php';
