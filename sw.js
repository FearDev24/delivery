/**
 * Trabalhador de serviço — instalação do aplicativo no celular.
 *
 * ACRÉSCIMO AO ESCOPO: não consta do FSD. Entrou a pedido do usuário.
 *
 * Fica em arquivo FÍSICO na raiz do projeto de propósito. O alcance de um
 * trabalhador de serviço é a pasta de onde ele é servido: aqui na raiz, ele
 * cobre o site inteiro e continua funcionando quando o sistema está numa
 * subpasta (FSD 4.1 e 5.5).
 *
 * A estratégia é deliberadamente conservadora:
 *
 *   - PÁGINAS nunca são guardadas em cache. Num sistema de pedidos, servir
 *     uma tela velha é pior que não servir nada: o cliente veria preço
 *     antigo, produto esgotado como disponível, ou o status errado do pedido.
 *   - Só o que não muda entra no cache: folhas de estilo, ícones e fontes.
 *   - Sem conexão, aparece um aviso curto em vez de tela de erro do
 *     navegador.
 */

'use strict';

var CACHE = 'devorandos-estatico-v1';

// A raiz sai do endereço do próprio arquivo, então funciona em qualquer pasta.
var BASE = self.location.pathname.replace(/sw\.js$/, '');

var ESTATICOS = [
    BASE + 'assets/css/tokens.css',
    BASE + 'assets/css/app.css',
    BASE + 'assets/vendor/bootstrap/bootstrap.min.css',
    BASE + 'assets/vendor/bootstrap-icons/bootstrap-icons.css',
    BASE + 'assets/js/app.js',
    BASE + 'assets/img/icone-192.png'
];

self.addEventListener('install', function (evento) {
    evento.waitUntil(
        caches.open(CACHE).then(function (cache) {
            // `catch` porque um arquivo ausente não pode impedir a instalação
            // inteira — o site continua funcionando sem cache.
            return cache.addAll(ESTATICOS).catch(function () { return null; });
        }).then(function () { return self.skipWaiting(); })
    );
});

self.addEventListener('activate', function (evento) {
    evento.waitUntil(
        caches.keys().then(function (nomes) {
            return Promise.all(nomes.map(function (nome) {
                return nome === CACHE ? null : caches.delete(nome);
            }));
        }).then(function () { return self.clients.claim(); })
    );
});

self.addEventListener('fetch', function (evento) {
    var pedido = evento.request;

    // Só GET. POST é pedido, login, cancelamento — nada disso passa por cache.
    if (pedido.method !== 'GET') {
        return;
    }

    var url = new URL(pedido.url);

    if (url.origin !== self.location.origin) {
        return;
    }

    var ehEstatico = /\.(css|js|png|jpe?g|webp|woff2?|svg|ico)$/i.test(url.pathname);

    if (ehEstatico) {
        // Cache primeiro: são arquivos que não mudam sem trocar de nome.
        evento.respondWith(
            caches.match(pedido).then(function (guardado) {
                return guardado || fetch(pedido).then(function (resposta) {
                    if (resposta && resposta.status === 200) {
                        var copia = resposta.clone();
                        caches.open(CACHE).then(function (c) { c.put(pedido, copia); });
                    }

                    return resposta;
                });
            })
        );

        return;
    }

    // Páginas: SEMPRE da rede. Sem conexão, um aviso honesto.
    evento.respondWith(
        fetch(pedido).catch(function () {
            return new Response(
                '<!doctype html><html lang="pt-BR"><head><meta charset="utf-8">'
                + '<meta name="viewport" content="width=device-width,initial-scale=1">'
                + '<title>Sem conexão</title>'
                + '<style>body{font-family:system-ui,sans-serif;background:#fbf9f8;color:#1c1b1b;'
                + 'display:flex;min-height:100vh;align-items:center;justify-content:center;margin:0;padding:24px}'
                + 'div{max-width:22rem;text-align:center}h1{color:#bb001b;font-size:1.4rem;margin:0 0 .5rem}'
                + 'p{margin:0 0 1.25rem;line-height:1.5}button{background:#bb001b;color:#fff;border:0;'
                + 'border-radius:12px;padding:12px 24px;font-size:1rem;font-weight:600}</style></head>'
                + '<body><div><h1>Sem conexão</h1>'
                + '<p>Não foi possível carregar a página. Verifique sua internet e tente de novo.</p>'
                + '<button onclick="location.reload()">Tentar de novo</button>'
                + '</div></body></html>',
                { headers: { 'Content-Type': 'text/html; charset=UTF-8' } }
            );
        })
    );
});
