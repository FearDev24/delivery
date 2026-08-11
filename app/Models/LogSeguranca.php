<?php
/**
 * Log de segurança (FSD 19.2) — consulta da tela A20.
 *
 * A gravação fica em `App\Core\Registrador`, junto da lista fechada de
 * eventos. Aqui existe só a leitura.
 *
 * Não há exclusão: log de segurança não tem soft delete nem é apagado pela
 * interface (FSD 19.2, retenção).
 */

declare(strict_types=1);

namespace App\Models;

use App\Core\Modelo;
use App\Core\Registrador;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

final class LogSeguranca extends Modelo
{
    /**
     * Eventos da seção 19.2, na ordem da tabela do FSD, com o texto que o
     * administrador lê no filtro.
     *
     * Os códigos vêm das constantes do Registrador, para a lista não sair do
     * ar da gravação (FSD 5.4).
     *
     * @return array<string, string>
     */
    public static function eventos(): array
    {
        return [
            Registrador::LOGIN_INVALIDO              => 'Login com credencial errada',
            Registrador::LOGIN_BLOQUEIO_TENTATIVAS   => 'Login bloqueado por excesso de tentativas',
            Registrador::LOGIN_USUARIO_BLOQUEADO     => 'Login de usuário bloqueado',
            Registrador::LOGIN_SUCESSO               => 'Login concluído',
            Registrador::SENHA_RECUPERACAO_SOLICITADA => 'Recuperação de senha solicitada',
            Registrador::SENHA_REDEFINIDA            => 'Senha redefinida',
            Registrador::ACESSO_NEGADO               => 'Acesso negado',
            Registrador::CLIENTE_BLOQUEADO           => 'Cliente bloqueado',
            Registrador::CLIENTE_DESBLOQUEADO        => 'Cliente desbloqueado',
            Registrador::PEDIDO_CANCELADO            => 'Pedido cancelado',
            Registrador::PAGAMENTO_CONFIRMADO        => 'Pagamento confirmado',
            Registrador::PRECO_ALTERADO              => 'Preço alterado',
            Registrador::CONFIGURACAO_ALTERADA       => 'Configuração alterada',
            Registrador::REGISTRO_EXCLUIDO           => 'Registro excluído',
            Registrador::REGISTRO_RESTAURADO         => 'Registro restaurado',
        ];
    }

    public static function rotuloEvento(string $evento): string
    {
        return self::eventos()[$evento] ?? $evento;
    }

    /**
     * @param array{de?: string, ate?: string, evento?: string} $filtros
     * @return list<array<string, mixed>>
     */
    public function listar(array $filtros, int $porPagina, int $deslocamento): array
    {
        [$onde, $parametros] = $this->condicoes($filtros);

        return $this->buscarTodos(
            'SELECT s.id, s.ocorrido_em, s.evento, s.descricao, s.email_informado,
                    s.entidade, s.registro_id, s.usuario_id, u.nome AS usuario_nome
               FROM logs_seguranca s
          LEFT JOIN usuarios u ON u.id = s.usuario_id
              ' . $onde . '
              ORDER BY s.id DESC
              LIMIT ' . $porPagina . ' OFFSET ' . $deslocamento,
            $parametros
        );
    }

    /**
     * @param array{de?: string, ate?: string, evento?: string} $filtros
     */
    public function contar(array $filtros): int
    {
        [$onde, $parametros] = $this->condicoes($filtros);

        return (int) $this->buscarValor('SELECT COUNT(*) FROM logs_seguranca s ' . $onde, $parametros);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function porId(int $id): ?array
    {
        return $this->buscarUm(
            'SELECT s.*, u.nome AS usuario_nome, u.email AS usuario_email
               FROM logs_seguranca s
          LEFT JOIN usuarios u ON u.id = s.usuario_id
              WHERE s.id = :id',
            [':id' => $id]
        );
    }

    /**
     * @param array{de?: string, ate?: string, evento?: string} $filtros
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function condicoes(array $filtros): array
    {
        $condicoes = [];
        $parametros = [];

        if (($filtros['de'] ?? '') !== '') {
            $condicoes[] = 's.ocorrido_em >= :de';
            $parametros[':de'] = $filtros['de'] . ' 00:00:00';
        }

        if (($filtros['ate'] ?? '') !== '') {
            $condicoes[] = 's.ocorrido_em <= :ate';
            $parametros[':ate'] = $filtros['ate'] . ' 23:59:59';
        }

        // Evento fora da lista fechada é ignorado (FSD 19.2).
        if (isset(self::eventos()[$filtros['evento'] ?? ''])) {
            $condicoes[] = 's.evento = :evento';
            $parametros[':evento'] = $filtros['evento'];
        }

        return [
            $condicoes === [] ? '' : 'WHERE ' . implode(' AND ', $condicoes),
            $parametros,
        ];
    }
}
