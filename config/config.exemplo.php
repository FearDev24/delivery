<?php
/**
 * Modelo de configuração do ambiente — ESTE arquivo é versionado.
 *
 * Copie para config/config.php e preencha com os dados reais do ambiente.
 * config/config.php NUNCA é versionado (FSD 4.4 e 20.2).
 * Este projeto não usa .env por decisão explícita do FSD (seção 3.2).
 */

// Verificação de acesso direto — deve ser a primeira instrução executável.
if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

// --- Banco de dados -------------------------------------------------------
define('DB_HOST', '');
define('DB_NAME', '');
define('DB_USER', '');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// --- Remetente do e-mail de recuperação de senha --------------------------
// Enviado pela função nativa mail() do PHP (FSD 23).
// Em produção, use um domínio da própria hospedagem.
define('MAIL_FROM', '');
define('MAIL_FROM_NAME', '');

// --- Parâmetros SMTP — RESERVA -------------------------------------------
// Não são usados na primeira versão. Mantidos para uso futuro, caso a
// hospedagem passe a exigir SMTP autenticado (FSD 23 e 27, item 10).
define('SMTP_HOST', '');
define('SMTP_PORT', 587);
define('SMTP_USER', '');
define('SMTP_PASS', '');

// --- Ambiente: 'desenvolvimento' ou 'producao' ---------------------------
define('APP_ENV', 'desenvolvimento');

// --- Fuso horário da aplicação — nunca herdar o do servidor (FSD 20.3) ---
define('APP_TIMEZONE', 'America/Sao_Paulo');

// --- URL base da aplicação (sem barra final) -----------------------------
// Exemplo: 'http://localhost/SistemaDelivery' ou 'https://minha-loja.com.br'
define('APP_URL', '');

// --- Log de erros em arquivo (contingência) ------------------------------
define('LOG_ARQUIVO_DIR', __DIR__ . '/../storage/logs/');

// --- Exibição de erros — somente em desenvolvimento ----------------------
define('APP_DEBUG', false);

// --- E-mail do administrador inicial criado pelo seed (FSD 11.4) ---------
// A senha é gerada aleatoriamente pelo executor de migrations e exibida
// uma única vez na saída da linha de comando.
// Precisa ser um e-mail em formato VÁLIDO (com domínio e ponto). Valores como
// 'admin@localhost' são recusados pelo seed.
define('ADMIN_EMAIL_INICIAL', '');
