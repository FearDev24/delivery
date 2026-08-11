<?php
/**
 * Testes da Fase 14 — log de erros em banco, contingência em arquivo e tela A20.
 *
 * Esta suíte precisa de erros DE VERDADE para testar o tratador. Ela os provoca
 * renomeando temporariamente uma tabela que a aplicação consulta: a consulta
 * falha, o PDO lança, e o erro percorre exatamente o caminho que percorreria em
 * produção. Nada de exceção encenada.
 *
 * As tabelas são devolvidas ao lugar por `register_shutdown_function`, de modo
 * que uma interrupção no meio não deixe o sistema quebrado.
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
    @unlink(sys_get_temp_dir() . '/devorandos_fase14_logs_' . $s . '.txt');
}

$pdo->exec('DELETE FROM logs_erro');
$pdo->exec('ALTER TABLE logs_erro AUTO_INCREMENT = 1');

$arquivoContingencia = rtrim(LOG_ARQUIVO_DIR, '/\\') . '/erros-' . date('Y-m') . '.log';

/**
 * Devolve qualquer tabela renomeada ao nome original, aconteça o que
 * acontecer. Sem isto, uma falha no meio da suíte deixaria o sistema quebrado.
 */
$renomeadas = [];

register_shutdown_function(static function () use (&$renomeadas, $pdo): void {
    foreach ($renomeadas as $original => $temporaria) {
        try {
            $pdo->exec("RENAME TABLE `{$temporaria}` TO `{$original}`");
        } catch (Throwable $jaEstaNoLugar) {
            // Já foi devolvida no curso normal da suíte.
        }
    }
});

function esconderTabela(string $tabela): void
{
    global $pdo, $renomeadas;

    $temporaria = $tabela . '_oculta_f14';
    $pdo->exec("RENAME TABLE `{$tabela}` TO `{$temporaria}`");
    $renomeadas[$tabela] = $temporaria;
}

function devolverTabela(string $tabela): void
{
    global $pdo, $renomeadas;

    if (!isset($renomeadas[$tabela])) {
        return;
    }

    $pdo->exec("RENAME TABLE `{$renomeadas[$tabela]}` TO `{$tabela}`");
    unset($renomeadas[$tabela]);
}

