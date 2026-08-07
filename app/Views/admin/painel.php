<?php
/**
 * Ponto de chegada da área administrativa (versão da Fase 4).
 *
 * O dashboard do dia é a tela A02 e será construído na Fase 11, com os
 * indicadores de pedidos e o faturamento. Esta tela existe para que o login
 * administrativo tenha destino e para mostrar que a rota é protegida.
 */

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

/** @var array<string, mixed> $administrador */
?>
<section class="container-app secao">
    <h1 class="texto-headline-lg">Área administrativa</h1>
    <p class="texto-body-lg destaque-home__texto">
        Você está autenticado como <strong><?= e($administrador['nome']) ?></strong>.
    </p>

    <div class="cartao cartao-grande">
        <h2 class="texto-headline-md">O que já existe</h2>
        <p class="texto-body-md">
            A autenticação, a sessão e a proteção das rotas administrativas estão
            funcionando. As telas de gestão entram nas próximas fases, na ordem do
            plano do projeto: cardápio, pedidos, financeiro e configurações.
        </p>
    </div>
</section>
