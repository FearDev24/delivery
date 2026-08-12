/**
 * Devorandos — JavaScript do projeto.
 *
 * JavaScript puro, sem framework e sem build step (FSD 3.1 e 3.2).
 *
 * IMPORTANTE: nada aqui decide preço. Os cálculos abaixo servem apenas para
 * a pessoa ver o valor mudar enquanto escolhe. O valor cobrado é sempre o
 * recalculado no servidor, no momento da confirmação (FSD 11.3, item 2).
 *
 * O painel de pedidos (FSD 12.2, tela A03) faz verificação periódica e
 * impressão automática — ver `ativarPainelDePedidos()` no fim do arquivo.
 */
'use strict';

document.addEventListener('DOMContentLoaded', function () {
    ativarTotalDoItem();
    ativarTotalDoCheckout();
    ativarCopiar();
    ativarPainelDePedidos();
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

/* ==========================================================================
   Painel de pedidos — verificação periódica e impressão automática
   (FSD 13, fluxo F06)
   ========================================================================== */

/**
 * O painel guarda o maior identificador conhecido e, a cada ciclo, pergunta ao
 * servidor se apareceu pedido com identificador maior. A consulta devolve só
 * os identificadores — nunca a listagem inteira, porque ela roda durante todo
 * o expediente em hospedagem compartilhada.
 *
 * Nada aqui decide regra: quem valida sessão, permissão e dados é o servidor.
 */
function ativarPainelDePedidos() {
    var painel = document.querySelector('[data-painel-pedidos]');

    if (!painel) {
        return;
    }

    var estado = {
        ultimoId: parseInt(painel.dataset.ultimoId, 10) || 0,
        intervalo: (parseInt(painel.dataset.intervalo, 10) || 30) * 1000,
        urlVerificar: painel.dataset.urlVerificar,
        urlComanda: painel.dataset.urlComanda,
        urlImpresso: painel.dataset.urlImpresso,
        csrf: painel.dataset.csrf,
        imprimindo: false
    };

    var aviso = document.querySelector('[data-painel-aviso]');
    var caixaEstado = document.querySelector('[data-painel-estado]');
    var textoEstado = document.querySelector('[data-painel-estado-texto]');

    // Fila de impressão: um pedido por vez, para a impressora não receber
    // várias comandas ao mesmo tempo.
    var fila = [];

    function mostrarAviso(visivel) {
        if (aviso) {
            aviso.hidden = !visivel;
        }
    }

    /**
     * Estado da verificação periódica (FSD 26, "estados de tela").
     *
     * O painel fica aberto o expediente inteiro. Sem este aviso não há como
     * distinguir "está verificando" de "travou calado", e a loja só
     * descobriria o problema quando um pedido não imprimisse.
     */
    function mostrarEstado(texto, carregando) {
        if (caixaEstado) {
            caixaEstado.setAttribute('aria-busy', carregando ? 'true' : 'false');
            caixaEstado.classList.toggle('painel-verificacao--carregando', carregando);
        }

        if (textoEstado) {
            textoEstado.textContent = texto;
        }
    }

    function horaAgora() {
        var agora = new Date();

        return ('0' + agora.getHours()).slice(-2) + ':' + ('0' + agora.getMinutes()).slice(-2);
    }

    /**
     * Abre a comanda em um quadro oculto e dispara a impressão. A própria
     * comanda chama window.print() ao terminar de carregar.
     */
    function imprimir(pedidoId) {
        return new Promise(function (resolver) {
            var quadro = document.createElement('iframe');
            quadro.style.position = 'fixed';
            quadro.style.width = '0';
            quadro.style.height = '0';
            quadro.style.border = '0';
            quadro.style.visibility = 'hidden';
            quadro.src = estado.urlComanda + '?id=' + encodeURIComponent(pedidoId) + '&imprimir=1';

            quadro.addEventListener('load', function () {
                // Avisa o servidor que a impressão foi disparada. Se a
                // impressão falhar no sistema operacional, o pedido continua
                // marcado como não impresso e a reimpressão segue disponível.
                var corpo = new URLSearchParams();
                corpo.append('csrf_token', estado.csrf);
                corpo.append('id', pedidoId);

                fetch(estado.urlImpresso, {
                    method: 'POST',
                    body: corpo,
                    credentials: 'same-origin'
                }).then(function () {
                    marcarLinhaComoImpressa(pedidoId);
                }).catch(function () {
                    // Silêncio proposital: falhar em registrar a impressão não
                    // pode quebrar a tela nem interromper a fila.
                }).finally(function () {
                    window.setTimeout(function () {
                        quadro.remove();
                        resolver();
                    }, 3000);
                });
            });

            document.body.appendChild(quadro);
        });
    }

    function marcarLinhaComoImpressa(pedidoId) {
        var linha = document.querySelector('[data-pedido-id="' + pedidoId + '"]');

        if (!linha) {
            return;
        }

        var etiqueta = linha.querySelector('.etiqueta--alerta');

        if (etiqueta) {
            etiqueta.remove();
        }
    }

    function processarFila() {
        if (estado.imprimindo || fila.length === 0) {
            return;
        }

        estado.imprimindo = true;

        imprimir(fila.shift()).then(function () {
            estado.imprimindo = false;
            processarFila();
        });
    }

    function enfileirar(ids) {
        ids.forEach(function (id) {
            if (fila.indexOf(id) === -1) {
                fila.push(id);
            }
        });

        processarFila();
    }

    /**
     * Um ciclo de verificação.
     */
    function verificar() {
        mostrarEstado('Verificando novos pedidos…', true);

        fetch(estado.urlVerificar + '?ultimo_id=' + estado.ultimoId, {
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json' }
        }).then(function (resposta) {
            if (resposta.status === 401) {
                // Sessão expirada: para de verificar e avisa, em vez de
                // seguir batendo no servidor sem permissão.
                mostrarEstado('Sessão expirada. Entre de novo para retomar a verificação.', false);
                mostrarAviso(true);
                throw new Error('sessao_expirada');
            }

            if (!resposta.ok) {
                throw new Error('resposta_invalida');
            }

            return resposta.json();
        }).then(function (dados) {
            mostrarAviso(false);
            mostrarEstado('Última verificação às ' + horaAgora() + '.', false);

            if (dados.quantidade > 0) {
                estado.ultimoId = Math.max.apply(null, dados.ids);
                enfileirar(dados.ids);

                // A fila visível é atualizada trazendo só o que mudou. Sem
                // recarregar a tela inteira (FSD F06, passo 6).
                atualizarFilaVisivel();
            }
        }).catch(function () {
            // Falha de comunicação: aviso discreto, a fila carregada continua
            // na tela e o próximo ciclo tenta de novo (FSD F06, contingência).
            mostrarAviso(true);
            mostrarEstado('Não foi possível verificar agora. Tentando de novo…', false);
        });
    }

    /**
     * Recarrega apenas a tabela da fila, preservando o resto da tela.
     */
    function atualizarFilaVisivel() {
        fetch(window.location.href, { credentials: 'same-origin' })
            .then(function (resposta) { return resposta.text(); })
            .then(function (html) {
                var doc = new DOMParser().parseFromString(html, 'text/html');
                var nova = doc.querySelector('[data-fila-pedidos]');
                var atual = document.querySelector('[data-fila-pedidos]');

                if (nova && atual) {
                    atual.innerHTML = nova.innerHTML;
                }
            })
            .catch(function () {
                // Se falhar, a fila antiga continua visível.
            });
    }

    // Contingência de abertura: pedidos que chegaram com o painel fechado.
    // Até cinco imprimem em sequência; acima disso, o administrador decide,
    // para não disparar uma rajada inesperada de impressões (FSD F06).
    var pendentes = document.querySelector('[data-nao-impressos]');

    if (pendentes) {
        var ids = pendentes.dataset.naoImpressos
            .split(',')
            .filter(function (i) { return i !== ''; })
            .map(Number);

        if (ids.length > 0 && ids.length <= 5) {
            enfileirar(ids);
        }

        var botaoTodos = pendentes.querySelector('[data-imprimir-todos]');

        if (botaoTodos) {
            botaoTodos.addEventListener('click', function () {
                botaoTodos.disabled = true;
                enfileirar(ids);
            });
        }
    }

    window.setInterval(verificar, estado.intervalo);
}
