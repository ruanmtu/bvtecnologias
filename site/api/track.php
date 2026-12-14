<?php
// Recebe as visitas e eventos enviados pelo site (js/main.js).
// Anônimo: não usa cookies e não guarda IP. O visitante é um código que muda todo dia.
declare(strict_types=1);
require __DIR__ . '/../inc/bootstrap.php';

header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');

function fim(int $codigo = 204): void { http_response_code($codigo); exit; }

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') fim(405);

// Só aceita envios vindos do próprio site
$host = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
$origem = (string)($_SERVER['HTTP_ORIGIN'] ?? '');
if ($origem !== '' && strtolower((string)parse_url($origem, PHP_URL_HOST)) !== preg_replace('/:\d+$/', '', $host)) fim(403);

$ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
if ($ua === '' || preg_match('/bot|crawl|spider|slurp|preview|headless|lighthouse|pagespeed|facebookexternalhit|whatsapp|curl|wget|python|monitor/i', $ua)) fim();

// O administrador logado não entra nas estatísticas
if (admin_logado()) fim();

$bruto = file_get_contents('php://input', false, null, 0, 4096);
$d = json_decode((string)$bruto, true);
if (!is_array($d)) fim(400);

$agora = time();
$dia = date('Y-m-d', $agora);

// Código diário do visitante: hash de (segredo do dia + IP + navegador). Não dá para reverter.
$pdo = db();
$sal = cfg('sal_' . $dia);
if ($sal === '') {
    $sal = bin2hex(random_bytes(16));
    cfg_salvar(['sal_' . $dia => $sal]);
    $pdo->prepare("DELETE FROM config WHERE chave LIKE 'sal_%' AND chave <> ?")->execute(['sal_' . $dia]);
    // Limpeza periódica
    $pdo->prepare('DELETE FROM presenca WHERE visto_em < ?')->execute([$agora - 3600]);
    $pdo->prepare('DELETE FROM tentativas_login WHERE ts < ?')->execute([$agora - 86400]);
}
$visitante = substr(hash('sha256', $sal . '|' . bv_ip() . '|' . $ua), 0, 20);

$tipo = (string)($d['t'] ?? '');
$pagina = substr('/' . ltrim((string)($d['p'] ?? '/'), '/'), 0, 200);

