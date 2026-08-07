<?php
/**
 * Erro que corresponde a uma resposta HTTP conhecida: 403, 404 ou 500.
 *
 * Serve para o código interromper a requisição de forma controlada — por
 * exemplo, rota inexistente ou perfil sem permissão — sem que nenhum detalhe
 * técnico chegue à tela (FSD 16.4 e 24.5).
 */

declare(strict_types=1);

namespace App\Core;

use RuntimeException;
use Throwable;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

final class ErroHttp extends RuntimeException
{
    /** Códigos com tela dedicada (tela A21 do FSD). */
    private const CODIGOS_ATENDIDOS = [403, 404, 500];

    private int $codigoHttp;

    /**
     * @param string $motivo Explicação interna, só para o log. Nunca vai à tela.
     */
    public function __construct(int $codigoHttp, string $motivo = '', ?Throwable $anterior = null)
    {
        $this->codigoHttp = in_array($codigoHttp, self::CODIGOS_ATENDIDOS, true) ? $codigoHttp : 500;

        parent::__construct($motivo, 0, $anterior);
    }

    public function codigoHttp(): int
    {
        return $this->codigoHttp;
    }

    public static function naoEncontrado(string $motivo = ''): self
    {
        return new self(404, $motivo);
    }

    public static function semPermissao(string $motivo = ''): self
    {
        return new self(403, $motivo);
    }
}
