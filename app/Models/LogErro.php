<?php
/**
 * Log de erros (FSD 19.1).
 *
 * A GRAVAÇÃO não passa por aqui: quem grava é `App\Core\TratadorErros`, e ele
 * precisa falar com o PDO direto, sem depender de nenhuma outra classe. O
 * motivo é o pior caso: o erro que estamos registrando pode ser justamente uma
 * falha na camada de dados, e usar essa camada para registrá-la geraria um
 * segundo erro em cima do primeiro.
 *
 * Aqui existe só a CONSULTA, da tela A20.
 *
 * Não há exclusão: log de erro não tem soft delete nem é apagado pela
 * interface (FSD 19.2, retenção).
 */

declare(strict_types=1);

namespace App\Models;

use App\Core\Modelo;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

final class LogErro extends Modelo
{
    /** Níveis da seção 19.1. Lista fechada, como a de eventos de segurança. */
    public const NIVEIS = ['aviso', 'erro', 'critico'];

    public const ROTULOS_NIVEL = [
        'aviso'   => 'Aviso',
        'erro'    => 'Erro',
        'critico' => 'Crítico',
    ];

    /**
     * Página da listagem, com os filtros da seção 22.1 (período e nível).
     *
     * @param array{de?: string, ate?: string, nivel?: string} $filtros
     * @return list<array<string, mixed>>
     */
    public function listar(array $filtros, int $porPagina, int $deslocamento): array
    {
        [$onde, $parametros] = $this->condicoes($filtros);

        return $this->buscarTodos(
            'SELECT id, ocorrido_em, nivel, mensagem, rota, metodo_http, usuario_id
               FROM logs_erro
              ' . $onde . '
              ORDER BY id DESC
              LIMIT ' . $porPagina . ' OFFSET ' . $deslocamento,
            $parametros
        );
    }

    /**
     * @param array{de?: string, ate?: string, nivel?: string} $filtros
     */
    public function contar(array $filtros): int
    {
        [$onde, $parametros] = $this->condicoes($filtros);

        return (int) $this->buscarValor('SELECT COUNT(*) FROM logs_erro ' . $onde, $parametros);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function porId(int $id): ?array
    {
        return $this->buscarUm(
            'SELECT e.*, u.nome AS usuario_nome, u.email AS usuario_email
               FROM logs_erro e
          LEFT JOIN usuarios u ON u.id = e.usuario_id
              WHERE e.id = :id',
            [':id' => $id]
        );
    }

    /**
     * Monta o WHERE dos filtros.
     *
     * O período é comparado com data calculada pelo PHP, nunca com função de
     * data do MySQL (FSD 20.3).
     *
     * @param array{de?: string, ate?: string, nivel?: string} $filtros
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function condicoes(array $filtros): array
    {
        $condicoes = [];
        $parametros = [];

        if (($filtros['de'] ?? '') !== '') {
            $condicoes[] = 'ocorrido_em >= :de';
            $parametros[':de'] = $filtros['de'] . ' 00:00:00';
        }

        if (($filtros['ate'] ?? '') !== '') {
            $condicoes[] = 'ocorrido_em <= :ate';
            $parametros[':ate'] = $filtros['ate'] . ' 23:59:59';
        }

        // Nível fora da lista fechada é ignorado, não vira consulta vazia.
        if (in_array($filtros['nivel'] ?? '', self::NIVEIS, true)) {
            $condicoes[] = 'nivel = :nivel';
            $parametros[':nivel'] = $filtros['nivel'];
        }

        return [
            $condicoes === [] ? '' : 'WHERE ' . implode(' AND ', $condicoes),
            $parametros,
        ];
    }
}
