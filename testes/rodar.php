<?php
/**
 * Executa todas as suítes de regressão, em ordem, e soma o resultado.
 *
 * Cada suíte roda em um processo próprio: uma que quebre não derruba as
 * demais, e nenhuma herda estado de memória da anterior.
 *
 * Uso:
 *   C:\xampp\php\php.exe testes\rodar.php              todas
 *   C:\xampp\php\php.exe testes\rodar.php fase08       uma só (prefixo basta)
 */

declare(strict_types=1);

require __DIR__ . '/apoio.php';

$filtro = $argv[1] ?? '';

$suites = glob(__DIR__ . '/fase*.php') ?: [];
sort($suites);

if ($filtro !== '') {
    $suites = array_values(array_filter(
        $suites,
        static fn (string $arquivo): bool => str_contains(basename($arquivo), $filtro)
    ));
}

if ($suites === []) {
    echo "Nenhuma suíte encontrada" . ($filtro !== '' ? " para o filtro \"{$filtro}\"" : '') . ".\n";
    exit(1);
}

// O servidor precisa estar de pé: as suítes falam com o sistema por HTTP.
$conexao = @fopen(BASE, 'r');

if ($conexao === false) {
    echo "ERRO: não foi possível acessar " . BASE . "\n";
    echo "Suba o Apache e o MySQL do XAMPP antes de rodar as suítes.\n";
    exit(1);
}

fclose($conexao);

echo str_repeat('=', 64) . "\n";
echo "  Suítes de regressão — Devorandos\n";
echo '  ' . BASE . "\n";
echo str_repeat('=', 64) . "\n";

$php = PHP_BINARY;
$totalOk = 0;
$totalFalha = 0;
$quebradas = [];
$inicio = microtime(true);

foreach ($suites as $suite) {
    $nome = basename($suite);
    echo "\n--- {$nome} " . str_repeat('-', max(0, 58 - strlen($nome))) . "\n";

    // Repõe os dados de apoio antes de cada suíte. Uma suíte limpa o que
    // criou, e nessa limpeza pode levar junto algo que a seguinte espera
    // encontrar — o endereço da cliente, por exemplo. Preparar de novo é
    // barato e idempotente, e deixa cada suíte independente da ordem.
    exec('"' . $php . '" "' . __DIR__ . '/preparar.php" 2>&1');

    $saida = [];
    $codigo = 0;
    exec('"' . $php . '" "' . $suite . '" 2>&1', $saida, $codigo);

    $texto = implode("\n", $saida);

    // As suítes fecham com "== Resultado: 56 aprovados, 0 reprovados ==".
    $ok = 0;
    $falha = 0;
    $temResumo = (bool) preg_match('/Resultado:\s*(\d+)\s+aprovados,\s*(\d+)\s+reprovados/', $texto, $m);

    if ($temResumo) {
        $ok = (int) $m[1];
        $falha = (int) $m[2];
    }

    $totalOk += $ok;
    $totalFalha += $falha;

    // Sem linha de resumo a suíte morreu antes do fim: isso também é falha.
    if ($falha > 0 || $codigo !== 0 || !$temResumo) {
        $quebradas[] = $nome;
        // Só o resultado interessa quando passa; quando falha, mostra tudo.
        echo $texto . "\n";
        continue;
    }

    echo "  {$ok} verificações aprovadas\n";
}

$segundos = round(microtime(true) - $inicio, 1);

echo "\n" . str_repeat('=', 64) . "\n";
echo "  TOTAL: {$totalOk} aprovadas, {$totalFalha} reprovadas   ({$segundos}s)\n";

if ($quebradas !== []) {
    echo "  Suítes com problema: " . implode(', ', $quebradas) . "\n";
}

echo str_repeat('=', 64) . "\n";

exit($quebradas === [] ? 0 : 1);
