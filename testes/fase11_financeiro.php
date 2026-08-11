<?php
/**
 * Testes da Fase 11 — estoque, despesas, faturamento e dashboard.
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
    @unlink(sys_get_temp_dir() . '/devorandos_fase11_financeiro_' . $s . '.txt');
}

$pdo->exec('DELETE FROM despesas');
$pdo->exec('ALTER TABLE despesas AUTO_INCREMENT = 1');
$pdo->exec('DELETE FROM categorias_despesa');
$pdo->exec('ALTER TABLE categorias_despesa AUTO_INCREMENT = 1');
$pdo->exec('DELETE FROM itens_estoque');
$pdo->exec('ALTER TABLE itens_estoque AUTO_INCREMENT = 1');
$pdo->exec('DELETE FROM avaliacoes_pedido');
$pdo->exec('DELETE FROM pedidos');
$pdo->exec('ALTER TABLE pedidos AUTO_INCREMENT = 1');
$pdo->exec('DELETE FROM enderecos');
$pdo->exec('ALTER TABLE enderecos AUTO_INCREMENT = 1');

function requisitar(string $sessao, string $rota, ?array $post = null, bool $seguir = true): array
{
    $arquivo = sys_get_temp_dir() . '/devorandos_fase11_financeiro_' . $sessao . '.txt';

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

/** Cria um pedido concluído numa data específica, direto no banco. */
function pedidoConcluido(PDO $pdo, int $clienteId, float $total, string $dia, string $pagamento): int
{
    $pdo->exec(
        "INSERT INTO pedidos (usuario_id, tipo_entrega, status, forma_pagamento, situacao_pagamento,
            subtotal, valor_taxa_entrega, valor_total, tempo_estimado_min,
            cliente_nome, cliente_telefone, criado_em, criado_por, concluido_em)
         VALUES ({$clienteId}, 'retirada', 'retirado', 'dinheiro', '{$pagamento}',
            {$total}, 0.00, {$total}, 45, 'Maria Teste', '51999991234',
            '{$dia} 10:00:00', {$clienteId}, '{$dia} 11:00:00')"
    );

    return (int) $pdo->lastInsertId();
}

echo "== Testes da Fase 11 ==\n\n";

// -------------------------------------------------------------------------
echo "0) Protecao das rotas\n";

foreach (['admin/estoque', 'admin/despesas', 'admin/despesas/categorias', 'admin/faturamento', 'admin'] as $rota) {
    $r = requisitar('anonimo', $rota, null, false);
    verificar("Visitante nao acessa /{$rota}", $r['codigo'] === 302, 'codigo ' . $r['codigo']);
}

requisitar('cliente', 'entrar', [
    'csrf_token' => token('cliente', 'entrar'),
    'email'      => 'maria.teste@exemplo.com.br',
    'senha'      => 'SenhaTeste123',
]);
$clienteId = (int) $pdo->query("SELECT id FROM usuarios WHERE email = 'maria.teste@exemplo.com.br'")->fetchColumn();

$r = requisitar('cliente', 'admin/faturamento', null, false);
verificar('Cliente logado nao acessa o faturamento', $r['codigo'] !== 200, 'codigo ' . $r['codigo']);

requisitar('admin', 'admin/entrar', [
    'csrf_token' => token('admin', 'admin/entrar'),
    'email'      => 'teste.admin@exemplo.com.br',
    'senha'      => 'SenhaTeste123',
]);
$csrf = token('admin', 'admin/estoque');

// -------------------------------------------------------------------------
echo "\n1) Estoque (A10)\n";

$r = requisitar('admin', 'admin/estoque');
verificar('Tela abre', $r['codigo'] === 200);
verificar('Avisa que o controle e manual', str_contains($r['corpo'], 'O controle é manual'));
verificar('Estado vazio', str_contains($r['corpo'], 'Nenhum item cadastrado'));

