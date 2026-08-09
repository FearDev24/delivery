<?php
/**
 * Máquina de estados do pedido — serviço COMPARTILHADO (FSD 14.7).
 *
 * Uma implementação só, chamada pelo cliente (que cancela em "Recebido") e
 * pelo administrador (que avança e cancela). Qualquer transição que não esteja
 * na tabela abaixo é inválida e o servidor recusa, ignorando o valor recebido
 * (FSD 13, F07, passo 3).
 *
 * As telas do administrador entram nas Fases 7 e 8; o serviço nasce aqui
 * porque o cancelamento pelo cliente e a criação do pedido já dependem dele.
 */

declare(strict_types=1);

namespace App\Core;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

final class StatusPedido
{
    public const RECEBIDO = 'recebido';
    public const EM_PREPARO = 'em_preparo';
    public const SAIU_ENTREGA = 'saiu_entrega';
    public const ENTREGUE = 'entregue';
    public const RETIRADO = 'retirado';
    public const CANCELADO = 'cancelado';

    public const PERFIL_ADMIN = 'administrador';
    public const PERFIL_CLIENTE = 'cliente';

    public const TIPO_ENTREGA = 'entrega';
    public const TIPO_RETIRADA = 'retirada';

    /** Rótulos exibidos ao usuário. A cor nunca é a única informação (DESIGN). */
    private const ROTULOS = [
        self::RECEBIDO     => 'Recebido',
        self::EM_PREPARO   => 'Em preparo',
        self::SAIU_ENTREGA => 'Saiu para entrega',
        self::ENTREGUE     => 'Entregue',
        self::RETIRADO     => 'Retirado',
        self::CANCELADO    => 'Cancelado',
    ];

    /**
     * Transições permitidas, exatamente como a tabela da seção 14.7 do FSD.
     *
     * Formato: status atual => lista de destinos, cada um com quem pode
     * executar e, quando fizer diferença, o tipo de entrega exigido.
     *
     * @var array<string, list<array{para: string, perfis: list<string>, tipo: ?string}>>
     */
    private const TRANSICOES = [
        self::RECEBIDO => [
            ['para' => self::EM_PREPARO, 'perfis' => [self::PERFIL_ADMIN], 'tipo' => null],
            ['para' => self::CANCELADO, 'perfis' => [self::PERFIL_ADMIN, self::PERFIL_CLIENTE], 'tipo' => null],
        ],
        self::EM_PREPARO => [
            ['para' => self::SAIU_ENTREGA, 'perfis' => [self::PERFIL_ADMIN], 'tipo' => self::TIPO_ENTREGA],
            ['para' => self::RETIRADO, 'perfis' => [self::PERFIL_ADMIN], 'tipo' => self::TIPO_RETIRADA],
            ['para' => self::CANCELADO, 'perfis' => [self::PERFIL_ADMIN], 'tipo' => null],
        ],
        self::SAIU_ENTREGA => [
            ['para' => self::ENTREGUE, 'perfis' => [self::PERFIL_ADMIN], 'tipo' => null],
            ['para' => self::CANCELADO, 'perfis' => [self::PERFIL_ADMIN], 'tipo' => null],
        ],
        // Estados terminais: nenhuma saída.
        self::ENTREGUE  => [],
        self::RETIRADO  => [],
        self::CANCELADO => [],
    ];

    /**
     * A transição é permitida para este perfil e este tipo de entrega?
     */
    public static function podeIr(string $de, string $para, string $perfil, string $tipoEntrega): bool
    {
        foreach (self::TRANSICOES[$de] ?? [] as $transicao) {
            if ($transicao['para'] !== $para) {
                continue;
            }

            if (!in_array($perfil, $transicao['perfis'], true)) {
                continue;
            }

            if ($transicao['tipo'] !== null && $transicao['tipo'] !== $tipoEntrega) {
                continue;
            }

            return true;
        }

        return false;
    }

    /**
     * Destinos possíveis a partir do status atual, para montar os botões.
     *
     * @return list<array{para: string, rotulo: string}>
     */
    public static function proximos(string $de, string $perfil, string $tipoEntrega): array
    {
        $destinos = [];

        foreach (self::TRANSICOES[$de] ?? [] as $transicao) {
            if (!in_array($perfil, $transicao['perfis'], true)) {
                continue;
            }

            if ($transicao['tipo'] !== null && $transicao['tipo'] !== $tipoEntrega) {
                continue;
            }

            $destinos[] = [
                'para'   => $transicao['para'],
                'rotulo' => self::rotulo($transicao['para']),
            ];
        }

        return $destinos;
    }

    /**
     * O cliente pode cancelar? Só enquanto o status for "Recebido" (FSD 14.7).
     */
    public static function clientePodeCancelar(string $status): bool
    {
        return self::podeIr($status, self::CANCELADO, self::PERFIL_CLIENTE, self::TIPO_ENTREGA);
    }

    /**
     * Status em que o pedido está concluído — a base do faturamento.
     *
     * @return list<string>
     */
    public static function concluidos(): array
    {
        return [self::ENTREGUE, self::RETIRADO];
    }

    public static function concluido(string $status): bool
    {
        return in_array($status, self::concluidos(), true);
    }

    /**
     * Status de conclusão conforme o tipo: entrega termina em "entregue",
     * retirada termina em "retirado" (FSD 14.7).
     */
    public static function conclusaoDoTipo(string $tipoEntrega): string
    {
        return $tipoEntrega === self::TIPO_RETIRADA ? self::RETIRADO : self::ENTREGUE;
    }

    public static function rotulo(string $status): string
    {
        return self::ROTULOS[$status] ?? $status;
    }

    /**
     * Classe CSS do chip de status, com os tokens do docs/DESIGN.md.
     */
    public static function classeCss(string $status): string
    {
        return 'status status-' . str_replace('_', '-', $status);
    }
}
