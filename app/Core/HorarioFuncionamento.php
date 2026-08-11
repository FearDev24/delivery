<?php
/**
 * Horário de funcionamento — serviço COMPARTILHADO (FSD 14.13).
 *
 * Usado pela home (T01, para mostrar aberto/fechado), pelo checkout (T12) e
 * pela finalização do pedido (F05). Uma implementação só, chamada pelas duas
 * áreas (FSD 5.4).
 *
 * Duas sutilezas que este serviço resolve:
 *
 * 1. **Intervalo que cruza a meia-noite.** Quando `hora_fim` é menor ou igual
 *    a `hora_inicio` (por exemplo, 18:00 às 02:00), o intervalo continua no
 *    dia seguinte. Nesse caso, às 01:00 de terça a loja está aberta pelo
 *    intervalo cadastrado na SEGUNDA.
 * 2. **Data e hora vêm do PHP**, no fuso da aplicação, nunca do MySQL
 *    (FSD 20.3).
 */

declare(strict_types=1);

namespace App\Core;

use App\Models\HorarioFuncionamento as ModeloHorario;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

final class HorarioFuncionamento
{
    private const DIAS = [
        0 => 'domingo',
        1 => 'segunda-feira',
        2 => 'terça-feira',
        3 => 'quarta-feira',
        4 => 'quinta-feira',
        5 => 'sexta-feira',
        6 => 'sábado',
    ];

    /** @var list<array<string, mixed>>|null */
    private static ?array $cache = null;

    /**
     * Nomes dos dias da semana, indexados como o `dia_semana` do banco
     * (0 = domingo, igual ao `date('w')` do PHP).
     *
     * Mora aqui porque a tela A18 e as mensagens ao cliente precisam dos
     * mesmos nomes: dois mapas separados sairiam do ar um do outro (FSD 5.4).
     *
     * @return array<int, string>
     */
    public static function nomesDosDias(): array
    {
        return self::DIAS;
    }

    public static function nomeDoDia(int $dia): string
    {
        return self::DIAS[$dia] ?? '';
    }

    /**
     * A loja está aberta neste instante?
     */
    public static function abertaAgora(): bool
    {
        $agora = time();
        $diaHoje = (int) date('w', $agora);
        $minutosAgora = ((int) date('G', $agora) * 60) + (int) date('i', $agora);

        foreach (self::intervalos() as $intervalo) {
            $dia = (int) $intervalo['dia_semana'];
            $inicio = self::emMinutos((string) $intervalo['hora_inicio']);
            $fim = self::emMinutos((string) $intervalo['hora_fim']);

            if ($fim > $inicio) {
                // Intervalo comum, dentro do mesmo dia.
                if ($dia === $diaHoje && $minutosAgora >= $inicio && $minutosAgora < $fim) {
                    return true;
                }

                continue;
            }

            // Intervalo que cruza a meia-noite: vale da hora de início até o
            // fim do dia, e da meia-noite até a hora de fim no dia seguinte.
            if ($dia === $diaHoje && $minutosAgora >= $inicio) {
                return true;
            }

            if ($dia === self::diaAnterior($diaHoje) && $minutosAgora < $fim) {
                return true;
            }
        }

        return false;
    }

    /**
     * Texto do horário de hoje, para exibir ao cliente.
     *
     * Exemplo: "Hoje: 18:00 às 23:00". Quando não há intervalo cadastrado,
     * devolve a informação de que hoje não há atendimento.
     */
    public static function textoDeHoje(): string
    {
        $diaHoje = (int) date('w');
        $faixas = [];

        foreach (self::intervalos() as $intervalo) {
            if ((int) $intervalo['dia_semana'] !== $diaHoje) {
                continue;
            }

            $faixas[] = self::semSegundos((string) $intervalo['hora_inicio'])
                . ' às ' . self::semSegundos((string) $intervalo['hora_fim']);
        }

        if ($faixas === []) {
            return 'Hoje (' . self::DIAS[$diaHoje] . ') não há atendimento.';
        }

        return 'Hoje: ' . implode(' e ', $faixas);
    }

    /**
     * Mensagem exibida quando o pedido é recusado por estar fora do horário
     * (FSD 12.1, tela T12).
     */
    public static function mensagemFechada(): string
    {
        return 'No momento estamos fechados. ' . self::textoDeHoje();
    }

    /**
     * Intervalos ativos, lidos uma vez por requisição.
     *
     * @return list<array<string, mixed>>
     */
    private static function intervalos(): array
    {
        if (self::$cache === null) {
            self::$cache = (new ModeloHorario())->ativos();
        }

        return self::$cache;
    }

    private static function emMinutos(string $hora): int
    {
        $partes = explode(':', $hora);

        return ((int) ($partes[0] ?? 0) * 60) + (int) ($partes[1] ?? 0);
    }

    private static function semSegundos(string $hora): string
    {
        return substr($hora, 0, 5);
    }

    private static function diaAnterior(int $dia): int
    {
        return ($dia + 6) % 7;
    }
}
