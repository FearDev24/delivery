<?php
/**
 * Taxas de entrega por bairro (FSD 10, entidade 8).
 *
 * A taxa é FIXA por bairro, nunca calculada por distância (FSD 9.3 do escopo).
 *
 * Bairro, cidade e UF do endereço do cliente vêm daqui, e não de digitação
 * livre, para não haver duas grafias do mesmo bairro (FSD 11.2).
 */

declare(strict_types=1);

namespace App\Models;

use App\Core\Auditoria;
use App\Core\Modelo;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

final class TaxaEntrega extends Modelo
{
    /**
     * Bairros atendidos, para o seletor do formulário de endereço (T11).
     *
     * @return list<array<string, mixed>>
     */
    public function atendidos(): array
    {
        return $this->buscarTodos(
            'SELECT id, bairro, cidade, uf, valor_taxa
               FROM taxas_entrega
              WHERE ativo = 1 AND excluido_em IS NULL
              ORDER BY cidade, bairro'
        );
    }

    /**
     * Bairro ativo pelo identificador.
     *
     * Só devolve registro ATIVO: um bairro desativado impede novos pedidos de
     * entrega naquele bairro, sem afetar pedidos já registrados (FSD 10,
     * entidade 8).
     *
     * @return array<string, mixed>|null
     */
    public function ativoPorId(int $id): ?array
    {
        return $this->buscarUm(
            'SELECT id, bairro, cidade, uf, valor_taxa
               FROM taxas_entrega
              WHERE id = :id AND ativo = 1 AND excluido_em IS NULL',
            [':id' => $id]
        );
    }

    /**
     * Existe ao menos um bairro atendido?
     *
     * Quando não existe, a loja só consegue trabalhar com retirada no local, e
     * a tela de endereços avisa isso (FSD 12.1, tela T10).
     */
    public function existeAlgumAtendido(): bool
    {
        return (int) $this->buscarValor(
            'SELECT COUNT(*) FROM taxas_entrega WHERE ativo = 1 AND excluido_em IS NULL'
        ) > 0;
    }

    // ---------------------------------------------------------------------
    // Gestão pelo administrador — tela A17 (FSD 12.2)
    // ---------------------------------------------------------------------

    /**
     * Todos os bairros cadastrados, ativos e inativos, com quantos endereços
     * de clientes dependem de cada um.
     *
     * A contagem é o que sustenta o aviso ao desativar (FSD 12.2, A17): sem
     * ela o administrador desativaria um bairro sem saber quantas pessoas
     * ficariam sem entrega.
     *
     * @return list<array<string, mixed>>
     */
    public function listar(): array
    {
        return $this->buscarTodos(
            'SELECT t.id, t.bairro, t.cidade, t.uf, t.valor_taxa, t.ativo,
                    (SELECT COUNT(*) FROM enderecos e
                      WHERE e.taxa_entrega_id = t.id AND e.excluido_em IS NULL) AS total_enderecos
               FROM taxas_entrega t
              WHERE t.excluido_em IS NULL
              ORDER BY t.cidade, t.bairro'
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function porId(int $id): ?array
    {
        return $this->buscarUm(
            'SELECT id, bairro, cidade, uf, valor_taxa, ativo
               FROM taxas_entrega
              WHERE id = :id AND excluido_em IS NULL',
            [':id' => $id]
        );
    }

    /**
     * O mesmo bairro, na mesma cidade e UF, não pode ser cadastrado duas
     * vezes: duas taxas para o mesmo lugar tornariam o frete imprevisível.
     */
    public function bairroEmUso(string $bairro, string $cidade, string $uf, ?int $ignorarId = null): bool
    {
        $sql = 'SELECT id FROM taxas_entrega
                 WHERE bairro = :bairro AND cidade = :cidade AND uf = :uf
                   AND excluido_em IS NULL';
        $parametros = [':bairro' => $bairro, ':cidade' => $cidade, ':uf' => $uf];

        if ($ignorarId !== null) {
            $sql .= ' AND id <> :id';
            $parametros[':id'] = $ignorarId;
        }

        return $this->buscarValor($sql . ' LIMIT 1', $parametros) !== null;
    }

    /**
     * Quantos endereços de clientes apontam para este bairro.
     */
    public function totalEnderecosVinculados(int $id): int
    {
        return (int) $this->buscarValor(
            'SELECT COUNT(*) FROM enderecos
              WHERE taxa_entrega_id = :id AND excluido_em IS NULL',
            [':id' => $id]
        );
    }

    /**
     * @param array{bairro: string, cidade: string, uf: string, valor_taxa: float, ativo: bool} $dados
     */
    public function criar(array $dados): int
    {
        $this->alterar(
            'INSERT INTO taxas_entrega (bairro, cidade, uf, valor_taxa, ativo, criado_em, criado_por)
             VALUES (:bairro, :cidade, :uf, :valor_taxa, :ativo, :criado_em, :criado_por)',
            [
                ':bairro'     => $dados['bairro'],
                ':cidade'     => $dados['cidade'],
                ':uf'         => $dados['uf'],
                ':valor_taxa' => number_format($dados['valor_taxa'], 2, '.', ''),
                ':ativo'      => $dados['ativo'] ? 1 : 0,
                ':criado_em'  => Auditoria::agora(),
                ':criado_por' => Auditoria::autorAdmin(),
            ]
        );

        return $this->ultimoId();
    }

    /**
     * Alterar a taxa vale para pedidos FUTUROS. O pedido já gravado guarda a
     * própria cópia do valor cobrado (FSD 18.4), então nada muda no histórico
     * nem no faturamento.
     *
     * @param array{bairro: string, cidade: string, uf: string, valor_taxa: float, ativo: bool} $dados
     */
    public function atualizar(int $id, array $dados): void
    {
        $this->alterar(
            'UPDATE taxas_entrega
                SET bairro = :bairro, cidade = :cidade, uf = :uf,
                    valor_taxa = :valor_taxa, ativo = :ativo,
                    atualizado_em = :atualizado_em, atualizado_por = :atualizado_por
              WHERE id = :id AND excluido_em IS NULL',
            [
                ':bairro'         => $dados['bairro'],
                ':cidade'         => $dados['cidade'],
                ':uf'             => $dados['uf'],
                ':valor_taxa'     => number_format($dados['valor_taxa'], 2, '.', ''),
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
            'UPDATE taxas_entrega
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
            'UPDATE taxas_entrega
                SET excluido_em = :excluido_em, excluido_por = :excluido_por, ativo = 0
              WHERE id = :id AND excluido_em IS NULL',
            [
                ':excluido_em'  => Auditoria::agora(),
                ':excluido_por' => Auditoria::autorAdmin(),
                ':id'           => $id,
            ]
        );
    }
}
