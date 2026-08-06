<?php
/**
 * Geração de URL — ponto ÚNICO de montagem de endereços do sistema.
 *
 * Todos os links, formulários, redirecionamentos e referências de asset
 * passam por aqui. É o único lugar que conhece a subpasta em que o sistema
 * está instalado e a existência (ou não) do mod_rewrite (FSD 4.1 e 5.5).
 */

declare(strict_types=1);

// Verificação de acesso direto — deve ser a primeira instrução executável.
if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

if (!function_exists('url_base')) {
    /**
     * Devolve a URL base da aplicação, sem barra final.
     *
     * Usa APP_URL quando ela estiver preenchida; caso contrário, resolve
     * dinamicamente a partir das variáveis do servidor, para que o sistema
     * funcione em qualquer subpasta sem alteração de código.
     */
    function url_base(): string
    {
        static $base = null;

        if ($base !== null) {
            return $base;
        }

        if (defined('APP_URL') && APP_URL !== '') {
            return $base = rtrim(APP_URL, '/');
        }

        $protocolo = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';

        // Pasta onde está o index.php — é ela que define a subpasta.
        $pasta = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
        $pasta = ($pasta === '/' || $pasta === '.') ? '' : rtrim($pasta, '/');

        return $base = $protocolo . '://' . $host . $pasta;
    }
}

if (!function_exists('url')) {
    /**
     * Monta a URL de uma rota da aplicação.
     *
     * @param string $rota Rota interna, por exemplo 'cardapio' ou 'admin/pedidos'.
     */
    function url(string $rota = ''): string
    {
        $rota = trim($rota, '/');

        return $rota === '' ? url_base() . '/' : url_base() . '/' . $rota;
    }
}

if (!function_exists('url_asset')) {
    /**
     * Monta a URL de um arquivo estático de assets/ ou uploads/.
     *
     * @param string $caminho Caminho relativo à raiz, por exemplo 'assets/css/app.css'.
     */
    function url_asset(string $caminho): string
    {
        return url_base() . '/' . ltrim($caminho, '/');
    }
}

if (!function_exists('e')) {
    /**
     * Escape obrigatório de todo conteúdo vindo do usuário (FSD 24.4).
     */
    function e(?string $texto): string
    {
        return htmlspecialchars((string) $texto, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
}
