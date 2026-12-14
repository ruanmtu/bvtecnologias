<?php
// Núcleo do site: banco de dados, sessão, configurações e funções comuns.
declare(strict_types=1);

if (defined('BV_BOOT')) return;
define('BV_BOOT', 1);
define('BV_ROOT', dirname(__DIR__));

date_default_timezone_set('America/Fortaleza');
mb_internal_encoding('UTF-8');

/** Pasta onde ficam o banco e os dados privados (fora do public_html quando possível). */
function bv_data_dir(): string {
    static $dir = null;
    if ($dir !== null) return $dir;
    $fora = dirname(BV_ROOT) . '/bv-dados';
    if ((@is_dir($fora) || @mkdir($fora, 0750, true)) && @is_writable($fora)) {
        return $dir = $fora;
    }
    $dentro = BV_ROOT . '/dados';
    if (!is_dir($dentro)) @mkdir($dentro, 0750, true);
    return $dir = $dentro;
}

function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    $pdo = new PDO('sqlite:' . bv_data_dir() . '/site.sqlite');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA journal_mode = WAL; PRAGMA synchronous = NORMAL; PRAGMA foreign_keys = ON; PRAGMA busy_timeout = 4000;');
    bv_migrar($pdo);
    return $pdo;
}

function bv_migrar(PDO $pdo): void {
    $versao = (int)$pdo->query('PRAGMA user_version')->fetchColumn();
    if ($versao >= 1) return;
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS usuarios (
            id INTEGER PRIMARY KEY,
            usuario TEXT NOT NULL UNIQUE,
            senha TEXT NOT NULL,
            criado_em INTEGER NOT NULL
        );
        CREATE TABLE IF NOT EXISTS config (
            chave TEXT PRIMARY KEY,
            valor TEXT NOT NULL
        );
        CREATE TABLE IF NOT EXISTS projetos (
            id INTEGER PRIMARY KEY,
            titulo TEXT NOT NULL,
            cliente TEXT NOT NULL DEFAULT '',
            categoria TEXT NOT NULL DEFAULT '',
            descricao TEXT NOT NULL DEFAULT '',
            tecnologias TEXT NOT NULL DEFAULT '',
            link TEXT NOT NULL DEFAULT '',
            imagem TEXT NOT NULL DEFAULT '',
            destaque INTEGER NOT NULL DEFAULT 0,
            publicado INTEGER NOT NULL DEFAULT 1,
            ordem INTEGER NOT NULL DEFAULT 0,
            criado_em INTEGER NOT NULL,
            atualizado_em INTEGER NOT NULL
        );
        CREATE TABLE IF NOT EXISTS visitas (
            id INTEGER PRIMARY KEY,
            ts INTEGER NOT NULL,
            dia TEXT NOT NULL,
            hora INTEGER NOT NULL,
            visitante TEXT NOT NULL,
            pagina TEXT NOT NULL,
            origem TEXT,
            canal TEXT,
            ref_host TEXT,
            campanha TEXT,
            dispositivo TEXT,
            navegador TEXT,
            sistema TEXT,
            idioma TEXT
        );
        CREATE INDEX IF NOT EXISTS visitas_dia ON visitas(dia);
        CREATE INDEX IF NOT EXISTS visitas_ts ON visitas(ts);
        CREATE TABLE IF NOT EXISTS eventos (
            id INTEGER PRIMARY KEY,
            ts INTEGER NOT NULL,
            dia TEXT NOT NULL,
            visitante TEXT NOT NULL,
            tipo TEXT NOT NULL,
            rotulo TEXT NOT NULL DEFAULT ''
        );
        CREATE INDEX IF NOT EXISTS eventos_dia ON eventos(dia);
        CREATE TABLE IF NOT EXISTS presenca (
            visitante TEXT PRIMARY KEY,
            visto_em INTEGER NOT NULL,
            pagina TEXT NOT NULL DEFAULT ''
        );
        CREATE TABLE IF NOT EXISTS tentativas_login (
            ip TEXT NOT NULL,
            ts INTEGER NOT NULL
        );
        PRAGMA user_version = 1;
    ");
}

/* ---------- Configurações do site ---------- */

function cfg_padrao(): array {
    return [
        'whatsapp' => '5585989977229',
        'mensagem_whatsapp' => 'Olá! Vim pelo site da BV Tecnologias e gostaria de um orçamento.',
        'email' => '',
        'instagram' => '',
        'github' => '',
        'linkedin' => '',
        'disponivel' => '1',
        'status_texto' => 'Disponível para novos projetos',
    ];
}

function cfg(?string $chave = null) {
    static $cache = null;
    if ($cache === null) {
        $cache = cfg_padrao();
        try {
            foreach (db()->query('SELECT chave, valor FROM config') as $l) $cache[$l['chave']] = $l['valor'];
        } catch (Throwable $e) { /* usa os padrões */ }
    }
    return $chave === null ? $cache : ($cache[$chave] ?? '');
}

function cfg_salvar(array $valores): void {
    $st = db()->prepare('INSERT INTO config (chave, valor) VALUES (?, ?) ON CONFLICT(chave) DO UPDATE SET valor = excluded.valor');
    foreach ($valores as $k => $v) $st->execute([$k, (string)$v]);
}

/* ---------- Utilidades ---------- */

function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

/** Caminho de um arquivo estático com versão (evita cache antigo). */
function asset(string $caminho): string {
    $arq = BV_ROOT . '/' . ltrim($caminho, '/');
    $v = is_file($arq) ? substr(md5((string)filemtime($arq)), 0, 8) : '1';
    return $caminho . '?v=' . $v;
}

function bv_https(): bool {
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
        || (($_SERVER['SERVER_PORT'] ?? '') === '443');
}

function bv_ip(): string {
    return (string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
}

function sessao_iniciar(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    session_name('bv_admin');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => bv_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/** Indica se o visitante atual é o administrador logado (sem abrir sessão à toa). */
function admin_logado(): bool {
    if (empty($_COOKIE['bv_admin'])) return false;
    sessao_iniciar();
    return !empty($_SESSION['uid']);
}

function whatsapp_link(string $texto = ''): string {
    $n = preg_replace('/\D/', '', (string)cfg('whatsapp'));
    if ($n === '') return '';
    return 'https://wa.me/' . $n . ($texto !== '' ? '?text=' . rawurlencode($texto) : '');
}

function whatsapp_formatado(): string {
    $n = preg_replace('/\D/', '', (string)cfg('whatsapp'));
    if (strpos($n, '55') === 0 && strlen($n) >= 12) $n = substr($n, 2);
    if (strlen($n) === 11) return sprintf('(%s) %s %s-%s', substr($n, 0, 2), $n[2], substr($n, 3, 4), substr($n, 7));
    if (strlen($n) === 10) return sprintf('(%s) %s-%s', substr($n, 0, 2), substr($n, 2, 4), substr($n, 6));
    return $n;
}

function projetos_publicados(): array {
    try {
        return db()->query('SELECT * FROM projetos WHERE publicado = 1 ORDER BY destaque DESC, ordem ASC, id DESC')->fetchAll();
    } catch (Throwable $e) {
        return [];
    }
}

function lista_tecnologias(string $txt): array {
    return array_values(array_filter(array_map('trim', explode(',', $txt)), 'strlen'));
}
