<?php
/**
 * Testes da Fase 15 — revisão de segurança (FSD 24.9).
 *
 * Percorre os dez itens da lista EXERCITANDO cada um, não lendo o código.
 * Ler o código e concluir que "deve estar protegido" é exatamente o que esta
 * fase existe para não aceitar.
 *
 * Dois blocos mexem em coisa delicada e devolvem tudo ao lugar por
 * `register_shutdown_function`, para uma interrupção não deixar o sistema em
 * estado ruim:
 *   - o item 8 desliga APP_DEBUG no `config/config.php` para conferir o que
 *     o usuário vê em PRODUÇÃO;
 *   - o item 2 estoura o limite de tentativas de login.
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

foreach (['cliente', 'admin', 'anonimo', 'outro'] as $s) {
    @unlink(sys_get_temp_dir() . '/devorandos_fase15_seguranca_' . $s . '.txt');
}

$arquivoConfig = RAIZ . '/config/config.php';
$configOriginal = (string) file_get_contents($arquivoConfig);

// Rede de segurança: aconteça o que acontecer, a configuração volta ao que era
// e as tentativas de login são zeradas.
register_shutdown_function(static function () use ($arquivoConfig, $configOriginal, $pdo): void {
    if ((string) @file_get_contents($arquivoConfig) !== $configOriginal) {
        @file_put_contents($arquivoConfig, $configOriginal);
    }

    try {
        $pdo->exec("DELETE FROM tentativas_login WHERE email_informado LIKE '%exemplo.com.br'");
    } catch (Throwable $semBanco) {
        // Nada a fazer: o banco já não responde.
    }
});

function requisitar(string $sessao, string $rota, ?array $post = null, bool $seguir = true): array
{
    $arquivo = sys_get_temp_dir() . '/devorandos_fase15_seguranca_' . $sessao . '.txt';

    $ch = curl_init(BASE . $rota);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_COOKIEJAR      => $arquivo,
        CURLOPT_COOKIEFILE     => $arquivo,
        CURLOPT_FOLLOWLOCATION => $seguir,
        CURLOPT_HEADER         => true,
        CURLOPT_USERAGENT      => 'Devorandos-Testes/1.0 (suite fase 15)',
    ]);

    if ($post !== null) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post));
    }

    $resposta = (string) curl_exec($ch);
    $codigo = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $tamanhoCabecalho = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);

    return [
        'codigo'     => $codigo,
        'cabecalhos' => substr($resposta, 0, $tamanhoCabecalho),
        'corpo'      => substr($resposta, $tamanhoCabecalho),
    ];
}

/**
 * Envia um arquivo pelo formulário, como o navegador faria.
 */
function enviarArquivo(string $sessao, string $rota, array $campos, string $nomeCampo, string $caminho, string $tipoDeclarado): array
{
    $arquivo = sys_get_temp_dir() . '/devorandos_fase15_seguranca_' . $sessao . '.txt';

    $campos[$nomeCampo] = new CURLFile($caminho, $tipoDeclarado, basename($caminho));

    $ch = curl_init(BASE . $rota);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_COOKIEJAR      => $arquivo,
        CURLOPT_COOKIEFILE     => $arquivo,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $campos,
    ]);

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

function entrarComoCliente(): void
{
    requisitar('cliente', 'entrar', [
        'csrf_token' => token('cliente', 'entrar'),
        'email'      => 'maria.teste@exemplo.com.br',
        'senha'      => 'SenhaTeste123',
    ]);
}

function entrarComoAdmin(): void
{
    requisitar('admin', 'admin/entrar', [
        'csrf_token' => token('admin', 'admin/entrar'),
        'email'      => 'teste.admin@exemplo.com.br',
        'senha'      => 'SenhaTeste123',
    ]);
}

echo "== Fase 15 — revisao de seguranca (FSD 24.9) ==\n\n";

entrarComoCliente();
entrarComoAdmin();

$clienteId = (int) $pdo->query("SELECT id FROM usuarios WHERE email = 'maria.teste@exemplo.com.br'")->fetchColumn();
$adminId = (int) $pdo->query("SELECT id FROM usuarios WHERE email = 'teste.admin@exemplo.com.br'")->fetchColumn();

