<?php
/**
 * Pedidos do cliente — telas T13 (confirmação), T14 (meus pedidos),
 * T15 (detalhe) e T16 (avaliação).
 *
 * Toda leitura passa pelo `usuario_id` da sessão dentro da própria consulta:
 * pedido de outro cliente não é encontrado, em vez de ser encontrado e
 * recusado depois (FSD 15.7).
 *
 * O sistema NÃO processa nem confirma pagamento: ele mostra a chave Pix e o
 * QR Code cadastrados e oferece o botão que abre o WhatsApp (FSD 23).
 */

declare(strict_types=1);

namespace App\Controllers\Cliente;

use App\Core\Controlador;
use App\Core\Registrador;
use App\Core\StatusPedido;
use App\Models\Avaliacao;
use App\Models\Configuracao;
use App\Models\Pedido;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

final class PedidoControlador extends Controlador
{
    use ExigeCliente;

    /**
     * Meus pedidos — tela T14.
     */
    public function listar(): void
    {
        $cliente = $this->clienteAutenticado();

        $filtros = [
            'status' => $this->statusFiltrado(),
            'de'     => $this->dataValida($this->parametro('de')),
            'ate'    => $this->dataValida($this->parametro('ate')),
        ];

        $pedidos = (new Pedido())->listarDoCliente($cliente['id'], $filtros);

        // Numa consulta só, descobre quais já foram avaliados — em vez de
        // perguntar um por um dentro do laço da tela.
        $avaliados = (new Avaliacao())->avaliadosEntre(
            array_map(static fn (array $p): int => (int) $p['id'], $pedidos)
        );

        $this->exibir('cliente/pedidos', [
            'titulo'          => 'Meus pedidos',
            'menuAtivo'       => 'pedidos',
            'pedidos'         => $pedidos,
            'avaliados'       => $avaliados,
            'filtros'         => $filtros,
            'statusPossiveis' => $this->statusParaFiltro(),
        ]);
    }

    /**
     * Detalhe do pedido — tela T15.
     *
     * A tela NÃO se atualiza sozinha: ela informa o momento da consulta e
     * oferece um botão de atualizar (FSD 12.1, T15).
     */
    public function detalhe(): void
    {
        $cliente = $this->clienteAutenticado();
        $pedidoId = (int) $this->parametro('pedido');

        $modelo = new Pedido();
        $pedido = $modelo->doClientePorId($pedidoId, $cliente['id']);

        if ($pedido === null) {
            $this->naoEncontrado('Pedido inexistente ou de outro cliente.');
        }

        $configuracao = new Configuracao();
        $nomeLoja = $configuracao->valor('loja.nome');
        $status = (string) $pedido['status'];

        $this->exibir('cliente/pedido-detalhe', [
            'titulo'       => 'Pedido nº ' . $pedidoId,
            'menuAtivo'    => 'pedidos',
            'pedido'       => $pedido,
            'itens'        => $modelo->itens($pedidoId),
            'ehRetirada'   => $pedido['tipo_entrega'] === StatusPedido::TIPO_RETIRADA,
            'linhaDoTempo' => $this->linhaDoTempo($pedido),
            'podeCancelar' => StatusPedido::clientePodeCancelar($status),
            'podeAvaliar'  => StatusPedido::concluido($status)
                && !(new Avaliacao())->pedidoJaAvaliado($pedidoId),
            'linkWhatsapp' => whatsapp_link(
                $configuracao->valor('loja.whatsapp'),
                sprintf('Olá, %s! É sobre o pedido nº %d.', $nomeLoja, $pedidoId)
            ),
            // Deixa explícito de quando é a informação exibida (FSD 12.1, T15).
            'consultadoEm' => date('d/m/Y H:i'),
        ]);
    }

