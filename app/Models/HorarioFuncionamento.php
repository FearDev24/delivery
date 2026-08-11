<?php
/**
 * Horários de funcionamento (FSD 10, entidade 17).
 *
 * Ausência de intervalo ativo num dia significa loja fechada naquele dia — não
 * existe registro de "fechado" (FSD 14.13). É por isso que "marcar dia como
 * fechado" na tela A18 desativa os intervalos do dia em vez de apagá-los: o
 * horário fica guardado para quando a loja reabrir naquele dia.
 */

declare(strict_types=1);

namespace App\Models;

use App\Core\Auditoria;
use App\Core\Modelo;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

final class HorarioFuncionamento extends Modelo
{
    /**
     * Intervalos ativos de todos os dias da semana.
     *
     * @return list<array<string, mixed>>
     */
    public function ativos(): array
    {
        return $this->buscarTodos(
            'SELECT dia_semana, hora_inicio, hora_fim
               FROM horarios_funcionamento
              WHERE ativo = 1
              ORDER BY dia_semana, hora_inicio'
        );
    }

    // ---------------------------------------------------------------------
    // Gestão pelo administrador — tela A18 (FSD 12.2)
    // ---------------------------------------------------------------------

    /**
     * Todos os intervalos, ativos e inativos, agrupados por dia da semana.
     *
     * Os sete dias vêm sempre no resultado, mesmo os sem intervalo nenhum:
     * a grade da tela A18 precisa mostrar o dia vazio para o administrador
     * poder cadastrar nele.
     *
     * @return array<int, list<array<string, mixed>>>
     */
    public function grade(): array
    {
        $grade = [];

        for ($dia = 0; $dia <= 6; $dia++) {
            $grade[$dia] = [];
        }

        $registros = $this->buscarTodos(
            'SELECT id, dia_semana, hora_inicio, hora_fim, ativo
               FROM horarios_funcionamento
              ORDER BY dia_semana, hora_inicio'
        );

        foreach ($registros as $registro) {
            $grade[(int) $registro['dia_semana']][] = $registro;
        }

        return $grade;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function porId(int $id): ?array
    {
        return $this->buscarUm(
            'SELECT id, dia_semana, hora_inicio, hora_fim, ativo
               FROM horarios_funcionamento
              WHERE id = :id',
            [':id' => $id]
        );
    }

    /**
     * Já existe intervalo idêntico neste dia?
     *
     * Não faz sentido cadastrar duas vezes a mesma faixa: a loja não abre
     * "duas vezes" no mesmo horário, e o texto exibido ao cliente repetiria
     * a faixa.
     */
    public function intervaloRepetido(int $dia, string $inicio, string $fim): bool
    {
        return $this->buscarValor(
            'SELECT id FROM horarios_funcionamento
              WHERE dia_semana = :dia AND hora_inicio = :inicio AND hora_fim = :fim
              LIMIT 1',
            [':dia' => $dia, ':inicio' => $inicio, ':fim' => $fim]
        ) !== null;
    }

    public function criar(int $dia, string $inicio, string $fim): int
    {
        $this->alterar(
            'INSERT INTO horarios_funcionamento (dia_semana, hora_inicio, hora_fim, ativo, criado_em, criado_por)
             VALUES (:dia, :inicio, :fim, 1, :criado_em, :criado_por)',
            [
                ':dia'        => $dia,
                ':inicio'     => $inicio,
                ':fim'        => $fim,
                ':criado_em'  => Auditoria::agora(),
                ':criado_por' => Auditoria::autorAdmin(),
            ]
        );

        return $this->ultimoId();
    }

    /**
     * Remoção real: a tabela não tem exclusão lógica, porque um intervalo
     * removido não guarda histórico nenhum — o pedido já registrado não
     * depende dele.
     */
    public function remover(int $id): void
    {
        $this->alterar('DELETE FROM horarios_funcionamento WHERE id = :id', [':id' => $id]);
    }

    /**
     * Abre ou fecha o dia inteiro, preservando os intervalos cadastrados.
     *
     * @return int Quantos intervalos foram alterados.
     */
    public function definirDiaAtivo(int $dia, bool $ativo): int
    {
        return $this->alterar(
            'UPDATE horarios_funcionamento
                SET ativo = :ativo, atualizado_em = :atualizado_em, atualizado_por = :atualizado_por
              WHERE dia_semana = :dia',
            [
                ':ativo'          => $ativo ? 1 : 0,
                ':atualizado_em'  => Auditoria::agora(),
                ':atualizado_por' => Auditoria::autorAdmin(),
                ':dia'            => $dia,
            ]
        );
    }

    /**
     * Existe ao menos um intervalo ativo na semana inteira?
     *
     * Sem nenhum, a loja fica permanentemente fechada e nenhum pedido entra
     * (FSD 14.13) — a tela A18 precisa avisar isso em destaque.
     */
    public function existeAlgumAtivo(): bool
    {
        return (int) $this->buscarValor(
            'SELECT COUNT(*) FROM horarios_funcionamento WHERE ativo = 1'
        ) > 0;
    }
}
