<?php
/**
 * Instalação do aplicativo no celular.
 *
 * ACRÉSCIMO AO ESCOPO — não consta do FSD. Entrou a pedido do usuário, em
 * 12/08/2026, para a vitrine de demonstração.
 *
 * O manifesto é servido por ROTA, não por arquivo estático, por dois motivos:
 *
 * 1. O `.htaccess` bloqueia `.json` (FSD 5.3, item 5). Um `manifest.json`
 *    físico responderia 404.
 * 2. Os endereços dentro dele precisam sair de `url()`. Com arquivo fixo, o
 *    sistema deixaria de funcionar em subpasta (FSD 4.1 e 5.5).
 *
 * O trabalhador de serviço (`sw.js`) fica em arquivo FÍSICO na raiz do
 * projeto, e não aqui: o alcance de um trabalhador de serviço é a pasta de
 * onde ele é servido. Vindo de uma rota, o alcance seria o da rota, e ele não
 * controlaria o site inteiro.
 */

declare(strict_types=1);

namespace App\Controllers\Publico;

use App\Core\Controlador;
use App\Models\Configuracao;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

final class AplicativoControlador extends Controlador
{
    public function manifesto(): void
    {
        $configuracao = new Configuracao();
        $nomeLoja = $configuracao->valor('loja.nome');

        $manifesto = [
            'name'             => $nomeLoja,
            'short_name'       => mb_substr($nomeLoja, 0, 12),
            'description'      => 'Peça seus lanches pelo celular, com entrega ou retirada.',
            'lang'             => 'pt-BR',
            'dir'              => 'ltr',
            'start_url'        => url(''),
            'scope'            => url(''),
            'display'          => 'standalone',
            'orientation'      => 'portrait',
            // As duas cores saem dos tokens do docs/DESIGN.md.
            'theme_color'      => '#bb001b',
            'background_color' => '#fbf9f8',
            'icons'            => [
                [
                    'src'     => url_asset('assets/img/icone-192.png'),
                    'sizes'   => '192x192',
                    'type'    => 'image/png',
                    'purpose' => 'any',
                ],
                [
                    'src'     => url_asset('assets/img/icone-512.png'),
                    'sizes'   => '512x512',
                    'type'    => 'image/png',
                    'purpose' => 'any',
                ],
                [
                    'src'     => url_asset('assets/img/icone-512.png'),
                    'sizes'   => '512x512',
                    'type'    => 'image/png',
                    'purpose' => 'maskable',
                ],
            ],
            'shortcuts' => [
                [
                    'name' => 'Cardápio',
                    'url'  => url('cardapio'),
                ],
                [
                    'name' => 'Meus pedidos',
                    'url'  => url('meus-pedidos'),
                ],
            ],
        ];

        header('Content-Type: application/manifest+json; charset=UTF-8');
        echo json_encode($manifesto, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        exit;
    }
}
