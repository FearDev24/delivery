<?php
/**
 * Validação de entrada — sempre no servidor (FSD 24.13 e 14.1).
 *
 * A validação do navegador é conforto para o usuário; esta é a que vale.
 * Cada método devolve a mensagem de erro em português ou null quando o valor
 * está correto.
 */

declare(strict_types=1);

namespace App\Core;

use DateTimeImmutable;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

final class Validador
{
    /** @var array<string, string> Erros acumulados, por campo. */
    private array $erros = [];

    /**
     * Registra um erro para o campo, sem sobrescrever o primeiro encontrado.
     */
    public function erro(string $campo, string $mensagem): void
    {
        if (!isset($this->erros[$campo])) {
            $this->erros[$campo] = $mensagem;
        }
    }

    /** @return array<string, string> */
    public function erros(): array
    {
        return $this->erros;
    }

    public function passou(): bool
    {
        return $this->erros === [];
    }

    // ---------------------------------------------------------------------
    // Campos do usuário (FSD 14.1)
    // ---------------------------------------------------------------------

    public function nome(string $campo, string $valor): void
    {
        $tamanho = mb_strlen(trim($valor));

        if ($tamanho === 0) {
            $this->erro($campo, 'Informe o nome.');
        } elseif ($tamanho < 3) {
            $this->erro($campo, 'O nome precisa ter pelo menos 3 caracteres.');
        } elseif ($tamanho > 120) {
            $this->erro($campo, 'O nome pode ter no máximo 120 caracteres.');
        }
    }

    public function email(string $campo, string $valor): void
    {
        $valor = trim($valor);

        if ($valor === '') {
            $this->erro($campo, 'Informe o e-mail.');
        } elseif (mb_strlen($valor) > 180) {
            $this->erro($campo, 'O e-mail pode ter no máximo 180 caracteres.');
        } elseif (filter_var($valor, FILTER_VALIDATE_EMAIL) === false) {
            $this->erro($campo, 'Informe um e-mail válido.');
        }
    }

    /**
     * Telefone: somente dígitos, 10 ou 11 com DDD.
     */
    public function telefone(string $campo, string $valor): void
    {
        $digitos = self::somenteDigitos($valor);

        if ($digitos === '') {
            $this->erro($campo, 'Informe o telefone.');
        } elseif (strlen($digitos) < 10 || strlen($digitos) > 11) {
            $this->erro($campo, 'O telefone precisa ter 10 ou 11 dígitos, com DDD.');
        }
    }

    /**
     * Senha: mínimo 8 caracteres, com ao menos uma letra e um número.
     */
    public function senha(string $campo, string $valor): void
    {
        if ($valor === '') {
            $this->erro($campo, 'Informe a senha.');
            return;
        }

        if (mb_strlen($valor) < 8) {
            $this->erro($campo, 'A senha precisa ter pelo menos 8 caracteres.');
            return;
        }

        if (!preg_match('/\p{L}/u', $valor) || !preg_match('/\d/', $valor)) {
            $this->erro($campo, 'A senha precisa ter pelo menos uma letra e um número.');
        }
    }

    public function confirmacaoSenha(string $campo, string $senha, string $confirmacao): void
    {
        if ($confirmacao === '') {
            $this->erro($campo, 'Confirme a senha.');
        } elseif (!hash_equals($senha, $confirmacao)) {
            $this->erro($campo, 'As senhas não são iguais.');
        }
    }

    /**
     * CPF opcional: quando informado, precisa ter 11 dígitos e dígito
     * verificador correto.
     */
    public function cpfOpcional(string $campo, string $valor): void
    {
        $digitos = self::somenteDigitos($valor);

        if ($digitos === '') {
            return;
        }

        if (strlen($digitos) !== 11 || !self::cpfValido($digitos)) {
            $this->erro($campo, 'Informe um CPF válido ou deixe o campo em branco.');
        }
    }

    /**
     * Data de nascimento opcional: precisa ser data real e não pode ser
     * no futuro.
     */
    public function dataNascimentoOpcional(string $campo, string $valor): void
    {
        $valor = trim($valor);

        if ($valor === '') {
            return;
        }

        $data = DateTimeImmutable::createFromFormat('Y-m-d', $valor);

        if ($data === false || $data->format('Y-m-d') !== $valor) {
            $this->erro($campo, 'Informe uma data válida.');
            return;
        }

        if ($data > new DateTimeImmutable('today')) {
            $this->erro($campo, 'A data de nascimento não pode estar no futuro.');
        }
    }

    // ---------------------------------------------------------------------
    // Campos gerais de cadastro
    // ---------------------------------------------------------------------

    /**
     * Texto obrigatório, com tamanho mínimo e máximo.
     */
    public function texto(string $campo, string $valor, int $minimo, int $maximo, string $rotulo): void
    {
        $tamanho = mb_strlen(trim($valor));

        if ($tamanho === 0) {
            $this->erro($campo, "Informe {$rotulo}.");
        } elseif ($tamanho < $minimo) {
            $this->erro($campo, ucfirst($rotulo) . " precisa ter pelo menos {$minimo} caracteres.");
        } elseif ($tamanho > $maximo) {
            $this->erro($campo, ucfirst($rotulo) . " pode ter no máximo {$maximo} caracteres.");
        }
    }

