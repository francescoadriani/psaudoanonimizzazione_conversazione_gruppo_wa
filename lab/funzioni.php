<?php
declare(strict_types=1);

function h(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function carica_config(): array
{
    $env = [
        'APP_PASSWORD' => getenv('APP_PASSWORD'),
        'OPENWA_BASE_URL' => getenv('OPENWA_BASE_URL'),
        'OPENWA_SESSION_ID' => getenv('OPENWA_SESSION_ID'),
        'OPENWA_API_KEY' => getenv('OPENWA_API_KEY'),
    ];
    if (is_array($env) && is_string($env['APP_PASSWORD']) && $env['APP_PASSWORD'] !== ''
        && is_string($env['OPENWA_SESSION_ID']) && $env['OPENWA_SESSION_ID'] !== ''
        && is_string($env['OPENWA_API_KEY']) && $env['OPENWA_API_KEY'] !== '') {
        if (!is_string($env['OPENWA_BASE_URL']) || $env['OPENWA_BASE_URL'] === '') $env['OPENWA_BASE_URL'] = 'http://openwa:2785/api';
        return $env;
    }
    $file = __DIR__ . '/config.php';
    if (!is_file($file)) {
        throw new RuntimeException('Configura l\'app: copia config.example.php in config.php oppure imposta le variabili ambiente (vedi README).');
    }
    $config = require $file;
    if (!is_array($config)) throw new RuntimeException('config.php non restituisce un array.');
    foreach (['APP_PASSWORD', 'OPENWA_BASE_URL', 'OPENWA_SESSION_ID', 'OPENWA_API_KEY'] as $chiave) {
        if (!isset($config[$chiave]) || trim((string)$config[$chiave]) === '') throw new RuntimeException('Manca ' . $chiave . ' in config.php.');
    }
    return $config;
}

function chiamata_predefinita(array $config, string $percorso, string $query = ''): array
{
    return [
        'metodo' => 'GET',
        'base_url' => rtrim((string)$config['OPENWA_BASE_URL'], '/'),
        'session_id' => trim((string)$config['OPENWA_SESSION_ID']),
        'percorso' => $percorso,
        'query' => ltrim($query, '?'),
    ];
}

function normalizza_chiamata(array $c): array
{
    $base = rtrim(trim((string)($c['base_url'] ?? '')), '/');
    $sid = trim((string)($c['session_id'] ?? ''));
    $percorso = trim((string)($c['percorso'] ?? ''));
    if ($base === '' || $sid === '' || $percorso === '') throw new RuntimeException('Chiamata incompleta: servono base URL (OPENWA_BASE_URL), UUID sessione (OPENWA_SESSION_ID) e percorso.');
    if ($percorso[0] !== '/') $percorso = '/' . $percorso;
    $metodo = strtoupper(trim((string)($c['metodo'] ?? 'GET')));
    if ($metodo !== 'GET') throw new RuntimeException('In questo laboratorio sono ammesse solo chiamate GET.');
    return [
        'metodo' => 'GET',
        'base_url' => $base,
        'session_id' => $sid,
        'percorso' => $percorso,
        'query' => ltrim(trim((string)($c['query'] ?? '')), '?'),
    ];
}

function chiamata_da_post(): array
{
    if (isset($_POST['percorso'])) return normalizza_chiamata($_POST);
    $raw = (string)($_POST['chiamata'] ?? '');
    if ($raw === '') throw new RuntimeException('Chiamata API mancante nel POST.');
    try {
        $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException) {
        throw new RuntimeException('Chiamata API non valida (JSON non decodificabile).');
    }
    if (!is_array($decoded)) throw new RuntimeException('Formato chiamata API non valido.');
    return normalizza_chiamata($decoded);
}

function chiamata_a_campo(array $chiamata): string
{
    return h((string)json_encode($chiamata, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

function componi_url(array $chiamata): string
{
    $percorso = (string)$chiamata['percorso'];
    if ($percorso === '' || $percorso[0] !== '/') $percorso = '/' . $percorso;
    $url = rtrim((string)$chiamata['base_url'], '/') . '/sessions/' . rawurlencode((string)$chiamata['session_id']) . $percorso;
    $query = ltrim((string)($chiamata['query'] ?? ''), '?');
    if ($query !== '') $url .= '?' . $query;
    return $url;
}

function esegui_chiamata(array $chiamata, string $apiKey): array
{
    $url = componi_url($chiamata);
    $ch = curl_init($url);
    $headers = ['Accept: application/json'];
    if ($apiKey !== '') $headers[] = 'X-API-Key: ' . $apiKey;
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
    ]);
    $body = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $errore = curl_error($ch);
    curl_close($ch);
    $json = null;
    if (is_string($body) && $body !== '') {
        $decoded = json_decode($body, true);
        if (json_last_error() === JSON_ERROR_NONE) $json = $decoded;
    }
    return [
        'url' => $url,
        'status' => $status,
        'body' => is_string($body) ? $body : '',
        'json' => $json,
        'errore' => $errore,
    ];
}

function risposta_pretty(array $esito): string
{
    if ($esito['json'] !== null) {
        return (string)json_encode($esito['json'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
    if ($esito['body'] !== '') return (string)$esito['body'];
    return $esito['errore'] !== '' ? 'Errore di rete: ' . $esito['errore'] : '';
}

function render_esito(?array $esito): string
{
    if ($esito === null) {
        return '<p class="small">Nessuna chiamata eseguita: premi «Esegui chiamata».</p>'
            . '<label>Risposta grezza (JSON)<textarea class="raw" readonly rows="12">(vuota)</textarea></label>';
    }
    $status = (int)$esito['status'];
    $classe = ($status >= 200 && $status < 300) ? 'success' : 'error';
    $riga = $status > 0 ? 'Status HTTP: ' . $status : 'Errore di rete';
    if ($esito['errore'] !== '') $riga .= ' — ' . $esito['errore'];
    return '<p class="' . $classe . '">' . h($riga) . '</p>'
        . '<label>Risposta grezza (JSON)<textarea class="raw" readonly rows="12">' . h(risposta_pretty($esito)) . '</textarea></label>';
}

function render_builder(array $chiamata, ?array $esito, string $action, array $hidden = [], string $prependHtml = ''): string
{
    $url = '';
    try { $url = componi_url($chiamata); } catch (Throwable) {}
    $extra = '';
    foreach ($hidden as $nome => $valore) {
        $extra .= '<input type="hidden" name="' . h((string)$nome) . '" value="' . h((string)$valore) . '">';
    }
    ob_start(); ?>
<section class="card">
  <h2>Componi ed esegui la chiamata API</h2>
  <form method="post" action="<?= h($action) ?>">
    <?= $extra ?>
    <?= $prependHtml ?>
    <div class="call-grid">
      <label>Metodo (GET)<input name="metodo" value="GET" readonly></label>
      <label>Base URL (OPENWA_BASE_URL)<input name="base_url" required value="<?= h((string)$chiamata['base_url']) ?>"></label>
      <label>UUID sessione (OPENWA_SESSION_ID)<input name="session_id" required value="<?= h((string)$chiamata['session_id']) ?>"></label>
      <label>Percorso<input name="percorso" required placeholder="/groups" value="<?= h((string)$chiamata['percorso']) ?>"></label>
      <label>Parametri query<input name="query" placeholder="limit=1000&amp;offset=0" value="<?= h((string)$chiamata['query']) ?>"></label>
      <label>Header X-API-Key (da OPENWA_API_KEY)<input value="X-API-Key: configurata in .env.lab / config.php" readonly></label>
    </div>
    <p class="small">URL composto: <code><?= h($url) ?></code></p>
    <button type="submit" name="esegui" value="1">Esegui chiamata</button>
  </form>
  <?= render_esito($esito) ?>
</section>
<?php return (string)ob_get_clean();
}

function estrai_gruppi($json): array
{
    if (!is_array($json)) return [];
    if (isset($json['items']) && is_array($json['items'])) return array_values(array_filter($json['items'], 'is_array'));
    if (isset($json['groups']) && is_array($json['groups'])) return array_values(array_filter($json['groups'], 'is_array'));
    if (array_is_list($json)) return array_values(array_filter($json, 'is_array'));
    return [];
}

function estrai_partecipanti($json): array
{
    if (!is_array($json)) return [];
    foreach (['participants', 'members', 'participantList'] as $chiave) {
        if (isset($json[$chiave]) && is_array($json[$chiave])) return array_values(array_filter($json[$chiave], 'is_array'));
    }
    return [];
}

function estrai_messaggi($json): array
{
    if (!is_array($json)) return [];
    if (isset($json['messages']) && is_array($json['messages'])) return array_values(array_filter($json['messages'], 'is_array'));
    if (array_is_list($json)) return array_values(array_filter($json, 'is_array'));
    return [];
}

function tabella_a_campo(array $tabella): string
{
    return h((string)json_encode($tabella, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

function tabella_da_post(): array
{
    $raw = (string)($_POST['tabella'] ?? '');
    if ($raw === '') throw new RuntimeException('Tabella di associazione mancante nel POST.');
    try {
        $tabella = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException) {
        throw new RuntimeException('Tabella di associazione non valida.');
    }
    if (!is_array($tabella) || !array_is_list($tabella)) throw new RuntimeException('Formato tabella non valido.');
    return $tabella;
}

function pseudonimizza_testo(string $testo, array $tabella): string
{
    $nomi = [];
    $telefoni = [];
    $lids = [];
    foreach ($tabella as $riga) {
        if (!is_array($riga)) continue;
        $nome = trim((string)($riga['nome_utente'] ?? ''));
        if ($nome !== '') $nomi[$nome] = (string)$riga['placeholder_utente'];
        $telefono = trim((string)($riga['telefono'] ?? ''));
        $cifreTel = (string)preg_replace('/\D+/', '', $telefono);
        if ($cifreTel !== '' && strlen($cifreTel) >= 6 && preg_match('/^[+\d\s().\-]+$/', $telefono)) $telefoni[$cifreTel] = (string)$riga['placeholder_telefono'];
        $lid = trim((string)($riga['lid'] ?? ''));
        if ($lid !== '' && ctype_digit($lid)) $lids[$lid] = (string)$riga['placeholder_lid'];
    }
    $risultato = preg_replace_callback('/(?<![\d+])(\+?\d[\d\s().\-]{3,}\d)(?!\d)/u', function (array $m) use ($telefoni, $lids): string {
        $grezzo = $m[1];
        $cifre = (string)preg_replace('/\D+/', '', $grezzo);
        if (isset($lids[$grezzo])) return $lids[$grezzo];
        if (isset($telefoni[$cifre]) && preg_match('/^[+\d\s().\-]+$/', $grezzo)) return $telefoni[$cifre];
        return $m[0];
    }, $testo) ?? $testo;
    if ($nomi) {
        uksort($nomi, fn(string $a, string $b): int => strlen($b) <=> strlen($a));
        $pattern = '/@(' . implode('|', array_map(fn(string $n): string => preg_quote($n, '/'), array_keys($nomi))) . ')/iu';
        $risultato = preg_replace_callback($pattern, function (array $m) use ($nomi): string {
            foreach ($nomi as $nome => $placeholder) {
                if (strcasecmp($nome, $m[1]) === 0) return '@' . $placeholder;
            }
            return $m[0];
        }, $risultato) ?? $risultato;
    }
    return $risultato;
}

function ripristina_testo(string $testo, array $tabella): string
{
    $mappa = [];
    foreach ($tabella as $riga) {
        if (!is_array($riga)) continue;
        foreach ([
            'placeholder_utente' => 'nome_utente',
            'placeholder_telefono' => 'telefono',
            'placeholder_lid' => 'lid',
        ] as $campoPlaceholder => $campoValore) {
            $placeholder = trim((string)($riga[$campoPlaceholder] ?? ''));
            $valore = trim((string)($riga[$campoValore] ?? ''));
            if ($placeholder !== '' && $valore !== '') $mappa[$placeholder] = $valore;
        }
    }
    uksort($mappa, fn(string $a, string $b): int => strlen($b) <=> strlen($a));
    return strtr($testo, $mappa);
}

function trova_riga(array $tabella, array $messaggio): ?array
{
    if (!empty($messaggio['fromMe'])) return null;
    $ids = [trim((string)($messaggio['author'] ?? '')), trim((string)($messaggio['from'] ?? ''))];
    foreach ($ids as $id) {
        if ($id === '' || str_contains($id, '@g.us')) continue;
        foreach ($tabella as $riga) {
            if (!is_array($riga)) continue;
            if ((string)($riga['jid'] ?? '') === $id) return $riga;
            if (str_ends_with($id, '@lid')) {
                $lid = (string)strstr($id, '@', true);
                if ((string)($riga['lid'] ?? '') === $lid) return $riga;
            }
            if (str_ends_with($id, '@c.us') || str_ends_with($id, '@s.whatsapp.net')) {
                $cifre = (string)preg_replace('/\D+/', '', (string)strstr($id, '@', true));
                $telRiga = (string)preg_replace('/\D+/', '', (string)($riga['telefono'] ?? ''));
                if ($cifre !== '' && $telRiga !== '' && $cifre === $telRiga) return $riga;
            }
        }
    }
    return null;
}

function etichetta_riga(?array $riga): string
{
    if ($riga === null) return '<utente non mappato>';
    $parti = [];
    if (trim((string)($riga['nome_utente'] ?? '')) !== '' && trim((string)($riga['placeholder_utente'] ?? '')) !== '') $parti[] = (string)$riga['placeholder_utente'];
    if (trim((string)($riga['telefono'] ?? '')) !== '' && trim((string)($riga['placeholder_telefono'] ?? '')) !== '') $parti[] = (string)$riga['placeholder_telefono'];
    if (trim((string)($riga['lid'] ?? '')) !== '' && trim((string)($riga['placeholder_lid'] ?? '')) !== '') $parti[] = (string)$riga['placeholder_lid'];
    return $parti ? implode(' · ', $parti) : '<utente non mappato>';
}

function guardia_autenticazione(): void
{
    if (empty($_SESSION['autenticato'])) {
        ?><!doctype html><html lang="it"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>Accesso richiesto</title><link rel="stylesheet" href="stile.css"></head><body><main><section><p class="error">Sessione non autenticata.</p><form method="post" action="index.php"><button type="submit">Torna all'accesso</button></form></section></main></body></html><?php
        exit;
    }
}

function pagina_errore(string $messaggio, string $azione = 'index.php'): never
{
    ?><!doctype html><html lang="it"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>Errore</title><link rel="stylesheet" href="stile.css"></head><body><main><section><p class="error"><?= h($messaggio) ?></p><form method="post" action="<?= h($azione) ?>"><button type="submit">Indietro</button></form></section></main></body></html><?php
    exit;
}

function genera_placeholder_random(string $prefisso, array &$usati): string
{
    do {
        $valore = '{{' . $prefisso . '_' . strtoupper(bin2hex(random_bytes(8))) . '}}';
    } while (isset($usati[$valore]));
    $usati[$valore] = true;
    return $valore;
}