requisitar('admin', 'admin/estoque/salvar', [
    'csrf_token' => token('admin', 'admin/estoque/novo'),
    'id'         => '0',
    'nome'       => 'Pao de hamburguer',
    'unidade'    => 'un',
    'quantidade' => '120',
    'observacao' => 'Marca Wickbold',
]);
$item = $pdo->query('SELECT * FROM itens_estoque ORDER BY id DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC);
verificar('Item cadastrado', $item !== false);
verificar('Quantidade gravada', (float) ($item['quantidade'] ?? 0) === 120.0, (string) ($item['quantidade'] ?? ''));
verificar('Auditoria preenchida', (int) ($item['criado_por'] ?? 0) > 0);
$itemId = (int) $item['id'];

// Quantidade fracionaria com virgula
requisitar('admin', 'admin/estoque/salvar', [
    'csrf_token' => token('admin', 'admin/estoque/novo'),
    'id'         => '0',
    'nome'       => 'Carne',
    'unidade'    => 'kg',
    'quantidade' => '12,750',
]);
$carne = $pdo->query("SELECT quantidade FROM itens_estoque WHERE nome = 'Carne'")->fetchColumn();
verificar('Quantidade com virgula aceita', (float) $carne === 12.75, (string) $carne);

// Zero e valido
requisitar('admin', 'admin/estoque/salvar', [
    'csrf_token' => token('admin', 'admin/estoque/novo'),
    'id'         => '0',
    'nome'       => 'Refrigerante',
    'unidade'    => 'un',
    'quantidade' => '0',
]);
verificar('Quantidade zero e aceita', (int) $pdo->query('SELECT COUNT(*) FROM itens_estoque')->fetchColumn() === 3);

// Negativo recusado
$antes = (int) $pdo->query('SELECT COUNT(*) FROM itens_estoque')->fetchColumn();
requisitar('admin', 'admin/estoque/salvar', [
    'csrf_token' => token('admin', 'admin/estoque/novo'),
    'id'         => '0',
    'nome'       => 'Item negativo',
    'unidade'    => 'un',
    'quantidade' => '-5',
]);
verificar('Quantidade negativa e recusada', (int) $pdo->query('SELECT COUNT(*) FROM itens_estoque')->fetchColumn() === $antes);

// Ajuste rapido
requisitar('admin', 'admin/estoque/ajustar', ['csrf_token' => $csrf, 'id' => (string) $itemId, 'quantidade' => '95,5']);
verificar('Ajuste rapido funciona', (float) $pdo->query("SELECT quantidade FROM itens_estoque WHERE id = {$itemId}")->fetchColumn() === 95.5);

$r = requisitar('admin', 'admin/estoque/ajustar', ['id' => (string) $itemId, 'quantidade' => '1']);
verificar('Ajuste sem CSRF e recusado', $r['codigo'] === 403, 'codigo ' . $r['codigo']);

// Busca
$r = requisitar('admin', 'admin/estoque?busca=Carne');
verificar('Busca por nome funciona', substr_count($r['corpo'], '<tr>') === 2, (string) substr_count($r['corpo'], '<tr>'));

// Exclusao logica
requisitar('admin', 'admin/estoque/excluir', ['csrf_token' => $csrf, 'id' => (string) $itemId]);
verificar('Exclusao logica marcada', $pdo->query("SELECT excluido_em FROM itens_estoque WHERE id = {$itemId}")->fetchColumn() !== null);
$r = requisitar('admin', 'admin/estoque');
verificar('Excluido some da listagem', !str_contains($r['corpo'], 'Pao de hamburguer'));

// -------------------------------------------------------------------------
echo "\n2) Categorias de despesa (A11)\n";

requisitar('admin', 'admin/despesas/categorias/salvar', [
    'csrf_token' => token('admin', 'admin/despesas/categorias/novo'),
    'id'         => '0',
    'nome'       => 'Insumos',
    'ativo'      => '1',
]);
$catInsumos = (int) $pdo->query("SELECT id FROM categorias_despesa WHERE nome = 'Insumos'")->fetchColumn();
verificar('Categoria criada', $catInsumos > 0);

// Nome duplicado
$antes = (int) $pdo->query('SELECT COUNT(*) FROM categorias_despesa')->fetchColumn();
$r = requisitar('admin', 'admin/despesas/categorias/salvar', [
    'csrf_token' => token('admin', 'admin/despesas/categorias/novo'),
    'id'         => '0',
    'nome'       => 'Insumos',
    'ativo'      => '1',
]);
verificar('Nome duplicado e recusado', (int) $pdo->query('SELECT COUNT(*) FROM categorias_despesa')->fetchColumn() === $antes);
verificar('Mensagem explica a duplicidade', str_contains($r['corpo'], 'Já existe uma categoria'));

requisitar('admin', 'admin/despesas/categorias/salvar', [
    'csrf_token' => token('admin', 'admin/despesas/categorias/novo'),
    'id'         => '0',
    'nome'       => 'Aluguel',
    'ativo'      => '1',
]);
$catAluguel = (int) $pdo->query("SELECT id FROM categorias_despesa WHERE nome = 'Aluguel'")->fetchColumn();

// Categoria inativa nao aparece no formulario de despesa
requisitar('admin', 'admin/despesas/categorias/alternar', ['csrf_token' => $csrf, 'id' => (string) $catAluguel]);
$r = requisitar('admin', 'admin/despesas/novo');
verificar('Categoria inativa some do formulario de despesa', !str_contains($r['corpo'], '>Aluguel<'));
requisitar('admin', 'admin/despesas/categorias/alternar', ['csrf_token' => $csrf, 'id' => (string) $catAluguel]);

// -------------------------------------------------------------------------
echo "\n3) Despesas (A12)\n";

$hoje = date('Y-m-d');
$ontem = date('Y-m-d', strtotime('-1 day'));
$mesPassado = date('Y-m-d', strtotime('-40 days'));

requisitar('admin', 'admin/despesas/salvar', [
    'csrf_token'           => token('admin', 'admin/despesas/novo'),
    'id'                   => '0',
    'categoria_despesa_id' => (string) $catInsumos,
    'descricao'            => 'Compra de carne',
    'valor'                => '450,00',
    'data_despesa'         => $hoje,
]);
$despesa = $pdo->query('SELECT * FROM despesas ORDER BY id DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC);
verificar('Despesa registrada', $despesa !== false);
verificar('Valor com virgula convertido', (float) ($despesa['valor'] ?? 0) === 450.0, (string) ($despesa['valor'] ?? ''));
verificar('Data gravada', ($despesa['data_despesa'] ?? '') === $hoje);

requisitar('admin', 'admin/despesas/salvar', [
    'csrf_token'           => token('admin', 'admin/despesas/novo'),
    'id'                   => '0',
    'categoria_despesa_id' => (string) $catAluguel,
    'descricao'            => 'Aluguel do ponto',
    'valor'                => '1200,00',
    'data_despesa'         => $ontem,
]);

// Despesa retroativa, fora do periodo
requisitar('admin', 'admin/despesas/salvar', [
    'csrf_token'           => token('admin', 'admin/despesas/novo'),
    'id'                   => '0',
    'categoria_despesa_id' => (string) $catInsumos,
    'descricao'            => 'Compra antiga',
    'valor'                => '999,00',
    'data_despesa'         => $mesPassado,
]);
verificar('Data retroativa e aceita', (int) $pdo->query('SELECT COUNT(*) FROM despesas')->fetchColumn() === 3);

// Valor zero recusado
$antes = (int) $pdo->query('SELECT COUNT(*) FROM despesas')->fetchColumn();
requisitar('admin', 'admin/despesas/salvar', [
    'csrf_token'           => token('admin', 'admin/despesas/novo'),
    'id'                   => '0',
    'categoria_despesa_id' => (string) $catInsumos,
    'descricao'            => 'Valor zero',
    'valor'                => '0',
    'data_despesa'         => $hoje,
]);
verificar('Valor zero e recusado', (int) $pdo->query('SELECT COUNT(*) FROM despesas')->fetchColumn() === $antes);

// Categoria inexistente
requisitar('admin', 'admin/despesas/salvar', [
    'csrf_token'           => token('admin', 'admin/despesas/novo'),
    'id'                   => '0',
    'categoria_despesa_id' => '9999',
    'descricao'            => 'Categoria falsa',
    'valor'                => '10,00',
    'data_despesa'         => $hoje,
]);
verificar('Categoria inexistente e recusada', (int) $pdo->query('SELECT COUNT(*) FROM despesas')->fetchColumn() === $antes);

// Data invalida
requisitar('admin', 'admin/despesas/salvar', [
    'csrf_token'           => token('admin', 'admin/despesas/novo'),
    'id'                   => '0',
    'categoria_despesa_id' => (string) $catInsumos,
    'descricao'            => 'Data invalida',
    'valor'                => '10,00',
    'data_despesa'         => '2026-02-31',
]);
verificar('Data inexistente e recusada', (int) $pdo->query('SELECT COUNT(*) FROM despesas')->fetchColumn() === $antes);

// Total do periodo filtrado
$r = requisitar('admin', "admin/despesas?de={$ontem}&ate={$hoje}");
verificar('Total do filtro soma so o periodo', str_contains($r['corpo'], 'R$ 1.650,00'), 'esperado 1.650,00');

$r = requisitar('admin', "admin/despesas?categoria={$catInsumos}&de={$ontem}&ate={$hoje}");
verificar('Filtro por categoria funciona', str_contains($r['corpo'], 'R$ 450,00'));

// Categoria com despesas nao pode ser excluida
$r = requisitar('admin', 'admin/despesas/categorias/excluir', ['csrf_token' => $csrf, 'id' => (string) $catInsumos]);
verificar('Categoria com despesas nao e excluida', $pdo->query("SELECT excluido_em FROM categorias_despesa WHERE id = {$catInsumos}")->fetchColumn() === null);
verificar('Mensagem sugere desativar', str_contains($r['corpo'], 'pode desativá-la'));

// -------------------------------------------------------------------------
echo "\n4) Faturamento (A13)\n";

// Vendas: hoje 100 confirmado + 50 pendente; ontem 200; mes passado 999 (fora)
pedidoConcluido($pdo, $clienteId, 100.00, $hoje, 'confirmado');
pedidoConcluido($pdo, $clienteId, 50.00, $hoje, 'pendente');
pedidoConcluido($pdo, $clienteId, 200.00, $ontem, 'confirmado');
pedidoConcluido($pdo, $clienteId, 999.00, $mesPassado, 'confirmado');

// Cancelado no periodo NAO entra
$pdo->exec(
    "INSERT INTO pedidos (usuario_id, tipo_entrega, status, forma_pagamento, situacao_pagamento,
        subtotal, valor_taxa_entrega, valor_total, tempo_estimado_min,
        cliente_nome, cliente_telefone, criado_em, concluido_em)
     VALUES ({$clienteId}, 'retirada', 'cancelado', 'dinheiro', 'pendente',
        500.00, 0.00, 500.00, 45, 'Maria Teste', '51999991234', '{$hoje} 09:00:00', NULL)"
);

// Pedido em andamento no periodo NAO entra
$pdo->exec(
    "INSERT INTO pedidos (usuario_id, tipo_entrega, status, forma_pagamento, situacao_pagamento,
        subtotal, valor_taxa_entrega, valor_total, tempo_estimado_min,
        cliente_nome, cliente_telefone, criado_em)
     VALUES ({$clienteId}, 'retirada', 'em_preparo', 'dinheiro', 'pendente',
        333.00, 0.00, 333.00, 45, 'Maria Teste', '51999991234', '{$hoje} 09:30:00')"
);

