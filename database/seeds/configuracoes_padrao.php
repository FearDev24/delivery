<?php
/**
 * Configurações padrão do sistema — seção 20.1 do FSD.
 *
 * Fonte ÚNICA desses valores: usada pelo seed que grava no banco e pelo
 * comando exportar-sql. Alterar aqui vale para os dois caminhos.
 *
 * Estes são apenas os valores INICIAIS. Depois de criados, quem manda são os
 * registros da tabela `configuracoes`, editáveis pelo administrador na tela A19.
 */

declare(strict_types=1);

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

return [
    [
        'chave'     => 'loja.nome',
        'valor'     => 'Devorandos',
        'tipo'      => 'texto',
        'descricao' => 'Nome exibido nas telas, nos títulos de página e na comanda.',
    ],
    [
        'chave'     => 'loja.logo',
        'valor'     => '',
        'tipo'      => 'arquivo',
        'descricao' => 'Nome do arquivo da logo da loja. Vazio exibe o placeholder.',
    ],
    [
        'chave'     => 'loja.whatsapp',
        'valor'     => '',
        'tipo'      => 'texto',
        'descricao' => 'Número com DDI e DDD, somente dígitos, para os links do WhatsApp.',
    ],
    [
        'chave'     => 'pedido.valor_minimo',
        'valor'     => '0.00',
        'tipo'      => 'decimal',
        'descricao' => 'Valor mínimo do subtotal dos itens. Zero desativa a regra.',
    ],
    [
        'chave'     => 'pedido.tempo_estimado_padrao_min',
        'valor'     => '45',
        'tipo'      => 'inteiro',
        'descricao' => 'Tempo estimado de entrega padrão, em minutos.',
    ],
    [
        'chave'     => 'pagamento.chave_pix',
        'valor'     => '',
        'tipo'      => 'texto',
        'descricao' => 'Chave Pix exibida ao cliente. Vazia oculta o bloco de Pix.',
    ],
    [
        'chave'     => 'pagamento.qrcode_pix',
        'valor'     => '',
        'tipo'      => 'arquivo',
        'descricao' => 'Nome do arquivo do QR Code do Pix.',
    ],
    [
        'chave'     => 'comanda.largura_mm',
        'valor'     => '80',
        'tipo'      => 'inteiro',
        'descricao' => 'Largura do papel da impressora térmica, em milímetros.',
    ],
    [
        'chave'     => 'comanda.tamanho_fonte_px',
        'valor'     => '12',
        'tipo'      => 'inteiro',
        'descricao' => 'Tamanho base da fonte da comanda impressa, em pixels. Mínimo 9, máximo 20. Os demais tamanhos da comanda são proporcionais a este.',
    ],
    [
        'chave'     => 'painel.intervalo_verificacao_seg',
        'valor'     => '30',
        'tipo'      => 'inteiro',
        'descricao' => 'Intervalo de verificação de novos pedidos no painel. Mínimo 10, máximo 300.',
    ],
    [
        'chave'     => 'seguranca.limite_tentativas_login',
        'valor'     => '5',
        'tipo'      => 'inteiro',
        'descricao' => 'Tentativas de login inválidas antes do bloqueio temporário.',
    ],
    [
        'chave'     => 'seguranca.tempo_bloqueio_min',
        'valor'     => '15',
        'tipo'      => 'inteiro',
        'descricao' => 'Duração do bloqueio por excesso de tentativas, em minutos.',
    ],
    [
        'chave'     => 'seguranca.inatividade_sessao_min',
        'valor'     => '120',
        'tipo'      => 'inteiro',
        'descricao' => 'Tempo de inatividade que encerra a sessão, em minutos.',
    ],
];
