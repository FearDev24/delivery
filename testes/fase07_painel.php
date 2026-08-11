<?php
/**
 * Testes da Fase 7 — painel, comanda, verificação periódica e status.
 *
 * Cria os pedidos pelo fluxo real do cliente, exercita a área administrativa
 * e LIMPA tudo ao final.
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

/** Cada "sessão" tem seu arquivo de cookie: cliente e administrador. */
function requisitar(string $sessao, string $rota, ?array $post = null, bool $seguir = true): array
{
    $arquivo = sys_get_temp_dir() . '/devorandos_fase07_painel_' . $sessao . '.txt';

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
    $tipo = (string) curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
    curl_close($ch);

    return ['codigo' => $codigo, 'corpo' => $corpo, 'tipo' => $tipo];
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

echo "== Testes da Fase 7 ==\n\n";

// -------------------------------------------------------------------------
echo "0) Preparando pedidos pelo fluxo do cliente\n";

requisitar('cliente', 'entrar', [
    'csrf_token' => token('cliente', 'entrar'),
    'email'      => 'maria.teste@exemplo.com.br',
    'senha'      => 'SenhaTeste123',
]);

$centroId = (int) $pdo->query("SELECT id FROM taxas_entrega WHERE bairro = 'Centro' AND ativo = 1")->fetchColumn();

requisitar('cliente', 'meus-enderecos/salvar', [
    'csrf_token'      => token('cliente', 'meus-enderecos/novo'),
    'taxa_entrega_id' => (string) $centroId,
    'apelido'         => 'Casa',
    'logradouro'      => 'Rua dos Andradas',
    'numero'          => '1000',
]);

$enderecoId = (int) $pdo->query('SELECT id FROM enderecos ORDER BY id DESC LIMIT 1')->fetchColumn();

// Pedido 1 — entrega, com adicional e observação
requisitar('cliente', 'carrinho/esvaziar', ['csrf_token' => token('cliente', 'carrinho')]);
$corpo = ['csrf_token' => token('cliente', 'produto?id=3'), 'produto_id' => '3', 'quantidade' => '2', 'observacao' => 'bem passado'];
$corpo['adicionais'] = ['1'];
requisitar('cliente', 'carrinho/adicionar', $corpo);
requisitar('cliente', 'checkout/confirmar', [
    'csrf_token'       => token('cliente', 'checkout'),
    'tipo_entrega'     => 'entrega',
    'endereco_id'      => (string) $enderecoId,
    'forma_pagamento'  => 'pix',
    'observacao_geral' => 'Interfone quebrado',
]);

// Pedido 2 — retirada
requisitar('cliente', 'carrinho/adicionar', [
    'csrf_token' => token('cliente', 'produto?id=4'),
    'produto_id' => '4',
    'quantidade' => '1',
]);
requisitar('cliente', 'checkout/confirmar', [
    'csrf_token'      => token('cliente', 'checkout'),
    'tipo_entrega'    => 'retirada',
    'forma_pagamento' => 'dinheiro',
]);

$pedidos = $pdo->query('SELECT id, tipo_entrega FROM pedidos ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
verificar('Dois pedidos criados', count($pedidos) === 2, (string) count($pedidos));

$pedidoEntrega = (int) $pedidos[0]['id'];
$pedidoRetirada = (int) $pedidos[1]['id'];

// -------------------------------------------------------------------------
echo "\n1) Protecao das rotas administrativas\n";

$r = requisitar('anonimo', 'admin/pedidos', null, false);
verificar('Painel sem sessao redireciona para o login', $r['codigo'] === 302, 'codigo ' . $r['codigo']);

$r = requisitar('cliente', 'admin/pedidos', null, false);
verificar('Cliente logado nao entra no painel', $r['codigo'] !== 200, 'codigo ' . $r['codigo']);

$r = requisitar('anonimo', 'admin/pedidos/verificar?ultimo_id=0');
verificar('Rota interna sem sessao responde 401', $r['codigo'] === 401, 'codigo ' . $r['codigo']);
verificar('Rota interna responde JSON', str_contains($r['tipo'], 'application/json'), $r['tipo']);

$r = requisitar('cliente', 'admin/pedidos/verificar?ultimo_id=0');
verificar('Cliente nao acessa a rota interna', $r['codigo'] === 401, 'codigo ' . $r['codigo']);

// -------------------------------------------------------------------------
echo "\n2) Login do administrador\n";

requisitar('admin', 'admin/entrar', [
    'csrf_token' => token('admin', 'admin/entrar'),
    'email'      => 'teste.admin@exemplo.com.br',
    'senha'      => 'SenhaTeste123',
]);

$r = requisitar('admin', 'admin/pedidos');
verificar('Administrador abre o painel', $r['codigo'] === 200 && str_contains($r['corpo'], 'Pedidos'));
verificar('Painel lista os dois pedidos', substr_count($r['corpo'], 'data-pedido-id=') === 2);
verificar('Pedido nao impresso aparece marcado', str_contains($r['corpo'], 'não impressa'));

// -------------------------------------------------------------------------
echo "\n3) Verificacao periodica de novos pedidos\n";

$r = requisitar('admin', 'admin/pedidos/verificar?ultimo_id=' . $pedidoRetirada);
$json = json_decode($r['corpo'], true);
verificar('Sem novidade devolve quantidade 0', ($json['quantidade'] ?? -1) === 0, $r['corpo']);

$r = requisitar('admin', 'admin/pedidos/verificar?ultimo_id=0');
$json = json_decode($r['corpo'], true);
verificar('Com dois pedidos devolve quantidade 2', ($json['quantidade'] ?? -1) === 2, $r['corpo']);
verificar('Devolve SOMENTE identificadores', array_keys($json) === ['quantidade', 'ids'], implode(',', array_keys($json)));
verificar('Nao devolve dado do cliente', !str_contains($r['corpo'], 'Maria'), 'vazou nome');

// -------------------------------------------------------------------------
echo "\n4) Comanda (tela A05)\n";

$r = requisitar('admin', 'admin/pedidos/comanda?id=' . $pedidoEntrega);
verificar('Comanda abre', $r['codigo'] === 200);
verificar('Comanda tem o numero do pedido', str_contains($r['corpo'], 'PEDIDO Nº ' . $pedidoEntrega));
verificar('Comanda tem nome e telefone', str_contains($r['corpo'], 'Maria Teste') && str_contains($r['corpo'], '51999991234'));
verificar('Comanda tem o endereco', str_contains($r['corpo'], 'Rua dos Andradas'));
verificar('Comanda tem o adicional', str_contains($r['corpo'], 'Bacon'));
verificar('Comanda tem a observacao do item', str_contains($r['corpo'], 'bem passado'));
verificar('Comanda tem a observacao geral', str_contains($r['corpo'], 'Interfone quebrado'));
verificar('Comanda tem o total', str_contains($r['corpo'], 'TOTAL'));
verificar('Comanda usa a largura configurada (80mm)', str_contains($r['corpo'], '80mm'));
verificar('Comanda nao carrega o CSS do site', !str_contains($r['corpo'], 'app.css'));
verificar('Comanda nao tem menu de navegacao', !str_contains($r['corpo'], 'cabecalho-admin'));

$r = requisitar('admin', 'admin/pedidos/comanda?id=' . $pedidoRetirada);
verificar('Comanda de retirada indica retirada', str_contains($r['corpo'], 'RETIRADA NO LOCAL'));
verificar('Comanda de retirada nao mostra taxa', !str_contains($r['corpo'], 'Taxa de entrega'));

$r = requisitar('admin', 'admin/pedidos/comanda?id=99999', null, false);
verificar('Comanda de pedido inexistente responde 404', $r['codigo'] === 404, 'codigo ' . $r['codigo']);

// -------------------------------------------------------------------------
echo "\n5) Marcar como impresso\n";

$antes = $pdo->query("SELECT impresso, qtd_impressoes FROM pedidos WHERE id = {$pedidoEntrega}")->fetch(PDO::FETCH_ASSOC);
verificar('Pedido nasce nao impresso', (int) $antes['impresso'] === 0);

$r = requisitar('admin', 'admin/pedidos/impresso', ['id' => (string) $pedidoEntrega]);
verificar('Marcar impresso sem CSRF e recusado', $r['codigo'] === 403, 'codigo ' . $r['codigo']);

$csrfAdmin = token('admin', 'admin/pedidos');
$r = requisitar('admin', 'admin/pedidos/impresso', ['csrf_token' => $csrfAdmin, 'id' => (string) $pedidoEntrega]);
verificar('Marcar impresso com CSRF funciona', $r['codigo'] === 200, 'codigo ' . $r['codigo']);

$depois = $pdo->query("SELECT impresso, impresso_em, qtd_impressoes FROM pedidos WHERE id = {$pedidoEntrega}")->fetch(PDO::FETCH_ASSOC);
verificar('Pedido marcado como impresso', (int) $depois['impresso'] === 1);
verificar('Data da primeira impressao gravada', $depois['impresso_em'] !== null);
verificar('Contador em 1', (int) $depois['qtd_impressoes'] === 1);

$primeiraImpressao = $depois['impresso_em'];
sleep(1);
requisitar('admin', 'admin/pedidos/impresso', ['csrf_token' => $csrfAdmin, 'id' => (string) $pedidoEntrega]);
$reimpresso = $pdo->query("SELECT impresso_em, qtd_impressoes FROM pedidos WHERE id = {$pedidoEntrega}")->fetch(PDO::FETCH_ASSOC);
verificar('Reimpressao incrementa o contador', (int) $reimpresso['qtd_impressoes'] === 2, (string) $reimpresso['qtd_impressoes']);
verificar('Data da PRIMEIRA impressao nao muda', $reimpresso['impresso_em'] === $primeiraImpressao);

// -------------------------------------------------------------------------
echo "\n6) Maquina de estados (FSD 14.7)\n";

// recebido -> em_preparo
$r = requisitar('admin', 'admin/pedidos/status', [
    'csrf_token' => $csrfAdmin,
    'id'         => (string) $pedidoEntrega,
    'status'     => 'em_preparo',
]);
$status = $pdo->query("SELECT status FROM pedidos WHERE id = {$pedidoEntrega}")->fetchColumn();
verificar('recebido -> em_preparo permitido', $status === 'em_preparo', (string) $status);
verificar('Mensagem "Status atualizado."', str_contains($r['corpo'], 'Status atualizado'));

// em_preparo -> entregue é INVALIDO (precisa passar por saiu_entrega)
$r = requisitar('admin', 'admin/pedidos/status', [
    'csrf_token' => $csrfAdmin,
    'id'         => (string) $pedidoEntrega,
    'status'     => 'entregue',
]);
$status = $pdo->query("SELECT status FROM pedidos WHERE id = {$pedidoEntrega}")->fetchColumn();
verificar('em_preparo -> entregue RECUSADO', $status === 'em_preparo', (string) $status);
verificar('Mensagem "Transição de status não permitida."', str_contains($r['corpo'], 'não permitida'));

// em_preparo -> retirado é invalido para pedido de ENTREGA
$r = requisitar('admin', 'admin/pedidos/status', [
    'csrf_token' => $csrfAdmin,
    'id'         => (string) $pedidoEntrega,
    'status'     => 'retirado',
]);
$status = $pdo->query("SELECT status FROM pedidos WHERE id = {$pedidoEntrega}")->fetchColumn();
verificar('Pedido de entrega nao vai para "retirado"', $status === 'em_preparo', (string) $status);

// em_preparo -> saiu_entrega -> entregue
requisitar('admin', 'admin/pedidos/status', ['csrf_token' => $csrfAdmin, 'id' => (string) $pedidoEntrega, 'status' => 'saiu_entrega']);
requisitar('admin', 'admin/pedidos/status', ['csrf_token' => $csrfAdmin, 'id' => (string) $pedidoEntrega, 'status' => 'entregue']);
$final = $pdo->query("SELECT status, concluido_em, atualizado_por FROM pedidos WHERE id = {$pedidoEntrega}")->fetch(PDO::FETCH_ASSOC);
verificar('Chegou em "entregue"', $final['status'] === 'entregue');
verificar('concluido_em preenchido na conclusao', $final['concluido_em'] !== null);
verificar('Autoria do administrador gravada', (int) $final['atualizado_por'] > 0);

// Estado terminal nao aceita mais nada
$r = requisitar('admin', 'admin/pedidos/status', ['csrf_token' => $csrfAdmin, 'id' => (string) $pedidoEntrega, 'status' => 'em_preparo']);
$status = $pdo->query("SELECT status FROM pedidos WHERE id = {$pedidoEntrega}")->fetchColumn();
verificar('Estado terminal nao volta atras', $status === 'entregue', (string) $status);

// Pedido de RETIRADA: em_preparo -> retirado
requisitar('admin', 'admin/pedidos/status', ['csrf_token' => $csrfAdmin, 'id' => (string) $pedidoRetirada, 'status' => 'em_preparo']);
requisitar('admin', 'admin/pedidos/status', ['csrf_token' => $csrfAdmin, 'id' => (string) $pedidoRetirada, 'status' => 'retirado']);
$statusRetirada = $pdo->query("SELECT status FROM pedidos WHERE id = {$pedidoRetirada}")->fetchColumn();
verificar('Retirada termina em "retirado"', $statusRetirada === 'retirado', (string) $statusRetirada);

// Cancelamento é da Fase 8: deve ser recusado agora
$pdo->exec("UPDATE pedidos SET status = 'recebido', concluido_em = NULL WHERE id = {$pedidoRetirada}");
$r = requisitar('admin', 'admin/pedidos/status', ['csrf_token' => $csrfAdmin, 'id' => (string) $pedidoRetirada, 'status' => 'cancelado']);
$status = $pdo->query("SELECT status FROM pedidos WHERE id = {$pedidoRetirada}")->fetchColumn();
verificar('Cancelamento recusado nesta fase (e da Fase 8)', $status === 'recebido', (string) $status);

// Status inventado
$r = requisitar('admin', 'admin/pedidos/status', ['csrf_token' => $csrfAdmin, 'id' => (string) $pedidoRetirada, 'status' => 'voando']);
$status = $pdo->query("SELECT status FROM pedidos WHERE id = {$pedidoRetirada}")->fetchColumn();
verificar('Status inventado recusado', $status === 'recebido', (string) $status);

// Status sem CSRF
$r = requisitar('admin', 'admin/pedidos/status', ['id' => (string) $pedidoRetirada, 'status' => 'em_preparo']);
verificar('Avanco de status sem CSRF recusado', $r['codigo'] === 403, 'codigo ' . $r['codigo']);

// -------------------------------------------------------------------------
echo "\n7) Tempo estimado\n";

requisitar('admin', 'admin/pedidos/tempo', ['csrf_token' => $csrfAdmin, 'id' => (string) $pedidoRetirada, 'tempo_estimado_min' => '70']);
$tempo = (int) $pdo->query("SELECT tempo_estimado_min FROM pedidos WHERE id = {$pedidoRetirada}")->fetchColumn();
verificar('Tempo estimado atualizado para 70', $tempo === 70, (string) $tempo);

requisitar('admin', 'admin/pedidos/tempo', ['csrf_token' => $csrfAdmin, 'id' => (string) $pedidoRetirada, 'tempo_estimado_min' => '0']);
$tempo = (int) $pdo->query("SELECT tempo_estimado_min FROM pedidos WHERE id = {$pedidoRetirada}")->fetchColumn();
verificar('Tempo invalido recusado', $tempo === 70, (string) $tempo);

// -------------------------------------------------------------------------
echo "\n8) Filtros do painel\n";

$r = requisitar('admin', 'admin/pedidos?status=recebido');
verificar('Filtro por status funciona', substr_count($r['corpo'], 'data-pedido-id=') === 1, 'linhas encontradas');

$r = requisitar('admin', 'admin/pedidos?cliente=Maria');
verificar('Filtro por cliente encontra', substr_count($r['corpo'], 'data-pedido-id=') === 2);

$r = requisitar('admin', 'admin/pedidos?cliente=Inexistente');
verificar('Filtro sem resultado mostra estado vazio', str_contains($r['corpo'], 'Nenhum pedido no filtro'));

$r = requisitar('admin', 'admin/pedidos?de=2000-01-01&ate=2000-01-02');
verificar('Filtro por periodo antigo nao traz nada', str_contains($r['corpo'], 'Nenhum pedido no filtro'));

$r = requisitar('admin', 'admin/pedidos?status=inventado');
verificar('Status invalido no filtro e ignorado', substr_count($r['corpo'], 'data-pedido-id=') === 2);

$r = requisitar('admin', 'admin/pedidos?de=xx&ate=99-99-99');
verificar('Data invalida no filtro e ignorada', substr_count($r['corpo'], 'data-pedido-id=') === 2);

// -------------------------------------------------------------------------
echo "\n9) Detalhe do pedido (tela A04)\n";

$r = requisitar('admin', 'admin/pedidos/detalhe?id=' . $pedidoEntrega);
verificar('Detalhe abre', $r['codigo'] === 200);
verificar('Detalhe mostra o cliente', str_contains($r['corpo'], 'Maria Teste'));
verificar('Detalhe mostra o endereco', str_contains($r['corpo'], 'Rua dos Andradas'));
verificar('Pedido concluido nao oferece avanco', str_contains($r['corpo'], 'encerrado'));

$r = requisitar('admin', 'admin/pedidos/detalhe?id=99999', null, false);
verificar('Detalhe de pedido inexistente responde 404', $r['codigo'] === 404, 'codigo ' . $r['codigo']);

// -------------------------------------------------------------------------
echo "\n10) Escape de conteudo do cliente\n";

$pdo->exec(
    "UPDATE pedidos SET observacao_geral = '<script>alert(1)</script>' WHERE id = {$pedidoEntrega}"
);

$r = requisitar('admin', 'admin/pedidos/comanda?id=' . $pedidoEntrega);
verificar('Comanda escapa script', str_contains($r['corpo'], '&lt;script&gt;') && !str_contains($r['corpo'], '<script>alert(1)</script>'));

$r = requisitar('admin', 'admin/pedidos/detalhe?id=' . $pedidoEntrega);
verificar('Detalhe escapa script', str_contains($r['corpo'], '&lt;script&gt;') && !str_contains($r['corpo'], '<script>alert(1)</script>'));

// -------------------------------------------------------------------------
echo "\n-- Limpando os dados de teste --\n";

$pdo->exec('DELETE FROM pedidos');
$pdo->exec('ALTER TABLE pedidos AUTO_INCREMENT = 1');
$pdo->exec('DELETE FROM enderecos');
$pdo->exec('ALTER TABLE enderecos AUTO_INCREMENT = 1');

$restou = (int) $pdo->query('SELECT COUNT(*) FROM pedidos')->fetchColumn()
    + (int) $pdo->query('SELECT COUNT(*) FROM pedido_itens')->fetchColumn()
    + (int) $pdo->query('SELECT COUNT(*) FROM enderecos')->fetchColumn();

verificar('Limpeza completa', $restou === 0, (string) $restou);

foreach (['cliente', 'admin', 'anonimo'] as $sessao) {
    @unlink(sys_get_temp_dir() . '/devorandos_fase07_painel_' . $sessao . '.txt');
}

echo "\n== Resultado: {$aprovados} aprovados, {$reprovados} reprovados ==\n";

exit($reprovados === 0 ? 0 : 1);
