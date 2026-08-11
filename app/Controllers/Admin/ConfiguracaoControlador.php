<?php
/**
 * Configurações do sistema — tela A19 do FSD.
 *
 * A lista de chaves é FECHADA: são as da seção 20.1 e mais nenhuma. O
 * formulário não cria configuração nova nem alcança registro fora dessa lista,
 * porque a gravação ignora chave desconhecida (App\Models\Configuracao).
 *
 * Toda faixa de valor é validada aqui, no servidor. Um `min`/`max` no campo do
 * navegador é conforto, não proteção: intervalo de verificação em 1 segundo
 * derrubaria a hospedagem compartilhada, e fonte de comanda em 200px estouraria
 * a largura do papel.
 */

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controlador;
use App\Core\Permissao;
use App\Core\Registrador;
use App\Core\StatusPedido;
use App\Core\Upload;
use App\Core\Validador;
use App\Models\Configuracao;
use App\Models\Pedido;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

final class ConfiguracaoControlador extends Controlador
{
    private const PASTA_IMAGEM = 'loja';

    /** Chaves do bloco "comanda", as que o botão de restaurar padrão devolve. */
    private const CHAVES_COMANDA = ['comanda.largura_mm', 'comanda.tamanho_fonte_px'];

    public function formulario(): void
    {
        Permissao::exigirAdministrador();

        $this->mostrarFormulario((new Configuracao())->todas());
    }

    public function salvar(): void
    {
        $administrador = Permissao::exigirAdministrador();
        $this->apenasPost();
        $this->exigirCsrf();

        $modelo = new Configuracao();
        $atuais = $modelo->todas();

        $valores = [
            'loja.nome'                         => trim($this->campo('loja_nome')),
            'loja.whatsapp'                     => Validador::somenteDigitos($this->campo('loja_whatsapp')),
            'loja.logo'                         => $atuais['loja.logo'],
            'pedido.valor_minimo'               => $this->campo('pedido_valor_minimo', '0'),
            'pedido.tempo_estimado_padrao_min'  => trim($this->campo('pedido_tempo_estimado')),
            'pagamento.chave_pix'               => trim($this->campo('pagamento_chave_pix')),
            'pagamento.qrcode_pix'              => $atuais['pagamento.qrcode_pix'],
            'comanda.largura_mm'                => trim($this->campo('comanda_largura_mm')),
            'comanda.tamanho_fonte_px'          => trim($this->campo('comanda_tamanho_fonte_px')),
            'painel.intervalo_verificacao_seg'  => trim($this->campo('painel_intervalo')),
            'seguranca.limite_tentativas_login' => trim($this->campo('seguranca_limite_tentativas')),
            'seguranca.tempo_bloqueio_min'      => trim($this->campo('seguranca_tempo_bloqueio')),
            'seguranca.inatividade_sessao_min'  => trim($this->campo('seguranca_inatividade')),
        ];

        $validador = new Validador();
        $validador->texto('loja_nome', $valores['loja.nome'], 2, 120, 'o nome da loja');
        $validador->preco('pedido_valor_minimo', $valores['pedido.valor_minimo'], false, 'o valor mínimo do pedido');

        // As faixas com número na seção 20.1 são o intervalo de verificação
        // (10 a 300) e o tamanho da fonte (9 a 20). As demais têm limites
        // escolhidos aqui, apenas para impedir valor absurdo.
        $validador->inteiroEntre('pedido_tempo_estimado', $valores['pedido.tempo_estimado_padrao_min'], 1, 240, 'o tempo estimado padrão');
        $validador->inteiroEntre('comanda_largura_mm', $valores['comanda.largura_mm'], 40, 120, 'a largura do papel');
        $validador->inteiroEntre('comanda_tamanho_fonte_px', $valores['comanda.tamanho_fonte_px'], 9, 20, 'o tamanho da fonte da comanda');
        $validador->inteiroEntre('painel_intervalo', $valores['painel.intervalo_verificacao_seg'], 10, 300, 'o intervalo de verificação');
        $validador->inteiroEntre('seguranca_limite_tentativas', $valores['seguranca.limite_tentativas_login'], 3, 20, 'o limite de tentativas de login');
        $validador->inteiroEntre('seguranca_tempo_bloqueio', $valores['seguranca.tempo_bloqueio_min'], 1, 1440, 'o tempo de bloqueio');
        $validador->inteiroEntre('seguranca_inatividade', $valores['seguranca.inatividade_sessao_min'], 5, 1440, 'o tempo de inatividade da sessão');

        $validador->textoOpcional('pagamento_chave_pix', $valores['pagamento.chave_pix'], 140, 'a chave Pix');

        // O WhatsApp é opcional; quando informado precisa ser um número
        // discável, com DDI e DDD (FSD 20.1).
        if ($valores['loja.whatsapp'] !== '' && (strlen($valores['loja.whatsapp']) < 12 || strlen($valores['loja.whatsapp']) > 13)) {
            $validador->erro('loja_whatsapp', 'Informe o número com DDI e DDD, por exemplo 5551999998888.');
        }

        // Os uploads só são processados depois de os demais campos passarem,
        // para um formulário errado não deixar arquivo órfão no disco (FSD 21.5).
        $logoNova = null;
        $qrcodeNovo = null;

        if ($validador->passou()) {
            $logoNova = $this->processarUpload('logo', $validador);
            $qrcodeNovo = $this->processarUpload('qrcode_pix', $validador);
        }

        if (!$validador->passou()) {
            $this->mostrarFormulario(array_merge($atuais, $valores), $validador->erros());
            return;
        }

        // Normaliza o valor mínimo para o mesmo formato do banco.
        $valores['pedido.valor_minimo'] = number_format(
            (float) Validador::paraNumero($valores['pedido.valor_minimo']),
            2,
            '.',
            ''
        );

        if ($logoNova !== null) {
            $this->removerAnterior($atuais['loja.logo']);
            $valores['loja.logo'] = $logoNova;
        }

        if ($qrcodeNovo !== null) {
            $this->removerAnterior($atuais['pagamento.qrcode_pix']);
            $valores['pagamento.qrcode_pix'] = $qrcodeNovo;
        }

        $modelo->salvar($valores);
        $this->registrarAlteracoes($atuais, $valores, $administrador['id']);

        $this->mensagemSucesso('Configurações salvas.');
        $this->redirecionar('admin/configuracoes');
    }

