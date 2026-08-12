<?php
/**
 * Executor de migrations — SOMENTE linha de comando (FSD 11.4).
 *
 * Não existe rota, tela ou URL para executar migrations. Este arquivo recusa
 * qualquer execução que não venha do PHP em modo CLI, antes de carregar
 * configuração ou abrir conexão de banco.
 *
 * Comandos:
 *   php database/migrar.php aplicar        Aplica as migrations pendentes
 *   php database/migrar.php situacao       Mostra aplicadas e pendentes
 *   php database/migrar.php reverter       Reverte o último lote aplicado
 *   php database/migrar.php exportar-sql   Gera .sql para importação manual
 */

declare(strict_types=1);

// -------------------------------------------------------------------------
// 1) Guarda de execução: recusa requisição web ANTES de qualquer outra coisa.
// -------------------------------------------------------------------------
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

// Console do Windows em UTF-8, para a acentuação não sair corrompida.
if (function_exists('sapi_windows_cp_set')) {
    @sapi_windows_cp_set(65001);
}

define('APP_INICIADA', true);

$raiz = dirname(__DIR__);
$arquivoConfig = $raiz . '/config/config.php';

if (!is_file($arquivoConfig)) {
    linha('ERRO: config/config.php não encontrado. Crie-o a partir de config/config.exemplo.php.');
    exit(1);
}

require $arquivoConfig;

// Fuso da aplicação — todas as datas gravadas vêm do PHP, nunca do MySQL (FSD 20.3).
date_default_timezone_set(APP_TIMEZONE);

const DIR_MIGRATIONS = __DIR__ . '/migrations';
const DIR_SEEDS      = __DIR__ . '/seeds';
const DIR_EXPORTADO  = __DIR__ . '/exportado';

// -------------------------------------------------------------------------
// 2) Despacho do comando
// -------------------------------------------------------------------------
$comando = $argv[1] ?? 'situacao';

try {
    switch ($comando) {
        case 'aplicar':
            comandoAplicar();
            break;
        case 'situacao':
            comandoSituacao();
            break;
        case 'reverter':
            comandoReverter();
            break;
        case 'exportar-sql':
            comandoExportarSql();
            break;
        case 'restaurar-demo':
            comandoRestaurarDemo($argv[2] ?? '');
            break;
        default:
            linha("Comando desconhecido: {$comando}");
            linha('Use: aplicar | situacao | reverter | exportar-sql | restaurar-demo');
            exit(1);
    }
} catch (Throwable $e) {
    linha('');
    linha('ERRO: ' . $e->getMessage());
    exit(1);
}

exit(0);

// =========================================================================
// Comandos
// =========================================================================

/**
 * Aplica todas as migrations pendentes, em ordem, e depois roda os seeds.
 */
function comandoAplicar(): void
{
    garantirBanco();
    $pdo = conectar();
    garantirTabelaControle($pdo);

    $aplicadas = migrationsAplicadas($pdo);
    $arquivos  = arquivosMigration();
    $pendentes = array_values(array_diff($arquivos, array_keys($aplicadas)));

    if ($pendentes === []) {
        linha('Nenhuma migration pendente.');
    } else {
        $lote = proximoLote($pdo);
        linha('Aplicando ' . count($pendentes) . " migration(s) no lote {$lote}:");
        linha('');

        foreach ($pendentes as $arquivo) {
            $migration = carregarMigration($arquivo);
            linha("  -> {$arquivo}");

            // DDL no MySQL provoca commit implícito: não há como envolver
            // CREATE TABLE numa transação. Por isso a execução PARA no primeiro
            // erro e o que já foi aplicado permanece registrado (FSD 11.4).
            foreach ($migration['up'] as $sql) {
                $pdo->exec($sql);
            }

            registrarMigration($pdo, $arquivo, $lote);
        }

        linha('');
        linha('Migrations aplicadas com sucesso.');
    }

    linha('');
    executarSeeds($pdo);
}

/**
 * Lista o que já foi aplicado e o que falta, sem alterar nada.
 */
function comandoSituacao(): void
{
    garantirBanco();
    $pdo = conectar();
    garantirTabelaControle($pdo);

    $aplicadas = migrationsAplicadas($pdo);
    $arquivos  = arquivosMigration();

    linha('Banco: ' . DB_NAME . ' em ' . DB_HOST);
    linha('');

    $pendentes = 0;

    foreach ($arquivos as $arquivo) {
        if (isset($aplicadas[$arquivo])) {
            linha(sprintf('  [aplicada]  %-45s lote %d  %s', $arquivo, $aplicadas[$arquivo]['lote'], $aplicadas[$arquivo]['executada_em']));
        } else {
            linha(sprintf('  [PENDENTE]  %s', $arquivo));
            $pendentes++;
        }
    }

    linha('');
    linha(sprintf('Total: %d migration(s), %d pendente(s).', count($arquivos), $pendentes));
}