function requisitar(string $sessao, string $rota, ?array $post = null, bool $seguir = true): array
{
    $arquivo = sys_get_temp_dir() . '/devorandos_fase14_logs_' . $sessao . '.txt';

    $ch = curl_init(BASE . $rota);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_COOKIEJAR      => $arquivo,
        CURLOPT_COOKIEFILE     => $arquivo,
        CURLOPT_FOLLOWLOCATION => $seguir,
        // O cURL não manda User-Agent por padrão, e o log grava esse campo.
        // Sem isto o teste do campo "navegador" mediria uma limitação da
        // ferramenta, não o comportamento do sistema.
        CURLOPT_USERAGENT      => 'Devorandos-Testes/1.0 (suite fase 14)',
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

echo "== Testes da Fase 14 ==\n\n";

// -------------------------------------------------------------------------
echo "0) Protecao das rotas\n";

$rotas = ['admin/logs', 'admin/logs/erros', 'admin/logs/seguranca', 'admin/logs/erro', 'admin/logs/evento'];

foreach ($rotas as $rota) {
    $r = requisitar('anonimo', $rota, null, false);
    verificar("Visitante nao acessa /{$rota}", $r['codigo'] === 302, 'codigo ' . $r['codigo']);
}

requisitar('cliente', 'entrar', [
    'csrf_token' => token('cliente', 'entrar'),
    'email'      => 'maria.teste@exemplo.com.br',
    'senha'      => 'SenhaTeste123',
]);

foreach (['admin/logs/erros', 'admin/logs/seguranca'] as $rota) {
    $r = requisitar('cliente', $rota, null, false);
    verificar("Cliente nao acessa /{$rota}", $r['codigo'] !== 200, 'codigo ' . $r['codigo']);
}

// A tela é somente leitura: não existe rota POST para log (FSD 19.2).
foreach (['admin/logs/excluir', 'admin/logs/erros/excluir'] as $rota) {
    $r = requisitar('anonimo', $rota, ['x' => '1'], false);
    verificar("Rota de exclusao /{$rota} NAO existe", $r['codigo'] === 404, 'codigo ' . $r['codigo']);
}

requisitar('admin', 'admin/entrar', [
    'csrf_token' => token('admin', 'admin/entrar'),
    'email'      => 'teste.admin@exemplo.com.br',
    'senha'      => 'SenhaTeste123',
]);

$adminId = (int) $pdo->query("SELECT id FROM usuarios WHERE email = 'teste.admin@exemplo.com.br'")->fetchColumn();

// -------------------------------------------------------------------------
echo "\n1) Erro real gravado no banco\n";

// Erro de verdade: a tabela some e a consulta do controller falha.
esconderTabela('banners');
$r = requisitar('admin', 'admin/banners');
devolverTabela('banners');

verificar('Erro forcado responde 500', $r['codigo'] === 500, 'codigo ' . $r['codigo']);

$registro = $pdo->query('SELECT * FROM logs_erro ORDER BY id DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC);

verificar('Gravou no banco', $registro !== false);
verificar('Nivel "erro"', ($registro['nivel'] ?? '') === 'erro', (string) ($registro['nivel'] ?? ''));
verificar('Mensagem preenchida', ($registro['mensagem'] ?? '') !== '');
verificar('Arquivo e linha de origem', ($registro['arquivo'] ?? '') !== '' && (int) ($registro['linha'] ?? 0) > 0);
verificar('Pilha de chamadas', ($registro['pilha'] ?? '') !== '');
verificar('Rota acessada', ($registro['rota'] ?? '') === 'admin/banners', (string) ($registro['rota'] ?? ''));
verificar('Metodo HTTP', ($registro['metodo_http'] ?? '') === 'GET', (string) ($registro['metodo_http'] ?? ''));
verificar('Usuario da sessao', (int) ($registro['usuario_id'] ?? 0) === $adminId, (string) ($registro['usuario_id'] ?? 'nenhum'));
verificar('IP', ($registro['ip'] ?? '') !== '');
verificar('Navegador', ($registro['navegador'] ?? '') !== '');
verificar('Data e hora', ($registro['ocorrido_em'] ?? '') !== '');

$idErro = (int) ($registro['id'] ?? 0);

// -------------------------------------------------------------------------
echo "\n2) O que o usuario ve (FSD 19.1 e 24.9)\n";

verificar('Mensagem generica na tela', str_contains($r['corpo'], 'Ocorreu um erro inesperado'));
verificar(
    'Referencia e o identificador do registro',
    str_contains($r['corpo'], 'E' . $idErro),
    'esperava E' . $idErro
);
verificar('Nao expoe nome de tabela na mensagem ao usuario', !str_contains($r['corpo'], 'banners_oculta_f14'));

// A pilha nunca guarda argumento de chamada: senha e token não entram em log.
verificar(
    'Pilha gravada sem argumentos das chamadas',
    !str_contains((string) $registro['pilha'], 'SenhaTeste123'),
    'senha encontrada na pilha'
);

// -------------------------------------------------------------------------
echo "\n3) Contingencia em arquivo com o banco indisponivel\n";

$tamanhoAntes = file_exists($arquivoContingencia) ? filesize($arquivoContingencia) : 0;
$registrosAntes = (int) $pdo->query('SELECT COUNT(*) FROM logs_erro')->fetchColumn();

// Agora a PRÓPRIA tabela de log some junto: é o caso do FSD 19.1, o erro que
// não consegue ser registrado no banco.
esconderTabela('banners');
esconderTabela('logs_erro');
$r = requisitar('admin', 'admin/banners');
devolverTabela('logs_erro');
devolverTabela('banners');

clearstatcache();
$conteudo = file_exists($arquivoContingencia) ? (string) file_get_contents($arquivoContingencia) : '';

verificar('Continua respondendo 500', $r['codigo'] === 500, 'codigo ' . $r['codigo']);
verificar(
    'Arquivo de contingencia cresceu',
    filesize($arquivoContingencia) > $tamanhoAntes,
    'antes ' . $tamanhoAntes . ', agora ' . filesize($arquivoContingencia)
);
verificar(
    'Nenhum registro novo no banco',
    (int) $pdo->query('SELECT COUNT(*) FROM logs_erro')->fetchColumn() === $registrosAntes
);

preg_match('/Código de referência:\s*<strong>(A[0-9A-F]+)<\/strong>/u', $r['corpo'], $ref);
$referenciaArquivo = $ref[1] ?? '';

verificar('Referencia da contingencia comeca com A', $referenciaArquivo !== '', 'nao encontrada na tela');
verificar(
    'A mesma referencia esta no arquivo',
    $referenciaArquivo !== '' && str_contains($conteudo, $referenciaArquivo),
    $referenciaArquivo
);
verificar('Arquivo registra a rota', str_contains($conteudo, 'rota: admin/banners'));
verificar('Arquivo registra o nivel', str_contains($conteudo, 'nivel: erro'));
verificar('Arquivo NAO guarda senha', !str_contains($conteudo, 'SenhaTeste123'));

// O arquivo de contingência não é servido pela web (FSD 19.1).
$r = requisitar('anonimo', 'storage/logs/erros-' . date('Y-m') . '.log', null, false);
verificar('Arquivo de log nao e acessivel pela web', $r['codigo'] === 404, 'codigo ' . $r['codigo']);

// -------------------------------------------------------------------------
echo "\n4) 404 e 403 NAO entram no log de erros\n";

$antes = (int) $pdo->query('SELECT COUNT(*) FROM logs_erro')->fetchColumn();

$r = requisitar('admin', 'rota-que-nao-existe', null, false);
verificar('Rota inexistente responde 404', $r['codigo'] === 404, 'codigo ' . $r['codigo']);
verificar('404 nao mostra codigo de referencia', !str_contains($r['corpo'], 'Código de referência'));

$r = requisitar('cliente', 'admin/logs/erros', null, false);
verificar('Cliente na area do admin nao gera erro 500', $r['codigo'] !== 500, 'codigo ' . $r['codigo']);

verificar(
    'Nenhum deles virou registro de erro',
    (int) $pdo->query('SELECT COUNT(*) FROM logs_erro')->fetchColumn() === $antes,
    'antes ' . $antes . ', agora ' . $pdo->query('SELECT COUNT(*) FROM logs_erro')->fetchColumn()
);

// O acesso negado VAI para o log de segurança (FSD 19.2) — mas só quando há
// violação de verdade. Cliente sem sessão de administrador é apenas mandado
// ao login, e isso não é violação nenhuma.
$pdo->prepare(
    "INSERT INTO pedidos (usuario_id, tipo_entrega, status, forma_pagamento, situacao_pagamento,
        subtotal, valor_taxa_entrega, valor_total, tempo_estimado_min, cliente_nome, cliente_telefone, criado_em)
     VALUES (:u, 'retirada', 'recebido', 'dinheiro', 'pendente', 10.00, 0.00, 10.00, 45,
        'Dono do Pedido', '51900000000', :c)"
)->execute([':u' => $adminId, ':c' => date('Y-m-d H:i:s')]);
$pedidoAlheio = (int) $pdo->lastInsertId();

$r = requisitar('cliente', 'meus-pedidos/detalhe?pedido=' . $pedidoAlheio, null, false);
verificar('Pedido de outro usuario responde 404', $r['codigo'] === 404, 'codigo ' . $r['codigo']);

// Identificador que não existe também dá 404, mas NÃO vira evento: link velho
// não é tentativa de invasão, e registrá-lo esconderia a tentativa de verdade.
$eventosAntes = (int) $pdo->query("SELECT COUNT(*) FROM logs_seguranca WHERE evento = 'ACESSO_NEGADO'")->fetchColumn();
requisitar('cliente', 'meus-pedidos/detalhe?pedido=999999', null, false);
verificar(
    'Pedido inexistente NAO vira evento de acesso negado',
    (int) $pdo->query("SELECT COUNT(*) FROM logs_seguranca WHERE evento = 'ACESSO_NEGADO'")->fetchColumn() === $eventosAntes
);

verificar(
    'Acesso a registro alheio foi para o log de seguranca',
    (int) $pdo->query("SELECT COUNT(*) FROM logs_seguranca WHERE evento = 'ACESSO_NEGADO'")->fetchColumn() > 0
);
// O filtro precisa da entidade: só o identificador não basta, porque o mesmo
// número existe em tabelas diferentes e a contagem daria falso negativo.
verificar(
    'O log aponta a entidade e o registro',
    (int) $pdo->query(
        "SELECT COUNT(*) FROM logs_seguranca
          WHERE evento = 'ACESSO_NEGADO' AND entidade = 'pedidos' AND registro_id = {$pedidoAlheio}"
    )->fetchColumn() === 1
);

$pdo->exec("DELETE FROM pedidos WHERE id = {$pedidoAlheio}");

// -------------------------------------------------------------------------
echo "\n5) Tela A20 — aba de erros\n";

$r = requisitar('admin', 'admin/logs/erros');
verificar('Aba de erros abre', $r['codigo'] === 200 && str_contains($r['corpo'], 'Logs'));
verificar('Lista o erro gravado', str_contains($r['corpo'], 'admin/banners'));
verificar('Tem as duas abas', str_contains($r['corpo'], 'Segurança') && str_contains($r['corpo'], 'Erros'));
verificar('Explica o codigo de referencia', str_contains($r['corpo'], 'comeca') || str_contains($r['corpo'], 'começa'));

$r = requisitar('admin', 'admin/logs/erros?nivel=aviso');
verificar('Filtro por nivel sem resultado mostra estado vazio', str_contains($r['corpo'], 'Nenhum erro nesse filtro'));

$r = requisitar('admin', 'admin/logs/erros?nivel=erro');
verificar('Filtro por nivel "erro" encontra', str_contains($r['corpo'], 'admin/banners'));

$r = requisitar('admin', 'admin/logs/erros?nivel=inventado');
verificar('Nivel invalido e ignorado', str_contains($r['corpo'], 'admin/banners'));

$r = requisitar('admin', 'admin/logs/erros?de=2000-01-01&ate=2000-01-02');
verificar('Periodo antigo nao traz nada', str_contains($r['corpo'], 'Nenhum erro nesse filtro'));

$r = requisitar('admin', 'admin/logs/erros?de=99-99-99&ate=xxx');
verificar('Data invalida e ignorada', str_contains($r['corpo'], 'admin/banners'));

$r = requisitar('admin', 'admin/logs/erros?de=' . date('Y-m-d') . '&ate=' . date('Y-m-d'));
verificar('Periodo de hoje encontra', str_contains($r['corpo'], 'admin/banners'));

// -------------------------------------------------------------------------
echo "\n6) Tela A20 — detalhe do erro\n";

$r = requisitar('admin', 'admin/logs/erro?id=' . $idErro);
verificar('Detalhe abre', $r['codigo'] === 200);
verificar('Mostra a referencia', str_contains($r['corpo'], 'E' . $idErro));
verificar('Mostra a origem do erro', str_contains($r['corpo'], 'Origem'));
verificar('Mostra a pilha', str_contains($r['corpo'], 'Pilha de chamadas'));
verificar('Mostra o usuario da sessao', str_contains($r['corpo'], 'Admin de Teste'));

$r = requisitar('admin', 'admin/logs/erro?id=999999', null, false);
verificar('Detalhe de registro inexistente responde 404', $r['codigo'] === 404, 'codigo ' . $r['codigo']);

// -------------------------------------------------------------------------
echo "\n7) Tela A20 — aba de seguranca\n";

$r = requisitar('admin', 'admin/logs/seguranca');
verificar('Aba de seguranca abre', $r['codigo'] === 200);
verificar('Lista eventos', str_contains($r['corpo'], 'Login concluído') || str_contains($r['corpo'], 'Acesso negado'));

$r = requisitar('admin', 'admin/logs/seguranca?evento=ACESSO_NEGADO');
verificar('Filtro por evento funciona', str_contains($r['corpo'], 'Acesso negado'));

$r = requisitar('admin', 'admin/logs/seguranca?evento=EVENTO_INVENTADO');
verificar(
    'Evento fora da lista fechada e ignorado',
    !str_contains($r['corpo'], 'Nenhum evento nesse filtro')
);

$r = requisitar('admin', 'admin/logs/seguranca?de=2000-01-01&ate=2000-01-02');
verificar('Periodo antigo nao traz nada', str_contains($r['corpo'], 'Nenhum evento nesse filtro'));

$idEvento = (int) $pdo->query(
    "SELECT id FROM logs_seguranca WHERE evento = 'ACESSO_NEGADO' ORDER BY id DESC LIMIT 1"
)->fetchColumn();

$r = requisitar('admin', 'admin/logs/evento?id=' . $idEvento);
verificar('Detalhe do evento abre', $r['codigo'] === 200);
verificar('Mostra o codigo do evento', str_contains($r['corpo'], 'ACESSO_NEGADO'));

$r = requisitar('admin', 'admin/logs/evento?id=999999', null, false);
verificar('Detalhe de evento inexistente responde 404', $r['codigo'] === 404, 'codigo ' . $r['codigo']);

// -------------------------------------------------------------------------
echo "\n8) Paginacao\n";

// 60 registros: mais que uma página de 50.
$inserir = $pdo->prepare(
    'INSERT INTO logs_erro (ocorrido_em, nivel, mensagem, arquivo, linha, rota, metodo_http, ip)
     VALUES (:o, :n, :m, :a, :l, :r, :h, :i)'
);

for ($i = 1; $i <= 60; $i++) {
    $inserir->execute([
        ':o' => date('Y-m-d H:i:s'), ':n' => 'aviso', ':m' => 'Aviso de teste numero ' . $i,
        ':a' => '/caminho/teste.php', ':l' => $i, ':r' => 'teste/paginacao', ':h' => 'GET', ':i' => '::1',
    ]);
}

$r = requisitar('admin', 'admin/logs/erros?nivel=aviso');
verificar('Primeira pagina mostra a paginacao', str_contains($r['corpo'], 'Página 1 de 2'));
verificar('Mostra o total de registros', str_contains($r['corpo'], '60 registro(s)'));
verificar('Nao mostra o 60o registro na primeira pagina', !str_contains($r['corpo'], 'numero 1<'));

$r = requisitar('admin', 'admin/logs/erros?nivel=aviso&pagina=2');
verificar('Segunda pagina abre', str_contains($r['corpo'], 'Página 2 de 2'));
verificar('Segunda pagina tem os registros restantes', str_contains($r['corpo'], 'Aviso de teste numero 1<')
    || str_contains($r['corpo'], 'Aviso de teste numero 10'));

$r = requisitar('admin', 'admin/logs/erros?nivel=aviso&pagina=999');
verificar('Pagina alem do fim cai na ultima', str_contains($r['corpo'], 'Página 2 de 2'));

$r = requisitar('admin', 'admin/logs/erros?nivel=aviso&pagina=-5');
verificar('Pagina negativa cai na primeira', str_contains($r['corpo'], 'Página 1 de 2'));

$r = requisitar('admin', 'admin/logs/erros?nivel=aviso&pagina=2');
verificar('Paginacao preserva o filtro', str_contains($r['corpo'], 'nivel=aviso'));

// -------------------------------------------------------------------------
echo "\n9) Escape de conteudo no log\n";

$pdo->prepare(
    'INSERT INTO logs_erro (ocorrido_em, nivel, mensagem, arquivo, linha, rota, metodo_http, ip)
     VALUES (:o, :n, :m, :a, :l, :r, :h, :i)'
)->execute([
    ':o' => date('Y-m-d H:i:s'), ':n' => 'erro', ':m' => '<script>alert(1)</script>',
    ':a' => '<script>alert(2)</script>', ':l' => 1, ':r' => '<script>alert(3)</script>',
    ':h' => 'GET', ':i' => '::1',
]);
$idEscape = (int) $pdo->lastInsertId();

$r = requisitar('admin', 'admin/logs/erros');
verificar('Mensagem escapada na listagem', !str_contains($r['corpo'], '<script>alert(1)</script>'));

$r = requisitar('admin', 'admin/logs/erro?id=' . $idEscape);
verificar('Mensagem escapada no detalhe', !str_contains($r['corpo'], '<script>alert(1)</script>'));
verificar('Arquivo escapado no detalhe', !str_contains($r['corpo'], '<script>alert(2)</script>'));

// -------------------------------------------------------------------------
echo "\n-- Limpando os dados de teste --\n";

$pdo->exec('DELETE FROM logs_erro');
$pdo->exec("DELETE FROM logs_seguranca WHERE evento = 'ACESSO_NEGADO'");

$sobrando = (int) $pdo->query(
    "SELECT COUNT(*) FROM information_schema.tables
      WHERE table_schema = DATABASE() AND table_name LIKE '%_oculta_f14'"
)->fetchColumn();

verificar('Nenhuma tabela ficou renomeada', $sobrando === 0, (string) $sobrando);
verificar('Log de erros limpo', (int) $pdo->query('SELECT COUNT(*) FROM logs_erro')->fetchColumn() === 0);
verificar(
    'As tabelas escondidas voltaram e respondem',
    (int) $pdo->query('SELECT COUNT(*) FROM banners')->fetchColumn() >= 0
);

foreach (['cliente', 'admin', 'anonimo'] as $s) {
    @unlink(sys_get_temp_dir() . '/devorandos_fase14_logs_' . $s . '.txt');
}

// -------------------------------------------------------------------------
echo "\n== Resultado: {$aprovados} aprovados, {$reprovados} reprovados ==\n";

exit($reprovados === 0 ? 0 : 1);
