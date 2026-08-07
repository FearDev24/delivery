<?php
/**
 * Produtos do cardápio (FSD 10, entidade 5 e regras da seção 14.4).
 *
 * O preço praticado é sempre o promocional quando ele existe; caso contrário,
 * o preço regular. Esse cálculo mora aqui, num lugar só, porque vale tanto
 * para o cardápio quanto para o carrinho e o pedido (FSD 5.4).
 */

declare(strict_types=1);

namespace App\Models;

use App\Core\Auditoria;
use App\Core\Modelo;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

final class Produto extends Modelo
{
    /**
     * Preço efetivamente cobrado por um produto.
     *
     * @param array<string, mixed> $produto
     */
    public static function precoPraticado(array $produto): float
    {
        $promocional = $produto['preco_promocional'] ?? null;

        if ($promocional !== null && (float) $promocional > 0) {
            return (float) $promocional;
        }

        return (float) $produto['preco'];
    }

    /**
     * @param array<string, mixed> $produto
     */
    public static function emPromocao(array $produto): bool
    {
        $promocional = $produto['preco_promocional'] ?? null;

        return $promocional !== null && (float) $promocional > 0
            && (float) $promocional < (float) $produto['preco'];
    }

    // ---------------------------------------------------------------------
    // Área administrativa
    // ---------------------------------------------------------------------

