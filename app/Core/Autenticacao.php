<?php
/**
 * Autenticação e sessão (FSD 15).
 *
 * Pontos que esta classe garante:
 *   - Mensagem sempre genérica: nunca revela se o e-mail existe (FSD 15.2).
 *   - Bloqueio temporário por excesso de tentativas, por e-mail e por IP.
 *   - Identificador de sessão regenerado no login (fixação de sessão).
 *   - Sessões de cliente e de administrador em espaços separados (FSD 15.9).
 *   - Encerramento por inatividade, com o tempo vindo das configurações.
 *   - Cliente bloqueado depois de autenticado perde a sessão na requisição
 *     seguinte (FSD 15.8).
 */

declare(strict_types=1);

namespace App\Core;

use App\Models\Configuracao;
use App\Models\TentativaLogin;
use App\Models\Usuario;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

final class Autenticacao
{
    /** Espaços de sessão separados por área (FSD 15.9). */
    public const AREA_CLIENTE = 'cliente';
    public const AREA_ADMIN = 'admin';

    /** Mensagem única para qualquer falha de credencial (FSD 12.1, tela T06). */
    public const MENSAGEM_CREDENCIAL_INVALIDA = 'E-mail ou senha inválidos.';
    public const MENSAGEM_USUARIO_BLOQUEADO = 'Seu acesso está bloqueado. Entre em contato com a loja.';

    /** Cache da verificação, para não consultar o banco duas vezes na mesma requisição. */
    private static array $usuarioDaArea = [];

    // ---------------------------------------------------------------------
    // Login
    // ---------------------------------------------------------------------

    /**
     * Tenta autenticar e, em caso de sucesso, abre a sessão da área.
     *
     * @param string $perfilExigido Perfil que aquela tela de login aceita.
     * @return array{sucesso: bool, mensagem: string, senhaProvisoria: bool}
     */
    public static function entrar(string $email, string $senha, string $perfilExigido, string $area): array
    {
        $email = mb_strtolower(trim($email));
        $ip = Registrador::ip();

        $tentativas = new TentativaLogin();

        // Passo 2 do FSD 15.2: o bloqueio é verificado ANTES de olhar a senha.
        if (self::bloqueado($tentativas, $email, $ip)) {
            Registrador::seguranca(
                Registrador::LOGIN_BLOQUEIO_TENTATIVAS,
                'Tentativa recusada por excesso de tentativas inválidas.',
                null,
                $email
            );

            $minutos = (new Configuracao())->inteiro('seguranca.tempo_bloqueio_min');

            return self::falha("Muitas tentativas. Tente novamente em {$minutos} minutos.");
        }

        $modeloUsuario = new Usuario();
        $usuario = $modeloUsuario->porEmail($email);

        // E-mail inexistente e senha errada produzem exatamente a mesma
        // resposta e o mesmo registro (FSD 15.2, passo 3).
        if ($usuario === null || !password_verify($senha, (string) $usuario['senha_hash'])) {
            $tentativas->registrar($email, $ip, false);
            Registrador::seguranca(
                Registrador::LOGIN_INVALIDO,
                'Credencial inválida.',
                null,
                $email
            );

            return self::falha(self::MENSAGEM_CREDENCIAL_INVALIDA);
        }

        if ($usuario['situacao'] === Usuario::SITUACAO_BLOQUEADO) {
            $tentativas->registrar($email, $ip, false);
            Registrador::seguranca(
                Registrador::LOGIN_USUARIO_BLOQUEADO,
                'Tentativa de acesso de usuário bloqueado.',
                (int) $usuario['id'],
                $email
            );

            return self::falha(self::MENSAGEM_USUARIO_BLOQUEADO);
        }

        // Perfil errado para esta tela de login. A resposta é a mesma da
        // credencial inválida, para não confirmar que a conta existe.
        if ($usuario['perfil'] !== $perfilExigido) {
            $tentativas->registrar($email, $ip, false);
            Registrador::seguranca(
                Registrador::ACESSO_NEGADO,
                'Tentativa de login em área incompatível com o perfil.',
                (int) $usuario['id'],
                $email
            );

            return self::falha(self::MENSAGEM_CREDENCIAL_INVALIDA);
        }

        $tentativas->registrar($email, $ip, true);
        self::abrirSessao($usuario, $area);
        $modeloUsuario->registrarAcesso((int) $usuario['id']);

        Registrador::seguranca(
            Registrador::LOGIN_SUCESSO,
            'Login concluído na área ' . $area . '.',
            (int) $usuario['id'],
            $email
        );

        return [
            'sucesso'         => true,
            'mensagem'        => '',
            'senhaProvisoria' => (int) $usuario['senha_provisoria'] === 1,
        ];
    }

