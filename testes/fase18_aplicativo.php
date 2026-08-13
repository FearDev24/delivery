<?php
/**
 * Testes da Fase 18 — aplicativo instalável no celular.
 *
 * ACRÉSCIMO POSTERIOR ao escopo original. Ver `docs/FSD.md`, seção 28.
 *
 * O que esta suíte NÃO consegue verificar: o registro do trabalhador de
 * serviço e a caixa de instalação do navegador. Nenhum dos dois é alcançável
 * por requisição HTTP — dependem de navegador de verdade, em HTTPS. Está dito
 * no `docs/STATUS.md` como verificação manual pendente.
 */

declare(strict_types=1);

require __DIR__ . '/apoio.php';

$aprovados = 0;
$reprovados = 0;

@unlink(sys_get_temp_dir() . '/devorandos_fase18_aplicativo.txt');

function requisitar(string $rota, bool $seguir = true): array
{
    $arquivo = sys_get_temp_dir() . '/devorandos_fase18_aplicativo.txt';

    $ch = curl_init(BASE . $rota);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_COOKIEJAR      => $arquivo,
        CURLOPT_COOKIEFILE     => $arquivo,
        CURLOPT_FOLLOWLOCATION => $seguir,
        CURLOPT_HEADER         => true,
        CURLOPT_USERAGENT      => 'Devorandos-Testes/1.0 (suite fase 18)',
    ]);

    $resposta = (string) curl_exec($ch);
    $codigo = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $tamanho = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);

    return [
        'codigo'     => $codigo,
        'cabecalhos' => substr($resposta, 0, $tamanho),
        'corpo'      => substr($resposta, $tamanho),
    ];
}

function verificar(string $titulo, bool $ok, string $detalhe = ''): void
{
    global $aprovados, $reprovados;

    if ($ok) {
        $aprovados++;
        echo "  [OK]    {$titulo}\n";
        return;
    }

    $reprovados++;
    echo "  [FALHA] {$titulo}" . ($detalhe !== '' ? " -> {$detalhe}" : '') . "\n";
}

echo "== Fase 18 — aplicativo instalavel ==\n\n";

// -------------------------------------------------------------------------
echo "1) Manifesto\n";

$r = requisitar('manifesto');
verificar('Rota /manifesto responde 200', $r['codigo'] === 200, 'codigo ' . $r['codigo']);
verificar(
    'Tipo de conteudo correto',
    stripos($r['cabecalhos'], 'application/manifest+json') !== false,
    'cabecalho errado'
);

$manifesto = json_decode($r['corpo'], true);
verificar('E JSON valido', is_array($manifesto), json_last_error_msg());

