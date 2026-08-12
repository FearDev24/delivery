/**
 * Tela A19 — prévia da comanda.
 *
 * Recarrega o quadro da prévia quando a largura ou o tamanho da fonte mudam,
 * para o administrador ver o efeito antes de salvar. O servidor continua sendo
 * quem valida a faixa: aqui só se evita pedir uma prévia com valor fora dela.
 *
 * Sem a prévia a tela continua funcionando — é melhoria, não requisito.
 */

(function () {
    'use strict';

    var quadro = document.getElementById('previa-comanda');
    var campoLargura = document.getElementById('comanda_largura_mm');
    var campoFonte = document.getElementById('comanda_tamanho_fonte_px');

    if (!quadro || !campoLargura || !campoFonte) {
        return;
    }

    var base = quadro.getAttribute('src');
    var espera = null;
    var textoEstado = document.getElementById('previa-estado');

    // Estado de carregamento (FSD 26): recarregar o quadro leva um instante,
    // e sem aviso parece que o campo não fez efeito.
    function mostrarEstado(texto, carregando) {
        if (!textoEstado) {
            return;
        }

        textoEstado.textContent = texto;
        textoEstado.setAttribute('aria-busy', carregando ? 'true' : 'false');
    }

    quadro.addEventListener('load', function () {
        mostrarEstado('Prévia atualizada.', false);
    });

    function dentroDaFaixa(campo) {
        var numero = parseInt(campo.value, 10);
        var minimo = parseInt(campo.getAttribute('min'), 10);
        var maximo = parseInt(campo.getAttribute('max'), 10);

        if (isNaN(numero) || numero < minimo || numero > maximo) {
            return null;
        }

        return numero;
    }

    function atualizar() {
        var largura = dentroDaFaixa(campoLargura);
        var fonte = dentroDaFaixa(campoFonte);

        if (largura === null || fonte === null) {
            mostrarEstado('Valor fora da faixa: a prévia não foi atualizada.', false);
            return;
        }

        mostrarEstado('Atualizando prévia…', true);
        quadro.setAttribute('src', base + '?largura=' + largura + '&fonte=' + fonte);
    }

    function agendar() {
        // O campo numérico dispara a cada tecla; sem a espera, digitar "80"
        // pediria a prévia de "8" antes.
        window.clearTimeout(espera);
        espera = window.setTimeout(atualizar, 400);
    }

    campoLargura.addEventListener('input', agendar);
    campoFonte.addEventListener('input', agendar);
    campoLargura.addEventListener('change', atualizar);
    campoFonte.addEventListener('change', atualizar);
}());
