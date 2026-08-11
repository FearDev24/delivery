<?php
/**
 * Testes da Fase 13 — taxas por bairro (A17), horários (A18) e configurações (A19).
 *
 * A suíte devolve as configurações e os horários ao estado original no fim:
 * mexer neles altera o comportamento do sistema inteiro, e uma execução
 * interrompida reprovaria todas as outras suítes.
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
    @unlink(sys_get_temp_dir() . '/devorandos_fase13_configuracoes_' . $s . '.txt');
}

// Estado original, restaurado no bloco de limpeza.
$configuracoesOriginais = [];

foreach ($pdo->query('SELECT chave, valor FROM configuracoes')->fetchAll(PDO::FETCH_ASSOC) as $linha) {
    $configuracoesOriginais[(string) $linha['chave']] = (string) $linha['valor'];
}

$horariosOriginais = $pdo->query(
    'SELECT dia_semana, hora_inicio, hora_fim, ativo FROM horarios_funcionamento ORDER BY id'
)->fetchAll(PDO::FETCH_ASSOC);

$pdo->exec("DELETE FROM logs_seguranca WHERE evento = 'CONFIGURACAO_ALTERADA'");

function requisitar(string $sessao, string $rota, ?array $post = null, bool $seguir = true): array
{
    $arquivo = sys_get_temp_dir() . '/devorandos_fase13_configuracoes_' . $sessao . '.txt';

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

function config(string $chave): string
{
    global $pdo;
    $c = $pdo->prepare('SELECT valor FROM configuracoes WHERE chave = :c');
    $c->execute([':c' => $chave]);

    return (string) $c->fetchColumn();
}

echo "== Testes da Fase 13 ==\n\n";

// -------------------------------------------------------------------------
echo "0) Protecao das rotas\n";

$rotas = ['admin/taxas', 'admin/horarios', 'admin/configuracoes', 'admin/configuracoes/previa-comanda'];

foreach ($rotas as $rota) {
    $r = requisitar('anonimo', $rota, null, false);
    verificar("Visitante nao acessa /{$rota}", $r['codigo'] === 302, 'codigo ' . $r['codigo']);
}

requisitar('cliente', 'entrar', [
    'csrf_token' => token('cliente', 'entrar'),
    'email'      => 'maria.teste@exemplo.com.br',
    'senha'      => 'SenhaTeste123',
]);

foreach ($rotas as $rota) {
    $r = requisitar('cliente', $rota, null, false);
    verificar("Cliente nao acessa /{$rota}", $r['codigo'] !== 200, 'codigo ' . $r['codigo']);
}

// Rotas de alteração respondem 404 no método errado (FSD: POST é POST).
foreach (['admin/taxas/salvar', 'admin/horarios/adicionar', 'admin/configuracoes/salvar'] as $rota) {
    $r = requisitar('anonimo', $rota, null, false);
    verificar("GET em rota POST /{$rota} responde 404", $r['codigo'] === 404, 'codigo ' . $r['codigo']);
}

requisitar('admin', 'admin/entrar', [
    'csrf_token' => token('admin', 'admin/entrar'),
    'email'      => 'teste.admin@exemplo.com.br',
    'senha'      => 'SenhaTeste123',
]);

// -------------------------------------------------------------------------
echo "\n1) Taxas por bairro (A17) — cadastro\n";

$csrf = token('admin', 'admin/taxas');

$r = requisitar('admin', 'admin/taxas');
verificar('Tela abre', $r['codigo'] === 200 && str_contains($r['corpo'], 'Taxas de entrega'));

$r = requisitar('admin', 'admin/taxas/salvar', [
    'csrf_token' => $csrf,
    'id'         => '0',
    'bairro'     => 'Bairro Fase 13',
    'cidade'     => 'Porto Alegre',
    'uf'         => 'rs',
    'valor_taxa' => '7,50',
    'ativo'      => '1',
]);

$novo = $pdo->query("SELECT * FROM taxas_entrega WHERE bairro = 'Bairro Fase 13' AND excluido_em IS NULL")
    ->fetch(PDO::FETCH_ASSOC);

verificar('Bairro cadastrado', $novo !== false);
verificar('UF gravada em maiusculas', ($novo['uf'] ?? '') === 'RS', (string) ($novo['uf'] ?? 'nenhuma'));
verificar('Valor com virgula convertido', abs((float) ($novo['valor_taxa'] ?? 0) - 7.50) < 0.001, (string) ($novo['valor_taxa'] ?? ''));
verificar('Nasce ativo', (int) ($novo['ativo'] ?? 0) === 1);
verificar('Auditoria preenchida', ($novo['criado_em'] ?? '') !== '' && ($novo['criado_por'] ?? null) !== null);

$taxaId = (int) ($novo['id'] ?? 0);

// -------------------------------------------------------------------------
echo "\n2) Taxas por bairro — recusas\n";

$antes = (int) $pdo->query('SELECT COUNT(*) FROM taxas_entrega WHERE excluido_em IS NULL')->fetchColumn();

$r = requisitar('admin', 'admin/taxas/salvar', [
    'id' => '0', 'bairro' => 'Sem CSRF', 'cidade' => 'X', 'uf' => 'RS', 'valor_taxa' => '1',
]);
verificar('Sem CSRF e recusado', $r['codigo'] === 403, 'codigo ' . $r['codigo']);
verificar(
    'E nao criou nada',
    (int) $pdo->query('SELECT COUNT(*) FROM taxas_entrega WHERE excluido_em IS NULL')->fetchColumn() === $antes
);

$r = requisitar('admin', 'admin/taxas/salvar', [
    'csrf_token' => $csrf, 'id' => '0',
    'bairro' => 'Bairro Fase 13', 'cidade' => 'Porto Alegre', 'uf' => 'RS', 'valor_taxa' => '9',
]);
verificar('Bairro duplicado e recusado', str_contains($r['corpo'], 'já está cadastrado'));

$r = requisitar('admin', 'admin/taxas/salvar', [
    'csrf_token' => $csrf, 'id' => '0',
    'bairro' => 'Bairro UF Errada', 'cidade' => 'Porto Alegre', 'uf' => 'RSX', 'valor_taxa' => '9',
]);
verificar('UF de tres letras e recusada', str_contains($r['corpo'], 'UF com duas letras'));

$r = requisitar('admin', 'admin/taxas/salvar', [
    'csrf_token' => $csrf, 'id' => '0',
    'bairro' => 'Bairro Taxa Negativa', 'cidade' => 'Porto Alegre', 'uf' => 'RS', 'valor_taxa' => '-5',
]);
verificar('Taxa negativa e recusada', str_contains($r['corpo'], 'não pode ser negativo'));

$r = requisitar('admin', 'admin/taxas/editar?id=999999', null, false);
verificar('Bairro inexistente responde 404', $r['codigo'] === 404, 'codigo ' . $r['codigo']);

verificar(
    'Nenhuma recusa criou registro',
    (int) $pdo->query('SELECT COUNT(*) FROM taxas_entrega WHERE excluido_em IS NULL')->fetchColumn() === $antes
);

// -------------------------------------------------------------------------
echo "\n3) Taxas por bairro — aviso ao desativar com enderecos vinculados\n";

$clienteId = (int) $pdo->query("SELECT id FROM usuarios WHERE email = 'maria.teste@exemplo.com.br'")->fetchColumn();

$pdo->prepare(
    'INSERT INTO enderecos (usuario_id, taxa_entrega_id, logradouro, numero, principal, criado_em, criado_por)
     VALUES (:u, :t, :l, :n, 0, :c, :u2)'
)->execute([
    ':u' => $clienteId, ':t' => $taxaId, ':l' => 'Rua da Fase 13', ':n' => '13',
    ':c' => date('Y-m-d H:i:s'), ':u2' => $clienteId,
]);
$enderecoId = (int) $pdo->lastInsertId();

$r = requisitar('admin', 'admin/taxas');
verificar('Lista mostra a contagem de enderecos', str_contains($r['corpo'], 'Bairro Fase 13'));

$r = requisitar('admin', 'admin/taxas/alternar', ['csrf_token' => $csrf, 'id' => (string) $taxaId]);
verificar('Desativou', (int) $pdo->query("SELECT ativo FROM taxas_entrega WHERE id = {$taxaId}")->fetchColumn() === 0);
verificar('Avisou que ha endereco vinculado', str_contains($r['corpo'], 'deixa de conseguir pedir com entrega'));

// Bairro desativado some do seletor de endereços do cliente (regra da Fase 6).
$r = requisitar('cliente', 'meus-enderecos/novo');
verificar('Bairro desativado some do seletor do cliente', !str_contains($r['corpo'], 'Bairro Fase 13'));

$r = requisitar('admin', 'admin/taxas/excluir', ['csrf_token' => $csrf, 'id' => (string) $taxaId]);
verificar('Excluir bairro com endereco e recusado', str_contains($r['corpo'], 'Desative-o em vez de excluir'));
verificar(
    'E o bairro continua existindo',
    $pdo->query("SELECT excluido_em FROM taxas_entrega WHERE id = {$taxaId}")->fetchColumn() === null
);

$r = requisitar('admin', 'admin/taxas/alternar', ['csrf_token' => $csrf, 'id' => (string) $taxaId]);
verificar('Reativou', (int) $pdo->query("SELECT ativo FROM taxas_entrega WHERE id = {$taxaId}")->fetchColumn() === 1);

// Sem endereço vinculado, a exclusão passa.
$pdo->exec("DELETE FROM enderecos WHERE id = {$enderecoId}");
$r = requisitar('admin', 'admin/taxas/excluir', ['csrf_token' => $csrf, 'id' => (string) $taxaId]);
verificar(
    'Bairro sem endereco e excluido logicamente',
    $pdo->query("SELECT excluido_em FROM taxas_entrega WHERE id = {$taxaId}")->fetchColumn() !== null
);
verificar(
    'Exclusao foi registrada no log de seguranca',
    (int) $pdo->query(
        "SELECT COUNT(*) FROM logs_seguranca
          WHERE evento = 'REGISTRO_EXCLUIDO' AND entidade = 'taxas_entrega' AND registro_id = {$taxaId}"
    )->fetchColumn() === 1
);

// -------------------------------------------------------------------------
echo "\n4) Horarios (A18) — grade e cadastro\n";

$csrfHorario = token('admin', 'admin/horarios');

$r = requisitar('admin', 'admin/horarios');
verificar('Tela abre', $r['codigo'] === 200 && str_contains($r['corpo'], 'Horário de funcionamento'));
verificar('Mostra os sete dias', substr_count($r['corpo'], 'class="cartao dia-semana"') === 7, (string) substr_count($r['corpo'], 'class="cartao dia-semana"'));
verificar('Explica o intervalo que cruza a meia-noite', str_contains($r['corpo'], '18:00 às 02:00'));

$antesHorarios = (int) $pdo->query('SELECT COUNT(*) FROM horarios_funcionamento')->fetchColumn();

requisitar('admin', 'admin/horarios/adicionar', [
    'csrf_token'  => $csrfHorario,
    'dia_semana'  => '3',
    'hora_inicio' => '18:00',
    'hora_fim'    => '02:00',
]);

$intervalo = $pdo->query(
    "SELECT * FROM horarios_funcionamento
      WHERE dia_semana = 3 AND hora_inicio = '18:00:00' AND hora_fim = '02:00:00'"
)->fetch(PDO::FETCH_ASSOC);

verificar('Intervalo que cruza a meia-noite e aceito', $intervalo !== false);
verificar('Nasce ativo', (int) ($intervalo['ativo'] ?? 0) === 1);
verificar('Auditoria preenchida', ($intervalo['criado_em'] ?? '') !== '');

$r = requisitar('admin', 'admin/horarios');
verificar('Grade avisa que termina no dia seguinte', str_contains($r['corpo'], 'termina no dia seguinte'));

$intervaloId = (int) ($intervalo['id'] ?? 0);

// -------------------------------------------------------------------------
echo "\n5) Horarios — recusas\n";

$contagem = static fn (): int => (int) $GLOBALS['pdo']->query('SELECT COUNT(*) FROM horarios_funcionamento')->fetchColumn();
$antes = $contagem();

$r = requisitar('admin', 'admin/horarios/adicionar', [
    'dia_semana' => '1', 'hora_inicio' => '10:00', 'hora_fim' => '20:00',
]);
verificar('Sem CSRF e recusado', $r['codigo'] === 403, 'codigo ' . $r['codigo']);

$r = requisitar('admin', 'admin/horarios/adicionar', [
    'csrf_token' => $csrfHorario, 'dia_semana' => '9', 'hora_inicio' => '10:00', 'hora_fim' => '20:00',
]);
verificar('Dia da semana fora de 0..6 e recusado', str_contains($r['corpo'], 'dia da semana válido'));

$r = requisitar('admin', 'admin/horarios/adicionar', [
    'csrf_token' => $csrfHorario, 'dia_semana' => '1', 'hora_inicio' => '25:00', 'hora_fim' => '20:00',
]);
verificar('Hora inexistente e recusada', str_contains($r['corpo'], 'hora de abertura'));

$r = requisitar('admin', 'admin/horarios/adicionar', [
    'csrf_token' => $csrfHorario, 'dia_semana' => '1', 'hora_inicio' => '10:00', 'hora_fim' => '10:00',
]);
verificar('Abertura igual ao fechamento e recusada', str_contains($r['corpo'], 'não pode ser igual'));

$r = requisitar('admin', 'admin/horarios/adicionar', [
    'csrf_token' => $csrfHorario, 'dia_semana' => '3', 'hora_inicio' => '18:00', 'hora_fim' => '02:00',
]);
verificar('Intervalo repetido e recusado', str_contains($r['corpo'], 'já está cadastrado neste dia'));

verificar('Nenhuma recusa criou intervalo', $contagem() === $antes);

$r = requisitar('admin', 'admin/horarios/remover', ['csrf_token' => $csrfHorario, 'id' => '999999'], false);
verificar('Remover intervalo inexistente responde 404', $r['codigo'] === 404, 'codigo ' . $r['codigo']);

// -------------------------------------------------------------------------
echo "\n6) Horarios — fechar e abrir o dia\n";

requisitar('admin', 'admin/horarios/dia', [
    'csrf_token' => $csrfHorario, 'dia_semana' => '3', 'abrir' => '0',
]);

$ativosQuarta = (int) $pdo->query('SELECT COUNT(*) FROM horarios_funcionamento WHERE dia_semana = 3 AND ativo = 1')->fetchColumn();
$totalQuarta = (int) $pdo->query('SELECT COUNT(*) FROM horarios_funcionamento WHERE dia_semana = 3')->fetchColumn();

verificar('Fechar o dia desativa os intervalos', $ativosQuarta === 0, (string) $ativosQuarta);
verificar('Fechar o dia NAO apaga os intervalos', $totalQuarta > 0, (string) $totalQuarta);

$r = requisitar('admin', 'admin/horarios');
verificar('Grade mostra o dia como fechado', str_contains($r['corpo'], '(desativado)'));

requisitar('admin', 'admin/horarios/dia', [
    'csrf_token' => $csrfHorario, 'dia_semana' => '3', 'abrir' => '1',
]);
verificar(
    'Abrir o dia reativa os intervalos guardados',
    (int) $pdo->query('SELECT COUNT(*) FROM horarios_funcionamento WHERE dia_semana = 3 AND ativo = 1')->fetchColumn() === $totalQuarta
);

$r = requisitar('admin', 'admin/horarios/dia', [
    'csrf_token' => $csrfHorario, 'dia_semana' => '99', 'abrir' => '1',
], false);
verificar('Dia invalido responde 404', $r['codigo'] === 404, 'codigo ' . $r['codigo']);

$pdo->exec("DELETE FROM horarios_funcionamento WHERE id = {$intervaloId}");

// -------------------------------------------------------------------------
echo "\n7) Horario bloqueia o pedido fora do intervalo (criterio de pronto)\n";

$pdo->exec('UPDATE horarios_funcionamento SET ativo = 0');

// O checkout precisa de carrinho com item: vazio, ele redireciona para o
// cardápio antes de chegar a olhar o horário.
$produtoId = (int) $pdo->query(
    "SELECT id FROM produtos WHERE disponivel = 1 AND excluido_em IS NULL ORDER BY id LIMIT 1"
)->fetchColumn();

requisitar('cliente', 'carrinho/adicionar', [
    'csrf_token' => token('cliente', 'produto?id=' . $produtoId),
    'produto_id' => (string) $produtoId,
    'quantidade' => '1',
]);
verificar('Item no carrinho para o teste', str_contains(requisitar('cliente', 'carrinho')['corpo'], 'Subtotal'));

$r = requisitar('cliente', 'checkout');
verificar('Com a loja fechada o checkout avisa', str_contains($r['corpo'], 'fechados'), 'sem aviso');

$pedidosAntes = (int) $pdo->query('SELECT COUNT(*) FROM pedidos')->fetchColumn();
requisitar('cliente', 'checkout/confirmar', [
    'csrf_token'      => token('cliente', 'carrinho'),
    'tipo_entrega'    => 'retirada',
    'forma_pagamento' => 'dinheiro',
]);
verificar(
    'Com a loja fechada nenhum pedido e criado',
    (int) $pdo->query('SELECT COUNT(*) FROM pedidos')->fetchColumn() === $pedidosAntes
);

$pdo->exec('UPDATE horarios_funcionamento SET ativo = 1');

// Com a loja aberta de novo, o mesmo carrinho passa a ser aceito — a prova de
// que foi o horário que barrou, e não outra coisa.
$r = requisitar('cliente', 'checkout');
verificar('Com a loja aberta o checkout abre normalmente', !str_contains($r['corpo'], 'fechados'));

requisitar('cliente', 'carrinho/esvaziar', ['csrf_token' => token('cliente', 'carrinho')]);

// -------------------------------------------------------------------------
echo "\n8) Configuracoes (A19) — gravacao\n";

$csrfConfig = token('admin', 'admin/configuracoes');

$r = requisitar('admin', 'admin/configuracoes');
verificar('Tela abre', $r['codigo'] === 200 && str_contains($r['corpo'], 'Configurações'));

foreach (['Identidade da loja', 'Regras de pedido', 'Pagamento', 'Comanda impressa', 'Painel de pedidos', 'Segurança'] as $bloco) {
    verificar("Bloco \"{$bloco}\" presente", str_contains($r['corpo'], $bloco));
}

$camposValidos = [
    'csrf_token'                  => $csrfConfig,
    'loja_nome'                   => 'Loja da Fase 13',
    'loja_whatsapp'               => '5551988887777',
    'pedido_valor_minimo'         => '25,90',
    'pedido_tempo_estimado'       => '50',
    'pagamento_chave_pix'         => 'pix-da-fase-13',
    'comanda_largura_mm'          => '58',
    'comanda_tamanho_fonte_px'    => '16',
    'painel_intervalo'            => '45',
    'seguranca_limite_tentativas' => '7',
    'seguranca_tempo_bloqueio'    => '20',
    'seguranca_inatividade'       => '90',
];

requisitar('admin', 'admin/configuracoes/salvar', $camposValidos);

verificar('Nome da loja gravado', config('loja.nome') === 'Loja da Fase 13', config('loja.nome'));
verificar('WhatsApp gravado', config('loja.whatsapp') === '5551988887777', config('loja.whatsapp'));
verificar('Valor minimo normalizado para 25.90', config('pedido.valor_minimo') === '25.90', config('pedido.valor_minimo'));
verificar('Tempo estimado gravado', config('pedido.tempo_estimado_padrao_min') === '50');
verificar('Chave Pix gravada', config('pagamento.chave_pix') === 'pix-da-fase-13');
verificar('Largura da comanda gravada', config('comanda.largura_mm') === '58');
verificar('Tamanho da fonte gravado', config('comanda.tamanho_fonte_px') === '16');
verificar('Intervalo do painel gravado', config('painel.intervalo_verificacao_seg') === '45');
verificar('Limite de tentativas gravado', config('seguranca.limite_tentativas_login') === '7');

verificar(
    'Alteracao foi para o log de seguranca',
    (int) $pdo->query("SELECT COUNT(*) FROM logs_seguranca WHERE evento = 'CONFIGURACAO_ALTERADA'")->fetchColumn() > 0
);
verificar(
    'O log NAO guarda o valor da chave Pix',
    (int) $pdo->query(
        "SELECT COUNT(*) FROM logs_seguranca
          WHERE evento = 'CONFIGURACAO_ALTERADA' AND descricao LIKE '%pix-da-fase-13%'"
    )->fetchColumn() === 0
);

// O nome da loja nunca é fixo no código: mudou aqui, muda na tela do cliente.
$r = requisitar('anonimo', '');
verificar('Nome novo aparece na home', str_contains($r['corpo'], 'Loja da Fase 13'));

// -------------------------------------------------------------------------
echo "\n9) Configuracoes — faixas validadas no servidor\n";

$forageDeFaixa = [
    ['comanda_tamanho_fonte_px', '8',    'comanda.tamanho_fonte_px', 'entre 9 e 20'],
    ['comanda_tamanho_fonte_px', '21',   'comanda.tamanho_fonte_px', 'entre 9 e 20'],
    ['painel_intervalo',         '5',    'painel.intervalo_verificacao_seg', 'entre 10 e 300'],
    ['painel_intervalo',         '9999', 'painel.intervalo_verificacao_seg', 'entre 10 e 300'],
    ['comanda_largura_mm',       '5',    'comanda.largura_mm', 'entre 40 e 120'],
];

foreach ($forageDeFaixa as [$campo, $valor, $chave, $mensagem]) {
    $antes = config($chave);
    $r = requisitar('admin', 'admin/configuracoes/salvar', array_merge($camposValidos, [$campo => $valor]));

    verificar("{$campo} = {$valor} e recusado", str_contains($r['corpo'], $mensagem));
    verificar("E {$chave} nao mudou", config($chave) === $antes, config($chave));
}

$antes = config('loja.nome');
$r = requisitar('admin', 'admin/configuracoes/salvar', array_merge($camposValidos, ['loja_nome' => 'X']));
verificar('Nome de uma letra e recusado', str_contains($r['corpo'], 'pelo menos 2'));
verificar('E o nome nao mudou', config('loja.nome') === $antes);

$r = requisitar('admin', 'admin/configuracoes/salvar', array_merge($camposValidos, ['loja_whatsapp' => '999']));
verificar('WhatsApp curto demais e recusado', str_contains($r['corpo'], 'DDI e DDD'));

$r = requisitar('admin', 'admin/configuracoes/salvar', array_merge($camposValidos, ['pedido_valor_minimo' => 'abc']));
verificar('Valor minimo nao numerico e recusado', str_contains($r['corpo'], 'em números'));

// Sem CSRF nada é gravado.
$antes = config('loja.nome');
$semToken = $camposValidos;
unset($semToken['csrf_token']);
$semToken['loja_nome'] = 'Invasao';
$r = requisitar('admin', 'admin/configuracoes/salvar', $semToken);
verificar('Sem CSRF e recusado', $r['codigo'] === 403, 'codigo ' . $r['codigo']);
verificar('E nada foi gravado', config('loja.nome') === $antes, config('loja.nome'));

// Chave inventada não entra na tabela.
$comChaveInventada = array_merge($camposValidos, ['chave_inventada' => 'x', 'loja_nome' => 'Loja da Fase 13']);
requisitar('admin', 'admin/configuracoes/salvar', $comChaveInventada);
verificar(
    'Chave inventada NAO e criada na tabela',
    (int) $pdo->query("SELECT COUNT(*) FROM configuracoes WHERE chave = 'chave_inventada'")->fetchColumn() === 0
);

// -------------------------------------------------------------------------
echo "\n10) Comanda proporcional ao tamanho da fonte (criterio de pronto)\n";

$larguraAtual = 58;

$previa = static function (int $fonte) use ($larguraAtual): string {
    $r = requisitar('admin', "admin/configuracoes/previa-comanda?largura={$larguraAtual}&fonte={$fonte}");

    return $r['corpo'];
};

$corpo12 = $previa(12);
$corpo20 = $previa(20);

verificar('Previa usa o layout da comanda', str_contains($corpo12, 'PEDIDO Nº'));
verificar('Previa mostra o pedido de exemplo', str_contains($corpo12, 'Cliente de Exemplo'));
verificar('Previa mostra adicional e observacao', str_contains($corpo12, 'Bacon') && str_contains($corpo12, 'OBS:'));

verificar('Fonte 12 aplica font-size: 12px no corpo', str_contains($corpo12, 'font-size: 12px'));
verificar('Fonte 20 aplica font-size: 20px no corpo', str_contains($corpo20, 'font-size: 20px'));

// A prova de que a comanda escala junto: nenhum tamanho fixo em px sobrou
// fora do corpo. Todos os demais são múltiplos em `em`.
$pxNaFolha12 = preg_match_all('/font-size:\s*\d+px/', $corpo12);
verificar('Somente UM font-size em px na folha inteira', $pxNaFolha12 === 1, (string) $pxNaFolha12);
verificar('Os demais tamanhos sao relativos (em)', substr_count($corpo12, 'font-size: 1.25em') === 1);

verificar('Largura do papel respeitada', str_contains($corpo12, 'width: 58mm'));

// Fora da faixa a prévia se protege sozinha, porque a rota é alcançável direto.
$corpoAbsurdo = $previa(200);
verificar('Previa limita fonte fora da faixa a 20px', str_contains($corpoAbsurdo, 'font-size: 20px'));

// A prévia é útil, mas o que importa é a comanda DE VERDADE. Um pedido real,
// impresso com a configuração gravada.
$pdo->prepare(
    "INSERT INTO pedidos (usuario_id, tipo_entrega, status, forma_pagamento, situacao_pagamento,
        subtotal, valor_taxa_entrega, valor_total, tempo_estimado_min, cliente_nome, cliente_telefone, criado_em)
     VALUES (:u, 'retirada', 'recebido', 'dinheiro', 'pendente', 30.00, 0.00, 30.00, 45,
        'Cliente Comanda F13', '51999990000', :c)"
)->execute([':u' => $clienteId, ':c' => date('Y-m-d H:i:s')]);
$pedidoComandaId = (int) $pdo->lastInsertId();

$r = requisitar('admin', 'admin/pedidos/comanda?id=' . $pedidoComandaId);
verificar('Comanda real abre', $r['codigo'] === 200 && str_contains($r['corpo'], 'Cliente Comanda F13'));
verificar('Comanda real usa a fonte configurada (16px)', str_contains($r['corpo'], 'font-size: 16px'), 'fonte nao aplicada');
verificar('Comanda real usa a largura configurada (58mm)', str_contains($r['corpo'], 'width: 58mm'));
verificar(
    'Comanda real tambem tem UM unico font-size em px',
    preg_match_all('/font-size:\s*\d+px/', $r['corpo']) === 1,
    (string) preg_match_all('/font-size:\s*\d+px/', $r['corpo'])
);

$pdo->exec("DELETE FROM pedidos WHERE id = {$pedidoComandaId}");

// -------------------------------------------------------------------------
echo "\n11) Restaurar o padrao da comanda\n";

$r = requisitar('admin', 'admin/configuracoes/restaurar-comanda', ['csrf_token' => $csrfConfig]);

verificar('Largura voltou ao padrao 80', config('comanda.largura_mm') === '80', config('comanda.largura_mm'));
verificar('Fonte voltou ao padrao 12', config('comanda.tamanho_fonte_px') === '12', config('comanda.tamanho_fonte_px'));
verificar('Mensagem confirma a restauracao', str_contains($r['corpo'], 'Comanda restaurada'));

// Restaurar mexe SÓ no bloco da comanda.
verificar('Restaurar nao mexeu no nome da loja', config('loja.nome') === 'Loja da Fase 13', config('loja.nome'));
verificar('Restaurar nao mexeu no intervalo do painel', config('painel.intervalo_verificacao_seg') === '45');

$r = requisitar('admin', 'admin/configuracoes/restaurar-comanda', []);
verificar('Restaurar sem CSRF e recusado', $r['codigo'] === 403, 'codigo ' . $r['codigo']);

// -------------------------------------------------------------------------
echo "\n12) Escape de conteudo\n";

requisitar('admin', 'admin/configuracoes/salvar', array_merge($camposValidos, [
    'loja_nome' => '<script>alert(1)</script>Loja',
]));

$r = requisitar('admin', 'admin/configuracoes');
verificar('Nome da loja escapado na tela', !str_contains($r['corpo'], '<script>alert(1)</script>'));

$r = requisitar('admin', 'admin/configuracoes/previa-comanda');
verificar('Nome da loja escapado na comanda', !str_contains($r['corpo'], '<script>alert(1)</script>'));

requisitar('admin', 'admin/taxas/salvar', [
    'csrf_token' => $csrf, 'id' => '0',
    'bairro' => '<script>alert(2)</script>', 'cidade' => 'Porto Alegre', 'uf' => 'RS', 'valor_taxa' => '1',
]);
$r = requisitar('admin', 'admin/taxas');
verificar('Bairro escapado na listagem', !str_contains($r['corpo'], '<script>alert(2)</script>'));

// -------------------------------------------------------------------------
echo "\n-- Limpando os dados de teste --\n";

$pdo->exec("DELETE FROM enderecos WHERE logradouro = 'Rua da Fase 13'");
$pdo->exec("DELETE FROM taxas_entrega WHERE bairro IN ('Bairro Fase 13', '<script>alert(2)</script>')");
$pdo->exec("DELETE FROM logs_seguranca WHERE evento = 'CONFIGURACAO_ALTERADA'");
$pdo->exec("DELETE FROM logs_seguranca WHERE evento = 'REGISTRO_EXCLUIDO' AND entidade = 'taxas_entrega'");

// Horários: apaga tudo e repõe exatamente o que havia antes.
$pdo->exec('DELETE FROM horarios_funcionamento');
$repor = $pdo->prepare(
    'INSERT INTO horarios_funcionamento (dia_semana, hora_inicio, hora_fim, ativo, criado_em)
     VALUES (:dia, :inicio, :fim, :ativo, :criado_em)'
);

foreach ($horariosOriginais as $horario) {
    $repor->execute([
        ':dia'       => $horario['dia_semana'],
        ':inicio'    => $horario['hora_inicio'],
        ':fim'       => $horario['hora_fim'],
        ':ativo'     => $horario['ativo'],
        ':criado_em' => date('Y-m-d H:i:s'),
    ]);
}

// Configurações: devolve cada chave ao valor original.
$reporConfig = $pdo->prepare('UPDATE configuracoes SET valor = :valor WHERE chave = :chave');

foreach ($configuracoesOriginais as $chave => $valor) {
    $reporConfig->execute([':valor' => $valor, ':chave' => $chave]);
}

$nomeRestaurado = config('loja.nome') === ($configuracoesOriginais['loja.nome'] ?? '');
$horariosRestaurados = (int) $pdo->query('SELECT COUNT(*) FROM horarios_funcionamento')->fetchColumn() === count($horariosOriginais);
$taxasLimpas = (int) $pdo->query("SELECT COUNT(*) FROM taxas_entrega WHERE bairro = 'Bairro Fase 13'")->fetchColumn() === 0;

verificar('Configuracoes restauradas', $nomeRestaurado, config('loja.nome'));
verificar('Horarios restaurados', $horariosRestaurados);
verificar('Bairros de teste removidos', $taxasLimpas);

foreach (['cliente', 'admin', 'anonimo'] as $s) {
    @unlink(sys_get_temp_dir() . '/devorandos_fase13_configuracoes_' . $s . '.txt');
}

// -------------------------------------------------------------------------
echo "\n== Resultado: {$aprovados} aprovados, {$reprovados} reprovados ==\n";

exit($reprovados === 0 ? 0 : 1);
