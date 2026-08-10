<?php
/**
 * Home da área pública — tela T01 do FSD.
 *
 * Reúne o que a seção 12.1 pede para esta tela: logo e nome da loja, carrossel
 * de banners ativos na ordem definida, indicação de loja aberta ou fechada com
 * o horário do dia, atalho para o cardápio e contato por WhatsApp.
 *
 * A indicação de horário e o botão de WhatsApp entraram junto do carrossel
 * porque os serviços de que dependem já existem — `HorarioFuncionamento`
 * desde a Fase 6 e `whatsapp_link()` desde a Fase 8. Nenhuma fase posterior
 * reivindicava esses dois pedaços da T01.
 */

declare(strict_types=1);

namespace App\Controllers\Publico;

use App\Core\Controlador;
use App\Core\HorarioFuncionamento;
use App\Models\Banner;
use App\Models\Configuracao;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

final class HomeControlador extends Controlador
{
    public function inicial(): void
    {
        $configuracao = new Configuracao();
        $nomeLoja = $configuracao->valor('loja.nome');
        $whatsappLoja = $configuracao->valor('loja.whatsapp');

        $this->exibir('publico/home', [
            'tituloPagina'  => 'Início',
            'menuAtivo'     => 'home',
            // Sem banner ativo, o carrossel não é exibido (FSD 12.1, T01).
            'banners'       => (new Banner())->paraCarrossel(),
            'logoArquivo'   => $configuracao->valor('loja.logo'),
            'lojaAberta'    => HorarioFuncionamento::abertaAgora(),
            'horarioDeHoje' => HorarioFuncionamento::textoDeHoje(),
            'linkWhatsapp'  => whatsapp_link(
                $whatsappLoja,
                sprintf('Olá, %s! Gostaria de tirar uma dúvida.', $nomeLoja)
            ),
        ]);
    }
}