    public function confirmacao(): void
    {
        $cliente = $this->clienteAutenticado();
        $pedidoId = (int) $this->parametro('pedido');

        $modelo = new Pedido();
        // A consulta filtra pelo dono: pedido de outro cliente simplesmente
        // não é encontrado e vira 404 (FSD 8.2 e 15.7).
        $pedido = $modelo->doClientePorId($pedidoId, $cliente['id']);

        if ($pedido === null) {
            $this->naoEncontrado('Pedido inexistente ou de outro cliente.');
        }

        $configuracao = new Configuracao();
        $chavePix = $configuracao->valor('pagamento.chave_pix');
        $qrCodePix = $configuracao->valor('pagamento.qrcode_pix');
        $whatsappLoja = $configuracao->valor('loja.whatsapp');
        $nomeLoja = $configuracao->valor('loja.nome');

        $this->exibir('cliente/confirmacao', [
            'pedido'       => $pedido,
            'itens'        => $modelo->itens($pedidoId),
            'ehRetirada'   => $pedido['tipo_entrega'] === StatusPedido::TIPO_RETIRADA,
            'chavePix'     => $chavePix,
            'qrCodePix'    => $qrCodePix,
            'whatsappLoja' => $whatsappLoja,
            'linkWhatsapp' => whatsapp_link(
                $whatsappLoja,
                // Pedido cancelado não tem comprovante a enviar: a mensagem
                // vira um contato comum com a loja.
                $pedido['status'] === StatusPedido::CANCELADO
                    ? sprintf(
                        'Olá, %s! É sobre o pedido nº %d, que foi cancelado.',
                        $nomeLoja,
                        $pedidoId
                    )
                    : whatsapp_mensagem_do_comprovante($pedido, $nomeLoja)
            ),
            // O cliente desiste apenas enquanto o status for "Recebido"
            // (FSD 14.7). A tela some com o botão; quem recusa é o servidor.
            'podeCancelar' => StatusPedido::clientePodeCancelar((string) $pedido['status']),
            'menuAtivo'    => '',
            'titulo'       => 'Pedido nº ' . $pedidoId,
        ]);
    }

    /**
     * Cancelamento pelo cliente (fluxo F08).
     *
     * Permitido SOMENTE enquanto o status for "Recebido". Depois que a loja
     * começa a preparar, a desistência passa a ser conversa com a loja.
     */
    public function cancelar(): void
    {
        $this->apenasPost();
        $this->exigirCsrf();

        $cliente = $this->clienteAutenticado();
        $pedidoId = (int) $this->campo('id');

        $modelo = new Pedido();
        // A propriedade do registro faz parte da consulta: pedido de outro
        // cliente não é encontrado (FSD 15.7).
        $pedido = $modelo->doClientePorId($pedidoId, $cliente['id']);

        if ($pedido === null) {
            $this->naoEncontrado('Pedido inexistente ou de outro cliente.');
        }

        if (!StatusPedido::clientePodeCancelar((string) $pedido['status'])) {
            $this->mensagemErro('Este pedido não pode mais ser cancelado.');
            $this->redirecionar('pedido-confirmado?pedido=' . $pedidoId);
        }

        $motivo = mb_substr($this->campo('motivo_cancelamento'), 0, 300);

        $modelo->cancelar(
            $pedidoId,
            StatusPedido::PERFIL_CLIENTE,
            $cliente['id'],
            $motivo === '' ? null : $motivo
        );

        Registrador::seguranca(
            Registrador::PEDIDO_CANCELADO,
            'Pedido cancelado pelo próprio cliente.',
            $cliente['id'],
            null,
            'pedidos',
            $pedidoId
        );

        $this->mensagemSucesso('Pedido cancelado.');
        $this->redirecionar('pedido-confirmado?pedido=' . $pedidoId);
    }

    // ---------------------------------------------------------------------
    // Avaliação — tela T16
    // ---------------------------------------------------------------------

    public function formularioAvaliacao(): void
    {
        $cliente = $this->clienteAutenticado();
        $pedidoId = (int) $this->parametro('pedido');
        $pedido = $this->pedidoAvaliavel($pedidoId, $cliente['id']);

        $this->exibir('cliente/avaliacao', [
            'titulo'    => 'Avaliar pedido nº ' . $pedidoId,
            'menuAtivo' => 'pedidos',
            'pedido'    => $pedido,
            'erros'     => [],
        ]);
    }

    /**
     * Grava a avaliação (fluxo F12).
     */
    public function avaliar(): void
    {
        $this->apenasPost();
        $this->exigirCsrf();

        $cliente = $this->clienteAutenticado();
        $pedidoId = (int) $this->campo('pedido');
        $pedido = $this->pedidoAvaliavel($pedidoId, $cliente['id']);

        $nota = (int) $this->campo('nota');
        $comentario = mb_substr($this->campo('comentario'), 0, 500);

        if (!Avaliacao::notaValida($nota)) {
            $this->exibir('cliente/avaliacao', [
                'titulo'    => 'Avaliar pedido nº ' . $pedidoId,
                'menuAtivo' => 'pedidos',
                'pedido'    => $pedido,
                'erros'     => ['nota' => 'Escolha uma nota de 1 a 5.'],
            ]);
            return;
        }

        (new Avaliacao())->criar(
            $pedidoId,
            $cliente['id'],
            $nota,
            $comentario === '' ? null : $comentario
        );

        // A avaliação é exclusiva do administrador: o cliente não volta a
        // vê-la depois de enviar (FSD 8.2), por isso a mensagem é só um
        // agradecimento.
        $this->mensagemSucesso('Obrigado pela avaliação!');
        $this->redirecionar('meus-pedidos/detalhe?pedido=' . $pedidoId);
    }

