<?php
/**
 * Campos de auditoria (FSD 9.3 e 17).
 *
 * Regra que esta classe existe para garantir: **o autor vem sempre da
 * sessão ativa, nunca do formulário.** Um campo escondido no HTML dizendo
 * "criado_por = 1" não teria efeito nenhum.
 *
 * Quando não há sessão (seed inicial, rotina interna), o autor fica nulo —
 * previsto pelo FSD 17.2.
 */

declare(strict_types=1);

namespace App\Core;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

final class Auditoria
{
    /**
     * Identificador do administrador da sessão, para os cadastros da área
     * administrativa.
     */
    public static function autorAdmin(): ?int
    {
        return Autenticacao::idAtual(Autenticacao::AREA_ADMIN);
    }

    /**
     * Identificador do cliente da sessão, para os registros do próprio cliente.
     */
    public static function autorCliente(): ?int
    {
        return Autenticacao::idAtual(Autenticacao::AREA_CLIENTE);
    }

    /**
     * Data e hora atuais no fuso da aplicação.
     *
     * Todas as datas gravadas passam por aqui. Nunca `NOW()` do MySQL, porque
     * o servidor de banco pode estar em outro fuso (FSD 20.3).
     */
    public static function agora(): string
    {
        return date('Y-m-d H:i:s');
    }
}
