<?php
/**
 * Montagem dos links do WhatsApp (FSD 13, fluxo F11 e seção 23).
 *
 * Isto NÃO é integração: nenhum dado sai do sistema. O link apenas abre o
 * aplicativo no aparelho de quem clicou, com a mensagem pronta. O envio
 * depende de uma ação da pessoa dentro do próprio WhatsApp — não existe envio
 * automático nem comunicação entre sistemas (FSD 23).
 *
 * Fica em Helpers porque as DUAS áreas usam: o cliente aciona na tela de
 * confirmação (T13), para mandar o comprovante à loja; o administrador aciona
 * no detalhe do pedido (A04), para falar com o cliente. Uma implementação só
 * (FSD 5.4).
 */

declare(strict_types=1);

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

if (!function_exists('whatsapp_numero')) {
    /**
     * Normaliza um telefone para o formato que o link `wa.me` espera:
     * somente dígitos, com DDI.
     *
     * O telefone do cliente é gravado com 10 ou 11 dígitos (DDD + número),
     * sem DDI, conforme a validação da seção 14.1. Nesses dois casos o código
     * do Brasil é acrescentado. Números que já vêm com DDI — como o da loja,
     * cadastrado nas configurações — passam sem alteração.
     *
     * Devolve string vazia quando não há número utilizável, e aí o botão do
     * WhatsApp simplesmente não é exibido.
     */
    function whatsapp_numero(string $telefone): string
    {
        $digitos = preg_replace('/\D/', '', $telefone) ?? '';

        if ($digitos === '') {
            return '';
        }

        // 10 dígitos = DDD + fixo; 11 = DDD + celular com o nove.
        if (strlen($digitos) === 10 || strlen($digitos) === 11) {
            return '55' . $digitos;
        }

        // Curto demais para ser telefone com DDD: não dá para montar link.
        if (strlen($digitos) < 12) {
            return '';
        }

        return $digitos;
    }
}

if (!function_exists('whatsapp_link')) {
    /**
     * Monta o link `wa.me` com a mensagem codificada.
     *
     * @param string $telefone Número de destino, com ou sem DDI.
     * @param string $mensagem Texto já pronto, em português.
     * @return string Link completo, ou string vazia quando não há número.
     */
    function whatsapp_link(string $telefone, string $mensagem): string
    {
        $numero = whatsapp_numero($telefone);

        if ($numero === '') {
            return '';
        }

        // rawurlencode preserva acentuação e quebras de linha corretamente
        // dentro do parâmetro `text`.
        return 'https://wa.me/' . $numero . '?text=' . rawurlencode($mensagem);
    }
}

if (!function_exists('whatsapp_mensagem_do_pedido')) {
    /**
     * Mensagem que o ADMINISTRADOR envia ao cliente sobre o pedido (F11).
     *
     * O texto acompanha a situação: um pedido cancelado não pode chegar ao
     * cliente com "está a caminho".
     *
     * @param array<string, mixed> $pedido
     */
    function whatsapp_mensagem_do_pedido(array $pedido, string $nomeLoja): string
    {
        $numero = (int) $pedido['id'];
        $primeiroNome = trim(explode(' ', trim((string) $pedido['cliente_nome']))[0]);
        $total = moeda((float) $pedido['valor_total']);

        $situacao = match ((string) $pedido['status']) {
            'recebido'     => 'Recebemos seu pedido e já vamos começar a preparar.',
            'em_preparo'   => 'Seu pedido já está em preparo.',
            'saiu_entrega' => 'Seu pedido saiu para entrega.',
            'entregue'     => 'Seu pedido foi entregue. Bom apetite!',
            'retirado'     => 'Seu pedido foi retirado. Bom apetite!',
            'cancelado'    => 'Seu pedido foi cancelado.',
            default        => '',
        };

        return sprintf(
            "Olá, %s! Aqui é da %s, sobre o pedido nº %d (%s). %s",
            $primeiroNome === '' ? 'tudo bem' : $primeiroNome,
            $nomeLoja,
            $numero,
            $total,
            $situacao
        );
    }
}

if (!function_exists('whatsapp_mensagem_do_comprovante')) {
    /**
     * Mensagem que o CLIENTE envia à loja junto do comprovante (T13).
     *
     * @param array<string, mixed> $pedido
     */
    function whatsapp_mensagem_do_comprovante(array $pedido, string $nomeLoja): string
    {
        return sprintf(
            'Olá, %s! Acabei de fazer o pedido nº %d no valor de %s. Segue o comprovante do pagamento.',
            $nomeLoja,
            (int) $pedido['id'],
            moeda((float) $pedido['valor_total'])
        );
    }
}