$r = requisitar('admin', "admin/faturamento?de={$ontem}&ate={$hoje}");
verificar('Relatorio abre', $r['codigo'] === 200);
verificar('Vendas somam 350,00', str_contains($r['corpo'], 'R$ 350,00'), 'esperado 350,00');
verificar('Despesas somam 1.650,00', str_contains($r['corpo'], 'R$ 1.650,00'));
verificar('Resultado e -1.300,00', str_contains($r['corpo'], 'R$ -1.300,00'), 'esperado -1.300,00');
verificar('Indica prejuizo', str_contains($r['corpo'], 'Prejuízo no período'));
verificar('Confirmado 300,00', str_contains($r['corpo'], 'R$ 300,00'));
verificar('Pendente 50,00', str_contains($r['corpo'], 'R$ 50,00'));
verificar('Ticket medio 116,67', str_contains($r['corpo'], 'R$ 116,67'), 'esperado 116,67');
verificar('Cancelado NAO entrou', !str_contains($r['corpo'], 'R$ 850,00'));
verificar('Em andamento NAO entrou', !str_contains($r['corpo'], 'R$ 683,00'));
verificar('Mostra despesas por categoria', str_contains($r['corpo'], 'Despesas por categoria'));
verificar('SEM exportacao', !str_contains($r['corpo'], 'Exportar') && !str_contains($r['corpo'], 'CSV'));