// -------------------------------------------------------------------------
echo "1) Protecao de todas as pastas internas\n";

$internos = [
    'config/', 'config/config.php', 'config/config.exemplo.php',
    'app/', 'app/rotas.php', 'app/Core/Banco.php', 'app/Models/Usuario.php',
    'database/', 'database/migrar.php', 'database/migrations/001_criar_tabela_usuarios.php',
    'storage/', 'storage/logs/erros-' . date('Y-m') . '.log',
    'testes/', 'testes/rodar.php', 'testes/apoio.php',
    'docs/', 'docs/FSD.md', 'docs/STATUS.md',
];

foreach ($internos as $caminho) {
    $r = requisitar('anonimo', $caminho, null, false);
    verificar("Nao serve /{$caminho}", $r['codigo'] === 404, 'codigo ' . $r['codigo']);
}

// A segunda barreira: o arquivo PHP interno recusa execucao direta mesmo se
// o .htaccess falhar. Todo arquivo interno declara APP_INICIADA.
$semGuarda = [];
$pastasInternas = ['app', 'config', 'database', 'testes'];

foreach ($pastasInternas as $pasta) {
    $iterador = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(RAIZ . '/' . $pasta));

    foreach ($iterador as $arquivo) {
        if ($arquivo->getExtension() !== 'php') {
            continue;
        }

        $conteudo = (string) file_get_contents($arquivo->getPathname());

        // As suítes de testes/ herdam a guarda de `apoio.php`, que recusa
        // execução fora da linha de comando antes de qualquer outra coisa.
        $temGuardaPropria = str_contains($conteudo, 'APP_INICIADA') || str_contains($conteudo, 'PHP_SAPI');
        $herdaGuarda = str_contains($conteudo, "require __DIR__ . '/apoio.php'");

        if (!$temGuardaPropria && !$herdaGuarda) {
            $semGuarda[] = str_replace(RAIZ, '', $arquivo->getPathname());
        }
    }
}

verificar(
    'Todo arquivo PHP interno tem guarda de acesso direto',
    $semGuarda === [],
    implode(', ', array_slice($semGuarda, 0, 5))
);

// As pastas publicas continuam publicas.
foreach (['assets/css/app.css', 'assets/js/app.js'] as $publico) {
    $r = requisitar('anonimo', $publico, null, false);
    verificar("Serve /{$publico}", $r['codigo'] === 200, 'codigo ' . $r['codigo']);
}

// -------------------------------------------------------------------------
echo "\n2) Bloqueio por tentativas de login\n";

$limite = (int) $pdo->query("SELECT valor FROM configuracoes WHERE chave = 'seguranca.limite_tentativas_login'")->fetchColumn();
$pdo->exec("DELETE FROM tentativas_login WHERE email_informado LIKE '%exemplo.com.br'");

for ($i = 0; $i < $limite; $i++) {
    requisitar('outro', 'entrar', [
        'csrf_token' => token('outro', 'entrar'),
        'email'      => 'maria.teste@exemplo.com.br',
        'senha'      => 'senha-errada-de-proposito',
    ]);
}

$r = requisitar('outro', 'entrar', [
    'csrf_token' => token('outro', 'entrar'),
    'email'      => 'maria.teste@exemplo.com.br',
    'senha'      => 'senha-errada-de-proposito',
]);
verificar('Depois do limite, a mensagem e de bloqueio', str_contains($r['corpo'], 'Muitas tentativas'));

// A prova de que o bloqueio vale de verdade: a senha CERTA tambem e recusada.
$r = requisitar('outro', 'entrar', [
    'csrf_token' => token('outro', 'entrar'),
    'email'      => 'maria.teste@exemplo.com.br',
    'senha'      => 'SenhaTeste123',
]);
verificar('Durante o bloqueio nem a senha certa entra', str_contains($r['corpo'], 'Muitas tentativas'));

verificar(
    'O bloqueio foi para o log de seguranca',
    (int) $pdo->query("SELECT COUNT(*) FROM logs_seguranca WHERE evento = 'LOGIN_BLOQUEIO_TENTATIVAS'")->fetchColumn() > 0
);
verificar(
    'A senha errada NAO foi gravada em lugar nenhum',
    (int) $pdo->query(
        "SELECT COUNT(*) FROM logs_seguranca WHERE descricao LIKE '%senha-errada-de-proposito%'"
    )->fetchColumn() === 0
);

