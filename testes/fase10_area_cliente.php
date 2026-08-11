<?php
/**
 * Testes da Fase 10 — meus pedidos, avaliação, conta e endereços.
 *
 * Limpa o próprio estado no início e no fim.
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

foreach (['cliente', 'admin', 'outro', 'anonimo'] as $s) {
    @unlink(sys_get_temp_dir() . '/devorandos_fase10_area_cliente_' . $s . '.txt');
}

$pdo->exec('DELETE FROM avaliacoes_pedido');
$pdo->exec('DELETE FROM pedidos');
$pdo->exec('ALTER TABLE pedidos AUTO_INCREMENT = 1');
$pdo->exec('DELETE FROM enderecos');
$pdo->exec('ALTER TABLE enderecos AUTO_INCREMENT = 1');

function requisitar(string $sessao, string $rota, ?array $post = null, bool $seguir = true): array
{
    $arquivo = sys_get_temp_dir() . '/devorandos_fase10_area_cliente_' . $sessao . '.txt';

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

function criarPedido(PDO $pdo, string $sessao, string $tipo, int $enderecoId): int
{
    requisitar($sessao, 'carrinho/esvaziar', ['csrf_token' => token($sessao, 'carrinho')]);
    requisitar($sessao, 'carrinho/adicionar', [
        'csrf_token' => token($sessao, 'produto?id=4'),
        'produto_id' => '4',
        'quantidade' => '1',
    ]);

    $dados = [
        'csrf_token'      => token($sessao, 'checkout'),
        'tipo_entrega'    => $tipo,
        'forma_pagamento' => 'dinheiro',
    ];

    if ($tipo === 'entrega') {
        $dados['endereco_id'] = (string) $enderecoId;
    }

    requisitar($sessao, 'checkout/confirmar', $dados);

    return (int) $pdo->query('SELECT MAX(id) FROM pedidos')->fetchColumn();
}

echo "== Testes da Fase 10 ==\n\n";

// -------------------------------------------------------------------------
echo "0) Protecao das rotas do cliente\n";

foreach (['meus-pedidos', 'minha-conta', 'meus-enderecos'] as $rota) {
    $r = requisitar('anonimo', $rota, null, false);
    verificar("Visitante nao acessa /{$rota}", $r['codigo'] === 302, 'codigo ' . $r['codigo']);
}

requisitar('cliente', 'entrar', [
    'csrf_token' => token('cliente', 'entrar'),
    'email'      => 'maria.teste@exemplo.com.br',
    'senha'      => 'SenhaTeste123',
]);

$clienteId = (int) $pdo->query("SELECT id FROM usuarios WHERE email = 'maria.teste@exemplo.com.br'")->fetchColumn();

// -------------------------------------------------------------------------
echo "\n1) Enderecos: cadastro, principal, edicao e exclusao\n";

$centro = (int) $pdo->query("SELECT id FROM taxas_entrega WHERE bairro = 'Centro' AND ativo = 1")->fetchColumn();
$cidadeBaixa = (int) $pdo->query("SELECT id FROM taxas_entrega WHERE bairro = 'Cidade Baixa' AND ativo = 1")->fetchColumn();

requisitar('cliente', 'meus-enderecos/salvar', [
    'csrf_token'      => token('cliente', 'meus-enderecos/novo'),
    'taxa_entrega_id' => (string) $centro,
    'apelido'         => 'Casa',
    'logradouro'      => 'Rua dos Andradas',
    'numero'          => '1000',
]);

$primeiro = $pdo->query('SELECT * FROM enderecos ORDER BY id DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC);
verificar('Primeiro endereco criado', $primeiro !== false);
verificar('Primeiro endereco vira principal automaticamente', (int) $primeiro['principal'] === 1);
$idCasa = (int) $primeiro['id'];

requisitar('cliente', 'meus-enderecos/salvar', [
    'csrf_token'      => token('cliente', 'meus-enderecos/novo'),
    'taxa_entrega_id' => (string) $cidadeBaixa,
    'apelido'         => 'Trabalho',
    'logradouro'      => 'Rua da Republica',
    'numero'          => '200',
]);

$idTrabalho = (int) $pdo->query('SELECT MAX(id) FROM enderecos')->fetchColumn();
verificar('Segundo endereco NAO vira principal sozinho', (int) $pdo->query("SELECT principal FROM enderecos WHERE id = {$idTrabalho}")->fetchColumn() === 0);

$csrfCliente = token('cliente', 'meus-enderecos');

requisitar('cliente', 'meus-enderecos/principal', ['csrf_token' => $csrfCliente, 'id' => (string) $idTrabalho]);
$principais = (int) $pdo->query("SELECT COUNT(*) FROM enderecos WHERE usuario_id = {$clienteId} AND excluido_em IS NULL AND principal = 1")->fetchColumn();
verificar('Trocar o principal deixa exatamente um', $principais === 1, (string) $principais);
verificar('O novo principal e o escolhido', (int) $pdo->query("SELECT principal FROM enderecos WHERE id = {$idTrabalho}")->fetchColumn() === 1);

// Edicao
requisitar('cliente', 'meus-enderecos/salvar', [
    'csrf_token'      => token('cliente', 'meus-enderecos/editar?id=' . $idCasa),
    'id'              => (string) $idCasa,
    'taxa_entrega_id' => (string) $centro,
    'apelido'         => 'Casa nova',
    'logradouro'      => 'Rua Nova',
    'numero'          => '55',
]);
$editado = $pdo->query("SELECT apelido, logradouro, numero FROM enderecos WHERE id = {$idCasa}")->fetch(PDO::FETCH_ASSOC);
verificar('Endereco editado', $editado['apelido'] === 'Casa nova' && $editado['logradouro'] === 'Rua Nova');

// Exclusao do principal transfere o papel
requisitar('cliente', 'meus-enderecos/excluir', ['csrf_token' => $csrfCliente, 'id' => (string) $idTrabalho]);
$excluido = $pdo->query("SELECT excluido_em FROM enderecos WHERE id = {$idTrabalho}")->fetchColumn();
verificar('Endereco excluido logicamente', $excluido !== null);
verificar('Papel de principal passou para o que sobrou', (int) $pdo->query("SELECT principal FROM enderecos WHERE id = {$idCasa}")->fetchColumn() === 1);

$r = requisitar('cliente', 'meus-enderecos');
verificar('Excluido some da listagem', !str_contains($r['corpo'], 'Rua da Republica'));
verificar('Com um endereco so, nao oferece excluir', !str_contains($r['corpo'], 'Excluir</button>'));

// -------------------------------------------------------------------------
echo "\n2) Enderecos de OUTRO cliente\n";

$outroId = (int) $pdo->query("SELECT id FROM usuarios WHERE perfil = 'administrador' ORDER BY id LIMIT 1")->fetchColumn();
$pdo->exec(
    "INSERT INTO enderecos (usuario_id, taxa_entrega_id, logradouro, numero, principal, criado_em)
     VALUES ({$outroId}, {$centro}, 'Rua do Intruso', '999', 1, '" . date('Y-m-d H:i:s') . "')"
);
$enderecoAlheio = (int) $pdo->lastInsertId();

$r = requisitar('cliente', 'meus-enderecos/editar?id=' . $enderecoAlheio, null, false);
verificar('Editar endereco alheio responde 404', $r['codigo'] === 404, 'codigo ' . $r['codigo']);

requisitar('cliente', 'meus-enderecos/excluir', ['csrf_token' => $csrfCliente, 'id' => (string) $enderecoAlheio]);
verificar('Endereco alheio NAO foi excluido', $pdo->query("SELECT excluido_em FROM enderecos WHERE id = {$enderecoAlheio}")->fetchColumn() === null);

requisitar('cliente', 'meus-enderecos/principal', ['csrf_token' => $csrfCliente, 'id' => (string) $enderecoAlheio]);
verificar('Nao rouba o principal do outro cliente', (int) $pdo->query("SELECT principal FROM enderecos WHERE id = {$enderecoAlheio}")->fetchColumn() === 1);
verificar('E nao perdeu o proprio principal', (int) $pdo->query("SELECT principal FROM enderecos WHERE id = {$idCasa}")->fetchColumn() === 1);

$pdo->exec("DELETE FROM enderecos WHERE id = {$enderecoAlheio}");

// -------------------------------------------------------------------------
echo "\n3) Meus pedidos (T14)\n";

$r = requisitar('cliente', 'meus-pedidos');
verificar('Estado vazio quando nao ha pedidos', str_contains($r['corpo'], 'ainda não fez pedidos'));

$p1 = criarPedido($pdo, 'cliente', 'entrega', $idCasa);
$p2 = criarPedido($pdo, 'cliente', 'retirada', $idCasa);

$r = requisitar('cliente', 'meus-pedidos');
verificar('Lista mostra os dois pedidos', substr_count($r['corpo'], 'Ver detalhe') === 2);

$r = requisitar('cliente', 'meus-pedidos?status=recebido');
verificar('Filtro por status funciona', substr_count($r['corpo'], 'Ver detalhe') === 2);

$r = requisitar('cliente', 'meus-pedidos?status=entregue');
verificar('Filtro sem resultado mostra estado vazio', str_contains($r['corpo'], 'Nenhum pedido nesse filtro'));

$r = requisitar('cliente', 'meus-pedidos?de=2000-01-01&ate=2000-01-02');
verificar('Filtro por periodo antigo nao traz nada', str_contains($r['corpo'], 'Nenhum pedido nesse filtro'));

$r = requisitar('cliente', 'meus-pedidos?status=inventado&de=xx');
verificar('Filtros invalidos sao ignorados', substr_count($r['corpo'], 'Ver detalhe') === 2);

// Pedido de outro cliente nao aparece
$pdo->exec(
    "INSERT INTO pedidos (usuario_id, tipo_entrega, status, forma_pagamento, situacao_pagamento,
        subtotal, valor_taxa_entrega, valor_total, tempo_estimado_min, cliente_nome, cliente_telefone, criado_em)
     VALUES ({$outroId}, 'retirada', 'recebido', 'dinheiro', 'pendente', 10.00, 0.00, 10.00, 45,
        'Outro Cliente', '51900000000', '" . date('Y-m-d H:i:s') . "')"
);
$pedidoAlheio = (int) $pdo->lastInsertId();

$r = requisitar('cliente', 'meus-pedidos');
verificar('Pedido de outro cliente NAO aparece na lista', !str_contains($r['corpo'], 'Outro Cliente'));
verificar('E a lista continua com dois', substr_count($r['corpo'], 'Ver detalhe') === 2);

// -------------------------------------------------------------------------
echo "\n4) Detalhe do pedido (T15)\n";

$r = requisitar('cliente', 'meus-pedidos/detalhe?pedido=' . $p1);
verificar('Detalhe abre', $r['codigo'] === 200);
verificar('Mostra a linha do tempo', str_contains($r['corpo'], 'linha-tempo'));
verificar('Avisa que nao atualiza sozinha', str_contains($r['corpo'], 'não se atualiza sozinha'));
verificar('Oferece atualizar agora', str_contains($r['corpo'], 'Atualizar agora'));
verificar('Oferece cancelar em "Recebido"', str_contains($r['corpo'], 'Cancelar pedido'));
verificar('NAO oferece avaliar em pedido nao concluido', !str_contains($r['corpo'], 'Avaliar pedido'));

$r = requisitar('cliente', 'meus-pedidos/detalhe?pedido=' . $pedidoAlheio, null, false);
verificar('Detalhe de pedido alheio responde 404', $r['codigo'] === 404, 'codigo ' . $r['codigo']);

$r = requisitar('cliente', 'meus-pedidos/detalhe?pedido=99999', null, false);
verificar('Detalhe de pedido inexistente responde 404', $r['codigo'] === 404, 'codigo ' . $r['codigo']);

// Linha do tempo de retirada tem 3 etapas; de entrega tem 4
$r = requisitar('cliente', 'meus-pedidos/detalhe?pedido=' . $p2);
verificar('Retirada tem 3 etapas', substr_count($r['corpo'], '<li class="linha-tempo__etapa') === 3, (string) substr_count($r['corpo'], '<li class="linha-tempo__etapa'));

$r = requisitar('cliente', 'meus-pedidos/detalhe?pedido=' . $p1);
verificar('Entrega tem 4 etapas', substr_count($r['corpo'], '<li class="linha-tempo__etapa') === 4, (string) substr_count($r['corpo'], '<li class="linha-tempo__etapa'));

// -------------------------------------------------------------------------
echo "\n5) Avaliacao (T16)\n";

requisitar('admin', 'admin/entrar', [
    'csrf_token' => token('admin', 'admin/entrar'),
    'email'      => 'teste.admin@exemplo.com.br',
    'senha'      => 'SenhaTeste123',
]);
$csrfAdmin = token('admin', 'admin/pedidos');

// Pedido ainda nao concluido nao pode ser avaliado
$r = requisitar('cliente', 'meus-pedidos/avaliar?pedido=' . $p1);
verificar('Nao avalia pedido nao concluido', str_contains($r['corpo'], 'já concluídos'));

$antes = (int) $pdo->query('SELECT COUNT(*) FROM avaliacoes_pedido')->fetchColumn();
requisitar('cliente', 'meus-pedidos/avaliar', [
    'csrf_token' => token('cliente', 'meus-pedidos'),
    'pedido'     => (string) $p1,
    'nota'       => '5',
]);
verificar('Servidor recusa avaliacao de pedido nao concluido', (int) $pdo->query('SELECT COUNT(*) FROM avaliacoes_pedido')->fetchColumn() === $antes);

// Conclui o pedido de retirada
requisitar('admin', 'admin/pedidos/status', ['csrf_token' => $csrfAdmin, 'id' => (string) $p2, 'status' => 'em_preparo']);
requisitar('admin', 'admin/pedidos/status', ['csrf_token' => $csrfAdmin, 'id' => (string) $p2, 'status' => 'retirado']);

$r = requisitar('cliente', 'meus-pedidos/detalhe?pedido=' . $p2);
verificar('Pedido concluido oferece avaliar', str_contains($r['corpo'], 'Avaliar pedido'));

$r = requisitar('cliente', 'meus-pedidos/avaliar?pedido=' . $p2);
verificar('Formulario de avaliacao abre', $r['codigo'] === 200 && str_contains($r['corpo'], 'Sua nota'));

// Nota fora da faixa
requisitar('cliente', 'meus-pedidos/avaliar', [
    'csrf_token' => token('cliente', 'meus-pedidos/avaliar?pedido=' . $p2),
    'pedido'     => (string) $p2,
    'nota'       => '9',
]);
verificar('Nota fora de 1 a 5 e recusada', (int) $pdo->query('SELECT COUNT(*) FROM avaliacoes_pedido')->fetchColumn() === 0);

// Sem CSRF
$r = requisitar('cliente', 'meus-pedidos/avaliar', ['pedido' => (string) $p2, 'nota' => '5']);
verificar('Avaliar sem CSRF e recusado', $r['codigo'] === 403, 'codigo ' . $r['codigo']);

// Avaliacao valida
$r = requisitar('cliente', 'meus-pedidos/avaliar', [
    'csrf_token' => token('cliente', 'meus-pedidos/avaliar?pedido=' . $p2),
    'pedido'     => (string) $p2,
    'nota'       => '4',
    'comentario' => 'Chegou quentinho',
]);

$avaliacao = $pdo->query("SELECT * FROM avaliacoes_pedido WHERE pedido_id = {$p2}")->fetch(PDO::FETCH_ASSOC);
verificar('Avaliacao gravada', $avaliacao !== false);
verificar('Nota gravada', (int) ($avaliacao['nota'] ?? 0) === 4);
verificar('Comentario gravado', ($avaliacao['comentario'] ?? '') === 'Chegou quentinho');
verificar('Vinculada ao cliente', (int) ($avaliacao['usuario_id'] ?? 0) === $clienteId);
verificar('Mensagem de agradecimento', str_contains($r['corpo'], 'Obrigado pela avaliação'));

// Uma por pedido
$r = requisitar('cliente', 'meus-pedidos/avaliar?pedido=' . $p2);
verificar('Segunda avaliacao e recusada', str_contains($r['corpo'], 'já foi avaliado'));
verificar('Continua com uma avaliacao so', (int) $pdo->query('SELECT COUNT(*) FROM avaliacoes_pedido')->fetchColumn() === 1);

// O cliente NAO ve a propria avaliacao depois de enviar (FSD 8.2)
$r = requisitar('cliente', 'meus-pedidos/detalhe?pedido=' . $p2);
verificar('Cliente nao ve o proprio comentario', !str_contains($r['corpo'], 'Chegou quentinho'));
verificar('Detalhe nao oferece avaliar de novo', !str_contains($r['corpo'], 'Avaliar pedido'));

$r = requisitar('cliente', 'meus-pedidos');
verificar('Lista marca o pedido como avaliado', str_contains($r['corpo'], 'Avaliado'));

// Avaliar pedido de outro cliente
$pdo->exec("UPDATE pedidos SET status = 'retirado', concluido_em = '" . date('Y-m-d H:i:s') . "' WHERE id = {$pedidoAlheio}");
$r = requisitar('cliente', 'meus-pedidos/avaliar?pedido=' . $pedidoAlheio, null, false);
verificar('Avaliar pedido alheio responde 404', $r['codigo'] === 404, 'codigo ' . $r['codigo']);

// -------------------------------------------------------------------------
echo "\n6) Minha conta (T09)\n";

$r = requisitar('cliente', 'minha-conta');
verificar('Tela abre', $r['codigo'] === 200 && str_contains($r['corpo'], 'Meus dados'));
verificar('E-mail aparece desabilitado', str_contains($r['corpo'], 'disabled'));

requisitar('cliente', 'minha-conta/salvar', [
    'csrf_token' => token('cliente', 'minha-conta'),
    'nome'       => 'Maria Teste Silva',
    'telefone'   => '51988887777',
    'cpf'        => '',
]);
$dados = $pdo->query("SELECT nome, telefone, atualizado_por FROM usuarios WHERE id = {$clienteId}")->fetch(PDO::FETCH_ASSOC);
verificar('Nome atualizado', $dados['nome'] === 'Maria Teste Silva', (string) $dados['nome']);
verificar('Telefone atualizado', $dados['telefone'] === '51988887777');
verificar('Autoria e do proprio cliente', (int) $dados['atualizado_por'] === $clienteId);

// Nome invalido
requisitar('cliente', 'minha-conta/salvar', [
    'csrf_token' => token('cliente', 'minha-conta'),
    'nome'       => 'A',
    'telefone'   => '51988887777',
]);
verificar('Nome curto e recusado', $pdo->query("SELECT nome FROM usuarios WHERE id = {$clienteId}")->fetchColumn() === 'Maria Teste Silva');

// Telefone invalido
requisitar('cliente', 'minha-conta/salvar', [
    'csrf_token' => token('cliente', 'minha-conta'),
    'nome'       => 'Maria Teste Silva',
    'telefone'   => '123',
]);
verificar('Telefone curto e recusado', $pdo->query("SELECT telefone FROM usuarios WHERE id = {$clienteId}")->fetchColumn() === '51988887777');

// E-mail nao muda mesmo se enviado
requisitar('cliente', 'minha-conta/salvar', [
    'csrf_token' => token('cliente', 'minha-conta'),
    'nome'       => 'Maria Teste Silva',
    'telefone'   => '51988887777',
    'email'      => 'invasor@exemplo.com',
]);
verificar('E-mail forjado no POST e ignorado', $pdo->query("SELECT email FROM usuarios WHERE id = {$clienteId}")->fetchColumn() === 'maria.teste@exemplo.com.br');

// Perfil nao muda mesmo se enviado
requisitar('cliente', 'minha-conta/salvar', [
    'csrf_token' => token('cliente', 'minha-conta'),
    'nome'       => 'Maria Teste Silva',
    'telefone'   => '51988887777',
    'perfil'     => 'administrador',
]);
verificar('Perfil forjado no POST e ignorado', $pdo->query("SELECT perfil FROM usuarios WHERE id = {$clienteId}")->fetchColumn() === 'cliente');

// -------------------------------------------------------------------------
echo "\n7) Troca de senha\n";

$hashAntes = (string) $pdo->query("SELECT senha_hash FROM usuarios WHERE id = {$clienteId}")->fetchColumn();

requisitar('cliente', 'minha-conta/senha', [
    'csrf_token'         => token('cliente', 'minha-conta'),
    'senha_atual'        => 'SenhaErrada999',
    'senha'              => 'NovaSenha123',
    'confirmacao_senha'  => 'NovaSenha123',
]);
verificar('Senha atual errada impede a troca', (string) $pdo->query("SELECT senha_hash FROM usuarios WHERE id = {$clienteId}")->fetchColumn() === $hashAntes);

requisitar('cliente', 'minha-conta/senha', [
    'csrf_token'        => token('cliente', 'minha-conta'),
    'senha_atual'       => 'SenhaTeste123',
    'senha'             => 'NovaSenha123',
    'confirmacao_senha' => 'OutraCoisa456',
]);
verificar('Confirmacao divergente impede a troca', (string) $pdo->query("SELECT senha_hash FROM usuarios WHERE id = {$clienteId}")->fetchColumn() === $hashAntes);

$r = requisitar('cliente', 'minha-conta/senha', [
    'csrf_token'        => token('cliente', 'minha-conta'),
    'senha_atual'       => 'SenhaTeste123',
    'senha'             => 'NovaSenha123',
    'confirmacao_senha' => 'NovaSenha123',
]);
$hashDepois = (string) $pdo->query("SELECT senha_hash FROM usuarios WHERE id = {$clienteId}")->fetchColumn();
verificar('Senha trocada', $hashDepois !== $hashAntes);
verificar('Nova senha confere', password_verify('NovaSenha123', $hashDepois));
verificar('Mensagem de sucesso', str_contains($r['corpo'], 'Senha alterada'));

// A sessao continua valida depois da troca
$r = requisitar('cliente', 'minha-conta');
verificar('Cliente continua autenticado apos trocar a senha', str_contains($r['corpo'], 'Meus dados'));

$log = $pdo->query("SELECT evento FROM logs_seguranca WHERE evento = 'SENHA_REDEFINIDA' AND usuario_id = {$clienteId}")->fetch();
verificar('Log SENHA_REDEFINIDA gravado', $log !== false);

// A senha original só volta na LIMPEZA, no fim. Trocar o hash direto no banco
// derruba a sessão do cliente — a sessão guarda uma impressão da senha —, e
// os testes seguintes cairiam na tela de login sem motivo aparente.

// -------------------------------------------------------------------------
echo "\n8) Escape de conteudo\n";

$pdo->exec("UPDATE avaliacoes_pedido SET comentario = '<script>alert(1)</script>' WHERE pedido_id = {$p2}");
$pdo->exec("UPDATE pedidos SET observacao_geral = '<script>alert(2)</script>' WHERE id = {$p1}");

$r = requisitar('cliente', 'meus-pedidos/detalhe?pedido=' . $p1);
verificar('Observacao escapada no detalhe', str_contains($r['corpo'], '&lt;script&gt;') && !str_contains($r['corpo'], '<script>alert(2)</script>'));

// -------------------------------------------------------------------------
echo "\n-- Limpando os dados de teste --\n";

$pdo->exec('DELETE FROM avaliacoes_pedido');
$pdo->exec('DELETE FROM pedidos');
$pdo->exec('ALTER TABLE pedidos AUTO_INCREMENT = 1');
$pdo->exec('DELETE FROM enderecos');
$pdo->exec('ALTER TABLE enderecos AUTO_INCREMENT = 1');
$pdo->exec("DELETE FROM logs_seguranca WHERE evento IN ('SENHA_REDEFINIDA','PEDIDO_CANCELADO')");
$pdo->exec("UPDATE usuarios SET nome = 'Maria Teste', telefone = '51999991234' WHERE id = {$clienteId}");

// Devolve a senha original, para as outras suítes continuarem funcionando.
$devolverSenha = $pdo->prepare('UPDATE usuarios SET senha_hash = :h WHERE id = :id');
$devolverSenha->execute([':h' => password_hash('SenhaTeste123', PASSWORD_DEFAULT), ':id' => $clienteId]);

$restou = (int) $pdo->query('SELECT COUNT(*) FROM pedidos')->fetchColumn()
    + (int) $pdo->query('SELECT COUNT(*) FROM enderecos')->fetchColumn()
    + (int) $pdo->query('SELECT COUNT(*) FROM avaliacoes_pedido')->fetchColumn();

verificar('Limpeza completa', $restou === 0, (string) $restou);

foreach (['cliente', 'admin', 'outro', 'anonimo'] as $s) {
    @unlink(sys_get_temp_dir() . '/devorandos_fase10_area_cliente_' . $s . '.txt');
}

echo "\n== Resultado: {$aprovados} aprovados, {$reprovados} reprovados ==\n";

exit($reprovados === 0 ? 0 : 1);