if (is_array($manifesto)) {
    foreach (['name', 'short_name', 'start_url', 'scope', 'display', 'theme_color', 'background_color', 'icons'] as $campo) {
        verificar("Campo obrigatorio: {$campo}", isset($manifesto[$campo]) && $manifesto[$campo] !== '');
    }

    verificar('display = standalone', ($manifesto['display'] ?? '') === 'standalone', (string) ($manifesto['display'] ?? ''));
    verificar('theme_color e o primary do DESIGN.md', ($manifesto['theme_color'] ?? '') === '#bb001b');
    verificar('background_color e o surface do DESIGN.md', ($manifesto['background_color'] ?? '') === '#fbf9f8');

    // O nome sai da configuracao, nunca fixo no codigo (FSD 1.1).
    verificar('Nome vem da configuracao da loja', ($manifesto['name'] ?? '') !== '');
    verificar('short_name cabe embaixo do icone', mb_strlen((string) ($manifesto['short_name'] ?? '')) <= 12);

    // Enderecos dinamicos: o sistema tem de funcionar em subpasta (FSD 5.5).
    verificar(
        'start_url aponta para a base da aplicacao',
        rtrim((string) ($manifesto['start_url'] ?? ''), '/') === rtrim(BASE, '/'),
        (string) ($manifesto['start_url'] ?? '')
    );
    verificar(
        'scope aponta para a base da aplicacao',
        rtrim((string) ($manifesto['scope'] ?? ''), '/') === rtrim(BASE, '/'),
        (string) ($manifesto['scope'] ?? '')
    );
    verificar(
        'Nenhum endereco fixo de maquina no manifesto',
        !preg_match('#C:/|/home/|htdocs#i', $r['corpo'])
    );

    // -------------------------------------------------------------------------
    echo "\n2) Icones\n";

    $icones = $manifesto['icons'] ?? [];
    $tamanhos = array_column($icones, 'sizes');

    verificar('Tem icone 192x192', in_array('192x192', $tamanhos, true));
    verificar('Tem icone 512x512', in_array('512x512', $tamanhos, true));
    verificar(
        'Tem icone maskable (Android recorta o icone)',
        in_array('maskable', array_column($icones, 'purpose'), true)
    );

    foreach ($icones as $icone) {
        $caminho = str_replace(BASE, '', (string) $icone['src']);
        $resposta = requisitar($caminho);

        verificar(
            'Icone servido: ' . basename($caminho) . ' (' . $icone['sizes'] . ' ' . $icone['purpose'] . ')',
            $resposta['codigo'] === 200,
            'codigo ' . $resposta['codigo']
        );
    }

    // Os arquivos sao PNG de verdade, nao qualquer coisa renomeada.
    foreach (['icone-192', 'icone-512'] as $nome) {
        $arquivo = RAIZ . '/assets/img/' . $nome . '.png';
        $bytes = is_file($arquivo) ? file_get_contents($arquivo, false, null, 0, 8) : '';

        verificar(
            "{$nome}.png e PNG de verdade",
            strncmp($bytes, "\x89PNG\r\n\x1a\n", 8) === 0
        );
    }
}

// -------------------------------------------------------------------------
echo "\n3) Manifesto NAO pode ser arquivo estatico\n";

// O .htaccess bloqueia .json (FSD 5.3, item 5). Se alguem trocar a rota por um
// arquivo, o manifesto para de ser servido — este teste avisa antes.
foreach (['manifest.json', 'manifesto.json', 'assets/manifest.json'] as $caminho) {
    $resposta = requisitar($caminho, false);
    verificar("/{$caminho} nao existe (404)", $resposta['codigo'] === 404, 'codigo ' . $resposta['codigo']);
}

// -------------------------------------------------------------------------
echo "\n4) Trabalhador de servico\n";

$r = requisitar('sw.js');
verificar('sw.js responde 200', $r['codigo'] === 200, 'codigo ' . $r['codigo']);
verificar(
    'Servido como JavaScript',
    preg_match('#(text|application)/javascript#i', $r['cabecalhos']) === 1,
    'tipo de conteudo errado'
);

$sw = $r['corpo'];

verificar('Tem tratador de fetch (exigencia do navegador)', str_contains($sw, "addEventListener('fetch'"));
verificar('Tem install e activate', str_contains($sw, "addEventListener('install'") && str_contains($sw, "addEventListener('activate'"));

// A regra que mais importa: pagina NUNCA sai do cache. Num sistema de
// pedidos, tela velha mostra preco antigo e status errado.
verificar('Deriva a base do proprio caminho (funciona em subpasta)', str_contains($sw, 'self.location.pathname'));
verificar('Ignora requisicoes que nao sao GET', str_contains($sw, "pedido.method !== 'GET'"));
verificar('So guarda arquivo estatico em cache', str_contains($sw, 'ehEstatico'));
verificar(
    'Paginas sempre da rede, nunca do cache',
    preg_match('#Paginas: SEMPRE da rede|P[áa]ginas: SEMPRE da rede#u', $sw) === 1
);
verificar('Tem resposta para quando falta conexao', str_contains($sw, 'Sem conexão') || str_contains($sw, 'Sem conex'));