$pdo->exec("DELETE FROM tentativas_login WHERE email_informado LIKE '%exemplo.com.br'");

$r = requisitar('outro', 'entrar', [
    'csrf_token' => token('outro', 'entrar'),
    'email'      => 'maria.teste@exemplo.com.br',
    'senha'      => 'SenhaTeste123',
]);
verificar('Zerada a contagem, o login volta a funcionar', !str_contains($r['corpo'], 'Muitas tentativas'));

// -------------------------------------------------------------------------
echo "\n3) CSRF em TODAS as rotas que alteram dados\n";

// A lista sai do próprio arquivo de rotas: assim uma rota POST nova entra no
// teste sozinha, em vez de depender de alguém lembrar de acrescentá-la aqui.
$rotasArquivo = (string) file_get_contents(RAIZ . '/app/rotas.php');
preg_match_all("/->post\('([^']+)'/", $rotasArquivo, $achadas);
$rotasPost = $achadas[1] ?? [];

verificar('Ha rotas POST declaradas para testar', count($rotasPost) > 20, (string) count($rotasPost));

$semProtecao = [];

foreach ($rotasPost as $rota) {
    // Sessão da área correspondente: sem ela a resposta seria o redirecionamento
    // do login, e o teste não chegaria a exercitar o CSRF.
    $sessao = str_starts_with($rota, 'admin/') ? 'admin' : 'cliente';
    $r = requisitar($sessao, $rota, ['id' => '1', 'x' => '1'], false);

    if ($r['codigo'] !== 403) {
        $semProtecao[] = $rota . ' (codigo ' . $r['codigo'] . ')';
    }
}

verificar(
    'Toda rota POST recusa sem token CSRF (' . count($rotasPost) . ' rotas)',
    $semProtecao === [],
    implode('; ', $semProtecao)
);

// Token de outra sessao nao serve.
$tokenAlheio = token('cliente', 'minha-conta');
$r = requisitar('admin', 'admin/configuracoes/salvar', ['csrf_token' => $tokenAlheio, 'loja_nome' => 'Invadida'], false);
verificar('Token de outra sessao e recusado', $r['codigo'] === 403, 'codigo ' . $r['codigo']);

// -------------------------------------------------------------------------
echo "\n4) Escape de conteudo do cliente\n";

$veneno = '<script>alert("xss")</script>';

$pdo->prepare(
    "INSERT INTO pedidos (usuario_id, tipo_entrega, status, forma_pagamento, situacao_pagamento,
        subtotal, valor_taxa_entrega, valor_total, tempo_estimado_min, observacao_geral,
        cliente_nome, cliente_telefone, criado_em, concluido_em)
     VALUES (:u, 'retirada', 'retirado', 'dinheiro', 'confirmado', 20.00, 0.00, 20.00, 45, :obs,
        :nome, '51999990000', :c, :c2)"
)->execute([
    ':u' => $clienteId, ':obs' => $veneno, ':nome' => 'Cliente ' . $veneno,
    ':c' => date('Y-m-d H:i:s'), ':c2' => date('Y-m-d H:i:s'),
]);
$pedidoVenenoso = (int) $pdo->lastInsertId();

$produtoId = (int) $pdo->query(
    'SELECT id FROM produtos WHERE excluido_em IS NULL ORDER BY id LIMIT 1'
)->fetchColumn();

$pdo->prepare(
    'INSERT INTO pedido_itens (pedido_id, produto_id, produto_nome, preco_unitario, quantidade, subtotal_item, observacao_item)
     VALUES (:p, :prod, :n, 20.00, 1, 20.00, :obs)'
)->execute([
    ':p' => $pedidoVenenoso, ':prod' => $produtoId,
    ':n' => 'Produto ' . $veneno, ':obs' => $veneno,
]);

$pdo->prepare(
    'INSERT INTO avaliacoes_pedido (pedido_id, usuario_id, nota, comentario, criado_em)
     VALUES (:p, :u, 3, :c, :d)'
)->execute([':p' => $pedidoVenenoso, ':u' => $clienteId, ':c' => $veneno, ':d' => date('Y-m-d H:i:s')]);

