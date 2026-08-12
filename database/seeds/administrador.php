<?php
/**
 * Seed do administrador inicial (FSD 11.4).
 *
 * O administrador NÃO tem cadastro público (FSD 9.1). Ele nasce aqui, com
 * senha aleatória gerada pelo executor, exibida uma única vez na saída da
 * linha de comando e marcada como provisória — o login obriga a troca antes
 * de qualquer outra tela (FSD 15.2, passo 7).
 *
 * A senha nunca é gravada em log nem em arquivo (FSD 24.5). O SQL gerado por
 * `exportar-sql` inclui o administrador — sem ele, quem importa o arquivo
 * ficaria sem nenhuma forma de entrar —, mas leva apenas o HASH da senha; a
 * senha em si é exibida uma única vez no terminal, como aqui.
 */

declare(strict_types=1);

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

/**
 * @return callable(PDO, string): ?string Senha provisória, ou null se o
 *                                        administrador já existia.
 */
return function (PDO $pdo, string $email): ?string {
    $email = trim($email);

    if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        throw new RuntimeException(
            'ADMIN_EMAIL_INICIAL inválido em config/config.php: ' . $email
        );
    }

    // Já existe algum administrador? Se sim, não mexe em nada.
    $consulta = $pdo->query("SELECT 1 FROM `usuarios` WHERE perfil = 'administrador' LIMIT 1");

    if ($consulta->fetchColumn() !== false) {
        return null;
    }

    // O e-mail é único no sistema inteiro, inclusive sobre excluídos (FSD 11.3).
    $emailEmUso = $pdo->prepare('SELECT 1 FROM `usuarios` WHERE email = :email');
    $emailEmUso->execute([':email' => $email]);

    if ($emailEmUso->fetchColumn() !== false) {
        throw new RuntimeException(
            'O e-mail ' . $email . ' já pertence a outro usuário. '
            . 'Ajuste ADMIN_EMAIL_INICIAL em config/config.php.'
        );
    }

    $senha = gerarSenhaProvisoria();

    $insercao = $pdo->prepare(
        'INSERT INTO `usuarios`
            (nome, email, telefone, senha_hash, perfil, situacao, senha_provisoria, criado_em)
         VALUES
            (:nome, :email, :telefone, :senha_hash, :perfil, :situacao, 1, :criado_em)'
    );

    // criado_por fica nulo: a ação parte do seed, sem sessão ativa (FSD 11.1).
    $insercao->execute([
        ':nome'       => 'Administrador',
        ':email'      => $email,
        ':telefone'   => '00000000000',
        ':senha_hash' => password_hash($senha, PASSWORD_DEFAULT),
        ':perfil'     => 'administrador',
        ':situacao'   => 'ativo',
        ':criado_em'  => date('Y-m-d H:i:s'),
    ]);

    return $senha;
};

/**
 * Gera uma senha aleatória de 16 caracteres com letras e dígitos.
 *
 * O alfabeto exclui caracteres que se confundem ao ler da tela (0/O, 1/l/I),
 * porque esta senha é anotada à mão a partir do terminal.
 */
function gerarSenhaProvisoria(): string
{
    $alfabeto = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';
    $ultimo = strlen($alfabeto) - 1;
    $senha = '';

    for ($i = 0; $i < 16; $i++) {
        $senha .= $alfabeto[random_int(0, $ultimo)];
    }

    return $senha;
}
