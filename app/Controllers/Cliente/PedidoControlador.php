<?php
/**
 * Confirmação do pedido — tela T13 do FSD.
 *
 * Encerra a compra e orienta o pagamento. O sistema NÃO processa nem confirma
 * pagamento: ele mostra a chave Pix e o QR Code cadastrados e oferece o botão
 * que abre o WhatsApp com a mensagem pronta (FSD 6, módulo 4.3 e seção 23).
 *
 * A tela "Meus pedidos" (T14) e o detalhe do pedido (T15) entram na Fase 10.
 */

declare(strict_types=1);

namespace App\Controllers\Cliente;

use App\Core\Controlador;
use App\Core\Registrador;
use App\Core\StatusPedido;
use App\Models\Configuracao;
use App\Models\Pedido;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

final class PedidoControlador extends Controlador
{
    use ExigeCliente;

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

}