    // ---------------------------------------------------------------------
    // Apoio
    // ---------------------------------------------------------------------

    /**
     * Devolve o pedido quando ele pode ser avaliado, ou interrompe.
     *
     * As três condições da seção 14.8: ser do próprio cliente, estar concluído
     * e ainda não ter avaliação.
     *
     * @return array<string, mixed>
     */
    private function pedidoAvaliavel(int $pedidoId, int $clienteId): array
    {
        $pedido = (new Pedido())->doClientePorId($pedidoId, $clienteId);

        if ($pedido === null) {
            $this->naoEncontrado('Pedido inexistente ou de outro cliente.');
        }

        if (!StatusPedido::concluido((string) $pedido['status'])) {
            $this->mensagemErro('Só é possível avaliar pedidos já concluídos.');
            $this->redirecionar('meus-pedidos/detalhe?pedido=' . $pedidoId);
        }

        if ((new Avaliacao())->pedidoJaAvaliado($pedidoId)) {
            $this->mensagemErro('Este pedido já foi avaliado.');
            $this->redirecionar('meus-pedidos/detalhe?pedido=' . $pedidoId);
        }

        return $pedido;
    }

    /**
     * Linha do tempo do status (FSD 12.1, T15).
     *
     * Monta as etapas a partir das datas que o pedido guarda. O sistema não
     * mantém histórico de transições — a seção 11.2 não prevê essa tabela —,
     * então a linha mostra o caminho previsto e marca até onde já chegou.
     *
     * @param array<string, mixed> $pedido
     * @return list<array{rotulo: string, momento: ?string, alcancada: bool, atual: bool}>
     */
    private function linhaDoTempo(array $pedido): array
    {
        $status = (string) $pedido['status'];

        if ($status === StatusPedido::CANCELADO) {
            return [
                [
                    'rotulo'    => 'Pedido recebido',
                    'momento'   => (string) $pedido['criado_em'],
                    'alcancada' => true,
                    'atual'     => false,
                ],
                [
                    'rotulo'    => 'Cancelado',
                    'momento'   => $pedido['cancelado_em'] === null ? null : (string) $pedido['cancelado_em'],
                    'alcancada' => true,
                    'atual'     => true,
                ],
            ];
        }

        // A sequência de etapas depende do tipo de entrega (FSD 14.7).
        $etapas = $pedido['tipo_entrega'] === StatusPedido::TIPO_RETIRADA
            ? [StatusPedido::RECEBIDO, StatusPedido::EM_PREPARO, StatusPedido::RETIRADO]
            : [StatusPedido::RECEBIDO, StatusPedido::EM_PREPARO, StatusPedido::SAIU_ENTREGA, StatusPedido::ENTREGUE];

        $posicaoAtual = array_search($status, $etapas, true);
        $posicaoAtual = $posicaoAtual === false ? 0 : $posicaoAtual;

        $linha = [];

        foreach ($etapas as $posicao => $etapa) {
            $linha[] = [
                'rotulo' => StatusPedido::rotulo($etapa),
                // Só o começo e o fim têm data: são as duas que o pedido guarda.
                'momento' => match (true) {
                    $etapa === StatusPedido::RECEBIDO => (string) $pedido['criado_em'],
                    StatusPedido::concluido($etapa) && $pedido['concluido_em'] !== null
                        => (string) $pedido['concluido_em'],
                    default => null,
                },
                'alcancada' => $posicao <= $posicaoAtual,
                'atual'     => $posicao === $posicaoAtual,
            ];
        }

        return $linha;
    }

    private function statusFiltrado(): ?string
    {
        $status = $this->parametro('status');

        return array_key_exists($status, $this->statusParaFiltro()) ? $status : null;
    }

    /**
     * @return array<string, string>
     */
    private function statusParaFiltro(): array
    {
        $mapa = [];

        foreach ([
            StatusPedido::RECEBIDO,
            StatusPedido::EM_PREPARO,
            StatusPedido::SAIU_ENTREGA,
            StatusPedido::ENTREGUE,
            StatusPedido::RETIRADO,
            StatusPedido::CANCELADO,
        ] as $status) {
            $mapa[$status] = StatusPedido::rotulo($status);
        }

        return $mapa;
    }

    /**
     * Aceita apenas data no formato AAAA-MM-DD que exista de fato.
     */
    private function dataValida(string $valor): ?string
    {
        if ($valor === '' || preg_match('/^\d{4}-\d{2}-\d{2}$/', $valor) !== 1) {
            return null;
        }

        [$ano, $mes, $dia] = array_map('intval', explode('-', $valor));

        return checkdate($mes, $dia, $ano) ? $valor : null;
    }
}