    /**
     * Grava a sessão da área e regenera o identificador (FSD 15.2, passo 6).
     *
     * @param array<string, mixed> $usuario
     */
    public static function abrirSessao(array $usuario, string $area): void
    {
        // Identificador novo, descartando o anterior: impede que um
        // identificador conhecido antes do login continue valendo depois.
        session_regenerate_id(true);

        $_SESSION[self::chave($area)] = [
            'usuario_id'       => (int) $usuario['id'],
            'perfil'           => (string) $usuario['perfil'],
            'nome'             => (string) $usuario['nome'],
            'senha_provisoria' => (int) $usuario['senha_provisoria'] === 1,
            'ultima_atividade' => time(),
            // Impressão derivada do hash da senha. Serve para encerrar as
            // sessões antigas quando a senha muda (FSD 15.4): elas guardam a
            // impressão anterior e deixam de bater. Não é o hash, é um
            // resumo dele.
            'impressao_senha'  => self::impressaoSenha((string) $usuario['senha_hash']),
        ];

        self::$usuarioDaArea = [];
    }

    // ---------------------------------------------------------------------
    // Consulta da sessão
    // ---------------------------------------------------------------------

    /**
     * Usuário autenticado na área, ou null.
     *
     * A cada requisição reconfere no banco a situação e a senha: é assim que
     * o bloqueio de um cliente derruba a sessão dele (FSD 15.8) e que a troca
     * de senha invalida as sessões antigas (FSD 15.4).
     *
     * @return array<string, mixed>|null
     */
    public static function usuario(string $area): ?array
    {
        if (array_key_exists($area, self::$usuarioDaArea)) {
            return self::$usuarioDaArea[$area];
        }

        $sessao = $_SESSION[self::chave($area)] ?? null;

        if (!is_array($sessao) || empty($sessao['usuario_id'])) {
            return self::$usuarioDaArea[$area] = null;
        }

        if (self::expirouPorInatividade($sessao)) {
            self::encerrar($area);

            return self::$usuarioDaArea[$area] = null;
        }

        $registro = (new Usuario())->paraSessao((int) $sessao['usuario_id']);

        $invalidou = $registro === null
            || $registro['situacao'] === Usuario::SITUACAO_BLOQUEADO
            || $registro['perfil'] !== $sessao['perfil']
            || !hash_equals(
                (string) $sessao['impressao_senha'],
                self::impressaoSenha((string) $registro['senha_hash'])
            );

        if ($invalidou) {
            self::encerrar($area);

            return self::$usuarioDaArea[$area] = null;
        }

        // Renova a marca de atividade a cada requisição legítima.
        $_SESSION[self::chave($area)]['ultima_atividade'] = time();
        $_SESSION[self::chave($area)]['senha_provisoria'] = (int) $registro['senha_provisoria'] === 1;

        return self::$usuarioDaArea[$area] = [
            'id'               => (int) $registro['id'],
            'nome'             => (string) $registro['nome'],
            'email'            => (string) $registro['email'],
            'perfil'           => (string) $registro['perfil'],
            'senha_provisoria' => (int) $registro['senha_provisoria'] === 1,
        ];
    }

    public static function autenticado(string $area): bool
    {
        return self::usuario($area) !== null;
    }

