<?php
/**
 * Testes da Fase 16 — qualidade e compatibilidade.
 *
 * Cobre o que é verificável por máquina: os estados de tela, a aderência
 * estrutural ao DESIGN.md, a ausência de referência externa e de código de
 * depuração, e os itens de "Ausências" da seção 26.
 *
 * O que esta suíte NÃO cobre, e por isso é conferido no navegador: aparência,
 * hierarquia visual e comportamento em Firefox. Está dito no STATUS.
 */

declare(strict_types=1);

require __DIR__ . '/apoio.php';

$pdo = new PDO(
    'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET,
    DB_USER,
    DB_PASS,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

$aprovados = 0;
$reprovados = 0;

foreach (['cliente', 'admin', 'anonimo'] as $s) {
    @unlink(sys_get_temp_dir() . '/devorandos_fase16_qualidade_' . $s . '.txt');
}

$horariosOriginais = $pdo->query(
    'SELECT dia_semana, hora_inicio, hora_fim, ativo FROM horarios_funcionamento ORDER BY id'
)->fetchAll(PDO::FETCH_ASSOC);

register_shutdown_function(static function () use ($pdo, $horariosOriginais): void {
    try {
        $pdo->exec('UPDATE horarios_funcionamento SET ativo = 1');

        foreach ($horariosOriginais as $horario) {
            if ((int) $horario['ativo'] === 1) {
                continue;
            }

            $pdo->prepare(
                'UPDATE horarios_funcionamento SET ativo = 0
                  WHERE dia_semana = :d AND hora_inicio = :i AND hora_fim = :f'
            )->execute([':d' => $horario['dia_semana'], ':i' => $horario['hora_inicio'], ':f' => $horario['hora_fim']]);
        }
    } catch (Throwable $semBanco) {
        // Nada a fazer.
    }
});

function requisitar(string $sessao, string $rota, ?array $post = null, bool $seguir = true): array
{
    $arquivo = sys_get_temp_dir() . '/devorandos_fase16_qualidade_' . $sessao . '.txt';

    $ch = curl_init(BASE . $rota);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_COOKIEJAR      => $arquivo,
        CURLOPT_COOKIEFILE     => $arquivo,
        CURLOPT_FOLLOWLOCATION => $seguir,
        CURLOPT_USERAGENT      => 'Devorandos-Testes/1.0 (suite fase 16)',
    ]);

    if ($post !== null) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post));
    }

    $corpo = (string) curl_exec($ch);
    $codigo = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return ['codigo' => $codigo, 'corpo' => $corpo];
}

function token(string $sessao, string $rota): string
{
    $r = requisitar($sessao, $rota);

    return preg_match('/name="csrf_token" value="([^"]+)"/', $r['corpo'], $a) === 1 ? $a[1] : '';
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

/**
 * Todos os arquivos do projeto que são servidos ou executados.
 *
 * @return list<string>
 */
function arquivosDoProjeto(array $pastas, array $extensoes): array
{
    $encontrados = [];

    foreach ($pastas as $pasta) {
        $caminho = RAIZ . '/' . $pasta;

        if (!is_dir($caminho)) {
            continue;
        }

        $iterador = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($caminho));

        foreach ($iterador as $arquivo) {
            if (in_array($arquivo->getExtension(), $extensoes, true)) {
                $encontrados[] = $arquivo->getPathname();
            }
        }
    }

    return $encontrados;
}

echo "== Fase 16 — qualidade e compatibilidade ==\n\n";

requisitar('cliente', 'entrar', [
    'csrf_token' => token('cliente', 'entrar'),
    'email'      => 'maria.teste@exemplo.com.br',
    'senha'      => 'SenhaTeste123',
]);
requisitar('admin', 'admin/entrar', [
    'csrf_token' => token('admin', 'admin/entrar'),
    'email'      => 'teste.admin@exemplo.com.br',
    'senha'      => 'SenhaTeste123',
]);

// -------------------------------------------------------------------------
echo "1) Estado VAZIO\n";

