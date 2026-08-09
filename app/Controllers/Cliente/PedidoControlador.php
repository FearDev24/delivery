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
            'linkWhatsapp' => $this->linkWhatsapp($whatsappLoja, $pedido, $nomeLoja),
            'menuAtivo'    => '',
            'titulo'       => 'Pedido nº ' . $pedidoId,
        ]);
    }

    /**
     * Monta o link `wa.me` com a mensagem pré-preenchida (FSD 13, F11).
     *
     * Isto NÃO é integração: nenhum dado sai do sistema. O link só abre o
     * aplicativo no aparelho do cliente, que decide se envia (FSD 23).
     * Devolve string vazia quando o WhatsApp da loja não está configurado.
     *
     * @param array<string, mixed> $pedido
     */
    private function linkWhatsapp(string $numeroLoja, array $pedido, string $nomeLoja): string
    {
        $numero = preg_replace('/\D/', '', $numeroLoja) ?? '';

        if ($numero === '') {
            return '';
        }

        $mensagem = sprintf(
            "Olá, %s! Acabei de fazer o pedido nº %d no valor de %s. Segue o comprovante do pagamento.",
            $nomeLoja,
            (int) $pedido['id'],
            moeda((float) $pedido['valor_total'])
        );

        return 'https://wa.me/' . $numero . '?text=' . rawurlencode($mensagem);
    }
}
