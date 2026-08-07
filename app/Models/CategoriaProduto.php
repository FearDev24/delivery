<?php
/**
 * Categorias do cardápio (FSD 10, entidade 3 e regras da seção 14.3).
 *
 * Toda listagem filtra `excluido_em IS NULL` (FSD 18.2).
 */

declare(strict_types=1);

namespace App\Models;

use App\Core\Auditoria;
use App\Core\Modelo;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

final class CategoriaProduto extends Modelo
{
    /**
     * Todas as categorias ativas (não excluídas), com a contagem de produtos.
     *
     * @return list<array<string, mixed>>
     */
    public function listar(): array
    {
        return $this->buscarTodos(
            'SELECT c.id, c.nome, c.ordem, c.ativo,
                    (SELECT COUNT(*) FROM produtos p
                      WHERE p.categoria_id = c.id AND p.excluido_em IS NULL) AS total_produtos
               FROM categorias_produto c
              WHERE c.excluido_em IS NULL
              ORDER BY c.ordem, c.nome'
        );
    }

    /**
     * Categorias que podem receber produtos: ativas e não excluídas.
     *
     * @return list<array<string, mixed>>
     */
    public function paraSelecao(): array
    {
        return $this->buscarTodos(
            'SELECT id, nome FROM categorias_produto
              WHERE excluido_em IS NULL AND ativo = 1
              ORDER BY ordem, nome'
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function porId(int $id): ?array
    {
        return $this->buscarUm(
            'SELECT id, nome, ordem, ativo FROM categorias_produto
              WHERE id = :id AND excluido_em IS NULL',
            [':id' => $id]
        );
    }

    /**
     * Nome único entre os registros ativos (FSD 14.3).
     */
    public function nomeEmUso(string $nome, ?int $ignorarId = null): bool
    {
        $sql = 'SELECT id FROM categorias_produto
                 WHERE nome = :nome AND excluido_em IS NULL';
        $parametros = [':nome' => $nome];

        if ($ignorarId !== null) {
            $sql .= ' AND id <> :id';
            $parametros[':id'] = $ignorarId;
        }

        return $this->buscarValor($sql . ' LIMIT 1', $parametros) !== null;
    }

    public function criar(string $nome, int $ordem, bool $ativo): int
    {
        $this->alterar(
            'INSERT INTO categorias_produto (nome, ordem, ativo, criado_em, criado_por)
             VALUES (:nome, :ordem, :ativo, :criado_em, :criado_por)',
            [
                ':nome'       => $nome,
                ':ordem'      => $ordem,
                ':ativo'      => $ativo ? 1 : 0,
                ':criado_em'  => Auditoria::agora(),
                ':criado_por' => Auditoria::autorAdmin(),
            ]
        );

        return $this->ultimoId();
    }

    public function atualizar(int $id, string $nome, int $ordem, bool $ativo): void
    {
        $this->alterar(
            'UPDATE categorias_produto
                SET nome = :nome, ordem = :ordem, ativo = :ativo,
                    atualizado_em = :atualizado_em, atualizado_por = :atualizado_por
              WHERE id = :id AND excluido_em IS NULL',
            [
                ':nome'           => $nome,
                ':ordem'          => $ordem,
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
            'UPDATE categorias_produto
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
     * Categoria com produtos ativos não pode ser excluída (FSD 14.3 e 18.7).
     */
    public function temProdutosAtivos(int $id): bool
    {
        return $this->buscarValor(
            'SELECT id FROM produtos
              WHERE categoria_id = :id AND excluido_em IS NULL AND disponivel = 1
              LIMIT 1',
            [':id' => $id]
        ) !== null;
    }

    public function excluir(int $id): void
    {
        $this->alterar(
            'UPDATE categorias_produto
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