$vazios = [
    'admin/logs/erros?de=2000-01-01&ate=2000-01-02'    => 'Nenhum erro nesse filtro',
    'admin/logs/seguranca?de=2000-01-01&ate=2000-01-02' => 'Nenhum evento nesse filtro',
    'admin/clientes?busca=zzz-inexistente-zzz'          => 'Nenhum cliente',
    'admin/pedidos?de=2000-01-01&ate=2000-01-02'        => 'Nenhum pedido',
    'admin/avaliacoes?de=2000-01-01&ate=2000-01-02'     => 'avaliação',
];

foreach ($vazios as $rota => $esperado) {
    $r = requisitar('admin', $rota);
    verificar(
        'Estado vazio em /' . strtok($rota, '?'),
        $r['codigo'] === 200 && stripos($r['corpo'], $esperado) !== false,
        'nao encontrou "' . $esperado . '"'
    );
}

// Estado vazio nunca é uma tela em branco: sempre explica o que fazer.
$r = requisitar('admin', 'admin/clientes?busca=zzz-inexistente-zzz');
verificar('Estado vazio nao e tela em branco', strlen(strip_tags($r['corpo'])) > 200);

// -------------------------------------------------------------------------
echo "\n2) Estado de SUCESSO\n";

$r = requisitar('admin', 'admin/categorias/salvar', [
    'csrf_token' => token('admin', 'admin/categorias/novo'),
    'id'         => '0',
    'nome'       => 'Categoria Qualidade F16',
    'ordem'      => '9',
    'ativo'      => '1',
]);
verificar('Mensagem de sucesso aparece', str_contains($r['corpo'], 'Categoria cadastrada'));
verificar('Com a classe de sucesso', str_contains($r['corpo'], 'aviso--sucesso'));

$categoriaId = (int) $pdo->query("SELECT id FROM categorias_produto WHERE nome = 'Categoria Qualidade F16'")->fetchColumn();

// -------------------------------------------------------------------------
echo "\n3) Estado de ERRO DE VALIDACAO\n";

$r = requisitar('admin', 'admin/categorias/salvar', [
    'csrf_token' => token('admin', 'admin/categorias/novo'),
    'id'         => '0',
    'nome'       => 'X',
    'ordem'      => 'nao-e-numero',
    'ativo'      => '1',
]);
verificar('Erro de validacao aparece no campo', str_contains($r['corpo'], 'campo__erro'));
verificar('Explica o que corrigir', str_contains($r['corpo'], 'pelo menos 2'));
verificar('O valor digitado nao se perde', str_contains($r['corpo'], 'value="X"'));

// -------------------------------------------------------------------------
echo "\n4) Estado SEM PERMISSAO\n";

$r = requisitar('cliente', 'admin/configuracoes', null, false);
verificar('Cliente na area do admin nao entra', $r['codigo'] !== 200, 'codigo ' . $r['codigo']);

$r = requisitar('anonimo', 'admin/logs/erros', null, false);
verificar('Visitante e mandado ao login', $r['codigo'] === 302, 'codigo ' . $r['codigo']);

$r = requisitar('anonimo', 'rota-que-nao-existe-f16', null, false);
verificar('Tela 404 tem texto proprio', $r['codigo'] === 404 && stripos($r['corpo'], 'não encontrada') !== false);
verificar('Tela 404 oferece caminho de volta', str_contains($r['corpo'], '<a '), 'sem link de saida');

// -------------------------------------------------------------------------
echo "\n5) Estado LOJA FECHADA\n";

$pdo->exec('UPDATE horarios_funcionamento SET ativo = 0');

$r = requisitar('anonimo', '');
verificar('Home avisa que esta fechada', stripos($r['corpo'], 'fechad') !== false);

$pdo->exec('UPDATE horarios_funcionamento SET ativo = 1');

$r = requisitar('anonimo', '');
verificar('Home avisa que esta aberta', stripos($r['corpo'], 'abert') !== false);

// -------------------------------------------------------------------------
echo "\n6) Estado CARREGANDO\n";