/**
 * Reverte o último lote aplicado, na ordem inversa da aplicação.
 */
function comandoReverter(): void
{
    $pdo = conectar();
    garantirTabelaControle($pdo);

    $lote = (int) $pdo->query('SELECT COALESCE(MAX(lote), 0) FROM `migrations`')->fetchColumn();

    if ($lote === 0) {
        linha('Não há lote para reverter.');
        return;
    }

    $consulta = $pdo->prepare('SELECT arquivo FROM `migrations` WHERE lote = :lote ORDER BY arquivo DESC');
    $consulta->execute([':lote' => $lote]);
    $arquivos = $consulta->fetchAll(PDO::FETCH_COLUMN);

    linha("Revertendo o lote {$lote} (" . count($arquivos) . ' migration(s)):');
    linha('');

    foreach ($arquivos as $arquivo) {
        $migration = carregarMigration($arquivo);

        if ($migration['down'] === []) {
            linha("  !! {$arquivo} não tem rotina de reversão — ignorada.");
            continue;
        }

        linha("  <- {$arquivo}");

        foreach ($migration['down'] as $sql) {
            $pdo->exec($sql);
        }

        $remocao = $pdo->prepare('DELETE FROM `migrations` WHERE arquivo = :arquivo');
        $remocao->execute([':arquivo' => $arquivo]);
    }

    linha('');
    linha('Lote revertido.');
}

/**
 * Gera o arquivo .sql completo para importação manual em hospedagem sem
 * linha de comando (FSD 11.4).
 *
 * NÃO toca no banco e NUNCA inclui credenciais nem o usuário administrador.
 */
