<?php
/**
 * Endereços de entrega do cliente (FSD 10, entidade 2).
 *
 * A tela completa de gestão (T10 e T11 — editar, excluir, trocar o principal)
 * entra na Fase 10. Aqui existe o mínimo de que o checkout depende: listar os
 * endereços do próprio cliente e cadastrar um novo.
 *
 * Toda consulta é filtrada pelo `usuario_id` da SESSÃO. Não existe método que
 * devolva endereço sem dizer de quem ele é — é assim que a troca de
 * identificador na URL não alcança o endereço de outro cliente (FSD 15.7).
 */

declare(strict_types=1);

namespace App\Models;

use App\Core\Auditoria;
use App\Core\Modelo;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

final class Endereco extends Modelo
{
    /**
     * Endereços ativos do cliente, com os dados do bairro.
     *
     * Traz também `bairro_ativo` para a tela poder avisar que aquele endereço
     * ficou fora da área atendida (FSD 12.1, tela T12).
     *
     * @return list<array<string, mixed>>
     */
    public function doCliente(int $usuarioId): array
    {
        return $this->buscarTodos(
            'SELECT e.id, e.apelido, e.cep, e.logradouro, e.numero, e.complemento,
                    e.referencia, e.principal, e.taxa_entrega_id,
                    t.bairro, t.cidade, t.uf, t.valor_taxa,
                    (t.ativo = 1 AND t.excluido_em IS NULL) AS bairro_ativo
               FROM enderecos e
               JOIN taxas_entrega t ON t.id = e.taxa_entrega_id
              WHERE e.usuario_id = :usuario_id
                AND e.excluido_em IS NULL
              ORDER BY e.principal DESC, e.id',
            [':usuario_id' => $usuarioId]
        );
    }

    /**
     * Um endereço do cliente. O identificador do dono é parte da consulta,
     * não uma verificação feita depois (FSD 24.1).
     *
     * @return array<string, mixed>|null
     */
    public function doClientePorId(int $id, int $usuarioId): ?array
    {
        return $this->buscarUm(
            'SELECT e.id, e.apelido, e.cep, e.logradouro, e.numero, e.complemento,
                    e.referencia, e.principal, e.taxa_entrega_id,
                    t.bairro, t.cidade, t.uf, t.valor_taxa,
                    (t.ativo = 1 AND t.excluido_em IS NULL) AS bairro_ativo
               FROM enderecos e
               JOIN taxas_entrega t ON t.id = e.taxa_entrega_id
              WHERE e.id = :id
                AND e.usuario_id = :usuario_id
                AND e.excluido_em IS NULL',
            [':id' => $id, ':usuario_id' => $usuarioId]
        );
    }

    public function clienteTemAlgum(int $usuarioId): bool
    {
        return (int) $this->buscarValor(
            'SELECT COUNT(*) FROM enderecos WHERE usuario_id = :usuario_id AND excluido_em IS NULL',
            [':usuario_id' => $usuarioId]
        ) > 0;
    }

    /**
     * Cadastra um endereço do cliente.
     *
     * O primeiro endereço vira o principal automaticamente. Quando o cliente
     * marca um novo como principal, os demais são desmarcados dentro da mesma
     * transação — a regra é "exatamente um principal por cliente" (FSD 14.2).
     *
     * @param array{taxa_entrega_id: int, apelido: ?string, cep: ?string,
     *              logradouro: string, numero: string, complemento: ?string,
     *              referencia: ?string, principal: bool} $dados
     */
    public function criar(int $usuarioId, array $dados): int
    {
        return $this->emTransacao(function () use ($usuarioId, $dados): int {
            $principal = $dados['principal'] || !$this->clienteTemAlgum($usuarioId);

            if ($principal) {
                $this->desmarcarPrincipais($usuarioId);
            }

            $this->alterar(
                'INSERT INTO enderecos
                    (usuario_id, taxa_entrega_id, apelido, cep, logradouro, numero,
                     complemento, referencia, principal, criado_em, criado_por)
                 VALUES
                    (:usuario_id, :taxa_entrega_id, :apelido, :cep, :logradouro, :numero,
                     :complemento, :referencia, :principal, :criado_em, :criado_por)',
                [
                    ':usuario_id'      => $usuarioId,
                    ':taxa_entrega_id' => $dados['taxa_entrega_id'],
                    ':apelido'         => $dados['apelido'],
                    ':cep'             => $dados['cep'],
                    ':logradouro'      => $dados['logradouro'],
                    ':numero'          => $dados['numero'],
                    ':complemento'     => $dados['complemento'],
                    ':referencia'      => $dados['referencia'],
                    ':principal'       => $principal ? 1 : 0,
                    ':criado_em'       => Auditoria::agora(),
                    // O autor é o próprio cliente, vindo da sessão (FSD 17.2).
                    ':criado_por'      => Auditoria::autorCliente(),
                ]
            );

            return $this->ultimoId();
        });
    }

    private function desmarcarPrincipais(int $usuarioId): void
    {
        $this->alterar(
            'UPDATE enderecos
                SET principal = 0, atualizado_em = :atualizado_em, atualizado_por = :atualizado_por
              WHERE usuario_id = :usuario_id AND excluido_em IS NULL AND principal = 1',
            [
                ':atualizado_em'  => Auditoria::agora(),
                ':atualizado_por' => Auditoria::autorCliente(),
                ':usuario_id'     => $usuarioId,
            ]
        );
    }
}