function presenca(PDO $pdo, string $v, int $ts, string $pagina): void {
    $pdo->prepare('INSERT INTO presenca (visitante, visto_em, pagina) VALUES (?, ?, ?)
        ON CONFLICT(visitante) DO UPDATE SET visto_em = excluded.visto_em, pagina = excluded.pagina')
        ->execute([$v, $ts, $pagina]);
}

if ($tipo === 'pv') {
    // Origem do acesso
    $ref = (string)($d['r'] ?? '');
    $refHost = strtolower((string)parse_url($ref, PHP_URL_HOST));
    $refHost = preg_replace('/^www\./', '', $refHost);
    $meuHost = preg_replace('/^www\./', '', preg_replace('/:\d+$/', '', $host));
    $utmS = substr(trim((string)($d['us'] ?? '')), 0, 60);
    $utmM = substr(trim((string)($d['um'] ?? '')), 0, 60);
    $utmC = substr(trim((string)($d['uc'] ?? '')), 0, 80);

    $origemNome = null; $canal = null;
    if ($refHost !== '' && $refHost === $meuHost) {
        // navegação interna: não é uma nova entrada
    } else {
        [$origemNome, $canal] = classificar_origem($refHost, $utmS, $utmM);
    }

    [$dispositivo, $navegador, $sistema] = analisar_ua($ua, (int)($d['w'] ?? 0));
    $idioma = substr(strtolower((string)($d['l'] ?? '')), 0, 10);

    $pdo->prepare('INSERT INTO visitas (ts, dia, hora, visitante, pagina, origem, canal, ref_host, campanha, dispositivo, navegador, sistema, idioma)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
        ->execute([$agora, $dia, (int)date('G', $agora), $visitante, $pagina, $origemNome, $canal,
            $refHost !== $meuHost ? ($refHost ?: null) : null, $utmC ?: null, $dispositivo, $navegador, $sistema, $idioma ?: null]);
    presenca($pdo, $visitante, $agora, $pagina);
    fim();
}

if ($tipo === 'hb') { // ainda na página
    presenca($pdo, $visitante, $agora, $pagina);
    fim();
}

if ($tipo === 'ev') {
    $nome = (string)($d['n'] ?? '');
    $permitidos = ['whatsapp', 'formulario', 'projeto', 'projeto_link', 'email', 'social'];
    if (!in_array($nome, $permitidos, true)) fim(400);
    $rotulo = substr(trim((string)($d['v'] ?? '')), 0, 120);
    $pdo->prepare('INSERT INTO eventos (ts, dia, visitante, tipo, rotulo) VALUES (?, ?, ?, ?, ?)')
        ->execute([$agora, $dia, $visitante, $nome, $rotulo]);
    fim();
}

fim(400);

/* ---------- Classificação ---------- */

function classificar_origem(string $h, string $utmS, string $utmM): array {
    if ($utmS !== '') {
        $s = strtolower($utmS);
        $mapa = ['ig' => 'Instagram', 'instagram' => 'Instagram', 'fb' => 'Facebook', 'facebook' => 'Facebook',
            'google' => 'Google', 'whatsapp' => 'WhatsApp', 'wa' => 'WhatsApp', 'linkedin' => 'LinkedIn',
            'tiktok' => 'TikTok', 'youtube' => 'YouTube', 'email' => 'E-mail'];
        $nome = $mapa[$s] ?? ucfirst($utmS);
        $m = strtolower($utmM);
        $canal = in_array($m, ['cpc', 'ppc', 'paid', 'ads', 'pago'], true) ? 'Anúncios'
            : (in_array($m, ['email', 'e-mail'], true) ? 'E-mail' : 'Campanhas');
        return [$nome, $canal];
    }
    if ($h === '') return ['Direto', 'Direto'];

    $regras = [
        ['/(^|\.)google\./', 'Google', 'Busca'],
        ['/(^|\.)bing\.com$/', 'Bing', 'Busca'],
        ['/(^|\.)duckduckgo\.com$/', 'DuckDuckGo', 'Busca'],
        ['/(^|\.)yahoo\./', 'Yahoo', 'Busca'],
        ['/(^|\.)instagram\.com$/', 'Instagram', 'Redes sociais'],
        ['/(^|\.)(facebook\.com|fb\.me|fb\.com)$/', 'Facebook', 'Redes sociais'],
        ['/(^|\.)(whatsapp\.com|wa\.me)$/', 'WhatsApp', 'Redes sociais'],
        ['/(^|\.)(linkedin\.com|lnkd\.in)$/', 'LinkedIn', 'Redes sociais'],
        ['/(^|\.)(t\.co|twitter\.com|x\.com)$/', 'X (Twitter)', 'Redes sociais'],
        ['/(^|\.)(youtube\.com|youtu\.be)$/', 'YouTube', 'Redes sociais'],
        ['/(^|\.)tiktok\.com$/', 'TikTok', 'Redes sociais'],
        ['/(^|\.)github\.com$/', 'GitHub', 'Sites'],
        ['/(^|\.)(chatgpt\.com|openai\.com|perplexity\.ai|claude\.ai|gemini\.google\.com)$/', 'Assistentes de IA', 'Sites'],
    ];
    foreach ($regras as [$re, $nome, $canal]) {
        if (preg_match($re, $h)) return [$nome, $canal];
    }
    return [$h, 'Sites'];
}

function analisar_ua(string $ua, int $largura): array {
    $tablet = preg_match('/iPad|Tablet|PlayBook|Silk|(Android(?!.*Mobile))/i', $ua);
    $movel = preg_match('/Mobi|iPhone|iPod|Android.*Mobile|Windows Phone/i', $ua);
    if ($tablet) $disp = 'Tablet';
    elseif ($movel) $disp = 'Celular';
    elseif ($largura > 0 && $largura < 768) $disp = 'Celular';
    else $disp = 'Computador';

    if (preg_match('/Edg\//', $ua)) $nav = 'Edge';
    elseif (preg_match('/OPR\/|Opera/', $ua)) $nav = 'Opera';
    elseif (preg_match('/SamsungBrowser/', $ua)) $nav = 'Samsung Internet';
    elseif (preg_match('/Instagram/', $ua)) $nav = 'Instagram (app)';
    elseif (preg_match('/FBAN|FBAV/', $ua)) $nav = 'Facebook (app)';
    elseif (preg_match('/Firefox\//', $ua)) $nav = 'Firefox';
    elseif (preg_match('/Chrome\/|CriOS/', $ua)) $nav = 'Chrome';
    elseif (preg_match('/Safari\//', $ua)) $nav = 'Safari';
    else $nav = 'Outro';

    if (preg_match('/Windows/', $ua)) $so = 'Windows';
    elseif (preg_match('/iPhone|iPad|iPod/', $ua)) $so = 'iOS';
    elseif (preg_match('/Android/', $ua)) $so = 'Android';
    elseif (preg_match('/Mac OS X|Macintosh/', $ua)) $so = 'macOS';
    elseif (preg_match('/CrOS/', $ua)) $so = 'ChromeOS';
    elseif (preg_match('/Linux/', $ua)) $so = 'Linux';
    else $so = 'Outro';

    return [$disp, $nav, $so];
}