$telas = [
    'admin/pedidos'                            => 'painel de pedidos',
    'admin/pedidos/detalhe?id=' . $pedidoVenenoso => 'detalhe do pedido',
    'admin/pedidos/comanda?id=' . $pedidoVenenoso => 'comanda',
    'admin/avaliacoes'                         => 'avaliacoes',
    'admin/clientes'                           => 'lista de clientes',
];

foreach ($telas as $rota => $nome) {
    $r = requisitar('admin', $rota);
    verificar("Escapa na {$nome}", !str_contains($r['corpo'], $veneno), 'script cru encontrado');
}

foreach (['meus-pedidos' => 'meus pedidos', 'meus-pedidos/detalhe?pedido=' . $pedidoVenenoso => 'detalhe do cliente'] as $rota => $nome) {
    $r = requisitar('cliente', $rota);
    verificar("Escapa em {$nome}", !str_contains($r['corpo'], $veneno), 'script cru encontrado');
}

// -------------------------------------------------------------------------
echo "\n5) Validacao do tipo REAL do arquivo no upload\n";

$pasta = sys_get_temp_dir();
$php = $pasta . '/devorandos_falso.jpg';
file_put_contents($php, "<?php echo 'invadido'; ?>\n");

$pngReal = $pasta . '/devorandos_real.png';
file_put_contents($pngReal, base64_decode(
    'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='
));

$antes = (int) $pdo->query('SELECT COUNT(*) FROM banners WHERE excluido_em IS NULL')->fetchColumn();
$csrfBanner = token('admin', 'admin/banners/novo');

// PHP disfarçado de JPG, com o tipo declarado mentindo no formulário.
$r = enviarArquivo('admin', 'admin/banners/salvar', [
    'csrf_token' => $csrfBanner, 'id' => '0', 'titulo' => 'Banner malicioso', 'ordem' => '0', 'ativo' => '1',
], 'imagem', $php, 'image/jpeg');

verificar('PHP disfarcado de JPG e recusado', str_contains($r['corpo'], 'JPG') || str_contains($r['corpo'], 'imagem'));
verificar(
    'E nenhum banner foi criado',
    (int) $pdo->query('SELECT COUNT(*) FROM banners WHERE excluido_em IS NULL')->fetchColumn() === $antes
);

$sobrou = glob(RAIZ . '/uploads/banners/*.jpg') ?: [];
$comPhp = array_filter($sobrou, static fn (string $a): bool => str_contains((string) file_get_contents($a), '<?php'));
verificar('Nenhum arquivo com codigo PHP ficou em uploads/', $comPhp === [], implode(', ', $comPhp));

// A imagem de verdade passa: a validação não pode barrar o uso legítimo.
$r = enviarArquivo('admin', 'admin/banners/salvar', [
    'csrf_token' => token('admin', 'admin/banners/novo'), 'id' => '0',
    'titulo' => 'Banner legitimo F15', 'ordem' => '0', 'ativo' => '1',
], 'imagem', $pngReal, 'image/png');

$banner = $pdo->query("SELECT * FROM banners WHERE titulo = 'Banner legitimo F15' AND excluido_em IS NULL")
    ->fetch(PDO::FETCH_ASSOC);

verificar('PNG de verdade e aceito', $banner !== false);
verificar(
    'O nome do arquivo foi gerado pelo sistema',
    $banner !== false && !str_contains((string) $banner['imagem_arquivo'], 'devorandos_real'),
    (string) ($banner['imagem_arquivo'] ?? '')
);

// Execucao de script bloqueada em uploads/ por .htaccess.
file_put_contents(RAIZ . '/uploads/banners/teste-execucao-f15.php', "<?php echo 'EXECUTOU'; ?>");
$r = requisitar('anonimo', 'uploads/banners/teste-execucao-f15.php', null, false);
verificar(
    'PHP dentro de uploads/ NAO executa',
    !str_contains($r['corpo'], 'EXECUTOU'),
    'codigo ' . $r['codigo'] . ' — o script rodou'
);
@unlink(RAIZ . '/uploads/banners/teste-execucao-f15.php');

