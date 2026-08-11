<?php
/**
 * Testes da Fase 9 — banners e carrossel na home.
 *
 * Gera imagens de teste de verdade, exercita o upload e LIMPA tudo ao final,
 * inclusive os arquivos gravados em uploads/banners/.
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
$temporarios = [];

// Cookies de execuções anteriores precisam sair ANTES de começar. Se uma
// execução quebra no meio, o arquivo fica com um identificador de sessão que
// o servidor já não reconhece, e a execução seguinte tenta autenticar com ele
// — o login parece falhar sem motivo.
foreach (['cliente', 'admin', 'anonimo'] as $sessaoAntiga) {
    @unlink(sys_get_temp_dir() . '/devorandos_fase09_banners_' . $sessaoAntiga . '.txt');
}

// O mesmo vale para os banners: os testes de estado vazio e de carrossel só
// dizem a verdade se a tabela e a pasta começarem limpas.
foreach ($pdo->query('SELECT imagem_arquivo FROM banners')->fetchAll(PDO::FETCH_COLUMN) as $nomeAntigo) {
    @unlink(RAIZ . '/uploads/banners/' . $nomeAntigo);
}

$pdo->exec('DELETE FROM banners');
$pdo->exec('ALTER TABLE banners AUTO_INCREMENT = 1');

function requisitar(string $sessao, string $rota, ?array $post = null, bool $seguir = true): array
{
    $arquivo = sys_get_temp_dir() . '/devorandos_fase09_banners_' . $sessao . '.txt';

    $ch = curl_init(BASE . $rota);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_COOKIEJAR      => $arquivo,
        CURLOPT_COOKIEFILE     => $arquivo,
        CURLOPT_FOLLOWLOCATION => $seguir,
    ]);

    if ($post !== null) {
        curl_setopt($ch, CURLOPT_POST, true);
        // Com CURLFile no meio, o corpo precisa ir como array (multipart).
        $temArquivo = false;

        foreach ($post as $valor) {
            if ($valor instanceof CURLFile) {
                $temArquivo = true;
                break;
            }
        }

        curl_setopt($ch, CURLOPT_POSTFIELDS, $temArquivo ? $post : http_build_query($post));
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

/**
 * Existe o arquivo neste instante?
 *
 * `is_file()` guarda o resultado em cache dentro do processo. Como quem apaga
 * o arquivo é o Apache, num processo separado, sem limpar o cache este script
 * continuaria enxergando um arquivo que já não existe.
 */
function arquivoExiste(string $caminho): bool
{
    clearstatcache(true, $caminho);

    return is_file($caminho);
}

/**
 * Grava um PNG válido de verdade, para o upload passar pela checagem de tipo
 * real por `finfo_file`.
 *
 * Os bytes vão embutidos porque a extensão GD não está instalada neste PHP —
 * não dá para gerar a imagem em tempo de execução. É um PNG 1x1 legítimo.
 */
function criarPng(string $caminho): string
{
    global $temporarios;

    $png = base64_decode(
        'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='
    );

    file_put_contents($caminho, $png);
    $temporarios[] = $caminho;

    return $caminho;
}

echo "== Testes da Fase 9 ==\n\n";

// -------------------------------------------------------------------------
echo "0) Protecao das rotas\n";

$r = requisitar('anonimo', 'admin/banners', null, false);
verificar('Banners sem sessao redireciona ao login', $r['codigo'] === 302, 'codigo ' . $r['codigo']);

requisitar('cliente', 'entrar', [
    'csrf_token' => token('cliente', 'entrar'),
    'email'      => 'maria.teste@exemplo.com.br',
    'senha'      => 'SenhaTeste123',
]);

$r = requisitar('cliente', 'admin/banners', null, false);
verificar('Cliente logado nao entra em banners', $r['codigo'] !== 200, 'codigo ' . $r['codigo']);

requisitar('admin', 'admin/entrar', [
    'csrf_token' => token('admin', 'admin/entrar'),
    'email'      => 'teste.admin@exemplo.com.br',
    'senha'      => 'SenhaTeste123',
]);

$r = requisitar('admin', 'admin/banners');
verificar('Administrador abre a tela de banners', $r['codigo'] === 200 && str_contains($r['corpo'], 'Banners'));
verificar('Estado vazio explica o carrossel', str_contains($r['corpo'], 'Nenhum banner cadastrado'));

// -------------------------------------------------------------------------
echo "\n1) Home sem banner\n";

