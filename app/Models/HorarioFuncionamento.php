<?php
/**
 * Horários de funcionamento (FSD 10, entidade 17).
 *
 * A tela de gestão (A18) entra na Fase 13. Aqui existe só a leitura, que o
 * checkout e a home precisam desde a Fase 6.
 *
 * Ausência de intervalo ativo num dia significa loja fechada naquele dia — não
 * existe registro de "fechado" (FSD 14.13).
 */

declare(strict_types=1);

namespace App\Models;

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
}
