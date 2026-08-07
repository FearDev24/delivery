<?php
/**
 * Proteção contra formulário forjado — CSRF (FSD 24.2).
 *
 * Todo formulário e toda requisição que altera dados carrega um token
 * guardado na sessão. O servidor valida o token ANTES de processar qualquer
 * coisa. Sem isso, um site qualquer conseguiria fazer o navegador do usuário
 * autenticado enviar uma ação para o nosso sistema.
 */

declare(strict_types=1);

namespace App\Core;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

final class Csrf
{
    private const CHAVE_SESSAO = 'csrf_token';

    /** Nome do campo no formulário e do cabeçalho nas requisições assíncronas. */
    public const CAMPO = 'csrf_token';
    public const CABECALHO = 'HTTP_X_CSRF_TOKEN';

    /**
     * Token da sessão, criado na primeira chamada.
     *
     * O token vale para a sessão inteira: trocá-lo a cada tela quebraria
     * quem usa duas abas ao mesmo tempo.
     */
    public static function token(): string
    {
        if (empty($_SESSION[self::CHAVE_SESSAO])) {
            $_SESSION[self::CHAVE_SESSAO] = bin2hex(random_bytes(32));
        }

        return (string) $_SESSION[self::CHAVE_SESSAO];
    }

    /**
     * Confere o token recebido contra o da sessão.
     *
     * A comparação é feita com `hash_equals`, que leva o mesmo tempo
     * independentemente de onde os valores começam a divergir.
     */
    public static function valido(?string $recebido): bool
    {
        $esperado = $_SESSION[self::CHAVE_SESSAO] ?? '';

        if (!is_string($recebido) || $recebido === '' || $esperado === '') {
            return false;
        }

        return hash_equals((string) $esperado, $recebido);
    }

    /**
     * Token enviado na requisição atual, seja pelo corpo do formulário ou
     * pelo cabeçalho das requisições assíncronas.
     */
    public static function tokenRecebido(): ?string
    {
        $doFormulario = $_POST[self::CAMPO] ?? null;

        if (is_string($doFormulario)) {
            return $doFormulario;
        }

        $doCabecalho = $_SERVER[self::CABECALHO] ?? null;

        return is_string($doCabecalho) ? $doCabecalho : null;
    }

    /**
     * Descarta o token atual. Usado no logout e após a redefinição de senha,
     * para que nenhum token sobreviva ao fim da sessão.
     */
    public static function descartar(): void
    {
        unset($_SESSION[self::CHAVE_SESSAO]);
    }
}
