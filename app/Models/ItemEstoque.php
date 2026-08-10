<?php
/**
 * Itens de estoque (FSD 10, entidade 13 e regras da seção 14.9).
 *
 * Controle TOTALMENTE manual. Não existe — e não deve existir — nenhuma
 * ligação entre este model e produtos ou pedidos: sem baixa automática, sem
 * alerta de estoque baixo, sem vínculo de nenhum tipo (FSD 7 e módulo 7.1).
 *
 * A ausência dessas consultas aqui é proposital, não esquecimento.
 */

declare(strict_types=1);

namespace App\Models;

use App\Core\Auditoria;
use App\Core\Modelo;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

final class ItemEstoque extends Modelo
{
    /**
     * Itens ativos, com busca opcional por nome.
     *
     * @return list<array<string, mixed>>
     */
    public function listar(string $busca = ''): array
    {
        $sql = 'SELECT id, nome, unidade, quantidade, observacao, atualizado_em
                  FROM itens_estoque
                 WHERE excluido_em IS NULL';
        $parametros = [];

        if ($busca !== '') {
            $sql .= ' AND nome LIKE :busca';
            $parametros[':busca'] = '%' . $this->escaparLike($busca) . '%';
        }

        return $this->buscarTodos($sql . ' ORDER BY nome', $parametros);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function porId(int $id): ?array
    {
        return $this->buscarUm(
            'SELECT id, nome, unidade, quantidade, observacao
               FROM itens_estoque
              WHERE id = :id AND excluido_em IS NULL',
            [':id' => $id]
        );
    }

    /**
     * @param array{nome: string, unidade: string, quantidade: float, observacao: ?string} $dados
     */
    public function criar(array $dados): int
    {
        $this->alterar(
            'INSERT INTO itens_estoque (nome, unidade, quantidade, observacao, criado_em, criado_por)
             VALUES (:nome, :unidade, :quantidade, :observacao, :criado_em, :criado_por)',
            [
                ':nome'       => $dados['nome'],
                ':unidade'    => $dados['unidade'],
                ':quantidade' => $this->decimal($dados['quantidade']),
                ':observacao' => $dados['observacao'],
                ':criado_em'  => Auditoria::agora(),
                ':criado_por' => Auditoria::autorAdmin(),
            ]
        );

        return $this->ultimoId();
    }

    /**
     * @param array{nome: string, unidade: string, quantidade: float, observacao: ?string} $dados
     */
    public function atualizar(int $id, array $dados): void
    {
        $this->alterar(
            'UPDATE itens_estoque
                SET nome = :nome, unidade = :unidade, quantidade = :quantidade,
                    observacao = :observacao,
                    atualizado_em = :atualizado_em, atualizado_por = :atualizado_por
              WHERE id = :id AND excluido_em IS NULL',
            [
                ':nome'           => $dados['nome'],
                ':unidade'        => $dados['unidade'],
                ':quantidade'     => $this->decimal($dados['quantidade']),
                ':observacao'     => $dados['observacao'],
                ':atualizado_em'  => Auditoria::agora(),
                ':atualizado_por' => Auditoria::autorAdmin(),
                ':id'             => $id,
            ]
        );
    }

    /**
     * Atualização rápida só da quantidade (tela A10).
     *
     * É a operação do dia a dia: contar o que tem na prateleira e corrigir o
     * número, sem abrir o formulário inteiro.
     */
    public function ajustarQuantidade(int $id, float $quantidade): void
    {
        $this->alterar(
            'UPDATE itens_estoque
                SET quantidade = :quantidade,
                    atualizado_em = :atualizado_em, atualizado_por = :atualizado_por
              WHERE id = :id AND excluido_em IS NULL',
            [
                ':quantidade'     => $this->decimal($quantidade),
                ':atualizado_em'  => Auditoria::agora(),
                ':atualizado_por' => Auditoria::autorAdmin(),
                ':id'             => $id,
            ]
        );
    }

    public function excluir(int $id): void
    {
        $this->alterar(
            'UPDATE itens_estoque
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
     * Quantidade no formato que o MySQL espera em DECIMAL(10,3).
     */
    private function decimal(float $valor): string
    {
        return number_format($valor, 3, '.', '');
    }

    private function escaparLike(string $texto): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $texto);
    }
}
