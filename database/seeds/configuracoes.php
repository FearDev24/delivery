<?php
/**
 * Seed das configurações do sistema (FSD 11.4).
 *
 * Idempotente: só insere a chave que ainda não existe. Rodar de novo nunca
 * sobrescreve um valor que o administrador já ajustou na tela A19.
 */

declare(strict_types=1);

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

/**
 * @return callable(PDO): int Quantidade de configurações criadas.
 */
return function (PDO $pdo): int {
    $padroes = require __DIR__ . '/configuracoes_padrao.php';

    $existe = $pdo->prepare('SELECT 1 FROM `configuracoes` WHERE chave = :chave');
    $inserir = $pdo->prepare(
        'INSERT INTO `configuracoes` (chave, valor, tipo, descricao, atualizado_em)
         VALUES (:chave, :valor, :tipo, :descricao, :atualizado_em)'
    );

    // Data vinda do PHP, no fuso da aplicação (FSD 20.3).
    $agora = date('Y-m-d H:i:s');
    $criadas = 0;

    foreach ($padroes as $config) {
        $existe->execute([':chave' => $config['chave']]);

        if ($existe->fetchColumn() !== false) {
            continue;
        }

        // atualizado_por fica nulo: a ação parte do seed, não de uma sessão (FSD 17.2).
        $inserir->execute([
            ':chave'         => $config['chave'],
            ':valor'         => $config['valor'],
            ':tipo'          => $config['tipo'],
            ':descricao'     => $config['descricao'],
            ':atualizado_em' => $agora,
        ]);

        $criadas++;
    }

    return $criadas;
};
