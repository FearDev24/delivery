<?php
/**
 * Consulta de logs — tela A20 do FSD.
 *
 * Duas abas: log de erros (FSD 19.1) e log de segurança (FSD 19.2). Acesso
 * exclusivo do administrador.
 *
 * A tela é SOMENTE LEITURA. Log não tem exclusão lógica e não é apagado pela
 * interface na primeira versão (FSD 19.2, retenção): não existe rota de
 * excluir nem de editar aqui, e é de propósito.
 */

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controlador;
use App\Core\Permissao;
use App\Core\Validador;
use App\Models\LogErro;
use App\Models\LogSeguranca;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

final class LogControlador extends Controlador
{
    /**
     * Registros por página. Log cresce sem limite e a tela precisa continuar
     * abrindo depois de meses de operação — por isso a listagem é paginada
     * (FSD 12.2, A20).
     */
    private const POR_PAGINA = 50;

    public function erros(): void
    {
        Permissao::exigirAdministrador();

        $filtros = [
            'de'    => Validador::dataValida($this->parametro('de')) ?? '',
            'ate'   => Validador::dataValida($this->parametro('ate')) ?? '',
            'nivel' => $this->parametro('nivel'),
        ];

        $modelo = new LogErro();
        $total = $modelo->contar($filtros);
        $pagina = self::paginaPedida($this->parametro('pagina'), $total);

        $this->exibir('admin/logs/erros', [
            'tituloPagina' => 'Logs — erros',
            'menuAtivo'    => 'logs',
            'filtros'      => $filtros,
            'niveis'       => LogErro::ROTULOS_NIVEL,
            'registros'    => $modelo->listar($filtros, self::POR_PAGINA, ($pagina - 1) * self::POR_PAGINA),
            'total'        => $total,
            'pagina'       => $pagina,
            'totalPaginas' => self::totalPaginas($total),
        ], 'admin');
    }

    public function seguranca(): void
    {
        Permissao::exigirAdministrador();

        $filtros = [
            'de'     => Validador::dataValida($this->parametro('de')) ?? '',
            'ate'    => Validador::dataValida($this->parametro('ate')) ?? '',
            'evento' => $this->parametro('evento'),
        ];

        $modelo = new LogSeguranca();
        $total = $modelo->contar($filtros);
        $pagina = self::paginaPedida($this->parametro('pagina'), $total);

        $this->exibir('admin/logs/seguranca', [
            'tituloPagina' => 'Logs — segurança',
            'menuAtivo'    => 'logs',
            'filtros'      => $filtros,
            'eventos'      => LogSeguranca::eventos(),
            'registros'    => $modelo->listar($filtros, self::POR_PAGINA, ($pagina - 1) * self::POR_PAGINA),
            'total'        => $total,
            'pagina'       => $pagina,
            'totalPaginas' => self::totalPaginas($total),
        ], 'admin');
    }

    public function detalheErro(): void
    {
        Permissao::exigirAdministrador();

        $registro = (new LogErro())->porId((int) $this->parametro('id'));

        if ($registro === null) {
            $this->naoEncontrado('Registro de log inexistente.');
        }

        $this->exibir('admin/logs/detalhe-erro', [
            'tituloPagina' => 'Erro #' . (int) $registro['id'],
            'menuAtivo'    => 'logs',
            'registro'     => $registro,
        ], 'admin');
    }

    public function detalheSeguranca(): void
    {
        Permissao::exigirAdministrador();

        $registro = (new LogSeguranca())->porId((int) $this->parametro('id'));

        if ($registro === null) {
            $this->naoEncontrado('Registro de log inexistente.');
        }

        $this->exibir('admin/logs/detalhe-seguranca', [
            'tituloPagina' => 'Evento #' . (int) $registro['id'],
            'menuAtivo'    => 'logs',
            'registro'     => $registro,
        ], 'admin');
    }

    /**
     * Página pedida, presa dentro do que existe.
     *
     * Página inventada não devolve erro nem lista vazia: cai na primeira ou na
     * última, que é o que a pessoa queria ver.
     */
    private static function paginaPedida(string $valor, int $total): int
    {
        $pagina = (int) $valor;

        if ($pagina < 1) {
            return 1;
        }

        return min($pagina, self::totalPaginas($total));
    }

    private static function totalPaginas(int $total): int
    {
        return max(1, (int) ceil($total / self::POR_PAGINA));
    }
}
