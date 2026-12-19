<?php
declare(strict_types=1);
require_once __DIR__ . '/funzioni.php';
session_start();
guardia_autenticazione();

$config = carica_config();
try {
    $chiamata = chiamata_da_post();
} catch (Throwable $e) {
    pagina_errore($e->getMessage(), 'gruppi.php');
}
$group_id = trim((string)($_POST['group_id'] ?? ''));
if ($group_id === '' && preg_match('#^/groups/([^/?]+)#', (string)$chiamata['percorso'], $mm)) {
    $group_id = rawurldecode($mm[1]);
}
if ($group_id === '') pagina_errore('Gruppo mancante.', 'gruppi.php');

$metodo = (string)($_POST['metodo'] ?? 'contatore');
if (!in_array($metodo, ['contatore', 'hash', 'random'], true)) $metodo = 'contatore';

$esito = esegui_chiamata($chiamata, (string)$config['OPENWA_API_KEY']);
$partecipanti = ($esito['status'] >= 200 && $esito['status'] < 300) ? estrai_partecipanti($esito['json']) : [];
$righe = [];

if ($partecipanti) {
    $chiamataBase = [
        'metodo' => 'GET',
        'base_url' => $chiamata['base_url'],
        'session_id' => $chiamata['session_id'],
        'percorso' => '',
        'query' => '',
    ];
    $lidCandidati = [];
    foreach ($partecipanti as $p) {
        $jid = (string)($p['id'] ?? '');
        if (str_ends_with($jid, '@lid')) $lidCandidati[] = (string)strstr($jid, '@', true);
    }
    $storicoCall = $chiamataBase;
    $storicoCall['percorso'] = '/messages/' . rawurlencode($group_id) . '/history';
    $storicoCall['query'] = 'limit=100';
    $storicoEsito = esegui_chiamata(normalizza_chiamata($storicoCall), (string)$config['OPENWA_API_KEY']);
    $messaggi = ($storicoEsito['status'] >= 200 && $storicoEsito['status'] < 300) ? estrai_messaggi($storicoEsito['json']) : [];
    foreach ($messaggi as $m) {
        $author = (string)($m['author'] ?? '');
        if (str_ends_with($author, '@lid')) $lidCandidati[] = (string)strstr($author, '@', true);
        if (preg_match_all('/@(\d{10,})/', (string)($m['body'] ?? ''), $mentions)) {
            foreach ($mentions[1] as $lid) $lidCandidati[] = $lid;
        }
    }
    $lidCandidati = array_values(array_unique($lidCandidati));
    $lidTelefono = [];
    foreach ($lidCandidati as $lid) {
        $telefonoCall = $chiamataBase;
        $telefonoCall['percorso'] = '/contacts/' . rawurlencode($lid . '@lid') . '/phone';
        $telefonoCall['query'] = '';
        $telefonoEsito = esegui_chiamata(normalizza_chiamata($telefonoCall), (string)$config['OPENWA_API_KEY']);
        $telefono = (string)preg_replace('/\D+/', '', (string)($telefonoEsito['json']['phone'] ?? ''));
        if ($telefono !== '') $lidTelefono[$lid] = $telefono;
    }

    $usati = [];
    $indice = 0;
    foreach ($partecipanti as $p) {
        $jid = (string)($p['id'] ?? '');
        if ($jid === '') continue;
        $contattoCall = $chiamataBase;
        $contattoCall['percorso'] = '/contacts/' . rawurlencode($jid);
        $contattoCall['query'] = '';
        $contattoEsito = esegui_chiamata(normalizza_chiamata($contattoCall), (string)$config['OPENWA_API_KEY']);
        $contatto = ($contattoEsito['status'] >= 200 && $contattoEsito['status'] < 300 && is_array($contattoEsito['json'])) ? $contattoEsito['json'] : [];
        $nome = trim((string)($contatto['pushName'] ?? $contatto['name'] ?? $p['name'] ?? ''));
        $telefono = trim((string)($p['number'] ?? $contatto['number'] ?? $contatto['phone'] ?? ''));
        $telefonoCifre = (string)preg_replace('/\D+/', '', $telefono);
        $lid = '';
        if (str_ends_with($jid, '@lid')) {
            $lid = (string)strstr($jid, '@', true);
        } elseif ($telefonoCifre !== '') {
            foreach ($lidTelefono as $lidValore => $telefonoLid) {
                if ($telefonoLid === $telefonoCifre) { $lid = (string)$lidValore; break; }
            }
        }
        $indice++;
        if ($metodo === 'contatore') {
            $pu = '{{U_' . sprintf('%04d', $indice) . '}}';
            $pt = '{{T_' . sprintf('%04d', $indice) . '}}';
            $pl = '{{L_' . sprintf('%04d', $indice) . '}}';
        } elseif ($metodo === 'hash') {
            $pu = '{{U_' . strtoupper(substr(hash('sha256', 'U|' . $jid), 0, 16)) . '}}';
            $pt = '{{T_' . strtoupper(substr(hash('sha256', 'T|' . $jid), 0, 16)) . '}}';
            $pl = '{{L_' . strtoupper(substr(hash('sha256', 'L|' . $jid), 0, 16)) . '}}';
        } else {
            $pu = genera_placeholder_random('U', $usati);
            $pt = genera_placeholder_random('T', $usati);
            $pl = genera_placeholder_random('L', $usati);
        }
        $righe[] = [
            'jid' => $jid,
            'nome_utente' => $nome,
            'telefono' => $telefono,
            'lid' => $lid,
            'placeholder_utente' => $pu,
            'placeholder_telefono' => $pt,
            'placeholder_lid' => $pl,
        ];
    }
}