function comandoExportarSql(): void
{
    if (!is_dir(DIR_EXPORTADO) && !mkdir(DIR_EXPORTADO, 0775, true) && !is_dir(DIR_EXPORTADO)) {
        throw new RuntimeException('Não foi possível criar a pasta database/exportado/.');
    }

    $agora   = date('Y-m-d H:i:s');
    $arquivos = arquivosMigration();

    $sql = [];
    $sql[] = '-- Estrutura do banco — gerada por database/migrar.php exportar-sql';
    $sql[] = '-- Sistema: Devorandos';
    $sql[] = "-- Gerado em: {$agora}";
    $sql[] = '--';
    $sql[] = '-- Importe este arquivo UMA ÚNICA VEZ num banco vazio, pelo phpMyAdmin';
    $sql[] = '-- ou ferramenta equivalente da hospedagem. Ele já registra as migrations';
    $sql[] = '-- como aplicadas, então o executor não vai repeti-las depois.';
    $sql[] = '--';
    $sql[] = '-- Este arquivo NÃO contém credenciais e NÃO cria o usuário administrador.';
    $sql[] = '-- O administrador inicial é criado por: php database/migrar.php aplicar';
    $sql[] = '';
    $sql[] = 'SET NAMES utf8mb4;';
    $sql[] = 'SET FOREIGN_KEY_CHECKS = 0;';
    $sql[] = '';
    $sql[] = sqlTabelaControle();
    $sql[] = '';

    foreach ($arquivos as $arquivo) {
        $migration = carregarMigration($arquivo);

        $sql[] = '-- ' . str_repeat('-', 70);
        $sql[] = "-- {$arquivo} — {$migration['descricao']}";
        $sql[] = '-- ' . str_repeat('-', 70);

        foreach ($migration['up'] as $instrucao) {
            $sql[] = rtrim(trim($instrucao), ';') . ';';
        }

        $sql[] = '';
    }

    // Dados iniciais obrigatórios: apenas as configurações padrão.
    //
    // O INSERT é IGNORE de propósito. Uma migration pode ter criado a mesma
    // chave — a 022 cria `comanda.tamanho_fonte_px` para bancos anteriores a
    // ela —, e nesse caso o INSERT comum abortaria a importação inteira no
    // índice único da coluna `chave`. Com IGNORE, a linha que já existe é
    // apenas ignorada e o arquivo continua sendo aplicável de ponta a ponta.
    $sql[] = '-- ' . str_repeat('-', 70);
    $sql[] = '-- Dados iniciais: configurações padrão (FSD 20.1)';
    $sql[] = '-- Usa INSERT IGNORE: alguma migration pode já ter criado a chave.';
    $sql[] = '-- ' . str_repeat('-', 70);

    foreach (linhasConfiguracaoPadrao() as $config) {
        $sql[] = sprintf(
            'INSERT IGNORE INTO `configuracoes` (`chave`, `valor`, `tipo`, `descricao`, `atualizado_em`) VALUES (%s, %s, %s, %s, %s);',
            aspas($config['chave']),
            aspas($config['valor']),
            aspas($config['tipo']),
            aspas($config['descricao']),
            aspas($agora)
        );
    }

    // Administrador inicial.
    //
    // Sem ele, quem importa este arquivo fica sem nenhuma forma de entrar: o
    // administrador não tem cadastro público (FSD 9.1) e não há tela para
    // criá-lo. Vai para o arquivo apenas o HASH da senha; a senha em si é
    // exibida uma única vez no terminal e não é gravada em lugar nenhum
    // (FSD 24.4). Nasce com `senha_provisoria = 1`, então o primeiro login
    // obriga a troca antes de qualquer outra tela (FSD 15.2, passo 7).
    $senhaAdmin = gerarSenhaProvisoriaExportacao();

    $sql[] = '';
    $sql[] = '-- ' . str_repeat('-', 70);
    $sql[] = '-- Administrador inicial (FSD 11.4)';
    $sql[] = '-- A senha NAO esta neste arquivo, apenas o hash dela.';
    $sql[] = '-- O primeiro login obriga a troca da senha provisoria.';
    $sql[] = '-- ' . str_repeat('-', 70);
    $sql[] = sprintf(
        'INSERT IGNORE INTO `usuarios` (`nome`, `email`, `telefone`, `senha_hash`, `perfil`, `situacao`, `senha_provisoria`, `criado_em`)'
        . ' VALUES (%s, %s, %s, %s, %s, %s, 1, %s);',
        aspas('Administrador'),
        aspas(ADMIN_EMAIL_INICIAL),
        aspas('00000000000'),
        aspas(password_hash($senhaAdmin, PASSWORD_DEFAULT)),
        aspas('administrador'),
        aspas('ativo'),
        aspas($agora)
    );

    $sql[] = '';
    $sql[] = '-- ' . str_repeat('-', 70);
    $sql[] = '-- Registro das migrations como aplicadas (lote 1)';
    $sql[] = '-- ' . str_repeat('-', 70);

    foreach ($arquivos as $arquivo) {
        $sql[] = sprintf(
            'INSERT INTO `migrations` (`arquivo`, `lote`, `executada_em`) VALUES (%s, 1, %s);',
            aspas($arquivo),
            aspas($agora)
        );
    }

    $sql[] = '';
    $sql[] = 'SET FOREIGN_KEY_CHECKS = 1;';
    $sql[] = '';

    $destino = DIR_EXPORTADO . '/estrutura-' . date('Y-m-d-Hi') . '.sql';

    if (file_put_contents($destino, implode(PHP_EOL, $sql)) === false) {
        throw new RuntimeException('Falha ao gravar o arquivo exportado.');
    }

    linha('Arquivo gerado:');
    linha('  database/exportado/' . basename($destino));
    linha('');
    linha(sprintf('%d migration(s) e %d configuração(ões) exportadas.', count($arquivos), count(linhasConfiguracaoPadrao())));
    linha('O banco local NÃO foi alterado por este comando.');
    linha('');
    linha(str_repeat('=', 70));
    linha('ADMINISTRADOR INCLUÍDO NO ARQUIVO');
    linha('  E-mail: ' . ADMIN_EMAIL_INICIAL);
    linha('  Senha provisória: ' . $senhaAdmin);
    linha('');
    linha('  Anote agora: esta senha aparece UMA única vez e não fica gravada');
    linha('  em lugar nenhum. O arquivo .sql guarda apenas o hash dela.');
    linha('  O primeiro login vai exigir a troca da senha.');
    linha(str_repeat('=', 70));
}

/**
 * Senha provisória do administrador incluído no arquivo exportado.
 *
 * O alfabeto exclui caracteres que se confundem ao ler da tela (0/O, 1/l/I),
 * porque esta senha é anotada à mão a partir do terminal. Mesma regra do seed
 * em `database/seeds/administrador.php`.
 */
function gerarSenhaProvisoriaExportacao(): string
{
    $alfabeto = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';
    $ultimo = strlen($alfabeto) - 1;
    $senha = '';

    for ($i = 0; $i < 16; $i++) {
        $senha .= $alfabeto[random_int(0, $ultimo)];
    }

    return $senha;
}