    /**
     * Identificador do usuário da área, para os campos de auditoria.
     */
    public static function idAtual(string $area): ?int
    {
        $usuario = self::usuario($area);

        return $usuario === null ? null : $usuario['id'];
    }

    // ---------------------------------------------------------------------
    // Logout
    // ---------------------------------------------------------------------

    /**
     * Encerra a sessão de uma área. A sessão do PHP só é destruída quando
     * nenhuma das duas áreas está mais em uso (FSD 15.3 e 15.9).
     */
    public static function encerrar(string $area): void
    {
        unset($_SESSION[self::chave($area)]);
        self::$usuarioDaArea = [];

        $outra = $area === self::AREA_ADMIN ? self::AREA_CLIENTE : self::AREA_ADMIN;

        if (!isset($_SESSION[self::chave($outra)])) {
            self::destruirSessao();
        }
    }

    /**
     * Identificador do usuário na sessão, olhando só o `$_SESSION`.
     *
     * Diferente de `usuario()`, NÃO consulta o banco nem reconfere a situação
     * do cadastro. Existe para o log de erros (FSD 19.1), que precisa saber
     * quem estava na tela justamente quando o banco pode estar fora do ar —
     * consultar o banco ali geraria um segundo erro dentro do tratamento do
     * primeiro.
     *
     * A área administrativa vem primeiro porque, quando as duas sessões estão
     * abertas, quem provocou o erro numa tela de administração é o
     * administrador.
     */
    public static function usuarioIdNaSessao(): ?int
    {
        foreach ([self::AREA_ADMIN, self::AREA_CLIENTE] as $area) {
            $id = $_SESSION[self::chave($area)]['usuario_id'] ?? null;

            if ($id !== null) {
                return (int) $id;
            }
        }

        return null;
    }

    /**
     * Destrói a sessão inteira e o cookie correspondente.
     */
    public static function destruirSessao(): void
    {
        Csrf::descartar();
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $parametros = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                [
                    'expires'  => time() - 42000,
                    'path'     => $parametros['path'],
                    'domain'   => $parametros['domain'],
                    'secure'   => $parametros['secure'],
                    'httponly' => $parametros['httponly'],
                    'samesite' => $parametros['samesite'] ?? 'Lax',
                ]
            );
        }

        session_destroy();
    }

    // ---------------------------------------------------------------------
    // Apoio
    // ---------------------------------------------------------------------

    /**
     * Verifica se e-mail ou IP atingiram o limite de tentativas na janela
     * configurada (FSD 15.5).
     */
    private static function bloqueado(TentativaLogin $tentativas, string $email, string $ip): bool
    {
        $configuracao = new Configuracao();
        $limite = max(1, $configuracao->inteiro('seguranca.limite_tentativas_login'));
        $minutos = max(1, $configuracao->inteiro('seguranca.tempo_bloqueio_min'));

        // Janela calculada pelo PHP, no fuso da aplicação (FSD 20.3).
        $desde = date('Y-m-d H:i:s', time() - ($minutos * 60));

        return $tentativas->contarInvalidasDesde($email, $ip, $desde) >= $limite;
    }

    /**
     * @param array<string, mixed> $sessao
     */
    private static function expirouPorInatividade(array $sessao): bool
    {
        $minutos = (new Configuracao())->inteiro('seguranca.inatividade_sessao_min');

        if ($minutos <= 0) {
            return false;
        }

        $ultima = (int) ($sessao['ultima_atividade'] ?? 0);

        return (time() - $ultima) > ($minutos * 60);
    }

    /**
     * Resumo derivado do hash da senha, guardado na sessão.
     */
    private static function impressaoSenha(string $senhaHash): string
    {
        return substr(hash('sha256', $senhaHash), 0, 32);
    }

    private static function chave(string $area): string
    {
        return 'sess_' . $area;
    }

    /**
     * @return array{sucesso: bool, mensagem: string, senhaProvisoria: bool}
     */
    private static function falha(string $mensagem): array
    {
        return ['sucesso' => false, 'mensagem' => $mensagem, 'senhaProvisoria' => false];
    }
}