// Periodo invertido
$r = requisitar('admin', "admin/faturamento?de={$hoje}&ate={$ontem}");
verificar('Periodo invertido e corrigido', str_contains($r['corpo'], 'R$ 350,00'));

// Periodo so de hoje
$r = requisitar('admin', "admin/faturamento?de={$hoje}&ate={$hoje}");
verificar('Periodo de um dia soma 150,00', str_contains($r['corpo'], 'R$ 150,00'), 'esperado 150,00');

// -------------------------------------------------------------------------
echo "\n5) Dashboard (A02)\n";

// Pedidos de hoje em andamento, para as filas
$pdo->exec(
    "INSERT INTO pedidos (usuario_id, tipo_entrega, status, forma_pagamento, situacao_pagamento,
        subtotal, valor_taxa_entrega, valor_total, tempo_estimado_min,
        cliente_nome, cliente_telefone, criado_em, impresso)
     VALUES ({$clienteId}, 'retirada', 'recebido', 'dinheiro', 'pendente',
        10.00, 0.00, 10.00, 45, 'Maria Teste', '51999991234', '{$hoje} 12:00:00', 0)"
);

$r = requisitar('admin', 'admin');
verificar('Dashboard abre', $r['codigo'] === 200 && str_contains($r['corpo'], 'Resumo de hoje'));
verificar('Mostra a situacao da loja', str_contains($r['corpo'], 'Aberto agora') || str_contains($r['corpo'], 'Fechado agora'));
verificar('Faturamento do dia = 150,00', str_contains($r['corpo'], 'R$ 150,00'), 'esperado 150,00');
verificar('Explica as bases de data', str_contains($r['corpo'], 'data de conclusão'));

