<?php
/**
 * Configurações globais do sistema (FSD 9.7 e 20.1).
 *
 * Os valores ficam na tabela `configuracoes`, editáveis pelo administrador na
 * tela A19 (Fase 13). Aqui só existe a LEITURA, com valor padrão de fallback
 * quando a chave não estiver no banco.
 *
 * É por causa deste model que o nome "Devorandos" nunca é escrito de forma
 * fixa em tela nenhuma: ele vem sempre da chave `loja.nome` (FSD 1.1).
 */

declare(strict_types=1);

namespace App\Models;

use App\Core\Modelo;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

final class Configuracao extends Modelo
{
    /**
     * Valores padrão da seção 20.1 do FSD, usados quando a chave não existe
     * no banco. São os mesmos valores gravados pelo seed inicial.
     *
     * @var array<string, string>
     */
    private const PADRAO = [
        'loja.nome'                       => 'Devorandos',
        'loja.logo'                       => '',
        'loja.whatsapp'                   => '',
        'pedido.valor_minimo'             => '0.00',
        'pedido.tempo_estimado_padrao_min' => '45',
        'pagamento.chave_pix'             => '',
        'pagamento.qrcode_pix'            => '',
        'comanda.largura_mm'              => '80',
        'painel.intervalo_verificacao_seg' => '30',
        'seguranca.limite_tentativas_login' => '5',
        'seguranca.tempo_bloqueio_min'    => '15',
        'seguranca.inatividade_sessao_min' => '120',
    ];

    /** Cache da requisição: a tabela inteira é lida uma vez só. */
    private static ?array $valores = null;

    /**
     * Valor da configuração, já com o padrão aplicado quando faltar no banco.
     */
    public function valor(string $chave): string
    {
        $valores = $this->carregar();

        if (isset($valores[$chave]) && $valores[$chave] !== '') {
            return $valores[$chave];
        }

        return self::padrao($chave);
    }

    public function inteiro(string $chave): int
    {
        return (int) $this->valor($chave);
    }

    public function decimal(string $chave): float
    {
        return (float) $this->valor($chave);
    }

    /**
     * Valor padrão definido em código, sem tocar no banco.
     *
     * Usado pelas telas de erro, que precisam funcionar mesmo quando o banco
     * está fora do ar.
     */
    public static function padrao(string $chave): string
    {
        return self::PADRAO[$chave] ?? '';
    }

    /**
     * @return array<string, string>
     */
    private function carregar(): array
    {
        if (self::$valores !== null) {
            return self::$valores;
        }

        $registros = $this->buscarTodos('SELECT chave, valor FROM configuracoes');

        $valores = [];

        foreach ($registros as $registro) {
            $valores[(string) $registro['chave']] = (string) ($registro['valor'] ?? '');
        }

        return self::$valores = $valores;
    }
}