    /**
     * Devolve o bloco "comanda" aos valores padrão de fábrica.
     */
    public function restaurarComanda(): void
    {
        $administrador = Permissao::exigirAdministrador();
        $this->apenasPost();
        $this->exigirCsrf();

        $modelo = new Configuracao();
        $padroes = Configuracao::padroes();
        $restaurar = [];

        foreach (self::CHAVES_COMANDA as $chave) {
            $restaurar[$chave] = $padroes[$chave];
        }

        $anteriores = $modelo->todas();
        $modelo->salvar($restaurar);
        $this->registrarAlteracoes($anteriores, $restaurar, $administrador['id']);

        $this->mensagemSucesso(sprintf(
            'Comanda restaurada para o padrão: %s mm de largura e fonte de %s px.',
            $padroes['comanda.largura_mm'],
            $padroes['comanda.tamanho_fonte_px']
        ));

        $this->redirecionar('admin/configuracoes');
    }

    /**
     * Pré-visualização da comanda com um pedido de exemplo.
     *
     * Renderiza o MESMO layout e o MESMO conteúdo da comanda de verdade
     * (`app/Views/comanda/pedido.php`), só que com dados inventados. Uma
     * prévia desenhada à parte poderia ficar bonita e mentir sobre o papel.
     *
     * O tamanho e a largura vêm da URL para a tela conseguir mostrar o efeito
     * antes de salvar. São validados aqui do mesmo jeito, porque esta rota é
     * alcançável diretamente.
     */
    public function previaComanda(): void
    {
        Permissao::exigirAdministrador();

        $configuracao = new Configuracao();

        $largura = $this->parametro('largura');
        $fonte = $this->parametro('fonte');

        $larguraMm = $largura === '' ? $configuracao->inteiro('comanda.largura_mm') : (int) $largura;
        $tamanhoFonte = $fonte === '' ? $configuracao->inteiro('comanda.tamanho_fonte_px') : (int) $fonte;

        $this->exibir('comanda/pedido', [
            'tituloPagina'    => 'Prévia da comanda',
            'pedido'          => self::pedidoDeExemplo($configuracao->inteiro('pedido.tempo_estimado_padrao_min')),
            'itens'           => self::itensDeExemplo(),
            'larguraMm'       => min(120, max(40, $larguraMm)),
            'tamanhoFontePx'  => min(20, max(9, $tamanhoFonte)),
            'nomeLoja'        => $configuracao->valor('loja.nome'),
            'imprimirSozinha' => false,
        ], 'comanda');
    }

