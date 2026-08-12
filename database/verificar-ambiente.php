<?php
/**
 * Conferência do ambiente de hospedagem (FSD 4.3 e etapa 17 do plano).
 *
 * Roda na hospedagem, ANTES de publicar, e responde às perguntas que só o
 * servidor de verdade pode responder: versão do PHP, extensões presentes,
 * limites de upload, tempo de execução, memória, fuso e permissão de escrita.
 *
 * SOMENTE linha de comando, como o executor de migrations. Não existe rota,
 * tela ou URL para este arquivo.
 *
 * Uso:  php database/verificar-ambiente.php
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

define('APP_INICIADA', true);

$raiz = dirname(__DIR__);
$arquivoConfig = $raiz . '/config/config.php';

$problemas = [];
$avisos = [];

function titulo(string $texto): void
{
    echo PHP_EOL . $texto . PHP_EOL . str_repeat('-', 70) . PHP_EOL;
}

function item(string $rotulo, string $valor, ?bool $ok = null): void
{
    $marca = $ok === null ? '   ' : ($ok ? ' ok' : ' XX');
    echo $marca . '  ' . str_pad($rotulo, 34) . $valor . PHP_EOL;
}

/**
 * Converte "8M", "512K", "2G" em bytes. -1 significa sem limite.
 */
function emBytes(string $valor): int
{
    $valor = trim($valor);

    if ($valor === '' || $valor === '-1') {
        return -1;
    }

    $unidade = strtolower(substr($valor, -1));
    $numero = (int) $valor;

    return match ($unidade) {
        'g' => $numero * 1024 * 1024 * 1024,
        'm' => $numero * 1024 * 1024,
        'k' => $numero * 1024,
        default => $numero,
    };
}

function formatar(int $bytes): string
{
    if ($bytes < 0) {
        return 'sem limite';
    }

    return round($bytes / 1024 / 1024, 1) . ' MB';
}

echo str_repeat('=', 70) . PHP_EOL;
echo '  Devorandos — conferência do ambiente' . PHP_EOL;
echo str_repeat('=', 70) . PHP_EOL;

// -------------------------------------------------------------------------
titulo('PHP');

$versaoOk = PHP_VERSION_ID >= 80000;
item('Versão', PHP_VERSION, $versaoOk);

if (!$versaoOk) {
    $problemas[] = 'PHP anterior ao 8.0. O código usa sintaxe de PHP 8.';
}

// Extensões que o sistema realmente usa.
$extensoes = [
    'pdo_mysql' => 'acesso ao banco (FSD 3.1)',
    'mbstring'  => 'texto em UTF-8',
    'fileinfo'  => 'tipo real do arquivo no upload (FSD 24.8)',
    'json'      => 'rota de verificação do painel',
    'session'   => 'autenticação',
];

foreach ($extensoes as $extensao => $paraQue) {
    $presente = extension_loaded($extensao);
    item('Extensão ' . $extensao, $presente ? 'presente' : 'AUSENTE — ' . $paraQue, $presente);

    if (!$presente) {
        $problemas[] = "Extensão {$extensao} ausente: {$paraQue}.";
    }
}

// A recuperação de senha depende da função nativa mail() (FSD 23).
$temMail = function_exists('mail');
item('Função mail()', $temMail ? 'disponível' : 'AUSENTE', $temMail);

if (!$temMail) {
    $problemas[] = 'mail() indisponível: a recuperação de senha não vai funcionar.';
}

// -------------------------------------------------------------------------
titulo('Limites de upload (FSD 21.2 — imagens de até 2 MB)');

$necessario = 2 * 1024 * 1024;
$uploadMax = emBytes((string) ini_get('upload_max_filesize'));
$postMax = emBytes((string) ini_get('post_max_size'));

$uploadOk = $uploadMax < 0 || $uploadMax >= $necessario;
$postOk = $postMax < 0 || $postMax >= $necessario;

item('upload_max_filesize', formatar($uploadMax), $uploadOk);
item('post_max_size', formatar($postMax), $postOk);
item('file_uploads', ini_get('file_uploads') ? 'ligado' : 'DESLIGADO', (bool) ini_get('file_uploads'));

if (!$uploadOk) {
    $problemas[] = 'upload_max_filesize menor que 2 MB: as imagens do FSD não passam.';
}

if (!$postOk) {
    $problemas[] = 'post_max_size menor que 2 MB: o formulário com imagem é truncado.';
}

if ($postMax > 0 && $uploadMax > 0 && $postMax < $uploadMax) {
    $avisos[] = 'post_max_size menor que upload_max_filesize: o envio falha silenciosamente.';
}

if (!ini_get('file_uploads')) {
    $problemas[] = 'file_uploads desligado: nenhum upload funciona.';
}

// -------------------------------------------------------------------------
titulo('Tempo e memória');

$tempo = (int) ini_get('max_execution_time');
$memoria = emBytes((string) ini_get('memory_limit'));

// O sistema não tem processo longo; 30s bastam. Abaixo disso, a importação
// do SQL e o relatório de faturamento em período largo ficam em risco.
$tempoOk = $tempo === 0 || $tempo >= 30;
$memoriaOk = $memoria < 0 || $memoria >= 64 * 1024 * 1024;

item('max_execution_time', $tempo === 0 ? 'sem limite' : $tempo . 's', $tempoOk);
item('memory_limit', formatar($memoria), $memoriaOk);

if (!$tempoOk) {
    $avisos[] = 'max_execution_time abaixo de 30s: consultas de período largo podem ser cortadas.';
}

if (!$memoriaOk) {
    $avisos[] = 'memory_limit abaixo de 64 MB: pouca folga.';
}

// -------------------------------------------------------------------------
titulo('Configuração da aplicação');

