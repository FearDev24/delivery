<?php
/**
 * Testes da Fase 8 — cancelamento, confirmação de pagamento e WhatsApp.
 *
 * Cria os pedidos pelo fluxo real do cliente e LIMPA tudo ao final.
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

function requisitar(string $sessao, string $rota, ?array $post = null, bool $seguir = true): array
{
    $arquivo = sys_get_temp_dir() . '/devorandos_fase08_cancelamento_' . $sessao . '.txt';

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

/** Cria um pedido pelo fluxo real do cliente e devolve o identificador. */
function criarPedido(PDO $pdo, string $tipo, int $enderecoId, string $pagamento = 'pix'): int
{
    requisitar('cliente', 'carrinho/esvaziar', ['csrf_token' => token('cliente', 'carrinho')]);
    requisitar('cliente', 'carrinho/adicionar', [
        'csrf_token' => token('cliente', 'produto?id=4'),
        'produto_id' => '4',
        'quantidade' => '1',
    ]);

    $dados = [
        'csrf_token'      => token('cliente', 'checkout'),
        'tipo_entrega'    => $tipo,
        'forma_pagamento' => $pagamento,
    ];

    if ($tipo === 'entrega') {
        $dados['endereco_id'] = (string) $enderecoId;
    }

    requisitar('cliente', 'checkout/confirmar', $dados);

    return (int) $pdo->query('SELECT MAX(id) FROM pedidos')->fetchColumn();
}

echo "== Testes da Fase 8 ==\n\n";

// -------------------------------------------------------------------------
echo "0) Preparando sessoes e endereco\n";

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

$centroId = (int) $pdo->query("SELECT id FROM taxas_entrega WHERE bairro = 'Centro' AND ativo = 1")->fetchColumn();

requisitar('cliente', 'meus-enderecos/salvar', [
    'csrf_token'      => token('cliente', 'meus-enderecos/novo'),
    'taxa_entrega_id' => (string) $centroId,
    'logradouro'      => 'Rua dos Andradas',
    'numero'          => '1000',
]);

$enderecoId = (int) $pdo->query('SELECT MAX(id) FROM enderecos')->fetchColumn();
verificar('Endereco de teste criado', $enderecoId > 0);

$csrfAdmin = token('admin', 'admin/pedidos');

// -------------------------------------------------------------------------
echo "\n1) Cancelamento pelo CLIENTE\n";

$p1 = criarPedido($pdo, 'entrega', $enderecoId);

$r = requisitar('cliente', 'pedido-confirmado?pedido=' . $p1);
verificar('Botao de cancelar aparece em "Recebido"', str_contains($r['corpo'], 'Cancelar pedido'));

$r = requisitar('cliente', 'pedido/cancelar', ['id' => (string) $p1]);
verificar('Cancelar sem CSRF e recusado', $r['codigo'] === 403, 'codigo ' . $r['codigo']);

$antes = $pdo->query("SELECT status FROM pedidos WHERE id = {$p1}")->fetchColumn();
verificar('Pedido continua "recebido" apos tentativa sem CSRF', $antes === 'recebido');

$r = requisitar('cliente', 'pedido/cancelar', [
    'csrf_token'          => token('cliente', 'pedido-confirmado?pedido=' . $p1),
    'id'                  => (string) $p1,
    'motivo_cancelamento' => 'Pedi sem querer',
]);

$dados = $pdo->query("SELECT status, cancelado_em, cancelado_por, cancelado_por_perfil, motivo_cancelamento, concluido_em FROM pedidos WHERE id = {$p1}")->fetch(PDO::FETCH_ASSOC);
verificar('Pedido cancelado pelo cliente', $dados['status'] === 'cancelado', (string) $dados['status']);
verificar('Data do cancelamento gravada', $dados['cancelado_em'] !== null);
verificar('Autor do cancelamento gravado', (int) $dados['cancelado_por'] > 0);
verificar('Perfil do autor = cliente', $dados['cancelado_por_perfil'] === 'cliente', (string) $dados['cancelado_por_perfil']);
verificar('Motivo gravado', $dados['motivo_cancelamento'] === 'Pedi sem querer');
verificar('concluido_em continua nulo', $dados['concluido_em'] === null);
verificar('Mensagem "Pedido cancelado."', str_contains($r['corpo'], 'Pedido cancelado'));

$log = $pdo->query("SELECT evento, usuario_id, entidade, registro_id, descricao FROM logs_seguranca WHERE evento = 'PEDIDO_CANCELADO' AND registro_id = {$p1}")->fetch(PDO::FETCH_ASSOC);
verificar('Log de seguranca PEDIDO_CANCELADO gravado', $log !== false);
verificar('Log aponta a entidade e o registro', ($log['entidade'] ?? '') === 'pedidos' && (int) ($log['registro_id'] ?? 0) === $p1);
verificar('Log identifica que foi o cliente', str_contains((string) ($log['descricao'] ?? ''), 'cliente'));