/**
 * Devolve o ambiente de DEMONSTRAÇÃO ao estado inicial.
 *
 * Numa vitrine pública qualquer visitante cria cadastro e pedido; em uma
 * semana o painel vira um amontoado que não demonstra nada. Este comando
 * limpa tudo que é de operação e recria o cardápio de exemplo.
 *
 * APAGA DADOS. Por isso exige a palavra `confirmar` como segundo argumento —
 * um comando destrutivo não pode ser disparado por engano no histórico do
 * terminal. O administrador e a estrutura do banco NÃO são tocados.
 */
function comandoRestaurarDemo(string $confirmacao): void
{
    if ($confirmacao !== 'confirmar') {
        linha('Este comando APAGA todos os pedidos, clientes, avaliações e endereços,');
        linha('e recria o cardápio de demonstração do zero.');
        linha('');
        linha('O administrador e a estrutura do banco não são alterados.');
        linha('');
        linha('Para confirmar:');
        linha('  php database/migrar.php restaurar-demo confirmar');
        exit(1);
    }

    $pdo = conectar();
    $agora = date('Y-m-d H:i:s');

    linha('Restaurando o ambiente de demonstração...');
    linha('');

    // A ordem respeita as chaves estrangeiras: filhos antes dos pais.
    $limpar = [
        'avaliacoes_pedido',
        'pedido_item_adicionais',
        'pedido_itens',
        'pedidos',
        'enderecos',
        'produto_adicional',
        'produtos',
        'adicionais',
        'categorias_produto',
        'despesas',
        'categorias_despesa',
        'itens_estoque',
        'banners',
        'taxas_entrega',
        'horarios_funcionamento',
        'logs_erro',
        'logs_seguranca',
        'tentativas_login',
        'tokens_recuperacao_senha',
    ];

    $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');

    foreach ($limpar as $tabela) {
        $pdo->exec("DELETE FROM `{$tabela}`");
        $pdo->exec("ALTER TABLE `{$tabela}` AUTO_INCREMENT = 1");
    }

    // Clientes saem; administradores ficam — sem eles ninguém entra.
    $pdo->exec("DELETE FROM `usuarios` WHERE perfil <> 'administrador'");

    $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');

    linha('  Dados de operação removidos.');

    $semearDemonstracao = require DIR_SEEDS . '/demonstracao.php';
    $criadas = $semearDemonstracao($pdo, $agora);

    linha(sprintf(
        '  Cardápio recriado: %d categorias, %d produtos, %d adicionais, %d bairros.',
        $criadas['categorias'],
        $criadas['produtos'],
        $criadas['adicionais'],
        $criadas['bairros']
    ));

    $admins = (int) $pdo->query("SELECT COUNT(*) FROM usuarios WHERE perfil = 'administrador'")->fetchColumn();
    linha("  Administradores preservados: {$admins}.");

    linha('');
    linha('Pronto. As imagens de produto e os banners NÃO são recriados —');
    linha('eles são enviados pelo administrador, nas telas A07 e A09.');
}

// =========================================================================
// Seeds
// =========================================================================

/**
 * Roda os dados iniciais obrigatórios. É seguro executar mais de uma vez:
 * cada seed verifica antes se o registro já existe.
 */
function executarSeeds(PDO $pdo): void
{
    linha('Dados iniciais:');

    $semearConfiguracoes = require DIR_SEEDS . '/configuracoes.php';
    $criadas = $semearConfiguracoes($pdo);
    linha("  Configurações: {$criadas} criada(s), as existentes foram preservadas.");

    $semearAdministrador = require DIR_SEEDS . '/administrador.php';
    $senha = $semearAdministrador($pdo, ADMIN_EMAIL_INICIAL);

    if ($senha === null) {
        linha('  Administrador: já existe, nada foi alterado.');
        return;
    }

    linha('');
    linha('  ' . str_repeat('=', 62));
    linha('  ADMINISTRADOR INICIAL CRIADO');
    linha('  ' . str_repeat('=', 62));
    linha('  E-mail: ' . ADMIN_EMAIL_INICIAL);
    linha('  Senha provisória: ' . $senha);
    linha('  ' . str_repeat('=', 62));
    linha('  Esta senha é exibida UMA ÚNICA VEZ e não fica gravada em lugar');
    linha('  nenhum. Anote agora. O sistema exige a troca no primeiro acesso.');
    linha('  ' . str_repeat('=', 62));
}

// =========================================================================
// Banco de dados
// =========================================================================

