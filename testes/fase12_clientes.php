<?php
/**
 * Testes da Fase 12 — clientes, bloqueio e avaliações na administração.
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
    @unlink(sys_get_temp_dir() . '/devorandos_fase12_clientes_' . $s . '.txt');
}

$pdo->exec('DELETE FROM avaliacoes_pedido');
$pdo->exec('DELETE FROM pedidos');
$pdo->exec('ALTER TABLE pedidos AUTO_INCREMENT = 1');
$pdo->exec("DELETE FROM logs_seguranca WHERE evento IN ('CLIENTE_BLOQUEADO','CLIENTE_DESBLOQUEADO')");
$pdo->exec("UPDATE usuarios SET situacao = 'ativo' WHERE perfil = 'cliente'");

function requisitar(string $sessao, string $rota, ?array $post = null, bool $seguir = true): array
{
    $arquivo = sys_get_temp_dir() . '/devorandos_fase12_clientes_' . $sessao . '.txt';

    $ch = curl_init(BASE . $rota);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_COOKIEJAR      => $arquivo,
        CURLOPT_COOKIEFILE     => $arquivo,
        CURLOPT_FOLLOWLOCATION => $seguir,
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

echo "== Testes da Fase 12 ==\n\n";

// -------------------------------------------------------------------------
echo "0) Protecao das rotas\n";

foreach (['admin/clientes', 'admin/avaliacoes'] as $rota) {
    $r = requisitar('anonimo', $rota, null, false);
    verificar("Visitante nao acessa /{$rota}", $r['codigo'] === 302, 'codigo ' . $r['codigo']);
}

requisitar('cliente', 'entrar', [
    'csrf_token' => token('cliente', 'entrar'),
    'email'      => 'maria.teste@exemplo.com.br',
    'senha'      => 'SenhaTeste123',
]);
$clienteId = (int) $pdo->query("SELECT id FROM usuarios WHERE email = 'maria.teste@exemplo.com.br'")->fetchColumn();
$adminId = (int) $pdo->query("SELECT id FROM usuarios WHERE email = 'teste.admin@exemplo.com.br'")->fetchColumn();

$r = requisitar('cliente', 'admin/clientes', null, false);
verificar('Cliente nao acessa a lista de clientes', $r['codigo'] !== 200, 'codigo ' . $r['codigo']);
$r = requisitar('cliente', 'admin/avaliacoes', null, false);
verificar('Cliente nao acessa as avaliacoes', $r['codigo'] !== 200, 'codigo ' . $r['codigo']);

requisitar('admin', 'admin/entrar', [
    'csrf_token' => token('admin', 'admin/entrar'),
    'email'      => 'teste.admin@exemplo.com.br',
    'senha'      => 'SenhaTeste123',
]);
$csrf = token('admin', 'admin/clientes');

// -------------------------------------------------------------------------
echo "\n1) Listagem de clientes (A14)\n";

$r = requisitar('admin', 'admin/clientes');
verificar('Tela abre', $r['codigo'] === 200 && str_contains($r['corpo'], 'Clientes'));
verificar('Mostra a cliente de teste', str_contains($r['corpo'], 'Maria Teste'));
verificar('NAO lista administradores', !str_contains($r['corpo'], 'teste.admin@exemplo.com.br'));

$r = requisitar('admin', 'admin/clientes?busca=Maria');
verificar('Busca por nome encontra', str_contains($r['corpo'], 'Maria Teste'));
$r = requisitar('admin', 'admin/clientes?busca=maria.teste@exemplo.com.br');
verificar('Busca por e-mail encontra', str_contains($r['corpo'], 'Maria Teste'));
$r = requisitar('admin', 'admin/clientes?busca=51999991234');
verificar('Busca por telefone encontra', str_contains($r['corpo'], 'Maria Teste'));
$r = requisitar('admin', 'admin/clientes?busca=Inexistente');
verificar('Busca sem resultado mostra estado vazio', str_contains($r['corpo'], 'Nenhum cliente nesse filtro'));
$r = requisitar('admin', 'admin/clientes?situacao=inventada');
verificar('Situacao invalida no filtro e ignorada', str_contains($r['corpo'], 'Maria Teste'));

// -------------------------------------------------------------------------
echo "\n2) Detalhe do cliente (A15)\n";

$r = requisitar('admin', 'admin/clientes/detalhe?id=' . $clienteId);
verificar('Detalhe abre', $r['codigo'] === 200);
verificar('Avisa que e somente leitura', str_contains($r['corpo'], 'Somente leitura'));
verificar('Mostra e-mail e telefone', str_contains($r['corpo'], 'maria.teste@exemplo.com.br'));
verificar('Mostra o resumo do relacionamento', str_contains($r['corpo'], 'Já gastou'));
verificar('Diz que nao existe exclusao de cliente', str_contains($r['corpo'], 'Não existe exclusão de cliente'));

// NAO pode haver formulario de edicao de dados cadastrais
verificar('NAO tem campo de nome editavel', !str_contains($r['corpo'], 'name="nome"'));
verificar('NAO tem campo de e-mail editavel', !str_contains($r['corpo'], 'name="email"'));
verificar('NAO tem rota de salvar cliente', !str_contains($r['corpo'], 'clientes/salvar'));

// Identificador de administrador nao abre esta tela
$r = requisitar('admin', 'admin/clientes/detalhe?id=' . $adminId, null, false);
verificar('Detalhe de um administrador responde 404', $r['codigo'] === 404, 'codigo ' . $r['codigo']);

$r = requisitar('admin', 'admin/clientes/detalhe?id=99999', null, false);
verificar('Detalhe de cliente inexistente responde 404', $r['codigo'] === 404, 'codigo ' . $r['codigo']);

// -------------------------------------------------------------------------
echo "\n3) Bloqueio e desbloqueio (F13)\n";

$r = requisitar('admin', 'admin/clientes/bloqueio', ['id' => (string) $clienteId]);
verificar('Bloquear sem CSRF e recusado', $r['codigo'] === 403, 'codigo ' . $r['codigo']);
verificar('Cliente continua ativo', $pdo->query("SELECT situacao FROM usuarios WHERE id = {$clienteId}")->fetchColumn() === 'ativo');

// A sessao do cliente esta aberta ANTES do bloqueio
$r = requisitar('cliente', 'minha-conta');
verificar('Cliente autenticado antes do bloqueio', str_contains($r['corpo'], 'Meus dados'));

$r = requisitar('admin', 'admin/clientes/bloqueio', ['csrf_token' => $csrf, 'id' => (string) $clienteId]);
$situacao = $pdo->query("SELECT situacao, atualizado_por FROM usuarios WHERE id = {$clienteId}")->fetch(PDO::FETCH_ASSOC);
verificar('Cliente bloqueado', $situacao['situacao'] === 'bloqueado');
verificar('Autoria do administrador gravada', (int) $situacao['atualizado_por'] === $adminId);
verificar('Mensagem confirma o bloqueio', str_contains($r['corpo'], 'Cliente bloqueado'));

$log = $pdo->query("SELECT evento, email_informado, entidade, registro_id FROM logs_seguranca WHERE evento = 'CLIENTE_BLOQUEADO' ORDER BY id DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
verificar('Log CLIENTE_BLOQUEADO gravado', $log !== false);
verificar('Log aponta entidade e registro', ($log['entidade'] ?? '') === 'usuarios' && (int) ($log['registro_id'] ?? 0) === $clienteId);

// CRITERIO DE PRONTO: a sessao ja aberta cai na requisicao seguinte
$r = requisitar('cliente', 'minha-conta', null, false);
verificar('Sessao do cliente cai na requisicao seguinte', $r['codigo'] === 302, 'codigo ' . $r['codigo']);

// CRITERIO DE PRONTO: bloqueado nao consegue autenticar
foreach (['cliente'] as $s) { @unlink(sys_get_temp_dir() . '/devorandos_fase12_clientes_' . $s . '.txt'); }
$r = requisitar('cliente', 'entrar', [
    'csrf_token' => token('cliente', 'entrar'),
    'email'      => 'maria.teste@exemplo.com.br',
    'senha'      => 'SenhaTeste123',
]);
verificar('Bloqueado nao consegue entrar', str_contains($r['corpo'], 'bloqueado'));

$r = requisitar('cliente', 'minha-conta', null, false);
verificar('E continua sem acesso', $r['codigo'] === 302, 'codigo ' . $r['codigo']);

// Desbloqueio
$r = requisitar('admin', 'admin/clientes/bloqueio', ['csrf_token' => $csrf, 'id' => (string) $clienteId]);
verificar('Cliente desbloqueado', $pdo->query("SELECT situacao FROM usuarios WHERE id = {$clienteId}")->fetchColumn() === 'ativo');
verificar('Mensagem confirma o desbloqueio', str_contains($r['corpo'], 'Cliente desbloqueado'));
$log = $pdo->query("SELECT evento FROM logs_seguranca WHERE evento = 'CLIENTE_DESBLOQUEADO' ORDER BY id DESC LIMIT 1")->fetch();
verificar('Log CLIENTE_DESBLOQUEADO gravado', $log !== false);

foreach (['cliente'] as $s) { @unlink(sys_get_temp_dir() . '/devorandos_fase12_clientes_' . $s . '.txt'); }
$r = requisitar('cliente', 'entrar', [
    'csrf_token' => token('cliente', 'entrar'),
    'email'      => 'maria.teste@exemplo.com.br',
    'senha'      => 'SenhaTeste123',
]);
$r = requisitar('cliente', 'minha-conta');
verificar('Desbloqueado volta a entrar', str_contains($r['corpo'], 'Meus dados'));

// Administrador nao pode ser bloqueado por esta rota
requisitar('admin', 'admin/clientes/bloqueio', ['csrf_token' => $csrf, 'id' => (string) $adminId]);
verificar('Administrador NAO e bloqueado por esta rota', $pdo->query("SELECT situacao FROM usuarios WHERE id = {$adminId}")->fetchColumn() === 'ativo');

// -------------------------------------------------------------------------
echo "\n4) Avaliacoes (A16)\n";

$hoje = date('Y-m-d');
$agora = date('Y-m-d H:i:s');

// Tres pedidos concluidos com avaliacoes de notas diferentes
$ids = [];
foreach ([[5, 'Chegou quentinho'], [3, null], [1, 'Demorou demais']] as [$nota, $comentario]) {
    $pdo->exec(
        "INSERT INTO pedidos (usuario_id, tipo_entrega, status, forma_pagamento, situacao_pagamento,
            subtotal, valor_taxa_entrega, valor_total, tempo_estimado_min,
            cliente_nome, cliente_telefone, criado_em, criado_por, concluido_em)
         VALUES ({$clienteId}, 'retirada', 'retirado', 'dinheiro', 'confirmado',
            50.00, 0.00, 50.00, 45, 'Maria Teste', '51999991234', '{$agora}', {$clienteId}, '{$agora}')"
    );
    $pedidoId = (int) $pdo->lastInsertId();
    $ids[] = $pedidoId;

    $c = $pdo->prepare('INSERT INTO avaliacoes_pedido (pedido_id, usuario_id, nota, comentario, criado_em)
                        VALUES (:p, :u, :n, :c, :dt)');
    $c->execute([':p' => $pedidoId, ':u' => $clienteId, ':n' => $nota, ':c' => $comentario, ':dt' => $agora]);
}

$r = requisitar('admin', 'admin/avaliacoes');
verificar('Tela abre', $r['codigo'] === 200);
verificar('Lista as tres avaliacoes', substr_count($r['corpo'], 'Abrir o pedido') === 3, (string) substr_count($r['corpo'], 'Abrir o pedido'));
verificar('Mostra o comentario', str_contains($r['corpo'], 'Chegou quentinho'));
verificar('Media das notas e 3,0', str_contains($r['corpo'], '>3,0<'), 'media errada');
verificar('Avaliacao sem comentario e indicada', str_contains($r['corpo'], 'Sem comentário'));
verificar('Avisa que so o administrador ve', str_contains($r['corpo'], 'visíveis apenas para você'));

$r = requisitar('admin', 'admin/avaliacoes?nota=5');
verificar('Filtro por nota funciona', substr_count($r['corpo'], 'Abrir o pedido') === 1, (string) substr_count($r['corpo'], 'Abrir o pedido'));

$r = requisitar('admin', 'admin/avaliacoes?nota=9');
verificar('Nota invalida no filtro e ignorada', substr_count($r['corpo'], 'Abrir o pedido') === 3);

$r = requisitar('admin', 'admin/avaliacoes?de=2000-01-01&ate=2000-01-02');
verificar('Periodo antigo nao traz nada', str_contains($r['corpo'], 'Nenhuma avaliação nesse filtro'));

$r = requisitar('admin', 'admin/avaliacoes?de=xx&ate=99-99-99');
verificar('Data invalida no filtro e ignorada', substr_count($r['corpo'], 'Abrir o pedido') === 3);

// A avaliacao aparece no detalhe do pedido (A04)
$r = requisitar('admin', 'admin/pedidos/detalhe?id=' . $ids[0]);
verificar('Detalhe do pedido mostra a avaliacao', str_contains($r['corpo'], 'Avaliação do cliente'));
verificar('Com o comentario', str_contains($r['corpo'], 'Chegou quentinho'));

// Pedido sem avaliacao nao mostra o bloco
$pdo->exec(
    "INSERT INTO pedidos (usuario_id, tipo_entrega, status, forma_pagamento, situacao_pagamento,
        subtotal, valor_taxa_entrega, valor_total, tempo_estimado_min,
        cliente_nome, cliente_telefone, criado_em)
     VALUES ({$clienteId}, 'retirada', 'recebido', 'dinheiro', 'pendente',
        20.00, 0.00, 20.00, 45, 'Maria Teste', '51999991234', '{$agora}')"
);
$semAvaliacao = (int) $pdo->lastInsertId();
$r = requisitar('admin', 'admin/pedidos/detalhe?id=' . $semAvaliacao);
verificar('Pedido sem avaliacao nao mostra o bloco', !str_contains($r['corpo'], 'Avaliação do cliente'));

// O CLIENTE continua sem ver avaliacao nenhuma
$r = requisitar('cliente', 'meus-pedidos/detalhe?pedido=' . $ids[0]);
verificar('Cliente nao ve o proprio comentario', !str_contains($r['corpo'], 'Chegou quentinho'));

// -------------------------------------------------------------------------
echo "\n5) Escape de conteudo\n";

$pdo->exec("UPDATE avaliacoes_pedido SET comentario = '<script>alert(1)</script>' WHERE pedido_id = {$ids[2]}");
$r = requisitar('admin', 'admin/avaliacoes');
verificar('Comentario escapado', str_contains($r['corpo'], '&lt;script&gt;') && !str_contains($r['corpo'], '<script>alert(1)</script>'));

$pdo->exec("UPDATE usuarios SET nome = '<script>alert(2)</script>' WHERE id = {$clienteId}");
$r = requisitar('admin', 'admin/clientes');
verificar('Nome de cliente escapado', str_contains($r['corpo'], '&lt;script&gt;') && !str_contains($r['corpo'], '<script>alert(2)</script>'));

// -------------------------------------------------------------------------
echo "\n-- Limpando os dados de teste --\n";

$pdo->exec('DELETE FROM avaliacoes_pedido');
$pdo->exec('DELETE FROM pedidos');
$pdo->exec('ALTER TABLE pedidos AUTO_INCREMENT = 1');
$pdo->exec("DELETE FROM logs_seguranca WHERE evento IN ('CLIENTE_BLOQUEADO','CLIENTE_DESBLOQUEADO')");
$pdo->exec("UPDATE usuarios SET nome = 'Maria Teste', situacao = 'ativo' WHERE id = {$clienteId}");

$restou = (int) $pdo->query('SELECT COUNT(*) FROM pedidos')->fetchColumn()
    + (int) $pdo->query('SELECT COUNT(*) FROM avaliacoes_pedido')->fetchColumn();

verificar('Limpeza completa', $restou === 0, (string) $restou);
verificar('Cliente de teste restaurado', $pdo->query("SELECT situacao FROM usuarios WHERE id = {$clienteId}")->fetchColumn() === 'ativo');

foreach (['cliente', 'admin', 'anonimo'] as $s) {
    @unlink(sys_get_temp_dir() . '/devorandos_fase12_clientes_' . $s . '.txt');
}

echo "\n== Resultado: {$aprovados} aprovados, {$reprovados} reprovados ==\n";

exit($reprovados === 0 ? 0 : 1);
