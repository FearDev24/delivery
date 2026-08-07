<?php
/**
 * Model base — toda consulta ao banco passa por aqui (FSD 5.4 e 24.3).
 *
 * Regras que esta classe faz valer:
 *   - PDO com parâmetros NOMEADOS, sempre. Nenhuma variável interpolada no SQL.
 *   - Nada de HTML: model devolve dado, não tela.
 */

declare(strict_types=1);

namespace App\Core;

use InvalidArgumentException;
use PDO;
use PDOStatement;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

abstract class Modelo
{
    protected PDO $pdo;

    public function __construct()
    {
        $this->pdo = Banco::conexao();
    }

    /**
     * Devolve a primeira linha da consulta, ou null quando não há resultado.
     *
     * @param array<string, scalar|null> $parametros
     * @return array<string, mixed>|null
     */
    protected function buscarUm(string $sql, array $parametros = []): ?array
    {
        $linha = $this->executar($sql, $parametros)->fetch();

        return $linha === false ? null : $linha;
    }

    /**
     * Devolve todas as linhas da consulta.
     *
     * @param array<string, scalar|null> $parametros
     * @return list<array<string, mixed>>
     */
    protected function buscarTodos(string $sql, array $parametros = []): array
    {
        return $this->executar($sql, $parametros)->fetchAll();
    }

    /**
     * Devolve o valor da primeira coluna da primeira linha.
     *
     * @param array<string, scalar|null> $parametros
     * @return scalar|null
     */
    protected function buscarValor(string $sql, array $parametros = [])
    {
        $valor = $this->executar($sql, $parametros)->fetchColumn();

        return $valor === false ? null : $valor;
    }

    /**
     * Executa a instrução e devolve a quantidade de linhas afetadas.
     *
     * @param array<string, scalar|null> $parametros
     */
    protected function alterar(string $sql, array $parametros = []): int
    {
        return $this->executar($sql, $parametros)->rowCount();
    }

    /**
     * Identificador gerado pela última inserção.
     */
    protected function ultimoId(): int
    {
        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Executa um conjunto de operações em transação única.
     *
     * Qualquer falha desfaz tudo. Usado onde o FSD exige atomicidade — por
     * exemplo, invalidar tokens antigos e criar o novo (F03).
     *
     * @template T
     * @param callable(): T $operacoes
     * @return T
     */
    protected function emTransacao(callable $operacoes)
    {
        $this->pdo->beginTransaction();

        try {
            $resultado = $operacoes();
            $this->pdo->commit();

            return $resultado;
        } catch (\Throwable $erro) {
            $this->pdo->rollBack();
            throw $erro;
        }
    }

    /**
     * Data e hora atuais, no fuso da aplicação.
     *
     * Toda data gravada vem daqui, nunca de NOW() do MySQL (FSD 20.3).
     */
    protected function agora(): string
    {
        return date('Y-m-d H:i:s');
    }

    /**
     * Prepara e executa a instrução.
     *
     * @param array<string, scalar|null> $parametros
     */
    private function executar(string $sql, array $parametros): PDOStatement
    {
        $this->exigirParametrosNomeados($parametros);

        $consulta = $this->pdo->prepare($sql);
        $consulta->execute($parametros);

        return $consulta;
    }

    /**
     * Recusa parâmetros posicionais.
     *
     * O FSD 24.3 exige parâmetros nomeados. Esta verificação transforma o que
     * seria uma convenção esquecível numa regra que o código cobra.
     *
     * @param array<array-key, scalar|null> $parametros
     */
    private function exigirParametrosNomeados(array $parametros): void
    {
        foreach (array_keys($parametros) as $chave) {
            if (!is_string($chave) || $chave === '' || $chave[0] !== ':') {
                throw new InvalidArgumentException(
                    'Consulta com parâmetro posicional. Use parâmetros nomeados, no formato ":nome".'
                );
            }
        }
    }
}
