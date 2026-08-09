/**
 * Devorandos — JavaScript do projeto.
 *
 * JavaScript puro, sem framework e sem build step (FSD 3.1 e 3.2).
 *
 * IMPORTANTE: nada aqui decide preço. Os cálculos abaixo servem apenas para
 * a pessoa ver o valor mudar enquanto escolhe. O valor cobrado é sempre o
 * recalculado no servidor, no momento da confirmação (FSD 11.3, item 2).
 *
 * A verificação periódica de novos pedidos do painel administrativo
 * (FSD 12.2, tela A03) entra aqui na Fase 7.
 */
'use strict';

document.addEventListener('DOMContentLoaded', function () {
    ativarTotalDoItem();
    ativarTotalDoCheckout();
    ativarCopiar();
});

/**
 * Formata um número no padrão brasileiro de moeda.
 */
function formatarMoeda(valor) {
    return 'R$ ' + valor.toFixed(2).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, '.');
}

/**
 * Detalhe do produto (T03): mostra o total parcial conforme o cliente marca
 * adicionais e muda a quantidade.
 */
function ativarTotalDoItem() {
    var destino = document.querySelector('[data-total-item]');
    var quantidade = document.getElementById('quantidade');

    if (!destino || !quantidade || typeof window.precoProdutoAtual !== 'number') {
        return;
    }

    var adicionais = document.querySelectorAll('input[name="adicionais[]"]');

    function recalcular() {
        var soma = 0;

        adicionais.forEach(function (caixa) {
            if (caixa.checked) {
                soma += parseFloat(caixa.dataset.preco || '0');
            }
        });

        var unidades = parseInt(quantidade.value, 10);

        if (isNaN(unidades) || unidades < 1) {
            unidades = 1;
        }

        destino.textContent = formatarMoeda((window.precoProdutoAtual + soma) * unidades);
    }

    adicionais.forEach(function (caixa) {
        caixa.addEventListener('change', recalcular);
    });

    quantidade.addEventListener('input', recalcular);
    recalcular();
}

/**
 * Checkout (T12): mostra a taxa de entrega e o total conforme o cliente
 * escolhe entre entrega e retirada e troca de endereço.
 */
function ativarTotalDoCheckout() {
    var campoTaxa = document.querySelector('[data-taxa-entrega]');
    var campoTotal = document.querySelector('[data-total-pedido]');

    if (!campoTaxa || !campoTotal || typeof window.checkoutSubtotal !== 'number') {
        return;
    }

    var tipos = document.querySelectorAll('input[name="tipo_entrega"]');
    var enderecos = document.querySelectorAll('input[name="endereco_id"]');
    var blocoEndereco = document.getElementById('bloco-endereco');

    function recalcular() {
        var ehEntrega = false;

        tipos.forEach(function (opcao) {
            if (opcao.checked && opcao.value === 'entrega') {
                ehEntrega = true;
            }
        });

        // Retirada no local não tem taxa (FSD 14.7).
        var taxa = 0;

        if (ehEntrega) {
            enderecos.forEach(function (opcao) {
                if (opcao.checked) {
                    taxa = parseFloat(opcao.dataset.taxa || '0');
                }
            });
        }

        if (blocoEndereco) {
            blocoEndereco.hidden = !ehEntrega;
        }

        campoTaxa.textContent = ehEntrega ? formatarMoeda(taxa) : 'Sem taxa (retirada)';
        campoTotal.textContent = formatarMoeda(window.checkoutSubtotal + taxa);
    }

    tipos.forEach(function (opcao) {
        opcao.addEventListener('change', recalcular);
    });

    enderecos.forEach(function (opcao) {
        opcao.addEventListener('change', recalcular);
    });

    recalcular();
}

/**
 * Botão de copiar (usado na chave Pix da tela T13).
 */
function ativarCopiar() {
    document.querySelectorAll('[data-copiar]').forEach(function (botao) {
        botao.addEventListener('click', function () {
            var origem = document.querySelector(botao.dataset.copiar);

            if (!origem) {
                return;
            }

            var texto = origem.textContent.trim();
            var rotuloOriginal = botao.innerHTML;

            function confirmar() {
                botao.textContent = 'Copiado!';
                window.setTimeout(function () {
                    botao.innerHTML = rotuloOriginal;
                }, 2000);
            }

            // navigator.clipboard só existe em contexto seguro (HTTPS ou
            // localhost). Fora dele, cai na seleção manual do texto.
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(texto).then(confirmar);
                return;
            }

            var selecao = window.getSelection();
            var intervalo = document.createRange();
            intervalo.selectNodeContents(origem);
            selecao.removeAllRanges();
            selecao.addRange(intervalo);
            confirmar();
        });
    });
}