$chiamataTabella = (string)json_encode($chiamata, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$chiamataMessaggi = normalizza_chiamata([
    'metodo' => 'GET',
    'base_url' => $chiamata['base_url'],
    'session_id' => $chiamata['session_id'],
    'percorso' => '/messages/' . rawurlencode($group_id) . '/history',
    'query' => 'limit=50',
]);
$chiamataGruppi = chiamata_predefinita($config, '/groups', 'limit=1000&offset=0');
?><!doctype html>
<html lang="it">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>3. Contatti e tabella</title><link rel="stylesheet" href="stile.css"></head>
<body>
<main>
  <header><strong>3. Contatti e tabella</strong><span class="small">contatti.php</span></header>
  <h1>Contatti e pseudonimizzazione</h1>
  <p class="small">Gruppo: <code><?= h($group_id) ?></code></p>
  <?= render_builder($chiamata, $esito, 'contatti.php', ['group_id' => $group_id, 'metodo' => $metodo]) ?>

  <section class="card">
    <h2>Rigenera la tabella</h2>
    <p class="notice">Il metodo iniziale è <strong>M1 contatore</strong>: cambia metodo nella tendina e premi <strong>Rigenera tabella</strong> per vedere che cosa cambia nei placeholder e ragiona su quale metodo sia il migliore.</p>
    <form method="post" action="contatti.php">
      <input type="hidden" name="group_id" value="<?= h($group_id) ?>">
      <input type="hidden" name="chiamata" value="<?= chiamata_a_campo($chiamata) ?>">
      <label>Metodo placeholder
        <select name="metodo">
          <option value="contatore"<?= $metodo === 'contatore' ? ' selected' : '' ?>>M1 contatore (iniziale)</option>
          <option value="hash"<?= $metodo === 'hash' ? ' selected' : '' ?>>M2 hash deterministico</option>
          <option value="random"<?= $metodo === 'random' ? ' selected' : '' ?>>M3 random_bytes</option>
        </select>
      </label>
      <button type="submit" name="rigenera" value="1" class="secondary">Rigenera tabella</button>
    </form>
    <div class="scroll">
      <table>
        <thead><tr><th>Nome utente</th><th>Telefono</th><th>LID</th><th>Placeholder utente</th><th>Placeholder telefono</th><th>Placeholder LID</th></tr></thead>
        <tbody>
          <?php foreach ($righe as $r): ?>
          <tr>
            <td><?= h($r['nome_utente'] !== '' ? $r['nome_utente'] : '(non disponibile)') ?></td>
            <td><?= h($r['telefono'] !== '' ? $r['telefono'] : '(non disponibile)') ?></td>
            <td><?= h($r['lid'] !== '' ? $r['lid'] : '(non disponibile)') ?></td>
            <td><code><?= h($r['placeholder_utente']) ?></code></td>
            <td><code><?= h($r['placeholder_telefono']) ?></code></td>
            <td><code><?= h($r['placeholder_lid']) ?></code></td>
          </tr>
          <?php endforeach; ?>
          <?php if (!$righe): ?><tr><td colspan="6">Nessun partecipante disponibile (controlla la chiamata dettagli gruppo).</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>

  <section class="card">
    <h2>Passa alla pagina 4</h2>
    <form method="post" action="chat.php">
      <input type="hidden" name="group_id" value="<?= h($group_id) ?>">
      <input type="hidden" name="tabella" value="<?= tabella_a_campo($righe) ?>">
      <input type="hidden" name="chiamata" value="<?= chiamata_a_campo($chiamataMessaggi) ?>">
      <button type="submit">Vai alla chat</button>
    </form>
    <form method="post" action="gruppi.php">
      <input type="hidden" name="chiamata" value="<?= chiamata_a_campo($chiamataGruppi) ?>">
      <button type="submit" class="secondary">Cambia gruppo</button>
    </form>
    <p class="small">Passaggio pagina: hidden <code>chiamata</code> = GET history messaggi; hidden <code>tabella</code> = mapping JSON.</p>
  </section>
  <footer><p class="small">I dati grezzi della chiamata sono nella casella «Risposta grezza (JSON)» in alto.</p></footer>
</main>
</body>
</html>
