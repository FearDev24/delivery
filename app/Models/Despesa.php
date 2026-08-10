<?php
/**
 * Despesas (FSD 10, entidade 15 e regras da seção 14.10).
 *
 * A data que conta é `data_despesa`, informada pelo administrador, e não a
 * data do lançamento: uma conta de julho paga em agosto pertence a julho. Por
 * isso ela pode ser retroativa.
 */

declare(strict_types=1);

namespace App\Models;

use App\Core\Auditoria;
use App\Core\Modelo;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

final class Despesa extends Modelo
{
    /**
     * Listagem com filtros por período e categoria (tela A12).
     *
     * @param array{de: ?string, ate: ?string, categoria: ?int} $filtros
     * @return list<array<string, mixed>>
     */
    public function listar(array $filtros): array
    {
        [$sql, $parametros] = $this->consultaFiltrada(
            'SELECT d.id, d.descricao, d.valor, d.data_despesa, c.nome AS categoria_nome',
            $filtros
        );

        return $this->buscarTodos($sql . ' ORDER BY d.data_despesa DESC, d.id DESC LIMIT 200', $parametros);
    }

    /**
     * Total do período filtrado, exibido junto da listagem (tela A12).
     *
     * @param array{de: ?string, ate: ?string, categoria: ?int} $filtros
     */
    public function totalFiltrado(array $filtros): float
    {
        [$sql, $parametros] = $this->consultaFiltrada(
            'SELECT COALESCE(SUM(d.valor), 0)',
            $filtros
        );

        return (float) $this->buscarValor($sql, $parametros);
    }

    /**
     * Total de despesas ativas no período — base do relatório de faturamento
     * (FSD 13, F15).
     */
    public function totalNoPeriodo(string $de, string $ate): float
    {
        return (float) $this->buscarValor(
            'SELECT COALESCE(SUM(valor), 0)
               FROM despesas
              WHERE excluido_em IS NULL
                AND data_despesa BETWEEN :de AND :ate',
            [':de' => $de, ':ate' => $ate]
        );
    }

    /**
     * Despesas do período agrupadas por categoria, para o relatório mostrar
     * onde o dinheiro foi.
     *
     * @return list<array<string, mixed>>
     */
    public function totalPorCategoriaNoPeriodo(string $de, string $ate): array
    {
        return $this->buscarTodos(
            'SELECT c.nome AS categoria_nome, COALESCE(SUM(d.valor), 0) AS total
               FROM despesas d
               JOIN categorias_despesa c ON c.id = d.categoria_despesa_id
              WHERE d.excluido_em IS NULL
                AND d.data_despesa BETWEEN :de AND :ate
              GROUP BY c.id, c.nome
              ORDER BY total DESC',
            [':de' => $de, ':ate' => $ate]
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function porId(int $id): ?array
    {
        return $this->buscarUm(
            'SELECT id, categoria_despesa_id, descricao, valor, data_despesa
               FROM despesas
              WHERE id = :id AND excluido_em IS NULL',
            [':id' => $id]
        );
    }

    /**
     * @param array{categoria_despesa_id: int, descricao: string, valor: float, data_despesa: string} $dados
     */
    public function criar(array $dados): int
    {
        $this->alterar(
            'INSERT INTO despesas
                (categoria_despesa_id, descricao, valor, data_despesa, criado_em, criado_por)
             VALUES
                (:categoria, :descricao, :valor, :data_despesa, :criado_em, :criado_por)',
            [
                ':categoria'    => $dados['categoria_despesa_id'],
                ':descricao'    => $dados['descricao'],
                ':valor'        => number_format($dados['valor'], 2, '.', ''),
                ':data_despesa' => $dados['data_despesa'],
                ':criado_em'    => Auditoria::agora(),
                ':criado_por'   => Auditoria::autorAdmin(),
            ]
        );

        return $this->ultimoId();
    }

    /**
     * @param array{categoria_despesa_id: int, descricao: string, valor: float, data_despesa: string} $dados
     */
    public function atualizar(int $id, array $dados): void
    {
        $this->alterar(
            'UPDATE despesas
                SET categoria_despesa_id = :categoria, descricao = :descricao,
                    valor = :valor, data_despesa = :data_despesa,
                    atualizado_em = :atualizado_em, atualizado_por = :atualizado_por
              WHERE id = :id AND excluido_em IS NULL',
            [
                ':categoria'      => $dados['categoria_despesa_id'],
                ':descricao'      => $dados['descricao'],
                ':valor'          => number_format($dados['valor'], 2, '.', ''),
                ':data_despesa'   => $dados['data_despesa'],
                ':atualizado_em'  => Auditoria::agora(),
                ':atualizado_por' => Auditoria::autorAdmin(),
                ':id'             => $id,
            ]
        );
    }

    public function excluir(int $id): void
    {
        $this->alterar(
            'UPDATE despesas
                SET excluido_em = :excluido_em, excluido_por = :excluido_por
              WHERE id = :id AND excluido_em IS NULL',
            [
                ':excluido_em'  => Auditoria::agora(),
                ':excluido_por' => Auditoria::autorAdmin(),
                ':id'           => $id,
            ]
        );
    }

    /**
     * Monta a consulta com os filtros da tela A12.
     *
     * A listagem e o total precisam usar exatamente os mesmos filtros — se
     * divergissem, o total exibido não corresponderia às linhas da tela.
     *
     * @param array{de: ?string, ate: ?string, categoria: ?int} $filtros
     * @return array{0: string, 1: array<string, scalar>}
     */
    private function consultaFiltrada(string $selecao, array $filtros): array
    {
        $sql = $selecao . '
                  FROM despesas d
                  JOIN categorias_despesa c ON c.id = d.categoria_despesa_id
                 WHERE d.excluido_em IS NULL';
        $parametros = [];

        if ($filtros['de'] !== null) {
            $sql .= ' AND d.data_despesa >= :de';
            $parametros[':de'] = $filtros['de'];
        }

        if ($filtros['ate'] !== null) {
            $sql .= ' AND d.data_despesa <= :ate';
            $parametros[':ate'] = $filtros['ate'];
        }

        if ($filtros['categoria'] !== null) {
            $sql .= ' AND d.categoria_despesa_id = :categoria';
            $parametros[':categoria'] = $filtros['categoria'];
        }

        return [$sql, $parametros];
    }
}