@unlink($php);
@unlink($pngReal);

// -------------------------------------------------------------------------
echo "\n6) Propriedade do registro ao trocar o identificador na URL\n";

// Registros do administrador, que a cliente vai tentar alcançar.
$pdo->prepare(
    "INSERT INTO pedidos (usuario_id, tipo_entrega, status, forma_pagamento, situacao_pagamento,
        subtotal, valor_taxa_entrega, valor_total, tempo_estimado_min, cliente_nome, cliente_telefone, criado_em)
     VALUES (:u, 'retirada', 'recebido', 'dinheiro', 'pendente', 10.00, 0.00, 10.00, 45,
        'Dono do Registro', '51900000000', :c)"
)->execute([':u' => $adminId, ':c' => date('Y-m-d H:i:s')]);
$pedidoAlheio = (int) $pdo->lastInsertId();

$taxaId = (int) $pdo->query('SELECT id FROM taxas_entrega WHERE ativo = 1 ORDER BY id LIMIT 1')->fetchColumn();
$pdo->prepare(
    'INSERT INTO enderecos (usuario_id, taxa_entrega_id, logradouro, numero, principal, criado_em, criado_por)
     VALUES (:u, :t, :l, :n, 0, :c, :u2)'
)->execute([
    ':u' => $adminId, ':t' => $taxaId, ':l' => 'Rua do Outro', ':n' => '1',
    ':c' => date('Y-m-d H:i:s'), ':u2' => $adminId,
]);
$enderecoAlheio = (int) $pdo->lastInsertId();

$trocas = [
    'meus-pedidos/detalhe?pedido=' . $pedidoAlheio  => 'detalhe de pedido alheio',
    'meus-pedidos/avaliar?pedido=' . $pedidoAlheio  => 'avaliacao de pedido alheio',
    'meus-enderecos/editar?id=' . $enderecoAlheio   => 'edicao de endereco alheio',
];

foreach ($trocas as $rota => $nome) {
    $r = requisitar('cliente', $rota, null, false);
    verificar(ucfirst($nome) . ' responde 404', $r['codigo'] === 404, 'codigo ' . $r['codigo']);
}

// A resposta é 404 e não 403: 403 confirmaria que o identificador existe.
$r = requisitar('cliente', 'meus-pedidos/detalhe?pedido=' . $pedidoAlheio, null, false);
verificar('Registro alheio nao responde 403 (nao confirma a existencia)', $r['codigo'] !== 403);

foreach ([
    'meus-enderecos/excluir'   => $enderecoAlheio,
    'meus-enderecos/principal' => $enderecoAlheio,
] as $rota => $id) {
    $r = requisitar('cliente', $rota, [
        'csrf_token' => token('cliente', 'meus-enderecos'), 'id' => (string) $id,
    ], false);
    verificar("POST em /{$rota} com id alheio nao passa", $r['codigo'] === 404, 'codigo ' . $r['codigo']);
}

verificar(
    'Endereco alheio continua intacto',
    $pdo->query("SELECT excluido_em FROM enderecos WHERE id = {$enderecoAlheio}")->fetchColumn() === null
);
verificar(
    'A tentativa virou evento no log de seguranca',
    (int) $pdo->query(
        "SELECT COUNT(*) FROM logs_seguranca WHERE evento = 'ACESSO_NEGADO' AND entidade = 'enderecos'"
    )->fetchColumn() > 0
);

// -------------------------------------------------------------------------
echo "\n7) Bloqueio de cliente encerra a sessao na requisicao seguinte\n";

$r = requisitar('cliente', 'minha-conta');
verificar('Cliente autenticado antes do bloqueio', str_contains($r['corpo'], 'Maria Teste'));

requisitar('admin', 'admin/clientes/bloqueio', [
    'csrf_token' => token('admin', 'admin/clientes/detalhe?id=' . $clienteId),
    'id'         => (string) $clienteId,
]);

verificar(
    'Cliente marcado como bloqueado',
    $pdo->query("SELECT situacao FROM usuarios WHERE id = {$clienteId}")->fetchColumn() === 'bloqueado'
);

$r = requisitar('cliente', 'minha-conta', null, false);
verificar('A sessao ja aberta cai na requisicao seguinte', $r['codigo'] === 302, 'codigo ' . $r['codigo']);

