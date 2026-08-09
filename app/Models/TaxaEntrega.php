<?php
/**
 * Taxas de entrega por bairro (FSD 10, entidade 8).
 *
 * A taxa é FIXA por bairro, nunca calculada por distância (FSD 9.3 do escopo).
 * A tela de gestão (A17) entra na Fase 13; aqui existe a leitura de que o
 * cadastro de endereço e o checkout precisam desde a Fase 6.
 *
 * Bairro, cidade e UF do endereço do cliente vêm daqui, e não de digitação
 * livre, para não haver duas grafias do mesmo bairro (FSD 11.2).
 */

declare(strict_types=1);

namespace App\Models;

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
}