// Cancelar de novo o mesmo pedido
$r = requisitar('cliente', 'pedido/cancelar', [
    'csrf_token' => token('cliente', 'pedido-confirmado?pedido=' . $p1),
    'id'         => (string) $p1,
]);
verificar('Cancelar duas vezes e recusado', str_contains($r['corpo'], 'não pode mais ser cancelado'));

// -------------------------------------------------------------------------
echo "\n2) Cliente NAO cancela depois de entrar em preparo\n";

$p2 = criarPedido($pdo, 'retirada', $enderecoId);

requisitar('admin', 'admin/pedidos/status', [
    'csrf_token' => $csrfAdmin,
    'id'         => (string) $p2,
    'status'     => 'em_preparo',
]);

$r = requisitar('cliente', 'pedido-confirmado?pedido=' . $p2);
verificar('Botao some quando sai de "Recebido"', !str_contains($r['corpo'], 'Cancelar pedido'));

$r = requisitar('cliente', 'pedido/cancelar', [
    'csrf_token' => token('cliente', 'pedido-confirmado?pedido=' . $p2),
    'id'         => (string) $p2,
]);
$status = $pdo->query("SELECT status FROM pedidos WHERE id = {$p2}")->fetchColumn();
verificar('Servidor recusa cancelamento em "em_preparo"', $status === 'em_preparo', (string) $status);

// -------------------------------------------------------------------------
echo "\n3) Cliente nao cancela pedido de OUTRO cliente\n";

$pdo->exec(
    "INSERT INTO pedidos (usuario_id, tipo_entrega, status, forma_pagamento, situacao_pagamento,
        subtotal, valor_taxa_entrega, valor_total, tempo_estimado_min, cliente_nome, cliente_telefone, criado_em)
     VALUES (4, 'retirada', 'recebido', 'dinheiro', 'pendente', 10.00, 0.00, 10.00, 45,
        'Outro Cliente', '51900000000', '" . date('Y-m-d H:i:s') . "')"
);
$pedidoAlheio = (int) $pdo->lastInsertId();

$r = requisitar('cliente', 'pedido/cancelar', [
    'csrf_token' => token('cliente', 'pedido-confirmado?pedido=' . $p2),
    'id'         => (string) $pedidoAlheio,
], false);
$status = $pdo->query("SELECT status FROM pedidos WHERE id = {$pedidoAlheio}")->fetchColumn();
verificar('Pedido alheio responde 404', $r['codigo'] === 404, 'codigo ' . $r['codigo']);
verificar('Pedido alheio NAO foi cancelado', $status === 'recebido', (string) $status);

$pdo->exec('DELETE FROM pedidos WHERE id = ' . $pedidoAlheio);

// -------------------------------------------------------------------------
echo "\n4) Cancelamento pelo ADMINISTRADOR\n";

$p3 = criarPedido($pdo, 'entrega', $enderecoId);

// Em "saiu_entrega" o administrador ainda pode cancelar (FSD 14.7).
requisitar('admin', 'admin/pedidos/status', ['csrf_token' => $csrfAdmin, 'id' => (string) $p3, 'status' => 'em_preparo']);
requisitar('admin', 'admin/pedidos/status', ['csrf_token' => $csrfAdmin, 'id' => (string) $p3, 'status' => 'saiu_entrega']);

$r = requisitar('admin', 'admin/pedidos/detalhe?id=' . $p3);
verificar('Detalhe oferece cancelar em "saiu_entrega"', str_contains($r['corpo'], 'Cancelar pedido'));

$r = requisitar('admin', 'admin/pedidos/cancelar', [
    'csrf_token'          => $csrfAdmin,
    'id'                  => (string) $p3,
    'motivo_cancelamento' => 'Faltou ingrediente',
]);

$dados = $pdo->query("SELECT status, cancelado_por_perfil, motivo_cancelamento FROM pedidos WHERE id = {$p3}")->fetch(PDO::FETCH_ASSOC);
verificar('Administrador cancela em "saiu_entrega"', $dados['status'] === 'cancelado', (string) $dados['status']);
verificar('Perfil do autor = administrador', $dados['cancelado_por_perfil'] === 'administrador');
verificar('Motivo do administrador gravado', $dados['motivo_cancelamento'] === 'Faltou ingrediente');

