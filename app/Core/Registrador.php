<?php
/**
 * Log de segurança (FSD 19.2).
 *
 * Grava na tabela `logs_seguranca` os eventos da lista fechada da seção 19.2.
 * Eventos novos precisam ser acrescentados à lista, nunca inventados na
 * chamada.
 *
 * ESCOPO DESTA FASE: apenas a gravação do log de segurança, exigida pelos
 * fluxos de autenticação (FSD 15.2, 15.5, 15.8 e F03). O log de ERROS em
 * banco (`logs_erro`) e a tela de consulta A20 continuam na Fase 14 — hoje o
 * erro vai para o arquivo de contingência, tratado por TratadorErros.
 *
 * Regra inviolável: senha e token NUNCA entram no log (FSD 24.5).
 */

declare(strict_types=1);

namespace App\Core;

use Throwable;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

final class Registrador
{
    // Lista fechada de eventos da seção 19.2 do FSD.
    public const LOGIN_INVALIDO = 'LOGIN_INVALIDO';
    public const LOGIN_BLOQUEIO_TENTATIVAS = 'LOGIN_BLOQUEIO_TENTATIVAS';
    public const LOGIN_USUARIO_BLOQUEADO = 'LOGIN_USUARIO_BLOQUEADO';
    public const LOGIN_SUCESSO = 'LOGIN_SUCESSO';
    public const SENHA_RECUPERACAO_SOLICITADA = 'SENHA_RECUPERACAO_SOLICITADA';
    public const SENHA_REDEFINIDA = 'SENHA_REDEFINIDA';
    public const ACESSO_NEGADO = 'ACESSO_NEGADO';
    public const CLIENTE_BLOQUEADO = 'CLIENTE_BLOQUEADO';
    public const CLIENTE_DESBLOQUEADO = 'CLIENTE_DESBLOQUEADO';
    public const PEDIDO_CANCELADO = 'PEDIDO_CANCELADO';
    public const PAGAMENTO_CONFIRMADO = 'PAGAMENTO_CONFIRMADO';
    public const PRECO_ALTERADO = 'PRECO_ALTERADO';
    public const CONFIGURACAO_ALTERADA = 'CONFIGURACAO_ALTERADA';
    public const REGISTRO_EXCLUIDO = 'REGISTRO_EXCLUIDO';
    public const REGISTRO_RESTAURADO = 'REGISTRO_RESTAURADO';

    /**
     * Registra um evento de segurança.
     *
     * Nunca interrompe a operação em andamento: se o log falhar, o usuário
     * não pode ficar sem resposta por causa disso. A falha é encaminhada ao
     * arquivo de contingência.
     */
    public static function seguranca(
        string $evento,
        ?string $descricao = null,
        ?int $usuarioId = null,
        ?string $emailInformado = null,
        ?string $entidade = null,
        ?int $registroId = null
    ): void {
        try {
            $pdo = Banco::conexao();

            $consulta = $pdo->prepare(
                'INSERT INTO logs_seguranca
                    (ocorrido_em, evento, descricao, usuario_id, email_informado,
                     entidade, registro_id, ip, navegador)
                 VALUES
                    (:ocorrido_em, :evento, :descricao, :usuario_id, :email_informado,
                     :entidade, :registro_id, :ip, :navegador)'
            );

            $consulta->execute([
                ':ocorrido_em'     => date('Y-m-d H:i:s'),
                ':evento'          => $evento,
                ':descricao'       => $descricao === null ? null : mb_substr($descricao, 0, 500),
                ':usuario_id'      => $usuarioId,
                ':email_informado' => $emailInformado === null ? null : mb_substr($emailInformado, 0, 180),
                ':entidade'        => $entidade,
                ':registro_id'     => $registroId,
                ':ip'              => self::ip(),
                ':navegador'       => mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
            ]);
        } catch (Throwable $falha) {
            @error_log('[Devorandos] Falha ao gravar log de segurança: ' . $falha->getMessage());
        }
    }

    /**
     * IP de origem da requisição.
     *
     * Lido apenas de REMOTE_ADDR: cabeçalhos como X-Forwarded-For são
     * enviados pelo cliente e podem ser forjados, o que estragaria o
     * bloqueio por tentativas.
     */
    public static function ip(): string
    {
        return mb_substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
    }
}
