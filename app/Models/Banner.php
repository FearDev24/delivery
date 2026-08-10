<?php
/**
 * Banners de promoção (FSD 10, entidade 7 e regras da seção 14.6).
 *
 * Vários banners podem ficar ativos ao mesmo tempo, exibidos em carrossel na
 * ordem definida pelo administrador. **Não existe expiração automática**: o
 * administrador desativa quando a promoção acaba. Por isso não há nenhuma
 * coluna de data de validade nem filtro por data neste model.
 */

declare(strict_types=1);

namespace App\Models;

use App\Core\Auditoria;
use App\Core\Modelo;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

final class Banner extends Modelo
{
    // ---------------------------------------------------------------------
    // Área administrativa (tela A09)
    // ---------------------------------------------------------------------

    /**
     * Todos os banners não excluídos, ativos e inativos.
     *
     * @return list<array<string, mixed>>
     */
    public function listar(): array
    {
        return $this->buscarTodos(
            'SELECT id, titulo, imagem_arquivo, ordem, ativo
               FROM banners
              WHERE excluido_em IS NULL
              ORDER BY ordem, id'
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function porId(int $id): ?array
    {
        return $this->buscarUm(
            'SELECT id, titulo, imagem_arquivo, ordem, ativo
               FROM banners
              WHERE id = :id AND excluido_em IS NULL',
            [':id' => $id]
        );
    }

    /**
     * @param array{titulo: string, imagem_arquivo: string, ordem: int, ativo: bool} $dados
     */
    public function criar(array $dados): int
    {
        $this->alterar(
            'INSERT INTO banners (titulo, imagem_arquivo, ordem, ativo, criado_em, criado_por)
             VALUES (:titulo, :imagem_arquivo, :ordem, :ativo, :criado_em, :criado_por)',
            [
                ':titulo'         => $dados['titulo'],
                ':imagem_arquivo' => $dados['imagem_arquivo'],
                ':ordem'          => $dados['ordem'],
                ':ativo'          => $dados['ativo'] ? 1 : 0,
                ':criado_em'      => Auditoria::agora(),
                ':criado_por'     => Auditoria::autorAdmin(),
            ]
        );

        return $this->ultimoId();
    }

    /**
     * @param array{titulo: string, imagem_arquivo: string, ordem: int, ativo: bool} $dados
     */
    public function atualizar(int $id, array $dados): void
    {
        $this->alterar(
            'UPDATE banners
                SET titulo = :titulo, imagem_arquivo = :imagem_arquivo,
                    ordem = :ordem, ativo = :ativo,
                    atualizado_em = :atualizado_em, atualizado_por = :atualizado_por
              WHERE id = :id AND excluido_em IS NULL',
            [
                ':titulo'         => $dados['titulo'],
                ':imagem_arquivo' => $dados['imagem_arquivo'],
                ':ordem'          => $dados['ordem'],
                ':ativo'          => $dados['ativo'] ? 1 : 0,
                ':atualizado_em'  => Auditoria::agora(),
                ':atualizado_por' => Auditoria::autorAdmin(),
                ':id'             => $id,
            ]
        );
    }

    public function alternarAtivo(int $id): void
    {
        $this->alterar(
            'UPDATE banners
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

    public function excluir(int $id): void
    {
        $this->alterar(
            'UPDATE banners
                SET excluido_em = :excluido_em, excluido_por = :excluido_por
              WHERE id = :id AND excluido_em IS NULL',
            [
                ':excluido_em'  => Auditoria::agora(),
                ':excluido_por' => Auditoria::autorAdmin(),
                ':id'           => $id,
            ]
        );
    }

    // ---------------------------------------------------------------------
    // Home (tela T01)
    // ---------------------------------------------------------------------

    /**
     * Banners exibidos no carrossel: ativos, não excluídos, na ordem do
     * administrador.
     *
     * Quando não houver nenhum, a home simplesmente não mostra o carrossel
     * (FSD 12.1, T01).
     *
     * @return list<array<string, mixed>>
     */
    public function paraCarrossel(): array
    {
        return $this->buscarTodos(
            'SELECT id, titulo, imagem_arquivo
               FROM banners
              WHERE ativo = 1 AND excluido_em IS NULL
              ORDER BY ordem, id
              LIMIT 12'
        );
    }
}
