<?php
/**
 * Adicionais pagos (FSD 10, entidade 6 e regras da seção 14.5).
 */

declare(strict_types=1);

namespace App\Models;

use App\Core\Auditoria;
use App\Core\Modelo;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

final class Adicional extends Modelo
{
    /**
     * @return list<array<string, mixed>>
     */
    public function listar(): array
    {
        return $this->buscarTodos(
            'SELECT id, nome, preco, ativo FROM adicionais
              WHERE excluido_em IS NULL
              ORDER BY nome'
        );
    }

    /**
     * Adicionais que podem ser vinculados a um produto: ativos e não excluídos.
     *
     * @return list<array<string, mixed>>
     */
    public function paraSelecao(): array
    {
        return $this->buscarTodos(
            'SELECT id, nome, preco FROM adicionais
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
            'SELECT id, nome, preco, ativo FROM adicionais
              WHERE id = :id AND excluido_em IS NULL',
            [':id' => $id]
        );
    }

    public function criar(string $nome, float $preco, bool $ativo): int
    {
        $this->alterar(
            'INSERT INTO adicionais (nome, preco, ativo, criado_em, criado_por)
             VALUES (:nome, :preco, :ativo, :criado_em, :criado_por)',
            [
                ':nome'       => $nome,
                ':preco'      => number_format($preco, 2, '.', ''),
                ':ativo'      => $ativo ? 1 : 0,
                ':criado_em'  => Auditoria::agora(),
                ':criado_por' => Auditoria::autorAdmin(),
            ]
        );

        return $this->ultimoId();
    }

    public function atualizar(int $id, string $nome, float $preco, bool $ativo): void
    {
        $this->alterar(
            'UPDATE adicionais
                SET nome = :nome, preco = :preco, ativo = :ativo,
                    atualizado_em = :atualizado_em, atualizado_por = :atualizado_por
              WHERE id = :id AND excluido_em IS NULL',
            [
                ':nome'           => $nome,
                ':preco'          => number_format($preco, 2, '.', ''),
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
            'UPDATE adicionais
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
     * Exclusão lógica. Os adicionais já copiados em pedidos não são afetados,
     * porque o pedido guarda o nome e o preço praticados (FSD 14.5).
     */
    public function excluir(int $id): void
    {
        $this->emTransacao(function () use ($id): void {
            // O vínculo com produtos deixa de existir: um adicional excluído
            // não pode continuar sendo oferecido em novos pedidos.
            $this->alterar(
                'DELETE FROM produto_adicional WHERE adicional_id = :id',
                [':id' => $id]
            );

            $this->alterar(
                'UPDATE adicionais
                    SET excluido_em = :excluido_em, excluido_por = :excluido_por
                  WHERE id = :id AND excluido_em IS NULL',
                [
                    ':excluido_em'  => Auditoria::agora(),
                    ':excluido_por' => Auditoria::autorAdmin(),
                    ':id'           => $id,
                ]
            );
        });
    }
}
