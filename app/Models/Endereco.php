<?php
/**
 * Endereços de entrega do cliente (FSD 10, entidade 2).
 *
 * Regra central: **exatamente um endereço principal por cliente** entre os
 * ativos (FSD 14.2). Marcar um como principal desmarca os demais, e isso
 * acontece dentro de transação para não existir instante nenhum com dois
 * principais ou nenhum.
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
     * O endereço existe, seja de quem for?
     *
     * Serve só para o log de segurança distinguir "não existe" de "é de outro
     * cliente" (FSD 19.2). A resposta ao usuário é 404 nos dois casos.
     */
    public function existe(int $id): bool
    {
        return $this->buscarValor(
            'SELECT id FROM enderecos WHERE id = :id AND excluido_em IS NULL',
            [':id' => $id]
        ) !== null;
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

    /**
     * Atualiza um endereço do cliente.
     *
     * O `usuario_id` está na cláusula WHERE: um identificador de outro cliente
     * simplesmente não altera nada (FSD 15.7).
     *
     * @param array{taxa_entrega_id: int, apelido: ?string, cep: ?string,
     *              logradouro: string, numero: string, complemento: ?string,
     *              referencia: ?string, principal: bool} $dados
     */
    public function atualizar(int $id, int $usuarioId, array $dados): void
    {
        $this->emTransacao(function () use ($id, $usuarioId, $dados): void {
            if ($dados['principal']) {
                $this->desmarcarPrincipais($usuarioId);
            }

            $this->alterar(
                'UPDATE enderecos
                    SET taxa_entrega_id = :taxa_entrega_id, apelido = :apelido, cep = :cep,
                        logradouro = :logradouro, numero = :numero, complemento = :complemento,
                        referencia = :referencia, principal = :principal,
                        atualizado_em = :atualizado_em, atualizado_por = :atualizado_por
                  WHERE id = :id AND usuario_id = :usuario_id AND excluido_em IS NULL',
                [
                    ':taxa_entrega_id' => $dados['taxa_entrega_id'],
                    ':apelido'         => $dados['apelido'],
                    ':cep'             => $dados['cep'],
                    ':logradouro'      => $dados['logradouro'],
                    ':numero'          => $dados['numero'],
                    ':complemento'     => $dados['complemento'],
                    ':referencia'      => $dados['referencia'],
                    ':principal'       => $dados['principal'] ? 1 : 0,
                    ':atualizado_em'   => Auditoria::agora(),
                    ':atualizado_por'  => Auditoria::autorCliente(),
                    ':id'              => $id,
                    ':usuario_id'      => $usuarioId,
                ]
            );

            // Desmarcar todos e não marcar nenhum deixaria o cliente sem
            // endereço principal. Se o que era principal deixou de ser, o
            // primeiro dos restantes assume.
            $this->garantirUmPrincipal($usuarioId);
        });
    }

    /**
     * Define qual endereço é o principal.
     */
    public function definirPrincipal(int $id, int $usuarioId): void
    {
        $this->emTransacao(function () use ($id, $usuarioId): void {
            $this->desmarcarPrincipais($usuarioId);

            $this->alterar(
                'UPDATE enderecos
                    SET principal = 1, atualizado_em = :atualizado_em, atualizado_por = :atualizado_por
                  WHERE id = :id AND usuario_id = :usuario_id AND excluido_em IS NULL',
                [
                    ':atualizado_em'  => Auditoria::agora(),
                    ':atualizado_por' => Auditoria::autorCliente(),
                    ':id'             => $id,
                    ':usuario_id'     => $usuarioId,
                ]
            );
        });
    }

    /**
     * Exclusão lógica do endereço.
     *
     * Não afeta pedidos já registrados: eles guardam cópia do endereço
     * praticado na compra (FSD 14.2).
     */
    public function excluir(int $id, int $usuarioId): void
    {
        $this->emTransacao(function () use ($id, $usuarioId): void {
            $this->alterar(
                'UPDATE enderecos
                    SET excluido_em = :excluido_em, excluido_por = :excluido_por, principal = 0
                  WHERE id = :id AND usuario_id = :usuario_id AND excluido_em IS NULL',
                [
                    ':excluido_em'  => Auditoria::agora(),
                    ':excluido_por' => Auditoria::autorCliente(),
                    ':id'           => $id,
                    ':usuario_id'   => $usuarioId,
                ]
            );

            // Excluir o principal transfere o papel para outro, se houver
            // (FSD 14.2).
            $this->garantirUmPrincipal($usuarioId);
        });
    }

    public function quantidadeDoCliente(int $usuarioId): int
    {
        return (int) $this->buscarValor(
            'SELECT COUNT(*) FROM enderecos WHERE usuario_id = :usuario_id AND excluido_em IS NULL',
            [':usuario_id' => $usuarioId]
        );
    }

    /**
     * Garante que o cliente tenha exatamente um endereço principal.
     *
     * Quando nenhum estiver marcado e existir ao menos um ativo, o mais antigo
     * assume o papel. Chamada sempre de dentro de uma transação.
     */
    private function garantirUmPrincipal(int $usuarioId): void
    {
        $temPrincipal = $this->buscarValor(
            'SELECT 1 FROM enderecos
              WHERE usuario_id = :usuario_id AND excluido_em IS NULL AND principal = 1
              LIMIT 1',
            [':usuario_id' => $usuarioId]
        );

        if ($temPrincipal !== null) {
            return;
        }

        $candidato = $this->buscarValor(
            'SELECT id FROM enderecos
              WHERE usuario_id = :usuario_id AND excluido_em IS NULL
              ORDER BY id LIMIT 1',
            [':usuario_id' => $usuarioId]
        );

        if ($candidato === null) {
            return;
        }

        $this->alterar(
            'UPDATE enderecos SET principal = 1 WHERE id = :id',
            [':id' => (int) $candidato]
        );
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
