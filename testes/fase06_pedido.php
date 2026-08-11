<?php
/**
 * Testes de FALHA da Fase 6 — exercita os caminhos que devem ser recusados.
 *
 * Usa cURL com cookie próprio para manter a sessão, como um navegador faria.
 * A cliente e a senha são as criadas por `preparar.php`.
 */

declare(strict_types=1);

require __DIR__ . '/apoio.php';

const EMAIL = 'maria.teste@exemplo.com.br';
const SENHA = 'SenhaTeste123';

$cookies = sys_get_temp_dir() . '/devorandos_fase06_pedido_' . getmypid() . '.txt';
$aprovados = 0;
$reprovados = 0;

// Marco do banco antes de começar. Tudo que nascer daqui para frente é desta
// suíte e é removido no fim: a suíte da Fase 7 conta pedidos, e um pedido
// esquecido aqui reprova lá.
$maiorPedidoAoIniciar = (int) pdo()->query('SELECT COALESCE(MAX(id), 0) FROM pedidos')->fetchColumn();

function requisitar(string $rota, ?array $post = null, bool $seguir = true): array
{
    global $cookies;

    $ch = curl_init(BASE . $rota);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_COOKIEJAR      => $cookies,
        CURLOPT_COOKIEFILE     => $cookies,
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

/** Extrai o token CSRF da página. */
function token(string $rota): string
{
    $resposta = requisitar($rota);

    if (preg_match('/name="csrf_token" value="([^"]+)"/', $resposta['corpo'], $achado) === 1) {
        return $achado[1];
    }

    return '';
}

function verificar(string $titulo, bool $condicao, string $detalhe = ''): void
{
    global $aprovados, $reprovados;

    if ($condicao) {
        $aprovados++;
        echo "  [OK]    {$titulo}\n";
        return;
    }

    $reprovados++;
    echo "  [FALHA] {$titulo}" . ($detalhe !== '' ? " -> {$detalhe}" : '') . "\n";
}

function pdo(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $pdo = new PDO(
            'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET,
            DB_USER,
            DB_PASS,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
    }

    return $pdo;
}

function pedidosNoBanco(): int
{
    return (int) pdo()->query('SELECT COUNT(*) FROM pedidos')->fetchColumn();
}

echo "== Testes de falha da Fase 6 ==\n\n";

// -------------------------------------------------------------------------
echo "1) CSRF e método HTTP\n";

$resposta = requisitar('carrinho/adicionar', ['produto_id' => '3', 'quantidade' => '1']);
verificar('POST sem token CSRF e recusado', $resposta['codigo'] === 403, 'codigo ' . $resposta['codigo']);

$resposta = requisitar('carrinho/adicionar', null, false);
verificar('GET em rota POST responde 404', $resposta['codigo'] === 404, 'codigo ' . $resposta['codigo']);

$csrf = token('produto?id=3');
$resposta = requisitar('carrinho/adicionar', [
    'csrf_token' => $csrf . 'x',
    'produto_id' => '3',
    'quantidade' => '1',
]);
verificar('Token CSRF adulterado e recusado', $resposta['codigo'] === 403, 'codigo ' . $resposta['codigo']);

// -------------------------------------------------------------------------
echo "\n2) Checkout sem autenticacao\n";

$resposta = requisitar('checkout');
verificar(
    'Visitante e mandado para o login',
    str_contains($resposta['corpo'], 'Entre na sua conta') || str_contains($resposta['corpo'], 'Entrar'),
    'sem redirecionamento'
);

$antes = pedidosNoBanco();
$resposta = requisitar('checkout/confirmar', [
    'csrf_token'      => token('entrar'),
    'tipo_entrega'    => 'retirada',
    'forma_pagamento' => 'dinheiro',
]);
verificar('Visitante nao cria pedido', pedidosNoBanco() === $antes, 'pedidos mudaram');

// -------------------------------------------------------------------------
echo "\n3) Autenticando como cliente\n";

$resposta = requisitar('entrar', [
    'csrf_token' => token('entrar'),
    'email'      => EMAIL,
    'senha'      => SENHA,
]);
verificar('Login do cliente concluido', !str_contains($resposta['corpo'], 'E-mail ou senha'));

// -------------------------------------------------------------------------
echo "\n4) Preco nunca vem do navegador\n";

// Monta um carrinho limpo com 1 unidade do produto 3 (promocional 29,90).
requisitar('carrinho/esvaziar', ['csrf_token' => token('carrinho')]);
requisitar('carrinho/adicionar', [
    'csrf_token' => token('produto?id=3'),
    'produto_id' => '3',
    'quantidade' => '1',
]);

// Envia campos de preco forjados junto da confirmacao.
$antes = pedidosNoBanco();
requisitar('checkout/confirmar', [
    'csrf_token'         => token('checkout'),
    'tipo_entrega'       => 'retirada',
    'forma_pagamento'    => 'dinheiro',
    'subtotal'           => '0.01',
    'valor_total'        => '0.01',
    'preco_unitario'     => '0.01',
    'valor_taxa_entrega' => '0.00',
]);

$novo = pdo()->query('SELECT subtotal, valor_total FROM pedidos ORDER BY id DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC);
verificar(
    'Preco forjado no POST e ignorado (subtotal 29.90)',
    $novo !== false && (float) $novo['subtotal'] === 29.90,
    'subtotal gravado: ' . ($novo['subtotal'] ?? 'nenhum')
);

// -------------------------------------------------------------------------
echo "\n5) Adicional nao vinculado ao produto\n";

requisitar('carrinho/esvaziar', ['csrf_token' => token('carrinho')]);
// O adicional 3 (Molho da casa) NAO esta vinculado ao produto 3.
requisitar('carrinho/adicionar', [
    'csrf_token'    => token('produto?id=3'),
    'produto_id'    => '3',
    'quantidade'    => '1',
    'adicionais'    => ['3'],
]);
$resposta = requisitar('carrinho');
verificar(
    'Adicional sem vinculo nao e cobrado',
    !str_contains($resposta['corpo'], 'Molho da casa'),
    'adicional apareceu no carrinho'
);

// -------------------------------------------------------------------------
echo "\n6) Produto indisponivel\n";

// O produto 5 (Refrigerante lata) esta com disponivel = 0.
$resposta = requisitar('carrinho/adicionar', [
    'csrf_token' => token('produto?id=3'),
    'produto_id' => '5',
    'quantidade' => '1',
]);
verificar(
    'Produto indisponivel nao entra no carrinho',
    str_contains($resposta['corpo'], 'não está disponível'),
    'sem mensagem de recusa'
);

// -------------------------------------------------------------------------
echo "\n7) Valor minimo do pedido\n";

pdo()->exec("UPDATE configuracoes SET valor = '100.00' WHERE chave = 'pedido.valor_minimo'");

$antes = pedidosNoBanco();
$resposta = requisitar('checkout/confirmar', [
    'csrf_token'      => token('checkout'),
    'tipo_entrega'    => 'retirada',
    'forma_pagamento' => 'dinheiro',
]);
verificar('Abaixo do minimo e recusado', pedidosNoBanco() === $antes, 'pedido foi criado');
verificar(
    'Mensagem informa quanto falta',
    str_contains($resposta['corpo'], 'pedido mínimo'),
    'sem mensagem'
);

pdo()->exec("UPDATE configuracoes SET valor = '0.00' WHERE chave = 'pedido.valor_minimo'");

// -------------------------------------------------------------------------
echo "\n8) Loja fechada\n";

pdo()->exec('UPDATE horarios_funcionamento SET ativo = 0');

$antes = pedidosNoBanco();
$resposta = requisitar('checkout/confirmar', [
    'csrf_token'      => token('checkout'),
    'tipo_entrega'    => 'retirada',
    'forma_pagamento' => 'dinheiro',
]);
verificar('Fora do horario e recusado', pedidosNoBanco() === $antes, 'pedido foi criado');
verificar(
    'Mensagem informa que esta fechado',
    str_contains($resposta['corpo'], 'estamos fechados'),
    'sem mensagem'
);

pdo()->exec('UPDATE horarios_funcionamento SET ativo = 1');

// -------------------------------------------------------------------------
echo "\n9) Bairro desativado\n";

// Desativa o bairro do endereco da cliente e tenta entregar nele.
$enderecoId = (int) pdo()->query('SELECT id FROM enderecos ORDER BY id LIMIT 1')->fetchColumn();
$taxaId = (int) pdo()->query('SELECT taxa_entrega_id FROM enderecos WHERE id = ' . $enderecoId)->fetchColumn();
pdo()->exec('UPDATE taxas_entrega SET ativo = 0 WHERE id = ' . $taxaId);

$antes = pedidosNoBanco();
$resposta = requisitar('checkout/confirmar', [
    'csrf_token'      => token('checkout'),
    'tipo_entrega'    => 'entrega',
    'endereco_id'     => (string) $enderecoId,
    'forma_pagamento' => 'dinheiro',
]);
verificar('Entrega em bairro desativado e recusada', pedidosNoBanco() === $antes, 'pedido foi criado');
verificar(
    'Mensagem informa que nao atende o bairro',
    str_contains($resposta['corpo'], 'Não atendemos este bairro'),
    'sem mensagem'
);

pdo()->exec('UPDATE taxas_entrega SET ativo = 1 WHERE id = ' . $taxaId);

// -------------------------------------------------------------------------
echo "\n10) Endereco de outro cliente\n";

// Cria um endereco pertencente ao usuario 4 (outro perfil) e tenta usa-lo.
pdo()->exec(
    "INSERT INTO enderecos (usuario_id, taxa_entrega_id, logradouro, numero, principal, criado_em)
     VALUES (4, {$taxaId}, 'Rua do Intruso', '999', 0, '" . date('Y-m-d H:i:s') . "')"
);
$enderecoAlheio = (int) pdo()->lastInsertId();

$antes = pedidosNoBanco();
$resposta = requisitar('checkout/confirmar', [
    'csrf_token'      => token('checkout'),
    'tipo_entrega'    => 'entrega',
    'endereco_id'     => (string) $enderecoAlheio,
    'forma_pagamento' => 'dinheiro',
]);
verificar('Endereco de outro cliente e recusado', pedidosNoBanco() === $antes, 'pedido foi criado');

pdo()->exec('DELETE FROM enderecos WHERE id = ' . $enderecoAlheio);

// -------------------------------------------------------------------------
echo "\n11) Forma de pagamento e tipo de entrega invalidos\n";

$antes = pedidosNoBanco();
requisitar('checkout/confirmar', [
    'csrf_token'      => token('checkout'),
    'tipo_entrega'    => 'retirada',
    'forma_pagamento' => 'boleto',
]);
verificar('Forma de pagamento fora da lista e recusada', pedidosNoBanco() === $antes);

$antes = pedidosNoBanco();
requisitar('checkout/confirmar', [
    'csrf_token'      => token('checkout'),
    'tipo_entrega'    => 'teleporte',
    'forma_pagamento' => 'dinheiro',
]);
verificar('Tipo de entrega fora da lista e recusado', pedidosNoBanco() === $antes);

// -------------------------------------------------------------------------
echo "\n12) Confirmacao de pedido alheio\n";

// Cria um pedido do usuario 4 direto no banco e tenta abrir com a sessao da Maria.
pdo()->exec(
    "INSERT INTO pedidos (usuario_id, tipo_entrega, status, forma_pagamento, situacao_pagamento,
        subtotal, valor_taxa_entrega, valor_total, tempo_estimado_min, cliente_nome, cliente_telefone, criado_em)
     VALUES (4, 'retirada', 'recebido', 'dinheiro', 'pendente', 10.00, 0.00, 10.00, 45,
        'Outro Cliente', '51900000000', '" . date('Y-m-d H:i:s') . "')"
);
$pedidoAlheio = (int) pdo()->lastInsertId();

$resposta = requisitar('pedido-confirmado?pedido=' . $pedidoAlheio, null, false);
verificar('Pedido de outro cliente responde 404', $resposta['codigo'] === 404, 'codigo ' . $resposta['codigo']);

pdo()->exec('DELETE FROM pedidos WHERE id = ' . $pedidoAlheio);

// -------------------------------------------------------------------------
echo "\n13) Carrinho vazio\n";

requisitar('carrinho/esvaziar', ['csrf_token' => token('carrinho')]);
$antes = pedidosNoBanco();
requisitar('checkout/confirmar', [
    'csrf_token'      => token('carrinho'),
    'tipo_entrega'    => 'retirada',
    'forma_pagamento' => 'dinheiro',
]);
verificar('Carrinho vazio nao gera pedido', pedidosNoBanco() === $antes);

// -------------------------------------------------------------------------
echo "\n-- Limpando os dados de teste --\n";

// Os filhos primeiro: o pedido pode ter item, e o item pode ter adicional.
pdo()->exec(
    "DELETE FROM pedido_item_adicionais
      WHERE pedido_item_id IN (SELECT id FROM pedido_itens
                                WHERE pedido_id > {$maiorPedidoAoIniciar})"
);
pdo()->exec("DELETE FROM pedido_itens WHERE pedido_id > {$maiorPedidoAoIniciar}");
pdo()->exec("DELETE FROM pedidos WHERE id > {$maiorPedidoAoIniciar}");

$sobrando = (int) pdo()->query("SELECT COUNT(*) FROM pedidos WHERE id > {$maiorPedidoAoIniciar}")->fetchColumn();
verificar('Limpeza completa', $sobrando === 0, "{$sobrando} pedidos sobraram");

@unlink($cookies);

// -------------------------------------------------------------------------
echo "\n== Resultado: {$aprovados} aprovados, {$reprovados} reprovados ==\n";

@unlink($cookies);

exit($reprovados === 0 ? 0 : 1);