    /**
     * Texto opcional, só com limite de tamanho.
     */
    public function textoOpcional(string $campo, string $valor, int $maximo, string $rotulo): void
    {
        if (mb_strlen(trim($valor)) > $maximo) {
            $this->erro($campo, ucfirst($rotulo) . " pode ter no máximo {$maximo} caracteres.");
        }
    }

    /**
     * Valor em dinheiro. Aceita tanto "12,50" quanto "12.50".
     *
     * @param bool $maiorQueZero Falso permite zero (caso dos adicionais, FSD 14.5).
     */
    public function preco(string $campo, string $valor, bool $maiorQueZero, string $rotulo): void
    {
        $numero = self::paraNumero($valor);

        if ($numero === null) {
            $this->erro($campo, "Informe {$rotulo} em números, por exemplo 12,50.");
            return;
        }

        if ($maiorQueZero && $numero <= 0) {
            $this->erro($campo, ucfirst($rotulo) . ' precisa ser maior que zero.');
        } elseif (!$maiorQueZero && $numero < 0) {
            $this->erro($campo, ucfirst($rotulo) . ' não pode ser negativo.');
        } elseif ($numero > 99999999.99) {
            $this->erro($campo, ucfirst($rotulo) . ' é alto demais.');
        }
    }

    /**
     * Número inteiro não negativo, usado na ordem de exibição.
     */
    public function inteiroNaoNegativo(string $campo, string $valor, int $maximo, string $rotulo): void
    {
        $limpo = trim($valor);

        if ($limpo === '') {
            return;
        }

        if (!ctype_digit($limpo)) {
            $this->erro($campo, ucfirst($rotulo) . ' precisa ser um número inteiro.');
        } elseif ((int) $limpo > $maximo) {
            $this->erro($campo, ucfirst($rotulo) . " pode ir até {$maximo}.");
        }
    }

    /**
     * Número inteiro obrigatório dentro de uma faixa fechada.
     *
     * Usada pelas configurações da seção 20.1, onde quase todo campo tem
     * mínimo e máximo — intervalo de verificação, tamanho da fonte da
     * comanda, tempo de bloqueio. A mensagem sempre diz a faixa, porque
     * "valor inválido" não ajuda ninguém a corrigir.
     */
    public function inteiroEntre(string $campo, string $valor, int $minimo, int $maximo, string $rotulo): void
    {
        $limpo = trim($valor);

        if ($limpo === '') {
            $this->erro($campo, "Informe {$rotulo}.");
            return;
        }

        if (preg_match('/^-?\d+$/', $limpo) !== 1) {
            $this->erro($campo, ucfirst($rotulo) . ' precisa ser um número inteiro.');
            return;
        }

        $numero = (int) $limpo;

        if ($numero < $minimo || $numero > $maximo) {
            $this->erro($campo, ucfirst($rotulo) . " precisa ficar entre {$minimo} e {$maximo}.");
        }
    }

    // ---------------------------------------------------------------------
    // Apoio
    // ---------------------------------------------------------------------

    /**
     * Converte texto de valor monetário em número, ou null se não for válido.
     *
     * Aceita "1.234,56" e "1234.56". A vírgula é tratada como separador
     * decimal, que é como o usuário brasileiro digita.
     */
    /**
     * Aceita apenas data no formato AAAA-MM-DD que exista de fato.
     *
     * Devolve a data quando ela é válida, ou null. Usada pelos filtros de
     * período das duas áreas — por isso mora aqui, e não repetida em cada
     * controller (FSD 5.4).
     */
    public static function dataValida(string $valor): ?string
    {
        $valor = trim($valor);

        if ($valor === '' || preg_match('/^\d{4}-\d{2}-\d{2}$/', $valor) !== 1) {
            return null;
        }

        [$ano, $mes, $dia] = array_map('intval', explode('-', $valor));

        return checkdate($mes, $dia, $ano) ? $valor : null;
    }

    public static function paraNumero(string $valor): ?float
    {
        $limpo = trim($valor);

        if ($limpo === '') {
            return null;
        }

        // Remove separador de milhar e troca a vírgula decimal por ponto.
        if (strpos($limpo, ',') !== false) {
            $limpo = str_replace('.', '', $limpo);
            $limpo = str_replace(',', '.', $limpo);
        }

        return is_numeric($limpo) ? (float) $limpo : null;
    }

    public static function somenteDigitos(string $valor): string
    {
        return preg_replace('/\D/', '', $valor) ?? '';
    }

    /**
     * Confere os dois dígitos verificadores do CPF.
     */
    private static function cpfValido(string $cpf): bool
    {
        // Sequências repetidas (11111111111 etc.) passam no cálculo, mas não
        // são CPF válido.
        if (preg_match('/^(\d)\1{10}$/', $cpf) === 1) {
            return false;
        }

        for ($digito = 9; $digito < 11; $digito++) {
            $soma = 0;

            for ($posicao = 0; $posicao < $digito; $posicao++) {
                $soma += (int) $cpf[$posicao] * (($digito + 1) - $posicao);
            }

            $resto = ($soma * 10) % 11;
            $esperado = ($resto === 10) ? 0 : $resto;

            if ((int) $cpf[$digito] !== $esperado) {
                return false;
            }
        }

        return true;
    }
}