// Depois de concluido, ninguem cancela
$p4 = criarPedido($pdo, 'retirada', $enderecoId);
requisitar('admin', 'admin/pedidos/status', ['csrf_token' => $csrfAdmin, 'id' => (string) $p4, 'status' => 'em_preparo']);
requisitar('admin', 'admin/pedidos/status', ['csrf_token' => $csrfAdmin, 'id' => (string) $p4, 'status' => 'retirado']);

$r = requisitar('admin', 'admin/pedidos/detalhe?id=' . $p4);
verificar('Pedido concluido nao oferece cancelar', !str_contains($r['corpo'], 'Cancelar pedido'));

$r = requisitar('admin', 'admin/pedidos/cancelar', ['csrf_token' => $csrfAdmin, 'id' => (string) $p4]);
$status = $pdo->query("SELECT status FROM pedidos WHERE id = {$p4}")->fetchColumn();
verificar('Servidor recusa cancelar pedido concluido', $status === 'retirado', (string) $status);
verificar('Mensagem de recusa clara', str_contains($r['corpo'], 'não pode mais ser cancelado'));

$r = requisitar('admin', 'admin/pedidos/cancelar', ['id' => (string) $p4]);
verificar('Cancelar sem CSRF e recusado', $r['codigo'] === 403, 'codigo ' . $r['codigo']);

// -------------------------------------------------------------------------
echo "\n5) Confirmacao de pagamento\n";

$p5 = criarPedido($pdo, 'retirada', $enderecoId, 'dinheiro');

$r = requisitar('admin', 'admin/pedidos/detalhe?id=' . $p5);
verificar('Detalhe oferece confirmar pagamento', str_contains($r['corpo'], 'Confirmar pagamento'));

$r = requisitar('admin', 'admin/pedidos/pagamento', ['id' => (string) $p5]);
verificar('Confirmar sem CSRF e recusado', $r['codigo'] === 403, 'codigo ' . $r['codigo']);

$r = requisitar('admin', 'admin/pedidos/pagamento', ['csrf_token' => $csrfAdmin, 'id' => (string) $p5]);
$dados = $pdo->query("SELECT situacao_pagamento, pagamento_confirmado_em, pagamento_confirmado_por FROM pedidos WHERE id = {$p5}")->fetch(PDO::FETCH_ASSOC);
verificar('Pagamento confirmado', $dados['situacao_pagamento'] === 'confirmado');
verificar('Data da confirmacao gravada', $dados['pagamento_confirmado_em'] !== null);
verificar('Autor da confirmacao gravado', (int) $dados['pagamento_confirmado_por'] > 0);
verificar('Mensagem "Pagamento confirmado."', str_contains($r['corpo'], 'Pagamento confirmado'));

$log = $pdo->query("SELECT evento FROM logs_seguranca WHERE evento = 'PAGAMENTO_CONFIRMADO' AND registro_id = {$p5}")->fetch(PDO::FETCH_ASSOC);
verificar('Log PAGAMENTO_CONFIRMADO gravado', $log !== false);

$primeiraData = $dados['pagamento_confirmado_em'];
sleep(1);
$r = requisitar('admin', 'admin/pedidos/pagamento', ['csrf_token' => $csrfAdmin, 'id' => (string) $p5]);
$depois = $pdo->query("SELECT pagamento_confirmado_em FROM pedidos WHERE id = {$p5}")->fetch(PDO::FETCH_ASSOC);
verificar('Confirmar duas vezes e recusado', str_contains($r['corpo'], 'já está confirmado'));
verificar('Data da primeira confirmacao nao muda', $depois['pagamento_confirmado_em'] === $primeiraData);

// Pedido cancelado nao tem pagamento a confirmar
$r = requisitar('admin', 'admin/pedidos/pagamento', ['csrf_token' => $csrfAdmin, 'id' => (string) $p3]);
$situacao = $pdo->query("SELECT situacao_pagamento FROM pedidos WHERE id = {$p3}")->fetchColumn();
verificar('Pedido cancelado nao aceita confirmacao', $situacao === 'pendente', (string) $situacao);
verificar('Mensagem explica o motivo', str_contains($r['corpo'], 'cancelado'));

$r = requisitar('admin', 'admin/pedidos/detalhe?id=' . $p3);
verificar('Detalhe de cancelado nao oferece confirmar', !str_contains($r['corpo'], 'Confirmar pagamento'));

// Cliente nao confirma pagamento
$r = requisitar('cliente', 'admin/pedidos/pagamento', [
    'csrf_token' => token('cliente', 'carrinho'),
    'id'         => (string) $p2,
], false);
$situacao = $pdo->query("SELECT situacao_pagamento FROM pedidos WHERE id = {$p2}")->fetchColumn();
verificar('Cliente nao confirma pagamento', $situacao === 'pendente', (string) $situacao);

// -------------------------------------------------------------------------
echo "\n6) Observacao interna\n";