    /**
     * Listagem administrativa com filtros (tela A07).
     *
     * @return list<array<string, mixed>>
     */
    public function listar(?int $categoriaId, ?int $disponivel, string $busca): array
    {
        $sql = 'SELECT p.id, p.nome, p.preco, p.preco_promocional, p.imagem_arquivo,
                       p.disponivel, p.ordem, c.nome AS categoria_nome
                  FROM produtos p
                  JOIN categorias_produto c ON c.id = p.categoria_id
                 WHERE p.excluido_em IS NULL';
        $parametros = [];

        if ($categoriaId !== null) {
            $sql .= ' AND p.categoria_id = :categoria_id';
            $parametros[':categoria_id'] = $categoriaId;
        }

        if ($disponivel !== null) {
            $sql .= ' AND p.disponivel = :disponivel';
            $parametros[':disponivel'] = $disponivel;
        }

        if ($busca !== '') {
            $sql .= ' AND p.nome LIKE :busca';
            $parametros[':busca'] = '%' . $this->escaparLike($busca) . '%';
        }

        return $this->buscarTodos($sql . ' ORDER BY c.ordem, c.nome, p.ordem, p.nome', $parametros);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function porId(int $id): ?array
    {
        return $this->buscarUm(
            'SELECT id, categoria_id, nome, descricao, preco, preco_promocional,
                    imagem_arquivo, disponivel, ordem
               FROM produtos
              WHERE id = :id AND excluido_em IS NULL',
            [':id' => $id]
        );
    }

    /**
     * @param array{categoria_id: int, nome: string, descricao: ?string, preco: float,
     *              preco_promocional: ?float, imagem_arquivo: ?string,
     *              disponivel: bool, ordem: int} $dados
     */
    public function criar(array $dados): int
    {
        $this->alterar(
            'INSERT INTO produtos
                (categoria_id, nome, descricao, preco, preco_promocional, imagem_arquivo,
                 disponivel, ordem, criado_em, criado_por)
             VALUES
                (:categoria_id, :nome, :descricao, :preco, :preco_promocional, :imagem_arquivo,
                 :disponivel, :ordem, :criado_em, :criado_por)',
            [
                ':categoria_id'      => $dados['categoria_id'],
                ':nome'              => $dados['nome'],
                ':descricao'         => $dados['descricao'],
                ':preco'             => number_format($dados['preco'], 2, '.', ''),
                ':preco_promocional' => $dados['preco_promocional'] === null
                    ? null : number_format($dados['preco_promocional'], 2, '.', ''),
                ':imagem_arquivo'    => $dados['imagem_arquivo'],
                ':disponivel'        => $dados['disponivel'] ? 1 : 0,
                ':ordem'             => $dados['ordem'],
                ':criado_em'         => Auditoria::agora(),
                ':criado_por'        => Auditoria::autorAdmin(),
            ]
        );

        return $this->ultimoId();
    }

    /**
     * @param array{categoria_id: int, nome: string, descricao: ?string, preco: float,
     *              preco_promocional: ?float, imagem_arquivo: ?string,
     *              disponivel: bool, ordem: int} $dados
     */
    public function atualizar(int $id, array $dados): void
    {
        $this->alterar(
            'UPDATE produtos
                SET categoria_id = :categoria_id, nome = :nome, descricao = :descricao,
                    preco = :preco, preco_promocional = :preco_promocional,
                    imagem_arquivo = :imagem_arquivo, disponivel = :disponivel, ordem = :ordem,
                    atualizado_em = :atualizado_em, atualizado_por = :atualizado_por
              WHERE id = :id AND excluido_em IS NULL',
            [
                ':categoria_id'      => $dados['categoria_id'],
                ':nome'              => $dados['nome'],
                ':descricao'         => $dados['descricao'],
                ':preco'             => number_format($dados['preco'], 2, '.', ''),
                ':preco_promocional' => $dados['preco_promocional'] === null
                    ? null : number_format($dados['preco_promocional'], 2, '.', ''),
                ':imagem_arquivo'    => $dados['imagem_arquivo'],
                ':disponivel'        => $dados['disponivel'] ? 1 : 0,
                ':ordem'             => $dados['ordem'],
                ':atualizado_em'     => Auditoria::agora(),
                ':atualizado_por'    => Auditoria::autorAdmin(),
                ':id'                => $id,
            ]
        );
    }

    public function alternarDisponibilidade(int $id): void
    {
        $this->alterar(
            'UPDATE produtos
                SET disponivel = IF(disponivel = 1, 0, 1),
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
     * Exclusão lógica. Os pedidos já registrados não mudam, porque guardam
     * cópia do nome e do preço praticados (FSD 14.4).
     */
    public function excluir(int $id): void
    {
        $this->alterar(
            'UPDATE produtos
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
    // Vínculo com adicionais
    // ---------------------------------------------------------------------

    /**
     * Identificadores dos adicionais vinculados ao produto.
     *
     * @return list<int>
     */
    public function idsDosAdicionais(int $produtoId): array
    {
        $linhas = $this->buscarTodos(
            'SELECT adicional_id FROM produto_adicional WHERE produto_id = :id',
            [':id' => $produtoId]
        );

        return array_map(static fn (array $linha): int => (int) $linha['adicional_id'], $linhas);
    }

    /**
     * Adicionais oferecidos ao cliente: vinculados, ativos e não excluídos
     * (FSD 14.5).
     *
     * @return list<array<string, mixed>>
     */
    public function adicionaisOferecidos(int $produtoId): array
    {
        return $this->buscarTodos(
            'SELECT a.id, a.nome, a.preco
               FROM produto_adicional pa
               JOIN adicionais a ON a.id = pa.adicional_id
              WHERE pa.produto_id = :id
                AND a.excluido_em IS NULL
                AND a.ativo = 1
              ORDER BY a.nome',
            [':id' => $produtoId]
        );
    }

    /**
     * Regrava os vínculos do produto, em transação.
     *
     * @param list<int> $adicionaisId
     */
    public function definirAdicionais(int $produtoId, array $adicionaisId): void
    {
        $this->emTransacao(function () use ($produtoId, $adicionaisId): void {
            $this->alterar(
                'DELETE FROM produto_adicional WHERE produto_id = :id',
                [':id' => $produtoId]
            );

            foreach (array_unique($adicionaisId) as $adicionalId) {
                $this->alterar(
                    'INSERT INTO produto_adicional (produto_id, adicional_id, criado_em, criado_por)
                     VALUES (:produto_id, :adicional_id, :criado_em, :criado_por)',
                    [
                        ':produto_id'   => $produtoId,
                        ':adicional_id' => $adicionalId,
                        ':criado_em'    => Auditoria::agora(),
                        ':criado_por'   => Auditoria::autorAdmin(),
                    ]
                );
            }
        });
    }

    // ---------------------------------------------------------------------
    // Cardápio público
    // ---------------------------------------------------------------------

    /**
     * Produtos visíveis ao cliente, com a categoria.
     *
     * Produto indisponível CONTINUA aparecendo, com marcação (FSD 12.1, T02).
     * Produto excluído logicamente e categoria inativa não aparecem.
     *
     * @return list<array<string, mixed>>
     */
    public function doCardapio(?int $categoriaId, string $busca): array
    {
        $sql = 'SELECT p.id, p.nome, p.descricao, p.preco, p.preco_promocional,
                       p.imagem_arquivo, p.disponivel,
                       c.id AS categoria_id, c.nome AS categoria_nome
                  FROM produtos p
                  JOIN categorias_produto c ON c.id = p.categoria_id
                 WHERE p.excluido_em IS NULL
                   AND c.excluido_em IS NULL
                   AND c.ativo = 1';
        $parametros = [];

        if ($categoriaId !== null) {
            $sql .= ' AND c.id = :categoria_id';
            $parametros[':categoria_id'] = $categoriaId;
        }

        if ($busca !== '') {
            $sql .= ' AND p.nome LIKE :busca';
            $parametros[':busca'] = '%' . $this->escaparLike($busca) . '%';
        }

        return $this->buscarTodos($sql . ' ORDER BY c.ordem, c.nome, p.ordem, p.nome', $parametros);
    }

    /**
     * Produto do cardápio pelo identificador, para a tela de detalhe (T03).
     *
     * @return array<string, mixed>|null
     */
    public function doCardapioPorId(int $id): ?array
    {
        return $this->buscarUm(
            'SELECT p.id, p.nome, p.descricao, p.preco, p.preco_promocional,
                    p.imagem_arquivo, p.disponivel,
                    c.id AS categoria_id, c.nome AS categoria_nome
               FROM produtos p
               JOIN categorias_produto c ON c.id = p.categoria_id
              WHERE p.id = :id
                AND p.excluido_em IS NULL
                AND c.excluido_em IS NULL
                AND c.ativo = 1',
            [':id' => $id]
        );
    }

    /**
     * Neutraliza os curingas do LIKE vindos da busca do usuário.
     *
     * Sem isto, digitar "%" na busca traria o cardápio inteiro.
     */
    private function escaparLike(string $texto): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $texto);
    }
}
