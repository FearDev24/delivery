<?php
/**
 * Usuário — administrador e cliente na mesma entidade, separados pelo campo
 * `perfil` (FSD 10, entidade 1).
 *
 * A senha nunca aparece aqui em texto legível: entra como hash gerado por
 * `password_hash` e sai apenas para conferência com `password_verify`.
 */

declare(strict_types=1);

namespace App\Models;

use App\Core\Modelo;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

final class Usuario extends Modelo
{
    public const PERFIL_ADMINISTRADOR = 'administrador';
    public const PERFIL_CLIENTE = 'cliente';

    public const SITUACAO_ATIVO = 'ativo';
    public const SITUACAO_BLOQUEADO = 'bloqueado';

    /**
     * Busca pelo e-mail entre os registros não excluídos.
     *
     * @return array<string, mixed>|null
     */
    public function porEmail(string $email): ?array
    {
        return $this->buscarUm(
            'SELECT id, nome, email, telefone, senha_hash, perfil, situacao, senha_provisoria
               FROM usuarios
              WHERE email = :email
                AND excluido_em IS NULL',
            [':email' => $email]
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function porId(int $id): ?array
    {
        return $this->buscarUm(
            'SELECT id, nome, email, telefone, perfil, situacao, senha_provisoria
               FROM usuarios
              WHERE id = :id
                AND excluido_em IS NULL',
            [':id' => $id]
        );
    }

    /**
     * Dados usados para revalidar a sessão a cada requisição.
     *
     * Traz o hash da senha porque a camada de autenticação compara um resumo
     * dele com o que ficou guardado na sessão: é assim que a troca de senha
     * derruba as sessões antigas (FSD 15.4).
     *
     * @return array<string, mixed>|null
     */
    public function paraSessao(int $id): ?array
    {
        return $this->buscarUm(
            'SELECT id, nome, email, perfil, situacao, senha_provisoria, senha_hash
               FROM usuarios
              WHERE id = :id
                AND excluido_em IS NULL',
            [':id' => $id]
        );
    }

    /**
     * O e-mail é único no sistema inteiro, **inclusive sobre registros
     * excluídos logicamente** (FSD 14.1). Por isso esta consulta não filtra
     * `excluido_em`.
     */
    public function emailEmUso(string $email): bool
    {
        return $this->buscarValor(
            'SELECT id FROM usuarios WHERE email = :email LIMIT 1',
            [':email' => $email]
        ) !== null;
    }

    /**
     * Cria um cliente por autocadastro (fluxo F01).
     *
     * A auditoria aponta para o próprio usuário: quem criou o registro foi
     * ele mesmo. O identificador só existe depois da inserção, então
     * `criado_por` é preenchido logo em seguida, dentro da mesma transação.
     *
     * @param array{nome: string, email: string, telefone: string, senha: string,
     *              cpf: ?string, data_nascimento: ?string} $dados
     */
    public function criarCliente(array $dados): int
    {
        return $this->emTransacao(function () use ($dados): int {
            $this->alterar(
                'INSERT INTO usuarios
                    (nome, email, telefone, senha_hash, perfil, cpf, data_nascimento,
                     situacao, senha_provisoria, criado_em)
                 VALUES
                    (:nome, :email, :telefone, :senha_hash, :perfil, :cpf, :data_nascimento,
                     :situacao, 0, :criado_em)',
                [
                    ':nome'            => $dados['nome'],
                    ':email'           => $dados['email'],
                    ':telefone'        => $dados['telefone'],
                    // password_hash usa o algoritmo padrão do PHP e gera o
                    // sal internamente (FSD 14.1).
                    ':senha_hash'      => password_hash($dados['senha'], PASSWORD_DEFAULT),
                    ':perfil'          => self::PERFIL_CLIENTE,
                    ':cpf'             => $dados['cpf'],
                    ':data_nascimento' => $dados['data_nascimento'],
                    ':situacao'        => self::SITUACAO_ATIVO,
                    ':criado_em'       => $this->agora(),
                ]
            );

            $id = $this->ultimoId();

            // Os dois parâmetros recebem o mesmo valor, mas precisam de nomes
            // diferentes: com consultas preparadas reais (sem emulação), o
            // MySQL não aceita o mesmo nome repetido na instrução.
            $this->alterar(
                'UPDATE usuarios SET criado_por = :autor WHERE id = :id',
                [':autor' => $id, ':id' => $id]
            );

            return $id;
        });
    }

    /**
     * Troca a senha e desmarca a senha provisória.
     *
     * @param int|null $autor Usuário da sessão. Nulo quando a troca vem da
     *                        recuperação por e-mail, em que não há sessão.
     */
    // ---------------------------------------------------------------------
    // Consulta administrativa de clientes (telas A14 e A15)
    // ---------------------------------------------------------------------

    /**
     * Clientes, com a contagem de pedidos, para a listagem A14.
     *
     * Só clientes: o administrador não se lista a si mesmo aqui. A busca cobre
     * nome, e-mail e telefone (FSD 22.1).
     *
     * @return list<array<string, mixed>>
     */
    public function listarClientes(string $busca, ?string $situacao): array
    {
        $sql = 'SELECT u.id, u.nome, u.email, u.telefone, u.situacao, u.criado_em,
                       (SELECT COUNT(*) FROM pedidos p WHERE p.usuario_id = u.id) AS total_pedidos
                  FROM usuarios u
                 WHERE u.perfil = :perfil AND u.excluido_em IS NULL';
        $parametros = [':perfil' => self::PERFIL_CLIENTE];

        if ($busca !== '') {
            // Três parâmetros para o mesmo valor: com prepares nativos o
            // MySQL não aceita o mesmo placeholder repetido na instrução.
            $sql .= ' AND (u.nome LIKE :busca_nome OR u.email LIKE :busca_email OR u.telefone LIKE :busca_telefone)';
            $termo = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $busca) . '%';
            $parametros[':busca_nome'] = $termo;
            $parametros[':busca_email'] = $termo;
            $parametros[':busca_telefone'] = $termo;
        }

        if ($situacao !== null) {
            $sql .= ' AND u.situacao = :situacao';
            $parametros[':situacao'] = $situacao;
        }

        return $this->buscarTodos($sql . ' ORDER BY u.nome LIMIT 200', $parametros);
    }

    /**
     * Um cliente, para o detalhe A15.
     *
     * O perfil faz parte da consulta: o identificador de um administrador não
     * abre esta tela.
     *
     * @return array<string, mixed>|null
     */
    public function clientePorId(int $id): ?array
    {
        return $this->buscarUm(
            'SELECT id, nome, email, telefone, cpf, data_nascimento, situacao,
                    criado_em, ultimo_acesso_em
               FROM usuarios
              WHERE id = :id AND perfil = :perfil AND excluido_em IS NULL',
            [':id' => $id, ':perfil' => self::PERFIL_CLIENTE]
        );
    }

    /**
     * Bloqueia ou desbloqueia um cliente (fluxo F13).
     *
     * Só altera a SITUAÇÃO. Os dados cadastrais não são tocados: o
     * administrador não os edita (FSD 8.1).
     */
    public function definirSituacao(int $id, string $situacao, ?int $autor): void
    {
        $this->alterar(
            'UPDATE usuarios
                SET situacao = :situacao,
                    atualizado_em = :atualizado_em,
                    atualizado_por = :atualizado_por
              WHERE id = :id AND perfil = :perfil AND excluido_em IS NULL',
            [
                ':situacao'       => $situacao,
                ':atualizado_em'  => $this->agora(),
                ':atualizado_por' => $autor,
                ':id'             => $id,
                ':perfil'         => self::PERFIL_CLIENTE,
            ]
        );
    }

    /**
     * Atualiza os dados cadastrais do próprio cliente (tela T09).
     *
     * O e-mail NÃO entra: ele identifica a conta e é a chave da recuperação de
     * senha. O perfil e a situação também ficam de fora — o cliente não muda
     * o que define o próprio acesso.
     *
     * Só o próprio cliente usa este método. O administrador não edita dados
     * cadastrais de cliente (FSD 8.1).
     *
     * @param array{nome: string, telefone: string, cpf: ?string, data_nascimento: ?string} $dados
     */
    public function atualizarDadosDoCliente(int $id, array $dados): void
    {
        $this->alterar(
            'UPDATE usuarios
                SET nome = :nome,
                    telefone = :telefone,
                    cpf = :cpf,
                    data_nascimento = :data_nascimento,
                    atualizado_em = :atualizado_em,
                    atualizado_por = :atualizado_por
              WHERE id = :id AND perfil = :perfil AND excluido_em IS NULL',
            [
                ':nome'            => $dados['nome'],
                ':telefone'        => $dados['telefone'],
                ':cpf'             => $dados['cpf'],
                ':data_nascimento' => $dados['data_nascimento'],
                ':atualizado_em'   => $this->agora(),
                // O autor é o próprio cliente, vindo da sessão (FSD 17.2).
                ':atualizado_por'  => $id,
                ':id'              => $id,
                ':perfil'          => self::PERFIL_CLIENTE,
            ]
        );
    }

    /**
     * Hash da senha atual, para conferir antes de permitir a troca (T09).
     */
    public function senhaHash(int $id): ?string
    {
        $hash = $this->buscarValor(
            'SELECT senha_hash FROM usuarios WHERE id = :id AND excluido_em IS NULL',
            [':id' => $id]
        );

        return $hash === null ? null : (string) $hash;
    }

    public function trocarSenha(int $id, string $senhaNova, ?int $autor): void
    {
        $this->alterar(
            'UPDATE usuarios
                SET senha_hash = :senha_hash,
                    senha_provisoria = 0,
                    atualizado_em = :atualizado_em,
                    atualizado_por = :atualizado_por
              WHERE id = :id',
            [
                ':senha_hash'     => password_hash($senhaNova, PASSWORD_DEFAULT),
                ':atualizado_em'  => $this->agora(),
                ':atualizado_por' => $autor,
                ':id'             => $id,
            ]
        );
    }

    /**
     * Marca o momento do último acesso bem-sucedido.
     */
    public function registrarAcesso(int $id): void
    {
        $this->alterar(
            'UPDATE usuarios SET ultimo_acesso_em = :agora WHERE id = :id',
            [':agora' => $this->agora(), ':id' => $id]
        );
    }
}
