<?php
declare(strict_types=1);
require_once __DIR__ . '/funzioni.php';
session_start();
guardia_autenticazione();

$config = carica_config();
try {
    $chiamata = chiamata_da_post();
    $tabella = tabella_da_post();
} catch (Throwable $e) {
    pagina_errore($e->getMessage(), 'contatti.php');
}
$group_id = trim((string)($_POST['group_id'] ?? ''));
$esito = esegui_chiamata($chiamata, (string)$config['OPENWA_API_KEY']);
$messaggi = ($esito['status'] >= 200 && $esito['status'] < 300) ? estrai_messaggi($esito['json']) : [];
$tabellaJson = (string)json_encode($tabella, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$limiteRichiesto = null;
if (preg_match('/(?:^|&)limit=(\d+)/', (string)$chiamata['query'], $mm)) $limiteRichiesto = (int)$mm[1];
$fallbackLimit = $limiteRichiesto !== null && $limiteRichiesto > 0 ? $limiteRichiesto : 50;
$fallbackQuery = 'chatId=' . rawurlencode($group_id !== '' ? $group_id : '<groupId>') . '&limit=' . $fallbackLimit . '&offset=0&inlineMedia=false';
$limiteOltreSenzaDeep = $limiteRichiesto !== null && $limiteRichiesto > 100 && stripos((string)$chiamata['query'], 'deep=true') === false;
$chiamataGruppi = chiamata_predefinita($config, '/groups', 'limit=1000&offset=0');
?><!doctype html>
<html lang="it">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>4. Chat pseudonimizzata</title><link rel="stylesheet" href="stile.css"></head>
<body>
<main>
  <header><strong>4. Chat</strong><span class="small">chat.php</span></header>
  <h1>Chat di gruppo pseudonimizzata</h1>
  <?= render_builder($chiamata, $esito, 'chat.php', ['tabella' => $tabellaJson, 'group_id' => $group_id]) ?>

  <section class="card">
    <h2>Messaggi</h2>
    <p class="small">Messaggi restituiti da OpenWA: <strong><?= count($messaggi) ?></strong><?= $limiteRichiesto !== null ? ' (limite richiesto nella query: <strong>' . (int)$limiteRichiesto . '</strong>)' : '' ?>.</p>
    <?php if ($limiteOltreSenzaDeep): ?>
    <p class="notice">Hai richiesto più di 100 messaggi senza <code>deep=true</code>: OpenWA limita la richiesta a 100. Per oltre 100 usa nella query anche <code>deep=true</code> (massimo 2000).</p>
    <?php endif; ?>
    <p class="small">La rotta <code>history</code> restituisce solo i messaggi che OpenWA riesce a recuperare dal client WhatsApp: se aumenti il limite ma il numero resta uguale, quel gruppo non ha altri messaggi recuperabili con questa chiamata.</p>
    <p class="small">Se la rotta <code>history</code> non è disponibile, imposta <strong>Percorso</strong> <code>/messages</code> e <strong>Parametri query</strong> <code><?= h($fallbackQuery) ?></code> (stesso limit dei campi), poi premi <strong>Esegui chiamata</strong>: l'URL composto si aggiorna di conseguenza.</p>
    <div class="wa-chat">
      <?php foreach ($messaggi as $m):
        $out = !empty($m['fromMe']);
        $riga = trova_riga($tabella, $m);
        $mittente = $out ? 'Tu' : etichetta_riga($riga);
        $corpo = (string)($m['body'] ?? '');
        if (trim($corpo) === '') {
            $tipo = trim((string)($m['type'] ?? ''));
            $corpo = $tipo !== '' ? '[' . $tipo . ']' : '[messaggio senza testo]';
        } else {
            $corpo = pseudonimizza_testo($corpo, $tabella);
        }
        $ts = isset($m['timestamp']) && is_numeric($m['timestamp']) ? (int)$m['timestamp'] : null;
      ?>
      <div class="wa-msg <?= $out ? 'wa-out' : 'wa-in' ?>">
        <span class="wa-sender"><?= h($mittente) ?></span>
        <p><?= nl2br(h($corpo)) ?></p>
        <?php if ($ts !== null): ?><span class="wa-time"><?= h(date('d/m H:i', $ts)) ?></span><?php endif; ?>
      </div>
      <?php endforeach; ?>
      <?php if (!$messaggi): ?><p class="small">Nessun messaggio disponibile: controlla la chiamata e la risposta grezza in alto.</p><?php endif; ?>
    </div>
    <form method="post" action="gruppi.php">
      <input type="hidden" name="chiamata" value="<?= chiamata_a_campo($chiamataGruppi) ?>">
      <button type="submit" class="secondary">Torna indietro e scegli un altro gruppo</button>
    </form>
  </section>

  <section class="card">
    <h2>Passa alla pagina 5</h2>
    <form method="post" action="ripristina.php">
      <input type="hidden" name="tabella" value="<?= tabella_a_campo($tabella) ?>">
      <input type="hidden" name="chiamata" value="<?= chiamata_a_campo($chiamata) ?>">
      <label>Testo con i placeholder da ripristinare
        <textarea name="testo" rows="6" placeholder="Ciao @{{U_...}}, scrivimi a {{T_...}}"><?= h((string)($_POST['testo'] ?? '')) ?></textarea>
      </label>
      <button type="submit">Ripristina testo</button>
    </form>
    <p class="small">Passaggio pagina: hidden <code>tabella</code> + <code>testo</code> + <code>chiamata</code>.</p>
  </section>
  <?php if ($group_id !== ''): ?>
  <form method="post" action="contatti.php">
    <input type="hidden" name="group_id" value="<?= h($group_id) ?>">
    <input type="hidden" name="chiamata" value="<?= chiamata_a_campo(normalizza_chiamata(['base_url' => $chiamata['base_url'], 'session_id' => $chiamata['session_id'], 'percorso' => '/groups/' . rawurlencode($group_id), 'query' => ''])) ?>">
    <button type="submit" class="secondary">Torna ai contatti</button>
  </form>
  <?php endif; ?>
  <footer><p class="small">I messaggi non vengono salvati: restano nella risposta della pagina.</p></footer>
</main>
</body>
</html>