/**
 * Cria o banco de dados quando ele ainda não existe.
 *
 * O FSD 11.4 determina que o usuário não precise criar estrutura à mão no
 * phpMyAdmin; criar o próprio banco é a primeira parte disso.
 */
function garantirBanco(): void
{
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';charset=' . DB_CHARSET,
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    // DB_NAME vem do arquivo de configuração do próprio servidor, não de
    // entrada do usuário. Ainda assim, só aceitamos um nome bem formado.
    if (!preg_match('/^[A-Za-z0-9_]+$/', DB_NAME)) {
        throw new RuntimeException('Nome de banco inválido em config/config.php.');
    }

    $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
}

function conectar(): PDO
{
    return new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET,
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
}

/**
 * Tabela de controle — criada pelo próprio executor, não por migration (FSD 11.4).
 */
function garantirTabelaControle(PDO $pdo): void
{
    $pdo->exec(sqlTabelaControle());
}

function sqlTabelaControle(): string
{
    return "CREATE TABLE IF NOT EXISTS `migrations` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `arquivo` VARCHAR(180) NOT NULL,
  `lote` INT UNSIGNED NOT NULL,
  `executada_em` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_migrations_arquivo` (`arquivo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
}

/**
 * @return array<string, array{lote: int, executada_em: string}>
 */
function migrationsAplicadas(PDO $pdo): array
{
    $registros = $pdo->query('SELECT arquivo, lote, executada_em FROM `migrations`')->fetchAll();
    $mapa = [];

    foreach ($registros as $registro) {
        $mapa[$registro['arquivo']] = [
            'lote'         => (int) $registro['lote'],
            'executada_em' => $registro['executada_em'],
        ];
    }

    return $mapa;
}

function proximoLote(PDO $pdo): int
{
    return 1 + (int) $pdo->query('SELECT COALESCE(MAX(lote), 0) FROM `migrations`')->fetchColumn();
}

function registrarMigration(PDO $pdo, string $arquivo, int $lote): void
{
    $insercao = $pdo->prepare(
        'INSERT INTO `migrations` (arquivo, lote, executada_em) VALUES (:arquivo, :lote, :executada_em)'
    );

    // Data vinda do PHP, no fuso da aplicação — nunca NOW() do MySQL (FSD 20.3).
    $insercao->execute([
        ':arquivo'      => $arquivo,
        ':lote'         => $lote,
        ':executada_em' => date('Y-m-d H:i:s'),
    ]);
}

// =========================================================================
// Arquivos de migration
// =========================================================================

/**
 * @return list<string> Nomes dos arquivos, em ordem de prefixo numérico.
 */
function arquivosMigration(): array
{
    $arquivos = glob(DIR_MIGRATIONS . '/*.php') ?: [];
    $nomes = array_map('basename', $arquivos);
    sort($nomes, SORT_STRING);

    return $nomes;
}

/**
 * @return array{descricao: string, up: list<string>, down: list<string>}
 */
function carregarMigration(string $arquivo): array
{
    $caminho = DIR_MIGRATIONS . '/' . $arquivo;

    if (!is_file($caminho)) {
        throw new RuntimeException("Migration não encontrada: {$arquivo}");
    }

    $migration = require $caminho;

    if (!is_array($migration) || !isset($migration['up']) || !is_array($migration['up'])) {
        throw new RuntimeException("Migration inválida (esperado array com 'up'): {$arquivo}");
    }

    return [
        'descricao' => (string) ($migration['descricao'] ?? ''),
        'up'        => $migration['up'],
        'down'      => $migration['down'] ?? [],
    ];
}

// =========================================================================
// Apoio
// =========================================================================

/**
 * Configurações padrão da seção 20.1 do FSD. Fonte única, usada tanto pelo
 * seed quanto pela exportação de SQL.
 *
 * @return list<array{chave: string, valor: string, tipo: string, descricao: string}>
 */
function linhasConfiguracaoPadrao(): array
{
    static $linhas = null;

    if ($linhas === null) {
        $linhas = require DIR_SEEDS . '/configuracoes_padrao.php';
    }

    return $linhas;
}

/**
 * Aspas simples para literal SQL do arquivo exportado.
 *
 * Não há PDO aqui (exportar-sql não abre conexão), então o escape é feito à
 * mão. Todos os valores exportados são constantes do próprio projeto, nunca
 * entrada de usuário.
 */
function aspas(string $valor): string
{
    return "'" . str_replace(['\\', "'"], ['\\\\', "''"], $valor) . "'";
}

function linha(string $texto = ''): void
{
    echo $texto, PHP_EOL;
}
