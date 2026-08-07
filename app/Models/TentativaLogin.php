<?php
/**
 * Tentativas de login, para o bloqueio temporário (FSD 15.5).
 *
 * A contagem considera o e-mail informado E o IP de origem: sem isso,
 * bastaria trocar o e-mail para continuar tentando do mesmo lugar.
 */

declare(strict_types=1);

namespace App\Models;

use App\Core\Modelo;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

final class TentativaLogin extends Modelo
{
    public function registrar(string $emailInformado, string $ip, bool $sucesso): void
    {
        $this->alterar(
            'INSERT INTO tentativas_login (email_informado, ip, sucesso, ocorrido_em)
             VALUES (:email, :ip, :sucesso, :ocorrido_em)',
            [
                ':email'       => mb_substr($emailInformado, 0, 180),
                ':ip'          => $ip,
                ':sucesso'     => $sucesso ? 1 : 0,
                ':ocorrido_em' => $this->agora(),
            ]
        );
    }

    /**
     * Conta as tentativas inválidas a partir de um instante.
     *
     * @param string $desde Data e hora calculadas pelo PHP, no fuso da
     *                      aplicação — nunca por função de data do MySQL.
     */
    public function contarInvalidasDesde(string $emailInformado, string $ip, string $desde): int
    {
        return (int) $this->buscarValor(
            'SELECT COUNT(*)
               FROM tentativas_login
              WHERE sucesso = 0
                AND ocorrido_em >= :desde
                AND (email_informado = :email OR ip = :ip)',
            [
                ':desde' => $desde,
                ':email' => mb_substr($emailInformado, 0, 180),
                ':ip'    => $ip,
            ]
        );
    }
}
