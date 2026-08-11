<?php
/**
 * Prepara o ambiente para as suítes rodarem.
 *
 * As suítes exercitam o sistema pela HTTP, como um usuário faria. Para isso
 * precisam de alguns cadastros que ainda não têm tela própria ou que seriam
 * caros de recriar a cada execução:
 *
 *   - bairros atendidos e horário de funcionamento (telas A17 e A18, Fase 13);
 *   - um cliente e um administrador com senha conhecida;
 *   - um endereço de apoio, que a suíte da Fase 6 usa.
 *
 * É idempotente: rodar de novo não duplica nada.
 *
 * Uso:  C:\xampp\php\php.exe testes\preparar.php
 */

declare(strict_types=1);

require __DIR__ . '/apoio.php';

const SENHA_PADRAO = 'SenhaTeste123';

$pdo = new PDO(
    'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET,
    DB_USER,
    DB_PASS,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

$agora = date('Y-m-d H:i:s');

echo "Preparando o ambiente de teste...\n\n";

// --- Bairros atendidos ----------------------------------------------------
// O terceiro nasce inativo de propósito: a suíte da Fase 6 usa ele para
// verificar a recusa de entrega em bairro desativado.
$bairros = [
    ['Centro', 'Porto Alegre', 'RS', '8.00', 1],
    ['Cidade Baixa', 'Porto Alegre', 'RS', '12.50', 1],
    ['Bairro Desativado', 'Porto Alegre', 'RS', '9.00', 0],
];

$existeBairro = $pdo->prepare('SELECT id FROM taxas_entrega WHERE bairro = :b AND cidade = :c AND uf = :u');
$criarBairro = $pdo->prepare(
    'INSERT INTO taxas_entrega (bairro, cidade, uf, valor_taxa, ativo, criado_em)
     VALUES (:bairro, :cidade, :uf, :valor, :ativo, :criado_em)'
);

foreach ($bairros as [$bairro, $cidade, $uf, $valor, $ativo]) {
    $existeBairro->execute([':b' => $bairro, ':c' => $cidade, ':u' => $uf]);

    if ($existeBairro->fetchColumn() !== false) {
        echo "  bairro já existe: {$bairro}\n";
        continue;
    }

    $criarBairro->execute([
        ':bairro' => $bairro, ':cidade' => $cidade, ':uf' => $uf,
        ':valor' => $valor, ':ativo' => $ativo, ':criado_em' => $agora,
    ]);
    echo "  bairro criado: {$bairro}\n";
}

// --- Horário de funcionamento ---------------------------------------------
// Todos os dias, 00:00 às 23:59: o caminho feliz não pode depender da hora em
// que a suíte roda.
if ((int) $pdo->query('SELECT COUNT(*) FROM horarios_funcionamento')->fetchColumn() === 0) {
    $criarHorario = $pdo->prepare(
        'INSERT INTO horarios_funcionamento (dia_semana, hora_inicio, hora_fim, ativo, criado_em)
         VALUES (:dia, :inicio, :fim, 1, :criado_em)'
    );

    for ($dia = 0; $dia <= 6; $dia++) {
        $criarHorario->execute([
            ':dia' => $dia, ':inicio' => '00:00:00', ':fim' => '23:59:00', ':criado_em' => $agora,
        ]);
    }

    echo "  horários criados: 7 dias, 00:00 às 23:59\n";
} else {
    echo "  horários já existem\n";
}

// --- Cardápio mínimo ------------------------------------------------------
// As suítes compram os produtos 3 e 4 e usam o 5 como indisponível. Os
// identificadores são fixos de propósito, para os testes serem previsíveis.
$categoriaId = (int) ($pdo->query("SELECT id FROM categorias_produto WHERE nome = 'Lanches' AND excluido_em IS NULL")->fetchColumn() ?: 0);

if ($categoriaId === 0) {
    $pdo->prepare('INSERT INTO categorias_produto (nome, ordem, ativo, criado_em, criado_por) VALUES (:n, 1, 1, :c, 1)')
        ->execute([':n' => 'Lanches', ':c' => $agora]);
    $categoriaId = (int) $pdo->lastInsertId();
    echo "  categoria criada: Lanches\n";
}

$produtos = [
    ['X-Salada Especial', '35.00', '29.90', 1],
    ['X-Bacon', '29.00', null, 1],
    ['Refrigerante lata', '6.00', null, 0],
];

$existeProduto = $pdo->prepare('SELECT id FROM produtos WHERE nome = :n AND excluido_em IS NULL');
$criarProduto = $pdo->prepare(
    'INSERT INTO produtos (categoria_id, nome, preco, preco_promocional, disponivel, ordem, criado_em, criado_por)
     VALUES (:cat, :nome, :preco, :promo, :disp, 0, :criado_em, 1)'
);

foreach ($produtos as [$nome, $preco, $promo, $disponivel]) {
    $existeProduto->execute([':n' => $nome]);

    if ($existeProduto->fetchColumn() !== false) {
        continue;
    }

    $criarProduto->execute([
        ':cat' => $categoriaId, ':nome' => $nome, ':preco' => $preco,
        ':promo' => $promo, ':disp' => $disponivel, ':criado_em' => $agora,
    ]);
    echo "  produto criado: {$nome}\n";
}

// --- Adicionais e vínculos ------------------------------------------------
$adicionais = [['Bacon', '4.50'], ['Queijo extra', '3.00'], ['Molho da casa', '0.00']];
$existeAdicional = $pdo->prepare('SELECT id FROM adicionais WHERE nome = :n AND excluido_em IS NULL');
$criarAdicional = $pdo->prepare(
    'INSERT INTO adicionais (nome, preco, ativo, criado_em, criado_por) VALUES (:n, :p, 1, :c, 1)'
);

foreach ($adicionais as [$nome, $preco]) {
    $existeAdicional->execute([':n' => $nome]);

    if ($existeAdicional->fetchColumn() === false) {
        $criarAdicional->execute([':n' => $nome, ':p' => $preco, ':c' => $agora]);
        echo "  adicional criado: {$nome}\n";
    }
}

// O produto promocional oferece dois adicionais; o segundo produto, um só.
// A suíte da Fase 6 usa o "Molho da casa" — que NÃO é vinculado — para
// verificar que adicional sem vínculo não é cobrado.
$idProduto = static function (PDO $pdo, string $nome): int {
    $c = $pdo->prepare('SELECT id FROM produtos WHERE nome = :n AND excluido_em IS NULL');
    $c->execute([':n' => $nome]);

    return (int) $c->fetchColumn();
};

$idAdicional = static function (PDO $pdo, string $nome): int {
    $c = $pdo->prepare('SELECT id FROM adicionais WHERE nome = :n AND excluido_em IS NULL');
    $c->execute([':n' => $nome]);

    return (int) $c->fetchColumn();
};

$vinculos = [
    ['X-Salada Especial', 'Bacon'],
    ['X-Salada Especial', 'Queijo extra'],
    ['X-Bacon', 'Bacon'],
];

$existeVinculo = $pdo->prepare('SELECT id FROM produto_adicional WHERE produto_id = :p AND adicional_id = :a');
$criarVinculo = $pdo->prepare(
    'INSERT INTO produto_adicional (produto_id, adicional_id, criado_em, criado_por) VALUES (:p, :a, :c, 1)'
);

foreach ($vinculos as [$produto, $adicional]) {
    $p = $idProduto($pdo, $produto);
    $a = $idAdicional($pdo, $adicional);
    $existeVinculo->execute([':p' => $p, ':a' => $a]);

    if ($existeVinculo->fetchColumn() === false) {
        $criarVinculo->execute([':p' => $p, ':a' => $a, ':c' => $agora]);
        echo "  vínculo criado: {$produto} + {$adicional}\n";
    }
}

// --- Usuários de teste ----------------------------------------------------
// Senha conhecida e `senha_provisoria = 0`: as suítes autenticam por HTTP.
$usuarios = [
    ['Maria Teste', 'maria.teste@exemplo.com.br', '51999991234', 'cliente'],
    ['Admin de Teste', 'teste.admin@exemplo.com.br', '51988880000', 'administrador'],
];

$existeUsuario = $pdo->prepare('SELECT id FROM usuarios WHERE email = :e');
$criarUsuario = $pdo->prepare(
    'INSERT INTO usuarios (nome, email, telefone, senha_hash, perfil, situacao, senha_provisoria, criado_em)
     VALUES (:nome, :email, :telefone, :hash, :perfil, :ativo, 0, :criado_em)'
);
$ajustarUsuario = $pdo->prepare(
    "UPDATE usuarios SET senha_hash = :hash, situacao = 'ativo', senha_provisoria = 0, nome = :nome
      WHERE email = :email"
);

foreach ($usuarios as [$nome, $email, $telefone, $perfil]) {
    $hash = password_hash(SENHA_PADRAO, PASSWORD_DEFAULT);
    $existeUsuario->execute([':e' => $email]);

    if ($existeUsuario->fetchColumn() === false) {
        $criarUsuario->execute([
            ':nome' => $nome, ':email' => $email, ':telefone' => $telefone,
            ':hash' => $hash, ':perfil' => $perfil, ':ativo' => 'ativo', ':criado_em' => $agora,
        ]);
        echo "  usuário criado: {$email}\n";
    } else {
        // Restaura senha, nome e situação: uma suíte anterior pode tê-los
        // alterado e parado no meio.
        $ajustarUsuario->execute([':hash' => $hash, ':nome' => $nome, ':email' => $email]);
        echo "  usuário restaurado: {$email}\n";
    }
}

// --- Bloqueio por excesso de tentativas -----------------------------------
// As suítes erram a senha de propósito, para exercitar o caminho de falha.
// Rodar duas vezes seguidas estoura o limite do FSD 15.5 e a partir daí TUDO
// reprova com redirecionamento, o que parece defeito e não é: é a proteção
// funcionando. Zerar a contagem das contas de teste devolve o ponto de
// partida sem afastar a regra do sistema.
$limparTentativas = $pdo->prepare('DELETE FROM tentativas_login WHERE email_informado = :email');

foreach ($usuarios as [, $email]) {
    $limparTentativas->execute([':email' => $email]);
}

// As suítes também tentam entrar com e-mails que não existem.
$pdo->exec("DELETE FROM tentativas_login WHERE email_informado LIKE '%exemplo.com.br'");

echo "  contagem de tentativas de login zerada\n";

// --- Endereço de apoio ----------------------------------------------------
// A suíte da Fase 6 assume que a cliente já tem um endereço.
$clienteId = (int) $pdo->query("SELECT id FROM usuarios WHERE email = 'maria.teste@exemplo.com.br'")->fetchColumn();
$temEndereco = (int) $pdo->query("SELECT COUNT(*) FROM enderecos WHERE usuario_id = {$clienteId} AND excluido_em IS NULL")->fetchColumn();

if ($temEndereco === 0) {
    $taxaId = (int) $pdo->query('SELECT id FROM taxas_entrega WHERE ativo = 1 ORDER BY id LIMIT 1')->fetchColumn();
    $pdo->prepare(
        'INSERT INTO enderecos (usuario_id, taxa_entrega_id, logradouro, numero, principal, criado_em, criado_por)
         VALUES (:u, :t, :l, :n, 1, :c, :u2)'
    )->execute([
        ':u' => $clienteId, ':t' => $taxaId, ':l' => 'Rua de Apoio ao Teste',
        ':n' => '1', ':c' => $agora, ':u2' => $clienteId,
    ]);
    echo "  endereço de apoio criado\n";
}

echo "\nAmbiente pronto. Senha de todos os usuários de teste: " . SENHA_PADRAO . "\n";