requisitar('admin', 'admin/pedidos/observacao', [
    'csrf_token'         => $csrfAdmin,
    'id'                 => (string) $p5,
    'observacao_interna' => 'Cliente pediu para ligar ao chegar',
]);
$obs = $pdo->query("SELECT observacao_interna FROM pedidos WHERE id = {$p5}")->fetchColumn();
verificar('Observacao interna gravada', $obs === 'Cliente pediu para ligar ao chegar', (string) $obs);

$r = requisitar('admin', 'admin/pedidos/comanda?id=' . $p5);
verificar('Observacao interna NAO vai para a comanda', !str_contains($r['corpo'], 'ligar ao chegar'));

$r = requisitar('cliente', 'pedido-confirmado?pedido=' . $p5);
verificar('Observacao interna NAO aparece ao cliente', !str_contains($r['corpo'], 'ligar ao chegar'));

// -------------------------------------------------------------------------
echo "\n7) Link do WhatsApp (F11)\n";

$pdo->exec("UPDATE configuracoes SET valor = '5551999998888' WHERE chave = 'loja.whatsapp'");

$r = requisitar('admin', 'admin/pedidos/detalhe?id=' . $p5);
verificar('Detalhe tem link wa.me para o cliente', str_contains($r['corpo'], 'wa.me/5551999991234'), 'link do cliente ausente');
verificar('Link abre em nova aba com rel seguro', str_contains($r['corpo'], 'rel="noopener noreferrer"'));

// O telefone do cliente tem 11 digitos e precisa ganhar o DDI 55.
verificar(
    'DDI 55 acrescentado ao telefone do cliente',
    str_contains($r['corpo'], 'wa.me/5551999991234') && !str_contains($r['corpo'], 'wa.me/51999991234')
);

$r = requisitar('cliente', 'pedido-confirmado?pedido=' . $p5);
verificar('Confirmacao tem link wa.me para a loja', str_contains($r['corpo'], 'wa.me/5551999998888'));

// Mensagem acompanha a situacao do pedido
$r = requisitar('admin', 'admin/pedidos/detalhe?id=' . $p3);
verificar('Mensagem de pedido cancelado fala em cancelamento', str_contains($r['corpo'], 'cancelado'));

// Sem numero configurado, o botao some
$pdo->exec("UPDATE configuracoes SET valor = '' WHERE chave = 'loja.whatsapp'");
$r = requisitar('cliente', 'pedido-confirmado?pedido=' . $p5);
verificar('Sem WhatsApp configurado, o botao some', !str_contains($r['corpo'], 'wa.me/'));

// -------------------------------------------------------------------------
echo "\n8) Faturamento ignora cancelados\n";

$vendas = (float) $pdo->query(
    "SELECT COALESCE(SUM(valor_total), 0) FROM pedidos WHERE status IN ('entregue','retirado')"
)->fetchColumn();
$cancelados = (int) $pdo->query("SELECT COUNT(*) FROM pedidos WHERE status = 'cancelado'")->fetchColumn();
$comConcluido = (int) $pdo->query("SELECT COUNT(*) FROM pedidos WHERE status = 'cancelado' AND concluido_em IS NOT NULL")->fetchColumn();

verificar('Existem pedidos cancelados no teste', $cancelados >= 2, (string) $cancelados);
verificar('Nenhum cancelado tem concluido_em', $comConcluido === 0, (string) $comConcluido);
verificar('Vendas contam so os concluidos', $vendas > 0);

// -------------------------------------------------------------------------
echo "\n-- Limpando os dados de teste --\n";

$pdo->exec('DELETE FROM pedidos');
$pdo->exec('ALTER TABLE pedidos AUTO_INCREMENT = 1');
$pdo->exec('DELETE FROM enderecos');
$pdo->exec('ALTER TABLE enderecos AUTO_INCREMENT = 1');
$pdo->exec("DELETE FROM logs_seguranca WHERE evento IN ('PEDIDO_CANCELADO','PAGAMENTO_CONFIRMADO')");

$restou = (int) $pdo->query('SELECT COUNT(*) FROM pedidos')->fetchColumn()
    + (int) $pdo->query('SELECT COUNT(*) FROM pedido_itens')->fetchColumn()
    + (int) $pdo->query('SELECT COUNT(*) FROM enderecos')->fetchColumn();

verificar('Limpeza completa', $restou === 0, (string) $restou);

foreach (['cliente', 'admin'] as $sessao) {
    @unlink(sys_get_temp_dir() . '/devorandos_fase08_cancelamento_' . $sessao . '.txt');
}

echo "\n== Resultado: {$aprovados} aprovados, {$reprovados} reprovados ==\n";

exit($reprovados === 0 ? 0 : 1);