if (!is_file($arquivoConfig)) {
    item('config/config.php', 'AUSENTE', false);
    $problemas[] = 'config/config.php não existe. Copie de config/config.exemplo.php.';
} else {
    require_once $arquivoConfig;

    $producao = defined('APP_ENV') && APP_ENV === 'producao';
    $debugDesligado = defined('APP_DEBUG') && APP_DEBUG === false;

    item('APP_ENV', defined('APP_ENV') ? APP_ENV : '(não definido)', $producao);
    item('APP_DEBUG', $debugDesligado ? 'false' : 'TRUE', $debugDesligado);
    item('APP_URL', defined('APP_URL') ? APP_URL : '(não definido)', defined('APP_URL') && APP_URL !== '');
    item('APP_TIMEZONE', defined('APP_TIMEZONE') ? APP_TIMEZONE : '(não definido)',
        defined('APP_TIMEZONE') && APP_TIMEZONE === 'America/Sao_Paulo');
    item('MAIL_FROM', defined('MAIL_FROM') && MAIL_FROM !== '' ? MAIL_FROM : '(vazio)',
        defined('MAIL_FROM') && MAIL_FROM !== '');
    item('ADMIN_EMAIL_INICIAL',
        defined('ADMIN_EMAIL_INICIAL') && ADMIN_EMAIL_INICIAL !== '' ? ADMIN_EMAIL_INICIAL : '(vazio)',
        defined('ADMIN_EMAIL_INICIAL') && filter_var(ADMIN_EMAIL_INICIAL, FILTER_VALIDATE_EMAIL) !== false);

    if (!$producao) {
        $problemas[] = "APP_ENV não está em 'producao'.";
    }

    if (!$debugDesligado) {
        $problemas[] = 'APP_DEBUG ligado: a tela de erro mostraria detalhe técnico ao cliente.';
    }

    if (defined('APP_URL') && str_contains(APP_URL, 'localhost')) {
        $problemas[] = 'APP_URL ainda aponta para localhost.';
    }

    if (defined('ADMIN_EMAIL_INICIAL') && str_ends_with(ADMIN_EMAIL_INICIAL, '.local')) {
        $problemas[] = 'ADMIN_EMAIL_INICIAL é um endereço fictício: a recuperação de senha do administrador não chegaria.';
    }

    // -------------------------------------------------------------------------
    titulo('Banco de dados');

    try {
        $pdo = new PDO(
            'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET,
            DB_USER,
            DB_PASS,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );

        item('Conexão', 'OK', true);
        item('Versão do servidor', (string) $pdo->getAttribute(PDO::ATTR_SERVER_VERSION));

        $tabelas = (int) $pdo->query(
            'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE()'
        )->fetchColumn();
        item('Tabelas', (string) $tabelas, $tabelas >= 22);

        if ($tabelas < 22) {
            $problemas[] = "Só {$tabelas} tabelas: rode as migrations ou importe o SQL exportado.";
        }

        $admins = (int) $pdo->query("SELECT COUNT(*) FROM usuarios WHERE perfil = 'administrador'")->fetchColumn();
        item('Administradores', (string) $admins, $admins > 0);

        if ($admins === 0) {
            $problemas[] = 'Nenhum administrador: não haveria como entrar no sistema.';
        }
    } catch (Throwable $falha) {
        item('Conexão', 'FALHOU', false);
        $problemas[] = 'Não foi possível conectar ao banco. Confira DB_HOST, DB_NAME, DB_USER e DB_PASS.';
    }
}

// -------------------------------------------------------------------------
titulo('Permissão de escrita');

$graváveis = [
    'storage/logs'    => 'log de contingência (FSD 19.1)',
    'uploads/produtos' => 'fotos de produto',
    'uploads/banners' => 'imagens de banner',
    'uploads/loja'    => 'logo e QR Code do Pix',
];

foreach ($graváveis as $pasta => $paraQue) {
    $caminho = $raiz . '/' . $pasta;
    $existe = is_dir($caminho);
    $podeEscrever = $existe && is_writable($caminho);

    item($pasta, $podeEscrever ? 'gravável' : ($existe ? 'SEM PERMISSÃO' : 'NÃO EXISTE'), $podeEscrever);

    if (!$podeEscrever) {
        $problemas[] = "A pasta {$pasta} precisa ser gravável: {$paraQue}.";
    }
}

// -------------------------------------------------------------------------
titulo('Fuso horário');

$fuso = defined('APP_TIMEZONE') ? APP_TIMEZONE : 'America/Sao_Paulo';
date_default_timezone_set($fuso);

item('Fuso do PHP (php.ini)', (string) ini_get('date.timezone') ?: '(não definido)');
item('Fuso da aplicação', $fuso);
item('Hora agora, no fuso da loja', date('d/m/Y H:i:s'));
echo PHP_EOL . '   Confira se a hora acima bate com o relógio da loja. Ela decide' . PHP_EOL;
echo '   se a loja está aberta e a data do faturamento (FSD 20.3).' . PHP_EOL;

// -------------------------------------------------------------------------
echo PHP_EOL . str_repeat('=', 70) . PHP_EOL;

if ($problemas === [] && $avisos === []) {
    echo '  TUDO CERTO. O ambiente atende ao que o sistema precisa.' . PHP_EOL;
} else {
    foreach ($problemas as $i => $p) {
        echo '  IMPEDIMENTO ' . ($i + 1) . ': ' . $p . PHP_EOL;
    }

    foreach ($avisos as $i => $a) {
        echo '  Atenção ' . ($i + 1) . ': ' . $a . PHP_EOL;
    }
}

echo str_repeat('=', 70) . PHP_EOL;

exit($problemas === [] ? 0 : 1);