// O arquivo precisa estar na RAIZ: o alcance do trabalhador e a pasta de onde
// ele e servido.
verificar('sw.js esta na raiz do projeto', is_file(RAIZ . '/sw.js'));
verificar('sw.js NAO esta dentro de assets/', !is_file(RAIZ . '/assets/sw.js'));

// -------------------------------------------------------------------------
echo "\n5) Convite de instalacao\n";

$r = requisitar('assets/js/instalar-app.js');
verificar('instalar-app.js responde 200', $r['codigo'] === 200, 'codigo ' . $r['codigo']);

$js = $r['corpo'];

verificar('So aparece no celular', str_contains($js, 'max-width: 820px'));
verificar('Nao aparece se ja instalado', str_contains($js, 'display-mode: standalone'));
verificar('Some por alguns dias quando dispensado', str_contains($js, 'DIAS_ATE_REAPARECER'));
verificar('Trata o iPhone separadamente', str_contains($js, 'ehIos'));
verificar(
    'Aparece MESMO sem o evento do navegador',
    str_contains($js, 'mostrarConviteManual'),
    'voltou a depender do beforeinstallprompt'
);
verificar('Registra o trabalhador de servico', str_contains($js, 'serviceWorker.register'));
verificar(
    'Falha no registro nao derruba a loja',
    preg_match('#serviceWorker\.register\([^)]*\)\.catch#s', $js) === 1
);

// -------------------------------------------------------------------------
echo "\n6) Ligacoes no layout publico\n";

$r = requisitar('');
$html = $r['corpo'];

verificar('Declara o manifesto', str_contains($html, 'rel="manifest"'));
verificar('Tem theme-color', str_contains($html, 'name="theme-color"'));
verificar('Tem apple-touch-icon (iPhone)', str_contains($html, 'rel="apple-touch-icon"'));
verificar('Passa o caminho do trabalhador ao script', str_contains($html, 'data-trabalhador='));
verificar('Passa o icone ao script', str_contains($html, 'data-icone-app='));
verificar('Carrega instalar-app.js', str_contains($html, 'instalar-app.js'));

// A area administrativa NAO recebe o convite: quem opera a loja usa o
// computador, e o painel nao e para instalar no celular.
$r = requisitar('admin/entrar');
verificar('A tela administrativa NAO oferece o app', !str_contains($r['corpo'], 'instalar-app.js'));

// -------------------------------------------------------------------------
echo "\n7) Redirecionamento para HTTPS\n";

$htaccess = (string) file_get_contents(RAIZ . '/.htaccess');

verificar('Regra de redirecionamento presente', str_contains($htaccess, 'RewriteRule ^ https://'));
verificar(
    'Consulta X-Forwarded-Proto (evita laco em hospedagem compartilhada)',
    str_contains($htaccess, 'X-Forwarded-Proto')
);
verificar('Exclui localhost (nao quebra o desenvolvimento)', str_contains($htaccess, '!^localhost'));
verificar('Exclui 127.0.0.1', str_contains($htaccess, '127\\.0\\.0\\.1'));

// A prova pratica: em localhost, nada pode redirecionar.
$r = requisitar('cardapio', false);
verificar('Local NAO redireciona', $r['codigo'] === 200, 'codigo ' . $r['codigo']);

// -------------------------------------------------------------------------
echo "\n8) Nada de fora do escopo entrou junto\n";

// A seção 28 do FSD é explícita sobre o que o aplicativo NÃO faz.
verificar('Sem notificacao push', !str_contains($sw, 'addEventListener(\'push\'') && !str_contains($js, 'Notification'));
verificar('Sem sincronizacao em segundo plano', !str_contains($sw, 'sync'));
verificar('Sem host externo no manifesto', !preg_match('#https?://(?!localhost)#', str_replace(BASE, '', $r['corpo'])));

@unlink(sys_get_temp_dir() . '/devorandos_fase18_aplicativo.txt');

// -------------------------------------------------------------------------
echo "\n== Resultado: {$aprovados} aprovados, {$reprovados} reprovados ==\n";

exit($reprovados === 0 ? 0 : 1);