    /**
     * Trata um upload opcional. Devolve o nome do arquivo novo, ou null quando
     * nada foi enviado (caso em que o arquivo atual é mantido).
     */
    private function processarUpload(string $campo, Validador $validador): ?string
    {
        $arquivo = $_FILES[$campo] ?? null;

        if (!Upload::enviouArquivo($arquivo)) {
            return null;
        }

        $upload = new Upload();
        $nome = $upload->salvar($arquivo, self::PASTA_IMAGEM);

        if ($nome === null) {
            $validador->erro($campo, $upload->erro());

            return null;
        }

        return $nome;
    }

    private function removerAnterior(string $arquivo): void
    {
        if ($arquivo !== '') {
            (new Upload())->remover(self::PASTA_IMAGEM, $arquivo);
        }
    }

    /**
     * Registra no log de segurança o que mudou de fato.
     *
     * Configuração muda pouco e pesa muito: limite de tentativas, tempo de
     * sessão e valor mínimo alteram o comportamento do sistema inteiro, e
     * precisa ficar registrado quem mexeu (FSD 19.2).
     *
     * @param array<string, string> $antes
     * @param array<string, string> $depois
     */
    private function registrarAlteracoes(array $antes, array $depois, int $autor): void
    {
        $mudancas = [];

        foreach ($depois as $chave => $valor) {
            if (($antes[$chave] ?? '') !== $valor) {
                $mudancas[] = $chave;
            }
        }

        if ($mudancas === []) {
            return;
        }

        // Só os NOMES das chaves: o valor de uma configuração pode conter
        // chave Pix, que não vai para log (FSD 24.10).
        Registrador::seguranca(
            Registrador::CONFIGURACAO_ALTERADA,
            'Configurações alteradas: ' . implode(', ', $mudancas),
            $autor,
            null,
            'configuracoes',
            null
        );
    }

    /**
     * @return array<string, mixed>
     */
    private static function pedidoDeExemplo(int $tempoEstimado): array
    {
        return [
            'id'                   => 999,
            'criado_em'            => date('Y-m-d H:i:s'),
            'tipo_entrega'         => StatusPedido::TIPO_ENTREGA,
            'status'               => StatusPedido::RECEBIDO,
            'forma_pagamento'      => 'dinheiro',
            'situacao_pagamento'   => Pedido::PAGAMENTO_PENDENTE,
            'cliente_nome'         => 'Cliente de Exemplo',
            'cliente_telefone'     => '51999998888',
            'endereco_logradouro'  => 'Rua do Exemplo',
            'endereco_numero'      => '123',
            'endereco_complemento' => 'Apto 402',
            'endereco_referencia'  => 'Ao lado da praça',
            'endereco_bairro'      => 'Centro',
            'endereco_cidade'      => 'Porto Alegre',
            'endereco_uf'          => 'RS',
            'endereco_cep'         => '90000000',
            'observacao_geral'     => 'Campainha quebrada, favor ligar ao chegar.',
            'subtotal'             => 68.80,
            'valor_taxa_entrega'   => 8.00,
            'valor_total'          => 76.80,
            'tempo_estimado_min'   => $tempoEstimado,
            'qtd_impressoes'       => 0,
        ];
    }

    /**
     * Itens propositalmente variados: nome longo, adicional pago, adicional
     * gratuito e observação. É o que estica a comanda na largura e revela se
     * o tamanho escolhido cabe no papel.
     *
     * @return list<array<string, mixed>>
     */
    private static function itensDeExemplo(): array
    {
        return [
            [
                'quantidade'      => 2,
                'produto_nome'    => 'X-Salada Especial da Casa',
                'subtotal_item'   => 59.80,
                'observacao_item' => 'Sem cebola, capricha no molho',
                'adicionais'      => [
                    ['adicional_nome' => 'Bacon', 'preco_unitario' => 4.50],
                    ['adicional_nome' => 'Molho da casa', 'preco_unitario' => 0.00],
                ],
            ],
            [
                'quantidade'      => 1,
                'produto_nome'    => 'Refrigerante lata',
                'subtotal_item'   => 9.00,
                'observacao_item' => '',
                'adicionais'      => [],
            ],
        ];
    }

    /**
     * @param array<string, string> $valores
     * @param array<string, string> $erros
     */
    private function mostrarFormulario(array $valores, array $erros = []): void
    {
        $this->exibir('admin/configuracoes', [
            'tituloPagina' => 'Configurações',
            'menuAtivo'    => 'configuracoes',
            'valores'      => $valores,
            'padroes'      => Configuracao::padroes(),
            'erros'        => $erros,
        ], 'admin');
    }
}
