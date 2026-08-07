<?php
/**
 * Conexão com o MySQL (FSD 3.1 e 24.3).
 *
 * Conexão única por requisição, aberta sob demanda: quem nunca consulta o
 * banco nunca abre conexão. As credenciais vêm de config/config.php e não
 * aparecem em nenhuma mensagem exibida ao usuário.
 */

declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use RuntimeException;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

final class Banco
{
    private static ?PDO $conexao = null;

    /**
     * Devolve a conexão PDO, abrindo-a na primeira chamada.
     *
     * @throws RuntimeException quando a conexão falha. A mensagem é genérica
     *                          de propósito: o detalhe técnico fica na
     *                          exceção anterior, que só o log enxerga.
     */
    public static function conexao(): PDO
    {
        if (self::$conexao instanceof PDO) {
            return self::$conexao;
        }

        $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', DB_HOST, DB_NAME, DB_CHARSET);

        try {
            self::$conexao = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                // Consultas preparadas de verdade, feitas pelo MySQL.
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $erro) {
            throw new RuntimeException('Falha ao conectar ao banco de dados.', 0, $erro);
        }

        return self::$conexao;
    }

    /**
     * Informa se a conexão já está aberta, sem tentar abri-la.
     *
     * Usado pelas telas de erro: elas não podem provocar uma nova falha de
     * conexão enquanto tentam informar que algo deu errado.
     */
    public static function conectado(): bool
    {
        return self::$conexao instanceof PDO;
    }
}