$r = requisitar('admin', 'admin/pedidos');
verificar('Painel tem regiao de estado', str_contains($r['corpo'], 'data-painel-estado'));
verificar('Com texto inicial legivel', str_contains($r['corpo'], 'Aguardando a próxima verificação'));
verificar('Anunciada a leitor de tela', str_contains($r['corpo'], 'aria-live="polite"'));

$r = requisitar('admin', 'admin/configuracoes');
verificar('Previa da comanda tem regiao de estado', str_contains($r['corpo'], 'id="previa-estado"'));

$js = (string) file_get_contents(RAIZ . '/assets/js/app.js');
verificar('O painel avisa enquanto verifica', str_contains($js, 'Verificando novos pedidos'));
verificar('E informa a hora da ultima verificacao', str_contains($js, 'Última verificação'));

$css = (string) file_get_contents(RAIZ . '/assets/css/app.css');
verificar(
    'A animacao respeita quem pediu menos movimento',
    str_contains($css, 'prefers-reduced-motion')
);

// -------------------------------------------------------------------------
echo "\n7) Nenhuma referencia externa em arquivo nenhum (FSD 3.2)\n";

$arquivos = arquivosDoProjeto(
    ['app', 'assets', 'config', 'database'],
    ['php', 'css', 'js', 'html']
);
$arquivos[] = RAIZ . '/index.php';

// O que importa é a REQUISIÇÃO externa, não a palavra "http" no arquivo. Os
// arquivos do Bootstrap trazem o site do projeto no cabeçalho de licença e o
// `sourceMappingURL` no rodapé — texto em comentário, que não busca nada. O
// teste procura o que de fato faria o navegador sair para fora: src, href,
// action, url() do CSS, @import e fetch.
$comExterno = [];
$permitidos = ['www.w3.org', 'localhost', 'wa.me'];

$padroes = [
    '#\b(?:src|href|action|data-src)\s*=\s*["\']https?://([a-z0-9.\-]+)#i',
    '#url\(\s*["\']?https?://([a-z0-9.\-]+)#i',
    '#@import\s+(?:url\()?["\']https?://([a-z0-9.\-]+)#i',
    '#\bfetch\(\s*["\']https?://([a-z0-9.\-]+)#i',
];

foreach ($arquivos as $arquivo) {
    $conteudo = (string) file_get_contents($arquivo);

    foreach ($padroes as $padrao) {
        if (preg_match_all($padrao, $conteudo, $achados) === 0) {
            continue;
        }

        foreach (array_unique($achados[1]) as $host) {
            if (!in_array(strtolower($host), $permitidos, true)) {
                $comExterno[] = basename($arquivo) . ' -> ' . $host;
            }
        }
    }
}

verificar(
    'Nenhuma requisicao a host externo em ' . count($arquivos) . ' arquivos',
    $comExterno === [],
    implode('; ', array_slice($comExterno, 0, 5))
);

// O mapa de código-fonte do Bootstrap aponta para um arquivo que não veio
// junto. Não é requisição externa, mas o navegador tenta buscá-lo e registra
// 404 no console — vale saber que está ali.
$mapasAusentes = [];

foreach (['assets/vendor/bootstrap/bootstrap.min.css', 'assets/vendor/bootstrap/bootstrap.bundle.min.js'] as $arquivo) {
    $conteudo = (string) file_get_contents(RAIZ . '/' . $arquivo);

    if (preg_match('#sourceMappingURL=([^\s*]+)#', $conteudo, $mapa) === 1) {
        if (!is_file(dirname(RAIZ . '/' . $arquivo) . '/' . $mapa[1])) {
            $mapasAusentes[] = basename($arquivo) . ' -> ' . $mapa[1];
        }
    }
}

verificar(
    'Nenhum mapa de codigo-fonte apontando para arquivo ausente',
    $mapasAusentes === [],
    implode('; ', $mapasAusentes)
);

// Bootstrap, icones e fontes servidos localmente.
$locais = [
    'assets/vendor/bootstrap/bootstrap.min.css',
    'assets/vendor/bootstrap/bootstrap.bundle.min.js',
    'assets/vendor/bootstrap-icons/bootstrap-icons.css',
    'assets/fonts/plus-jakarta-sans-latin.woff2',
    'assets/fonts/work-sans-latin.woff2',
];