$r = requisitar('anonimo', '');
verificar('Carrossel NAO aparece sem banner ativo', !str_contains($r['corpo'], 'carrossel-banners'));
verificar('Home mostra a situacao da loja', str_contains($r['corpo'], 'Aberto agora') || str_contains($r['corpo'], 'Fechado agora'));

// -------------------------------------------------------------------------
echo "\n2) Cadastro com upload\n";

$png = criarPng(sys_get_temp_dir() . '/banner_teste.png');

$r = requisitar('admin', 'admin/banners/salvar', [
    'csrf_token' => token('admin', 'admin/banners/novo'),
    'id'         => '0',
    'titulo'     => 'Promocao de terca',
    'ordem'      => '2',
    'ativo'      => '1',
    'imagem'     => new CURLFile($png, 'image/png', 'banner.png'),
]);

$banner = $pdo->query('SELECT * FROM banners ORDER BY id DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC);
verificar('Banner cadastrado', $banner !== false);
verificar('Titulo gravado', ($banner['titulo'] ?? '') === 'Promocao de terca');
verificar('Ordem gravada', (int) ($banner['ordem'] ?? 0) === 2);
verificar('Nasce ativo', (int) ($banner['ativo'] ?? 0) === 1);
verificar('Auditoria preenchida', ($banner['criado_em'] ?? null) !== null && (int) ($banner['criado_por'] ?? 0) > 0);

$arquivo = (string) ($banner['imagem_arquivo'] ?? '');
verificar('Nome do arquivo foi gerado pelo sistema', $arquivo !== '' && $arquivo !== 'banner.png', $arquivo);
verificar('Arquivo existe no disco', arquivoExiste(RAIZ . '/uploads/banners/' . $arquivo));

$primeiroId = (int) $banner['id'];
$primeiroArquivo = $arquivo;

// -------------------------------------------------------------------------
echo "\n3) Validacoes do formulario\n";

$r = requisitar('admin', 'admin/banners/salvar', [
    'csrf_token' => token('admin', 'admin/banners/novo'),
    'id'         => '0',
    'titulo'     => 'Sem imagem',
    'ordem'      => '0',
]);
verificar('Cadastro sem imagem e recusado', str_contains($r['corpo'], 'Escolha a imagem do banner'));

$r = requisitar('admin', 'admin/banners/salvar', [
    'csrf_token' => token('admin', 'admin/banners/novo'),
    'id'         => '0',
    'titulo'     => 'X',
    'ordem'      => '0',
    'imagem'     => new CURLFile(criarPng(sys_get_temp_dir() . '/b2.png'), 'image/png', 'b2.png'),
]);
verificar('Titulo curto demais e recusado', str_contains($r['corpo'], 'campo__erro'));

// Arquivo que NAO e imagem, com extensao de imagem
$falso = sys_get_temp_dir() . '/falso.png';
file_put_contents($falso, "<?php echo 'nao sou imagem'; ?>");
$temporarios[] = $falso;

$antes = (int) $pdo->query('SELECT COUNT(*) FROM banners')->fetchColumn();
$r = requisitar('admin', 'admin/banners/salvar', [
    'csrf_token' => token('admin', 'admin/banners/novo'),
    'id'         => '0',
    'titulo'     => 'Arquivo falso',
    'ordem'      => '0',
    'imagem'     => new CURLFile($falso, 'image/png', 'falso.png'),
]);
$depois = (int) $pdo->query('SELECT COUNT(*) FROM banners')->fetchColumn();
verificar('Arquivo que nao e imagem e recusado', $depois === $antes, 'banners criados');

$r = requisitar('admin', 'admin/banners/salvar', [
    'id'     => '0',
    'titulo' => 'Sem CSRF',
    'ordem'  => '0',
]);
verificar('Salvar sem CSRF e recusado', $r['codigo'] === 403, 'codigo ' . $r['codigo']);

// -------------------------------------------------------------------------
echo "\n4) Carrossel na home\n";

$r = requisitar('anonimo', '');
verificar('Carrossel aparece com banner ativo', str_contains($r['corpo'], 'carrossel-banners'));
verificar('Titulo vira texto alternativo', str_contains($r['corpo'], 'alt="Promocao de terca"'));
verificar('Um banner nao mostra setas', !str_contains($r['corpo'], 'carousel-control-next'));

// Segundo banner, com ordem MENOR, deve vir primeiro
requisitar('admin', 'admin/banners/salvar', [
    'csrf_token' => token('admin', 'admin/banners/novo'),
    'id'         => '0',
    'titulo'     => 'Promocao de segunda',
    'ordem'      => '1',
    'ativo'      => '1',
    'imagem'     => new CURLFile(criarPng(sys_get_temp_dir() . '/b3.png'), 'image/png', 'b3.png'),
]);

$r = requisitar('anonimo', '');
$posSegunda = strpos($r['corpo'], 'Promocao de segunda');
$posTerca = strpos($r['corpo'], 'Promocao de terca');
verificar('Ordem do administrador e respeitada', $posSegunda !== false && $posTerca !== false && $posSegunda < $posTerca);
verificar('Dois banners mostram as setas', str_contains($r['corpo'], 'carousel-control-next'));
verificar('Dois banners mostram indicadores', str_contains($r['corpo'], 'carousel-indicators'));

// -------------------------------------------------------------------------
echo "\n5) Ativar e desativar\n";

$csrfAdmin = token('admin', 'admin/banners');

requisitar('admin', 'admin/banners/alternar', ['csrf_token' => $csrfAdmin, 'id' => (string) $primeiroId]);
$ativo = (int) $pdo->query("SELECT ativo FROM banners WHERE id = {$primeiroId}")->fetchColumn();
verificar('Banner desativado', $ativo === 0);

$r = requisitar('anonimo', '');
verificar('Banner inativo some do carrossel', !str_contains($r['corpo'], 'Promocao de terca'));
verificar('Banner ativo continua no carrossel', str_contains($r['corpo'], 'Promocao de segunda'));

requisitar('admin', 'admin/banners/alternar', ['csrf_token' => $csrfAdmin, 'id' => (string) $primeiroId]);
$ativo = (int) $pdo->query("SELECT ativo FROM banners WHERE id = {$primeiroId}")->fetchColumn();
verificar('Banner reativado', $ativo === 1);

$r = requisitar('admin', 'admin/banners/alternar', ['id' => (string) $primeiroId]);
verificar('Alternar sem CSRF e recusado', $r['codigo'] === 403, 'codigo ' . $r['codigo']);

// -------------------------------------------------------------------------
echo "\n6) Edicao mantendo a imagem\n";

requisitar('admin', 'admin/banners/salvar', [
    'csrf_token' => token('admin', 'admin/banners/editar?id=' . $primeiroId),
    'id'         => (string) $primeiroId,
    'titulo'     => 'Promocao renomeada',
    'ordem'      => '5',
    'ativo'      => '1',
]);

$banner = $pdo->query("SELECT titulo, ordem, imagem_arquivo FROM banners WHERE id = {$primeiroId}")->fetch(PDO::FETCH_ASSOC);
verificar('Titulo atualizado', $banner['titulo'] === 'Promocao renomeada');
verificar('Ordem atualizada', (int) $banner['ordem'] === 5);
verificar('Imagem mantida quando o campo vai vazio', $banner['imagem_arquivo'] === $primeiroArquivo);

// Trocar a imagem apaga a antiga do disco
requisitar('admin', 'admin/banners/salvar', [
    'csrf_token' => token('admin', 'admin/banners/editar?id=' . $primeiroId),
    'id'         => (string) $primeiroId,
    'titulo'     => 'Promocao renomeada',
    'ordem'      => '5',
    'ativo'      => '1',
    'imagem'     => new CURLFile(criarPng(sys_get_temp_dir() . '/b4.png'), 'image/png', 'b4.png'),
]);

$novoArquivo = (string) $pdo->query("SELECT imagem_arquivo FROM banners WHERE id = {$primeiroId}")->fetchColumn();
verificar('Imagem trocada', $novoArquivo !== $primeiroArquivo);
verificar('Imagem antiga apagada do disco', !arquivoExiste(RAIZ . '/uploads/banners/' . $primeiroArquivo));
verificar('Imagem nova existe no disco', arquivoExiste(RAIZ . '/uploads/banners/' . $novoArquivo));

// -------------------------------------------------------------------------
echo "\n7) Exclusao logica\n";

requisitar('admin', 'admin/banners/excluir', ['csrf_token' => $csrfAdmin, 'id' => (string) $primeiroId]);

$excluido = $pdo->query("SELECT excluido_em, excluido_por FROM banners WHERE id = {$primeiroId}")->fetch(PDO::FETCH_ASSOC);
verificar('Exclusao logica marcada', $excluido['excluido_em'] !== null);
verificar('Autor da exclusao gravado', (int) $excluido['excluido_por'] > 0);
verificar('Registro continua na tabela', (int) $pdo->query("SELECT COUNT(*) FROM banners WHERE id = {$primeiroId}")->fetchColumn() === 1);
verificar('Imagem NAO e apagada na exclusao logica', arquivoExiste(RAIZ . '/uploads/banners/' . $novoArquivo));

$r = requisitar('admin', 'admin/banners');
verificar('Excluido some da listagem', !str_contains($r['corpo'], 'Promocao renomeada'));

$r = requisitar('anonimo', '');
verificar('Excluido some do carrossel', !str_contains($r['corpo'], 'Promocao renomeada'));

$log = $pdo->query("SELECT evento FROM logs_seguranca WHERE evento = 'REGISTRO_EXCLUIDO' AND entidade = 'banners' AND registro_id = {$primeiroId}")->fetch();
verificar('Log REGISTRO_EXCLUIDO gravado', $log !== false);

$r = requisitar('admin', 'admin/banners/editar?id=' . $primeiroId, null, false);
verificar('Editar banner excluido responde 404', $r['codigo'] === 404, 'codigo ' . $r['codigo']);

// -------------------------------------------------------------------------
echo "\n8) Preco promocional no cardapio\n";

$r = requisitar('anonimo', 'cardapio');
verificar('Cardapio mostra o preco riscado', str_contains($r['corpo'], 'preco-original'));
verificar('Cardapio mostra o preco promocional', str_contains($r['corpo'], 'preco-promocional'));
verificar('Os dois valores aparecem', str_contains($r['corpo'], '35,00') && str_contains($r['corpo'], '29,90'));

$r = requisitar('anonimo', 'produto?id=3');
verificar('Detalhe mostra os dois valores', str_contains($r['corpo'], '35,00') && str_contains($r['corpo'], '29,90'));

// -------------------------------------------------------------------------
echo "\n9) Escape de conteudo\n";

requisitar('admin', 'admin/banners/salvar', [
    'csrf_token' => token('admin', 'admin/banners/novo'),
    'id'         => '0',
    'titulo'     => '<script>alert(1)</script>',
    'ordem'      => '0',
    'ativo'      => '1',
    'imagem'     => new CURLFile(criarPng(sys_get_temp_dir() . '/b5.png'), 'image/png', 'b5.png'),
]);

$r = requisitar('anonimo', '');
verificar('Titulo com script sai escapado na home', str_contains($r['corpo'], '&lt;script&gt;') && !str_contains($r['corpo'], '<script>alert(1)</script>'));

$r = requisitar('admin', 'admin/banners');
verificar('Titulo com script sai escapado na listagem', !str_contains($r['corpo'], '<script>alert(1)</script>'));

// -------------------------------------------------------------------------
echo "\n-- Limpando os dados de teste --\n";

// Apaga os arquivos gravados em uploads/banners/ por este teste.
$arquivos = $pdo->query('SELECT imagem_arquivo FROM banners')->fetchAll(PDO::FETCH_COLUMN);
$removidos = 0;

foreach ($arquivos as $nome) {
    $caminho = RAIZ . '/uploads/banners/' . $nome;

    if (is_file($caminho) && @unlink($caminho)) {
        $removidos++;
    }
}

$pdo->exec('DELETE FROM banners');
$pdo->exec('ALTER TABLE banners AUTO_INCREMENT = 1');
$pdo->exec("DELETE FROM logs_seguranca WHERE entidade = 'banners'");

foreach ($temporarios as $caminho) {
    @unlink($caminho);
}

echo "  Arquivos removidos de uploads/banners/: {$removidos}\n";

$sobraram = glob(RAIZ . '/uploads/banners/*.{jpg,jpeg,png,webp}', GLOB_BRACE) ?: [];
verificar('Pasta uploads/banners limpa', $sobraram === [], count($sobraram) . ' arquivo(s)');
verificar('Tabela banners limpa', (int) $pdo->query('SELECT COUNT(*) FROM banners')->fetchColumn() === 0);

foreach (['cliente', 'admin', 'anonimo'] as $sessao) {
    @unlink(sys_get_temp_dir() . '/devorandos_fase09_banners_' . $sessao . '.txt');
}

echo "\n== Resultado: {$aprovados} aprovados, {$reprovados} reprovados ==\n";

exit($reprovados === 0 ? 0 : 1);
