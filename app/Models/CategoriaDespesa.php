<?php
/**
 * Categorias de despesa (FSD 10, entidade 14).
 *
 * O FSD 27, item 8, registra que as categorias são gerenciáveis pelo
 * administrador, e não uma lista fixa em código.
 */

declare(strict_types=1);

namespace App\Models;

use App\Core\Auditoria;
use App\Core\Modelo;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

final class CategoriaDespesa extends Modelo
{
    /**
     * Todas as não excluídas, com a contagem de despesas ativas.
     *
     * @return list<array<string, mixed>>
     */
    public function listar(): array
    {
        return $this->buscarTodos(
            'SELECT c.id, c.nome, c.ativo,
                    (SELECT COUNT(*) FROM despesas d
                      WHERE d.categoria_despesa_id = c.id AND d.excluido_em IS NULL) AS total_despesas
               FROM categorias_despesa c
              WHERE c.excluido_em IS NULL
              ORDER BY c.nome'
        );
    }

    /**
     * Categorias que podem receber despesas: ativas e não excluídas.
     *
     * @return list<array<string, mixed>>
     */
    public function paraSelecao(): array
    {
        return $this->buscarTodos(
            'SELECT id, nome FROM categorias_despesa
              WHERE excluido_em IS NULL AND ativo = 1
              ORDER BY nome'
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function porId(int $id): ?array
    {
        return $this->buscarUm(
            'SELECT id, nome, ativo FROM categorias_despesa
              WHERE id = :id AND excluido_em IS NULL',
            [':id' => $id]
        );
    }

    /**
     * Nome único entre os registros ativos.
     */
    public function nomeEmUso(string $nome, ?int $ignorarId = null): bool
    {
        $sql = 'SELECT id FROM categorias_despesa
                 WHERE nome = :nome AND excluido_em IS NULL';
        $parametros = [':nome' => $nome];

        if ($ignorarId !== null) {
            $sql .= ' AND id <> :id';
            $parametros[':id'] = $ignorarId;
        }

        return $this->buscarValor($sql . ' LIMIT 1', $parametros) !== null;
    }

    public function criar(string $nome, bool $ativo): int
    {
        $this->alterar(
            'INSERT INTO categorias_despesa (nome, ativo, criado_em, criado_por)
             VALUES (:nome, :ativo, :criado_em, :criado_por)',
            [
                ':nome'       => $nome,
                ':ativo'      => $ativo ? 1 : 0,
                ':criado_em'  => Auditoria::agora(),
                ':criado_por' => Auditoria::autorAdmin(),
            ]
        );

        return $this->ultimoId();
    }

    public function atualizar(int $id, string $nome, bool $ativo): void
    {
        $this->alterar(
            'UPDATE categorias_despesa
                SET nome = :nome, ativo = :ativo,
                    atualizado_em = :atualizado_em, atualizado_por = :atualizado_por
              WHERE id = :id AND excluido_em IS NULL',
            [
                ':nome'           => $nome,
                ':ativo'          => $ativo ? 1 : 0,
                ':atualizado_em'  => Auditoria::agora(),
                ':atualizado_por' => Auditoria::autorAdmin(),
                ':id'             => $id,
            ]
        );
    }

    public function alternarAtivo(int $id): void
    {
        $this->alterar(
            'UPDATE categorias_despesa
                SET ativo = IF(ativo = 1, 0, 1),
                    atualizado_em = :atualizado_em, atualizado_por = :atualizado_por
              WHERE id = :id AND excluido_em IS NULL',
            [
                ':atualizado_em'  => Auditoria::agora(),
                ':atualizado_por' => Auditoria::autorAdmin(),
                ':id'             => $id,
            ]
        );
    }

    /**
     * Categoria com despesas lançadas não pode ser excluída.
     *
     * A regra segue o mesmo princípio da categoria de produto (FSD 18.7):
     * excluir a categoria deixaria a despesa sem classificação e estragaria o
     * relatório de períodos passados.
     */
    public function temDespesas(int $id): bool
    {
        return $this->buscarValor(
            'SELECT id FROM despesas
              WHERE categoria_despesa_id = :id AND excluido_em IS NULL
              LIMIT 1',
            [':id' => $id]
        ) !== null;
    }

    public function excluir(int $id): void
    {
        $this->alterar(
            'UPDATE categorias_despesa
                SET excluido_em = :excluido_em, excluido_por = :excluido_por
              WHERE id = :id AND excluido_em IS NULL',
            [
                ':excluido_em'  => Auditoria::agora(),
                ':excluido_por' => Auditoria::autorAdmin(),
                ':id'           => $id,
            ]
        );
    }
}
