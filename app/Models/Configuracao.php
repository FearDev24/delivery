<?php
/**
 * Configurações globais do sistema (FSD 9.7 e 20.1).
 *
 * Os valores ficam na tabela `configuracoes`, editáveis pelo administrador na
 * tela A19. A leitura sempre aplica um valor padrão de fallback quando a chave
 * não estiver no banco, de modo que o sistema funcione mesmo com a tabela
 * incompleta.
 *
 * É por causa deste model que o nome "Devorandos" nunca é escrito de forma
 * fixa em tela nenhuma: ele vem sempre da chave `loja.nome` (FSD 1.1).
 */

declare(strict_types=1);

namespace App\Models;

use App\Core\Auditoria;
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
        'comanda.tamanho_fonte_px'        => '12',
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
     * Todos os valores padrão, para o botão "restaurar padrão" da tela A19.
     *
     * @return array<string, string>
     */
    public static function padroes(): array
    {
        return self::PADRAO;
    }

    // ---------------------------------------------------------------------
    // Gestão pelo administrador — tela A19 (FSD 12.2 e 20.1)
    // ---------------------------------------------------------------------

    /**
     * Valores atuais de todas as chaves conhecidas, já com o padrão aplicado
     * onde o banco não tiver registro.
     *
     * Só devolve as chaves da seção 20.1: chave inventada que porventura
     * exista na tabela não aparece na tela nem pode ser editada.
     *
     * @return array<string, string>
     */
    public function todas(): array
    {
        $valores = [];

        foreach (array_keys(self::PADRAO) as $chave) {
            $valores[$chave] = $this->valor($chave);
        }

        return $valores;
    }

    /**
     * Grava as configurações informadas.
     *
     * Chave desconhecida é IGNORADA: o formulário não pode criar configuração
     * nova nem alcançar registro fora da lista da seção 20.1.
     *
     * @param array<string, string> $valores
     * @return int Quantas chaves foram efetivamente gravadas.
     */
    public function salvar(array $valores): int
    {
        $gravadas = 0;

        foreach ($valores as $chave => $valor) {
            if (!isset(self::PADRAO[$chave])) {
                continue;
            }

            $linhas = $this->alterar(
                'UPDATE configuracoes
                    SET valor = :valor, atualizado_em = :atualizado_em, atualizado_por = :atualizado_por
                  WHERE chave = :chave',
                [
                    ':valor'          => $valor,
                    ':atualizado_em'  => Auditoria::agora(),
                    ':atualizado_por' => Auditoria::autorAdmin(),
                    ':chave'          => $chave,
                ]
            );

            // A chave pode não existir na tabela quando o banco veio de uma
            // instalação anterior ao seed que a criou.
            if ($linhas === 0) {
                $this->alterar(
                    'INSERT INTO configuracoes (chave, valor, tipo, descricao, atualizado_em, atualizado_por)
                     SELECT :chave, :valor, :tipo, :descricao, :atualizado_em, :atualizado_por
                       FROM DUAL
                      WHERE NOT EXISTS (SELECT 1 FROM configuracoes WHERE chave = :chave_existe)',
                    [
                        ':chave'          => $chave,
                        ':valor'          => $valor,
                        ':tipo'           => 'texto',
                        ':descricao'      => '',
                        ':atualizado_em'  => Auditoria::agora(),
                        ':atualizado_por' => Auditoria::autorAdmin(),
                        ':chave_existe'   => $chave,
                    ]
                );
            }

            $gravadas++;
        }

        // O cache é da requisição inteira: sem zerar, a tela recarregada logo
        // após salvar mostraria os valores antigos.
        self::$valores = null;

        return $gravadas;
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