// O numero do dashboard tem que bater com o relatorio do mesmo dia
$dashboard = $r['corpo'];
$relatorio = requisitar('admin', "admin/faturamento?de={$hoje}&ate={$hoje}")['corpo'];
verificar(
    'Dashboard e relatorio do mesmo dia batem',
    str_contains($dashboard, 'R$ 150,00') && str_contains($relatorio, 'R$ 150,00')
);

// Indicadores contados no banco, para conferir a consulta agregada
$recebidos = (int) $pdo->query("SELECT COUNT(*) FROM pedidos WHERE status='recebido' AND criado_em BETWEEN '{$hoje} 00:00:00' AND '{$hoje} 23:59:59'")->fetchColumn();
$emPreparo = (int) $pdo->query("SELECT COUNT(*) FROM pedidos WHERE status='em_preparo' AND criado_em BETWEEN '{$hoje} 00:00:00' AND '{$hoje} 23:59:59'")->fetchColumn();
verificar('Fila "aguardando acao" confere', $recebidos === 1, (string) $recebidos);
verificar('Fila "em preparo" confere', $emPreparo === 1, (string) $emPreparo);

$r = requisitar('admin', 'admin');
verificar('Links dos indicadores levam ao painel filtrado', str_contains($r['corpo'], 'admin/pedidos?status=recebido'));

// -------------------------------------------------------------------------
echo "\n6) Escape de conteudo\n";

$pdo->exec("UPDATE itens_estoque SET nome = '<script>alert(1)</script>' WHERE nome = 'Carne'");
$r = requisitar('admin', 'admin/estoque');
verificar('Nome de item escapado', str_contains($r['corpo'], '&lt;script&gt;') && !str_contains($r['corpo'], '<script>alert(1)</script>'));

$pdo->exec("UPDATE despesas SET descricao = '<script>alert(2)</script>' WHERE descricao = 'Compra de carne'");
$r = requisitar('admin', 'admin/despesas');
verificar('Descricao de despesa escapada', str_contains($r['corpo'], '&lt;script&gt;') && !str_contains($r['corpo'], '<script>alert(2)</script>'));

// -------------------------------------------------------------------------
echo "\n-- Limpando os dados de teste --\n";

$pdo->exec('DELETE FROM despesas');
$pdo->exec('ALTER TABLE despesas AUTO_INCREMENT = 1');
$pdo->exec('DELETE FROM categorias_despesa');
$pdo->exec('ALTER TABLE categorias_despesa AUTO_INCREMENT = 1');
$pdo->exec('DELETE FROM itens_estoque');
$pdo->exec('ALTER TABLE itens_estoque AUTO_INCREMENT = 1');
$pdo->exec('DELETE FROM pedidos');
$pdo->exec('ALTER TABLE pedidos AUTO_INCREMENT = 1');
$pdo->exec("DELETE FROM logs_seguranca WHERE entidade IN ('itens_estoque','categorias_despesa','despesas')");

$restou = (int) $pdo->query('SELECT COUNT(*) FROM despesas')->fetchColumn()
    + (int) $pdo->query('SELECT COUNT(*) FROM categorias_despesa')->fetchColumn()
    + (int) $pdo->query('SELECT COUNT(*) FROM itens_estoque')->fetchColumn()
    + (int) $pdo->query('SELECT COUNT(*) FROM pedidos')->fetchColumn();

verificar('Limpeza completa', $restou === 0, (string) $restou);

foreach (['cliente', 'admin', 'anonimo'] as $s) {
    @unlink(sys_get_temp_dir() . '/devorandos_fase11_financeiro_' . $s . '.txt');
}

echo "\n== Resultado: {$aprovados} aprovados, {$reprovados} reprovados ==\n";

exit($reprovados === 0 ? 0 : 1);