$r = requisitar('outro', 'entrar', [
    'csrf_token' => token('outro', 'entrar'),
    'email'      => 'maria.teste@exemplo.com.br',
    'senha'      => 'SenhaTeste123',
]);
verificar('Bloqueado nao consegue entrar de novo', !str_contains($r['corpo'], 'Maria Teste'));

requisitar('admin', 'admin/clientes/bloqueio', [
    'csrf_token' => token('admin', 'admin/clientes/detalhe?id=' . $clienteId),
    'id'         => (string) $clienteId,
]);
verificar(
    'Desbloqueado volta ao normal',
    $pdo->query("SELECT situacao FROM usuarios WHERE id = {$clienteId}")->fetchColumn() === 'ativo'
);

$pdo->exec("DELETE FROM tentativas_login WHERE email_informado LIKE '%exemplo.com.br'");
entrarComoCliente();

// -------------------------------------------------------------------------
echo "\n8) Nenhuma mensagem de erro com detalhe tecnico\n";

// 404 e 403 sao respostas previstas e ja precisam ser genericas em qualquer
// ambiente.
$r = requisitar('anonimo', 'rota-inventada-' . time(), null, false);
verificar('404 nao expoe caminho de arquivo', !str_contains($r['corpo'], 'C:\\xampp'));
verificar('404 nao expoe nome de tabela', !preg_match('/\b(SELECT|INSERT|UPDATE)\b/i', $r['corpo']));

// Agora o 500 EM PRODUCAO. Como APP_DEBUG e APP_ENV moram no arquivo de
// configuracao, o teste altera o arquivo, mede, e devolve o original. E o
// unico jeito de conferir na pratica o que o usuario final veria.
$configProducao = str_replace(
    ["define('APP_DEBUG', true)", "define('APP_ENV', 'desenvolvimento')"],
    ["define('APP_DEBUG', false)", "define('APP_ENV', 'producao')"],
    $configOriginal
);

verificar('Configuracao de producao foi montada', $configProducao !== $configOriginal);

file_put_contents($arquivoConfig, $configProducao);

// Erro real: a tabela some e a consulta falha.
$pdo->exec('RENAME TABLE `banners` TO `banners_oculta_f15`');
$r = requisitar('admin', 'admin/banners', null, false);
$pdo->exec('RENAME TABLE `banners_oculta_f15` TO `banners`');

file_put_contents($arquivoConfig, $configOriginal);

verificar('Erro forcado responde 500', $r['codigo'] === 500, 'codigo ' . $r['codigo']);
verificar('Em producao, mensagem generica', str_contains($r['corpo'], 'Ocorreu um erro inesperado'));
verificar('Em producao NAO expoe caminho de arquivo', !str_contains($r['corpo'], 'C:\\xampp'), 'caminho vazado');
verificar('Em producao NAO expoe SQL', !str_contains($r['corpo'], 'SELECT'), 'SQL vazado');
verificar('Em producao NAO expoe nome de tabela', !str_contains($r['corpo'], 'banners_oculta_f15'), 'tabela vazada');
verificar('Em producao NAO expoe pilha de chamadas', !str_contains($r['corpo'], '#0 '), 'pilha vazada');
verificar('Mas oferece o codigo de referencia', str_contains($r['corpo'], 'Código de referência'));

verificar(
    'A configuracao original foi restaurada',
    (string) file_get_contents($arquivoConfig) === $configOriginal
);

