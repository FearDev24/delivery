<?php
/**
 * Layout da comanda impressa — tela A05 do FSD.
 *
 * Deliberadamente separado dos outros layouts: sem menu, sem navegação, sem
 * Bootstrap e sem os tokens de cor. A impressora térmica é monocromática, e
 * qualquer folha de estilo do site atrapalharia a largura do papel.
 *
 * O CSS fica embutido aqui de propósito: a comanda é aberta em quadro oculto
 * pelo painel e precisa estar pronta para imprimir no primeiro instante, sem
 * depender de arquivo externo carregar a tempo.
 */

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

/** @var string $conteudo */
/** @var int $larguraMm */
/** @var int $tamanhoFontePx */
/** @var bool $imprimirSozinha */
$tituloPagina = $tituloPagina ?? 'Comanda';
$imprimirSozinha = $imprimirSozinha ?? false;

// Tamanho base da fonte (FSD 20.1, `comanda.tamanho_fonte_px`). Todos os
// outros tamanhos desta folha são múltiplos DELE, em `em`, para que mexer
// neste número escale a comanda inteira de forma proporcional em vez de
// desalinhar título, item e total uns dos outros.
$tamanhoFontePx = min(20, max(9, (int) ($tamanhoFontePx ?? 12)));
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($tituloPagina) ?></title>

    <style>
        /* A largura do papel vem da configuração comanda.largura_mm (FSD 20.1). */
        @page {
            size: <?= (int) $larguraMm ?>mm auto;
            margin: 0;
        }

        * { box-sizing: border-box; }

        body {
            width: <?= (int) $larguraMm ?>mm;
            margin: 0 auto;
            padding: 4mm;
            background: #fff;
            color: #000;
            font-family: 'Courier New', Courier, monospace;
            font-size: <?= $tamanhoFontePx ?>px;
            line-height: 1.35;
        }

        /* Nenhuma cor: a impressão é monocromática (docs/DESIGN.md). */
        h1, h2, p, td, th { color: #000; }

        h1 {
            margin: 0 0 2mm;
            font-size: 1.25em;
            text-align: center;
            text-transform: uppercase;
        }

        h2 {
            margin: 3mm 0 1mm;
            font-size: 1em;
            text-transform: uppercase;
        }

        .separador {
            margin: 2mm 0;
            border-top: 1px dashed #000;
        }

        .centro { text-align: center; }
        .direita { text-align: right; }
        .forte { font-weight: bold; }
        .grande { font-size: 1.17em; }

        .linha {
            display: flex;
            justify-content: space-between;
            gap: 2mm;
        }

        .item { margin-bottom: 2mm; }

        .item__titulo { font-weight: bold; }

        .item__detalhe {
            padding-left: 4mm;
            font-size: 0.92em;
        }

        .total {
            margin-top: 2mm;
            font-size: 1.17em;
            font-weight: bold;
        }

        .rodape {
            margin-top: 3mm;
            font-size: 0.83em;
            text-align: center;
        }

        /* Botões existem só na tela; nunca no papel. */
        .apenas-tela { margin-top: 4mm; text-align: center; }

        @media print {
            .apenas-tela { display: none; }
            body { padding: 0; }
        }
    </style>
</head>
<body>
    <?= $conteudo ?>

    <div class="apenas-tela">
        <button type="button" onclick="window.print()">Imprimir</button>
        <button type="button" onclick="window.close()">Fechar</button>
    </div>

    <?php if ($imprimirSozinha): ?>
        <?php
        // Impressão disparada pela própria comanda quando o painel a abre com
        // ?imprimir=1. Assim o painel não precisa saber quando o conteúdo
        // terminou de carregar (FSD 13, F06, passo 4).
        ?>
        <script>
            window.addEventListener('load', function () {
                window.print();
            });
        </script>
    <?php endif; ?>
</body>
</html>
