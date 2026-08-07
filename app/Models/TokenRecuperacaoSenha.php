<?php
/**
 * Token de recuperação de senha (FSD 14.1, 15.4 e fluxo F03).
 *
 * O token em si nunca é guardado: o banco recebe apenas o hash. Quem tiver
 * acesso à tabela não consegue montar um link de redefinição válido.
 *
 * Expiração de 2 horas e uso único.
 */

declare(strict_types=1);

namespace App\Models;

use App\Core\Modelo;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

final class TokenRecuperacaoSenha extends Modelo
{
    /** Prazo de validade em horas, conforme o FSD 14.1. */
    public const VALIDADE_HORAS = 2;

    /**
     * Gera o token, invalida os anteriores e grava só o hash.
     *
     * @return string O token em claro, que vai apenas para o link do e-mail.
     */
    public function gerarPara(int $usuarioId, string $ip): string
    {
        // 32 bytes de aleatoriedade criptográfica (FSD 15.4).
        $token = bin2hex(random_bytes(32));

        $this->emTransacao(function () use ($usuarioId, $token, $ip): void {
            $this->invalidarPendentes($usuarioId);

            $this->alterar(
                'INSERT INTO tokens_recuperacao_senha
                    (usuario_id, token_hash, expira_em, ip_solicitacao, criado_em)
                 VALUES
                    (:usuario_id, :token_hash, :expira_em, :ip, :criado_em)',
                [
                    ':usuario_id' => $usuarioId,
                    ':token_hash' => self::hash($token),
                    ':expira_em'  => date('Y-m-d H:i:s', strtotime('+' . self::VALIDADE_HORAS . ' hours')),
                    ':ip'         => $ip,
                    ':criado_em'  => $this->agora(),
                ]
            );
        });

        return $token;
    }

    /**
     * Localiza um token que ainda pode ser usado: não utilizado e dentro do
     * prazo. A comparação de data usa valor calculado pelo PHP (FSD 20.3).
     *
     * @return array<string, mixed>|null
     */
    public function valido(string $token): ?array
    {
        if ($token === '') {
            return null;
        }

        return $this->buscarUm(
            'SELECT id, usuario_id
               FROM tokens_recuperacao_senha
              WHERE token_hash = :token_hash
                AND usado_em IS NULL
                AND expira_em >= :agora',
            [
                ':token_hash' => self::hash($token),
                ':agora'      => $this->agora(),
            ]
        );
    }

    public function marcarUsado(int $id): void
    {
        $this->alterar(
            'UPDATE tokens_recuperacao_senha SET usado_em = :agora WHERE id = :id',
            [':agora' => $this->agora(), ':id' => $id]
        );
    }

    /**
     * Invalida os tokens pendentes do usuário. Pedir um link novo derruba o
     * anterior (fluxo F03, passo 3).
     */
    public function invalidarPendentes(int $usuarioId): void
    {
        $this->alterar(
            'UPDATE tokens_recuperacao_senha
                SET usado_em = :agora
              WHERE usuario_id = :usuario_id
                AND usado_em IS NULL',
            [':agora' => $this->agora(), ':usuario_id' => $usuarioId]
        );
    }

    /**
     * Hash do token para armazenamento e busca.
     *
     * SHA-256 e não `password_hash`: o valor precisa ser localizável por
     * índice, e a entrada já é aleatória de 32 bytes — não há senha fraca
     * para proteger com custo de processamento.
     */
    private static function hash(string $token): string
    {
        return hash('sha256', $token);
    }
}