foreach ($locais as $arquivo) {
    $r = requisitar('anonimo', $arquivo, null, false);
    verificar("Servido localmente: {$arquivo}", $r['codigo'] === 200, 'codigo ' . $r['codigo']);
}

// -------------------------------------------------------------------------
echo "\n8) Nenhum codigo de depuracao\n";

$depuracao = [];
$proibidos = ['var_dump(', 'print_r(', 'console.log(', 'console.debug(', 'xdebug_', 'phpinfo('];

foreach ($arquivos as $arquivo) {
    $conteudo = (string) file_get_contents($arquivo);

    foreach ($proibidos as $termo) {
        if (str_contains($conteudo, $termo)) {
            $depuracao[] = basename($arquivo) . ' -> ' . $termo;
        }
    }
}

verificar('Nenhuma chamada de depuracao no codigo', $depuracao === [], implode('; ', $depuracao));

// Nenhuma pagina renderizada solta aviso do PHP.
$paginas = ['', 'cardapio', 'entrar', 'carrinho', 'admin/pedidos', 'admin/configuracoes',
            'admin/logs/erros', 'admin/taxas', 'admin/horarios', 'meus-pedidos', 'minha-conta'];

foreach ($paginas as $pagina) {
    $sessao = str_starts_with($pagina, 'admin') ? 'admin' : 'cliente';
    $r = requisitar($sessao, $pagina);
    $sujeira = preg_match('/\b(Warning|Notice|Deprecated|Fatal error|Parse error):/', $r['corpo'], $m) === 1;

    verificar(
        'Sem aviso do PHP em /' . ($pagina === '' ? '(home)' : $pagina),
        !$sujeira,
        $m[0] ?? ''
    );
}

// -------------------------------------------------------------------------
echo "\n9) Estrutura das telas (DESIGN.md e acessibilidade)\n";

foreach (['', 'cardapio', 'admin/pedidos', 'admin/configuracoes'] as $pagina) {
    $sessao = str_starts_with($pagina, 'admin') ? 'admin' : 'cliente';
    $r = requisitar($sessao, $pagina);
    $nome = $pagina === '' ? '(home)' : $pagina;

    verificar("Idioma declarado em /{$nome}", str_contains($r['corpo'], 'lang="pt-BR"'));
    verificar("Viewport declarada em /{$nome}", str_contains($r['corpo'], 'name="viewport"'));

    // Ordem das folhas de estilo (CLAUDE.md e FSD 3.4).
    preg_match_all('#assets/(?:vendor/bootstrap/bootstrap\.min|vendor/bootstrap-icons/bootstrap-icons|css/tokens|css/app)\.css#', $r['corpo'], $folhas);
    $ordem = implode(' ', $folhas[0]);
    $esperada = 'assets/vendor/bootstrap/bootstrap.min.css assets/vendor/bootstrap-icons/bootstrap-icons.css assets/css/tokens.css assets/css/app.css';

    verificar("Ordem das folhas em /{$nome}", $ordem === $esperada, $ordem);

    verificar("Um unico H1 em /{$nome}", substr_count($r['corpo'], '<h1') === 1, (string) substr_count($r['corpo'], '<h1'));

    // Toda imagem tem texto alternativo.
    preg_match_all('/<img\b[^>]*>/i', $r['corpo'], $imagens);
    $semAlt = array_filter($imagens[0], static fn (string $tag): bool => stripos($tag, 'alt=') === false);
    verificar("Toda imagem tem alt em /{$nome}", $semAlt === [], implode(' ', $semAlt));
}