// O erro continua sendo registrado internamente, com o detalhe todo.
$ultimo = $pdo->query('SELECT * FROM logs_erro ORDER BY id DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC);
verificar('O detalhe tecnico foi para o log interno', ($ultimo['arquivo'] ?? '') !== '' && ($ultimo['pilha'] ?? '') !== '');

// -------------------------------------------------------------------------
echo "\n9) config/config.php fora do versionamento e inacessivel\n";

$r = requisitar('anonimo', 'config/config.php', null, false);
verificar('Nao e servido pela web', $r['codigo'] === 404, 'codigo ' . $r['codigo']);
verificar('E o conteudo nao vaza', !str_contains($r['corpo'], 'DB_PASS'));

$saida = [];
exec('git -C "' . RAIZ . '" check-ignore config/config.php 2>&1', $saida, $codigo);
verificar('Esta no .gitignore', $codigo === 0, implode(' ', $saida));

$saida = [];
exec('git -C "' . RAIZ . '" ls-files config/ 2>&1', $saida);
$versionados = implode(' ', $saida);
verificar('Nao esta versionado', !str_contains($versionados, 'config/config.php'), $versionados);
verificar('Mas o modelo de exemplo esta', str_contains($versionados, 'config/config.exemplo.php'), $versionados);

$exemplo = (string) file_get_contents(RAIZ . '/config/config.exemplo.php');
verificar(
    'O modelo de exemplo nao tem credencial de verdade',
    !str_contains($exemplo, DB_PASS === '' ? '@@nunca@@' : DB_PASS)
);

// -------------------------------------------------------------------------
echo "\n10) Cabecalhos HTTP de seguranca\n";

$exigidos = [
    'X-Content-Type-Options: nosniff',
    'X-Frame-Options: SAMEORIGIN',
    'Referrer-Policy: strict-origin-when-cross-origin',
];

$paginas = ['', 'cardapio', 'entrar', 'admin/entrar', 'assets/css/app.css', 'rota-inventada-para-404'];

foreach ($paginas as $pagina) {
    $r = requisitar('anonimo', $pagina, null, false);
    $faltando = [];

    foreach ($exigidos as $cabecalho) {
        if (stripos($r['cabecalhos'], $cabecalho) === false) {
            $faltando[] = explode(':', $cabecalho)[0];
        }
    }

    verificar(
        'Cabecalhos presentes em /' . ($pagina === '' ? '(home)' : $pagina),
        $faltando === [],
        'faltando: ' . implode(', ', $faltando)
    );
}

// -------------------------------------------------------------------------
echo "\n-- Limpando os dados de teste --\n";

$pdo->exec("DELETE FROM avaliacoes_pedido WHERE pedido_id = {$pedidoVenenoso}");
$pdo->exec("DELETE FROM pedido_itens WHERE pedido_id = {$pedidoVenenoso}");
$pdo->exec("DELETE FROM pedidos WHERE id IN ({$pedidoVenenoso}, {$pedidoAlheio})");
$pdo->exec("DELETE FROM enderecos WHERE id = {$enderecoAlheio}");
// O arquivo enviado também sai: a suíte limpa o que criou, inclusive em disco.
if ($banner !== false && (string) $banner['imagem_arquivo'] !== '') {
    @unlink(RAIZ . '/uploads/banners/' . (string) $banner['imagem_arquivo']);
}

$pdo->exec("DELETE FROM banners WHERE titulo = 'Banner legitimo F15'");
$pdo->exec("DELETE FROM tentativas_login WHERE email_informado LIKE '%exemplo.com.br'");
$pdo->exec("DELETE FROM logs_seguranca WHERE evento IN ('ACESSO_NEGADO','LOGIN_BLOQUEIO_TENTATIVAS','CLIENTE_BLOQUEADO','CLIENTE_DESBLOQUEADO','LOGIN_INVALIDO')");
$pdo->exec('DELETE FROM logs_erro');

verificar(
    'Configuracao intacta ao final',
    (string) file_get_contents($arquivoConfig) === $configOriginal
);
verificar(
    'Nenhuma tabela ficou renomeada',
    (int) $pdo->query(
        "SELECT COUNT(*) FROM information_schema.tables
          WHERE table_schema = DATABASE() AND table_name LIKE '%_oculta_f15'"
    )->fetchColumn() === 0
);
verificar(
    'Cliente de teste ativa',
    $pdo->query("SELECT situacao FROM usuarios WHERE id = {$clienteId}")->fetchColumn() === 'ativo'
);

foreach (['cliente', 'admin', 'anonimo', 'outro'] as $s) {
    @unlink(sys_get_temp_dir() . '/devorandos_fase15_seguranca_' . $s . '.txt');
}

// -------------------------------------------------------------------------
echo "\n== Resultado: {$aprovados} aprovados, {$reprovados} reprovados ==\n";

exit($reprovados === 0 ? 0 : 1);
