/**
 * Convite para instalar o aplicativo no celular.
 *
 * ACRÉSCIMO AO ESCOPO: não consta do FSD. Entrou a pedido do usuário.
 *
 * Três cuidados que decidem se isso ajuda ou irrita:
 *
 * 1. Só aparece no CELULAR. No computador o convite não faz sentido e ocupa
 *    espaço da loja.
 * 2. Só aparece uma vez a cada 7 dias depois de dispensado, e nunca mais
 *    depois de instalado. Faixa que reaparece a cada visita é o motivo de as
 *    pessoas odiarem esse tipo de aviso.
 * 3. No iPhone o navegador NÃO oferece instalação automática. Lá o convite
 *    ensina o caminho manual, em vez de mostrar um botão que não funcionaria.
 */

(function () {
    'use strict';

    var CHAVE_DISPENSA = 'devorandos_convite_app_dispensado_em';
    var DIAS_ATE_REAPARECER = 7;

    var eventoInstalacao = null;

    function ehCelular() {
        return window.matchMedia('(max-width: 820px)').matches;
    }

    function jaInstalado() {
        return window.matchMedia('(display-mode: standalone)').matches
            || window.navigator.standalone === true;
    }

    function ehIos() {
        return /iphone|ipad|ipod/i.test(window.navigator.userAgent)
            && !window.MSStream;
    }

    function foiDispensadoHaPouco() {
        try {
            var quando = window.localStorage.getItem(CHAVE_DISPENSA);

            if (!quando) {
                return false;
            }

            var dias = (Date.now() - parseInt(quando, 10)) / 86400000;

            return dias < DIAS_ATE_REAPARECER;
        } catch (semArmazenamento) {
            // Navegação privada bloqueia o armazenamento. Sem ele, o convite
            // aparece — melhor isso que quebrar a página.
            return false;
        }
    }

    function registrarDispensa() {
        try {
            window.localStorage.setItem(CHAVE_DISPENSA, String(Date.now()));
        } catch (semArmazenamento) {
            // Sem problema: só perde a memória da dispensa.
        }
    }

    function montarConvite(textoAcao, aoConfirmar) {
        var caixa = document.createElement('div');
        caixa.className = 'convite-app';
        caixa.setAttribute('role', 'dialog');
        caixa.setAttribute('aria-label', 'Instalar o aplicativo');

        var icone = document.createElement('img');
        icone.className = 'convite-app__icone';
        icone.src = document.body.dataset.iconeApp || '';
        icone.alt = '';
        icone.setAttribute('aria-hidden', 'true');

        var texto = document.createElement('div');
        texto.className = 'convite-app__texto';
        texto.innerHTML = '<strong>Instale o aplicativo</strong>'
            + '<span>Peça mais rápido, direto da tela inicial do celular.</span>';

        var acoes = document.createElement('div');
        acoes.className = 'convite-app__acoes';

        var confirmar = document.createElement('button');
        confirmar.type = 'button';
        confirmar.className = 'btn btn-primario convite-app__instalar';
        confirmar.textContent = textoAcao;

        var dispensar = document.createElement('button');
        dispensar.type = 'button';
        dispensar.className = 'convite-app__fechar';
        dispensar.setAttribute('aria-label', 'Agora não');
        dispensar.innerHTML = '<i class="bi bi-x-lg" aria-hidden="true"></i>';

        function fechar() {
            registrarDispensa();
            caixa.remove();
        }

        confirmar.addEventListener('click', function () {
            aoConfirmar(caixa, fechar);
        });

        dispensar.addEventListener('click', fechar);

        acoes.appendChild(confirmar);
        caixa.appendChild(icone);
        caixa.appendChild(texto);
        caixa.appendChild(acoes);
        caixa.appendChild(dispensar);
        document.body.appendChild(caixa);

        // A entrada é uma animação do CSS, disparada só por o elemento passar
        // a existir. Fazer isso trocando classe dentro de
        // requestAnimationFrame seria frágil: rAF não dispara em aba fora de
        // primeiro plano, e a faixa ficaria invisível para sempre.
    }

    function mostrarConviteAndroid() {
        montarConvite('Instalar', function (caixa, fechar) {
            if (!eventoInstalacao) {
                fechar();
                return;
            }

            eventoInstalacao.prompt();

            eventoInstalacao.userChoice.then(function () {
                // Aceite ou recusa, o convite sai da tela. Se recusou, o
                // navegador não deixa perguntar de novo na mesma visita.
                eventoInstalacao = null;
                fechar();
            });
        });
    }

    /**
     * Instruções manuais, quando o navegador não oferece a instalação
     * automática.
     *
     * O iPhone nunca oferece. O Chrome do Android oferece, mas só quando
     * QUER: ele tem critérios próprios de engajamento e pode simplesmente não
     * disparar o evento. Depender só dele significa não mostrar nada.
     */
    function mostrarConviteManual() {
        var passos = ehIos()
            ? 'Toque em <i class="bi bi-box-arrow-up" aria-hidden="true"></i> '
                + '<strong>Compartilhar</strong> e depois em <em>Adicionar à Tela de Início</em>.'
            : 'Toque em <i class="bi bi-three-dots-vertical" aria-hidden="true"></i> '
                + '<strong>no menu do navegador</strong> e escolha <em>Instalar aplicativo</em> '
                + 'ou <em>Adicionar à tela inicial</em>.';

        montarConvite('Como instalar', function (caixa) {
            caixa.querySelector('.convite-app__texto').innerHTML =
                '<strong>Instale o aplicativo</strong><span>' + passos + '</span>';

            var botao = caixa.querySelector('.convite-app__instalar');

            if (botao) {
                botao.remove();
            }
        });
    }

    function mostrarConvite() {
        if (jaInstalado() || document.querySelector('.convite-app')) {
            return;
        }

        if (eventoInstalacao) {
            mostrarConviteAndroid();
            return;
        }

        mostrarConviteManual();
    }

    function iniciar() {
        if (!ehCelular() || jaInstalado() || foiDispensadoHaPouco()) {
            return;
        }

        // O convite aparece SEMPRE no celular, tenha o navegador oferecido a
        // instalação automática ou não. A espera dá tempo de o Chrome disparar
        // o evento — se disparar, o botão instala de verdade; se não, o
        // convite ensina o caminho manual.
        window.setTimeout(mostrarConvite, 3500);
    }

    // O Chrome dispara isto quando considera o site instalável. Guardamos o
    // evento porque ele só pode ser usado a partir de um toque do usuário.
    window.addEventListener('beforeinstallprompt', function (evento) {
        evento.preventDefault();
        eventoInstalacao = evento;

        // Se o convite já estiver na tela com as instruções manuais, troca
        // pelo botão de instalação de verdade.
        var caixa = document.querySelector('.convite-app');

        if (caixa) {
            caixa.remove();
            mostrarConviteAndroid();
        }
    });

    window.addEventListener('appinstalled', function () {
        registrarDispensa();

        var caixa = document.querySelector('.convite-app');

        if (caixa) {
            caixa.remove();
        }
    });

    // Registro do trabalhador de serviço. Sem ele o navegador não considera o
    // site instalável — e sem HTTPS ele nem é permitido, o que é o caso do
    // desenvolvimento em localhost (que o navegador libera por exceção).
    if ('serviceWorker' in window.navigator) {
        window.addEventListener('load', function () {
            var caminho = document.body.dataset.trabalhador;

            if (caminho) {
                window.navigator.serviceWorker.register(caminho).catch(function () {
                    // Falhar aqui não pode derrubar a loja: sem o trabalhador,
                    // o site continua funcionando, só não é instalável.
                });
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', iniciar);
    } else {
        iniciar();
    }
}());