// Todo campo de formulário tem rótulo associado.
foreach (['entrar', 'admin/taxas/novo', 'admin/horarios', 'minha-conta'] as $pagina) {
    $sessao = str_starts_with($pagina, 'admin') ? 'admin' : 'cliente';
    $r = requisitar($sessao, $pagina);

    preg_match_all('/<(?:input|select|textarea)\b[^>]*>/i', $r['corpo'], $campos);
    preg_match_all('/<label[^>]*\bfor="([^"]+)"/i', $r['corpo'], $rotulos);
    $comRotulo = $rotulos[1] ?? [];

    // Campo DENTRO de um <label> também está associado — é a forma implícita,
    // igualmente válida, e é a que o projeto usa nas caixas de marcação.
    preg_match_all('#<label\b(?![^>]*\bfor=)[^>]*>(.*?)</label>#is', $r['corpo'], $envolvidos);
    $dentroDeRotulo = implode(' ', $envolvidos[1] ?? []);

    $semRotulo = [];

    foreach ($campos[0] as $campo) {
        // Campo escondido e botão não precisam de rótulo visível.
        if (preg_match('/type="(hidden|submit|button)"/i', $campo) === 1) {
            continue;
        }

        if (stripos($campo, 'aria-label') !== false) {
            continue;
        }

        if (str_contains($dentroDeRotulo, $campo)) {
            continue;
        }

        if (preg_match('/\bid="([^"]+)"/i', $campo, $id) !== 1 || !in_array($id[1], $comRotulo, true)) {
            $semRotulo[] = $campo;
        }
    }

    verificar(
        "Todo campo tem rotulo em /{$pagina}",
        $semRotulo === [],
        implode(' ', array_slice($semRotulo, 0, 2))
    );
}

// -------------------------------------------------------------------------
echo "\n10) Ausencias exigidas pela secao 26\n";

// Nenhuma exportação de dados na primeira versão.
$rotasArquivo = (string) file_get_contents(RAIZ . '/app/rotas.php');
verificar(
    'Nenhuma rota de exportacao declarada',
    !preg_match('/exportar|download|\.csv|\.pdf|excel/i', $rotasArquivo)
);

foreach (['exportar', 'admin/exportar', 'api', 'api/pedidos', 'admin/relatorios/csv'] as $rota) {
    $r = requisitar('admin', $rota, null, false);
    verificar("Rota /{$rota} nao existe", $r['codigo'] === 404, 'codigo ' . $r['codigo']);
}

// Fidelidade está fora de escopo (FSD 7) e não pode ter aparecido em tela.
$r = requisitar('cliente', 'minha-conta');
verificar(
    'Nenhum vestigio de fidelidade na area do cliente',
    !preg_match('/fidelidade|insígnia|insignia|pontos acumulados/i', $r['corpo'])
);

// Migrations continuam inacessíveis pelo navegador.
$r = requisitar('admin', 'database/migrar.php', null, false);
verificar('Executor de migrations inacessivel pela web', $r['codigo'] === 404, 'codigo ' . $r['codigo']);

// -------------------------------------------------------------------------
echo "\n-- Limpando os dados de teste --\n";

if ($categoriaId > 0) {
    $pdo->exec("DELETE FROM categorias_produto WHERE id = {$categoriaId}");
}

$pdo->exec("DELETE FROM logs_seguranca WHERE evento IN ('REGISTRO_EXCLUIDO','ACESSO_NEGADO','LOGIN_SUCESSO','LOGIN_INVALIDO')");
$pdo->exec('DELETE FROM logs_erro');

verificar(
    'Categoria de teste removida',
    (int) $pdo->query("SELECT COUNT(*) FROM categorias_produto WHERE nome = 'Categoria Qualidade F16'")->fetchColumn() === 0
);
verificar(
    'Horarios restaurados',
    (int) $pdo->query('SELECT COUNT(*) FROM horarios_funcionamento WHERE ativo = 1')->fetchColumn() > 0
);

foreach (['cliente', 'admin', 'anonimo'] as $s) {
    @unlink(sys_get_temp_dir() . '/devorandos_fase16_qualidade_' . $s . '.txt');
}

// -------------------------------------------------------------------------
echo "\n== Resultado: {$aprovados} aprovados, {$reprovados} reprovados ==\n";

exit($reprovados === 0 ? 0 : 1);
