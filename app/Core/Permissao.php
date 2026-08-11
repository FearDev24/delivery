<?php
/**
 * Controle de acesso (FSD 15.7, 15.8 e 16).
 *
 * Dois perfis fixos, verificados no SERVIDOR em toda requisição. Esconder um
 * botão na tela nunca substitui esta verificação (FSD 16.3).
 */

declare(strict_types=1);

namespace App\Core;

use App\Models\Usuario;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

final class Permissao
{
    /**
     * Exige cliente autenticado.
     *
     * Sem sessão, redireciona para o login guardando a rota pedida, para o
     * usuário voltar a ela depois de entrar (FSD 15.8).
     */
    public static function exigirCliente(): array
    {
        $usuario = Autenticacao::usuario(Autenticacao::AREA_CLIENTE);

        if ($usuario === null) {
            self::guardarDestino();
            header('Location: ' . url('entrar'));
            exit;
        }

        self::exigirTrocaDeSenhaProvisoria($usuario);

        return $usuario;
    }

    /**
     * Exige administrador autenticado.
     *
     * Sem sessão, vai para o login administrativo. Com sessão de perfil
     * errado, responde 403 e registra no log de segurança (FSD 15.8).
     */
    public static function exigirAdministrador(): array
    {
        $usuario = Autenticacao::usuario(Autenticacao::AREA_ADMIN);

        if ($usuario === null) {
            header('Location: ' . url('admin/entrar'));
            exit;
        }

        if ($usuario['perfil'] !== Usuario::PERFIL_ADMINISTRADOR) {
            Registrador::seguranca(
                Registrador::ACESSO_NEGADO,
                'Perfil sem permissão para a área administrativa.',
                $usuario['id']
            );

            throw ErroHttp::semPermissao('Perfil incorreto para rota administrativa.');
        }

        self::exigirTrocaDeSenhaProvisoria($usuario);

        return $usuario;
    }

    /**
     * Senha provisória bloqueia o acesso a qualquer outra tela até ser
     * trocada (FSD 15.2, passo 7).
     *
     * @param array<string, mixed> $usuario
     */
    private static function exigirTrocaDeSenhaProvisoria(array $usuario): void
    {
        if (empty($usuario['senha_provisoria'])) {
            return;
        }

        header('Location: ' . url('trocar-senha'));
        exit;
    }

    /**
     * Recusa o acesso a um registro que não pertence ao usuário da sessão
     * (FSD 15.7) e registra o evento quando for o caso (FSD 19.2).
     *
     * A propriedade em si já é conferida DENTRO da consulta de cada model
     * (`WHERE ... AND usuario_id = :x`), que é a proteção mais forte: o
     * registro alheio nem chega a ser lido. O que falta ali é distinguir
     * "não existe" de "existe e é de outra pessoa" — e essa diferença importa
     * só para o log, porque a resposta é 404 nos dois casos.
     *
     * A resposta é 404 e não 403 de propósito: 403 confirmaria que aquele
     * identificador existe (FSD 16.4). Por isso quem chama passa
     * `$registroExiste` já apurado, em vez de este método montar consulta com
     * nome de tabela vindo de fora.
     */
    public static function negarAcessoARegistro(
        string $entidade,
        int $registroId,
        int $usuarioId,
        bool $registroExiste
    ): void {
        // Registro que não existe não é tentativa de invasão, é link velho ou
        // identificador digitado errado. Registrar isso encheria o log de
        // ruído e escondereia a tentativa de verdade.
        if ($registroExiste) {
            Registrador::seguranca(
                Registrador::ACESSO_NEGADO,
                'Tentativa de acesso a registro de outro usuário.',
                $usuarioId,
                null,
                $entidade,
                $registroId
            );
        }

        throw ErroHttp::naoEncontrado('Registro inexistente ou de outro usuário.');
    }

    /**
     * Guarda a rota pedida para retomar depois do login.
     *
     * Só rota interna, nunca URL completa: um endereço vindo de fora viraria
     * redirecionamento para outro site depois da autenticação.
     */
    public static function guardarDestino(): void
    {
        $rota = trim((string) ($_GET['rota'] ?? ''), '/');

        // As próprias telas de acesso nunca são destino de retorno: guardar
        // "entrar" faria o usuário voltar ao login depois de entrar.
        $telasDeAcesso = ['entrar', 'cadastro', 'sair', 'recuperar-senha', 'redefinir-senha', 'trocar-senha'];

        if (in_array($rota, $telasDeAcesso, true)) {
            return;
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && preg_match('#^[a-z0-9/_-]*$#i', $rota) === 1) {
            $_SESSION['destino_apos_login'] = $rota;
        }
    }

    /**
     * Consome a rota guardada, devolvendo-a uma única vez.
     */
    public static function destinoGuardado(): ?string
    {
        $rota = $_SESSION['destino_apos_login'] ?? null;
        unset($_SESSION['destino_apos_login']);

        return is_string($rota) && $rota !== '' ? $rota : null;
    }
}
