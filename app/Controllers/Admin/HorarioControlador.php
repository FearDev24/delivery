<?php
/**
 * Horário de funcionamento — tela A18 do FSD.
 *
 * O horário é o que decide se a loja aceita pedido (FSD 14.13). Duas regras
 * daqui não são óbvias e por isso estão explicadas na tela:
 *
 * 1. Dia sem intervalo ATIVO é dia fechado. Não existe registro de "fechado" —
 *    "marcar dia como fechado" desativa os intervalos do dia, preservando os
 *    horários para quando a loja voltar a abrir naquele dia.
 * 2. Hora de fim menor ou igual à de início é intervalo que CRUZA A MEIA-NOITE
 *    (18:00 às 02:00), não erro de digitação. É como a loja que fecha de
 *    madrugada precisa cadastrar.
 */

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controlador;
use App\Core\HorarioFuncionamento as ServicoHorario;
use App\Core\Permissao;
use App\Core\Validador;
use App\Models\HorarioFuncionamento;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

final class HorarioControlador extends Controlador
{
    public function listar(): void
    {
        Permissao::exigirAdministrador();

        $this->mostrarGrade();
    }

    public function adicionar(): void
    {
        Permissao::exigirAdministrador();
        $this->apenasPost();
        $this->exigirCsrf();

        $modelo = new HorarioFuncionamento();

        $dia = (int) $this->campo('dia_semana', '-1');
        $inicio = self::horaValida($this->campo('hora_inicio'));
        $fim = self::horaValida($this->campo('hora_fim'));

        $validador = new Validador();

        if ($dia < 0 || $dia > 6) {
            $validador->erro('dia_semana', 'Escolha um dia da semana válido.');
        }

        if ($inicio === null) {
            $validador->erro('hora_inicio', 'Informe a hora de abertura no formato 18:00.');
        }

        if ($fim === null) {
            $validador->erro('hora_fim', 'Informe a hora de fechamento no formato 23:00.');
        }

        // Início igual ao fim seria um intervalo de 24 horas inteiras disfarçado
        // de engano. Quem quer 24 horas cadastra 00:00 às 23:59.
        if ($inicio !== null && $fim !== null && $inicio === $fim) {
            $validador->erro('hora_fim', 'A hora de fechamento não pode ser igual à de abertura.');
        }

        if ($validador->passou() && $modelo->intervaloRepetido($dia, $inicio . ':00', $fim . ':00')) {
            $validador->erro('hora_inicio', 'Este intervalo já está cadastrado neste dia.');
        }

        if (!$validador->passou()) {
            $this->mostrarGrade($validador->erros(), [
                'dia_semana'  => (string) $dia,
                'hora_inicio' => $this->campo('hora_inicio'),
                'hora_fim'    => $this->campo('hora_fim'),
            ]);
            return;
        }

        $modelo->criar($dia, $inicio . ':00', $fim . ':00');

        $mensagem = sprintf(
            'Intervalo de %s às %s adicionado em %s.',
            $inicio,
            $fim,
            ServicoHorario::nomeDoDia($dia)
        );

        if ($fim <= $inicio) {
            $mensagem .= ' Este intervalo termina no dia seguinte.';
        }

        $this->mensagemSucesso($mensagem);
        $this->redirecionar('admin/horarios');
    }

    public function remover(): void
    {
        Permissao::exigirAdministrador();
        $this->apenasPost();
        $this->exigirCsrf();

        $modelo = new HorarioFuncionamento();
        $id = (int) $this->campo('id');

        if ($modelo->porId($id) === null) {
            $this->naoEncontrado('Intervalo inexistente.');
        }

        $modelo->remover($id);
        $this->mensagemSucesso('Intervalo removido.');
        $this->redirecionar('admin/horarios');
    }

    /**
     * Abre ou fecha o dia inteiro, sem apagar os intervalos cadastrados.
     */
    public function alternarDia(): void
    {
        Permissao::exigirAdministrador();
        $this->apenasPost();
        $this->exigirCsrf();

        $dia = (int) $this->campo('dia_semana', '-1');

        if ($dia < 0 || $dia > 6) {
            $this->naoEncontrado('Dia da semana inválido.');
        }

        $abrir = $this->campo('abrir') === '1';
        $modelo = new HorarioFuncionamento();
        $alterados = $modelo->definirDiaAtivo($dia, $abrir);

        if ($alterados === 0) {
            $this->mensagemErro(sprintf(
                'Não há intervalo cadastrado em %s. Adicione um horário antes de abrir o dia.',
                ServicoHorario::nomeDoDia($dia)
            ));
            $this->redirecionar('admin/horarios');
        }

        $this->mensagemSucesso(sprintf(
            '%s agora está %s.',
            ucfirst(ServicoHorario::nomeDoDia($dia)),
            $abrir ? 'aberta' : 'fechada'
        ));

        $this->redirecionar('admin/horarios');
    }

    /**
     * Hora no formato HH:MM que exista de fato, ou null.
     */
    private static function horaValida(string $valor): ?string
    {
        $valor = trim($valor);

        if (preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', $valor) !== 1) {
            return null;
        }

        return $valor;
    }

    /**
     * @param array<string, string> $erros
     * @param array<string, string> $novo Valores digitados, para não se perderem no erro.
     */
    private function mostrarGrade(array $erros = [], array $novo = []): void
    {
        $modelo = new HorarioFuncionamento();

        $this->exibir('admin/horarios', [
            'tituloPagina'   => 'Horário de funcionamento',
            'menuAtivo'      => 'horarios',
            'grade'          => $modelo->grade(),
            'dias'           => ServicoHorario::nomesDosDias(),
            'algumAtivo'     => $modelo->existeAlgumAtivo(),
            'abertaAgora'    => ServicoHorario::abertaAgora(),
            'erros'          => $erros,
            'novo'           => $novo,
        ], 'admin');
    }
}
