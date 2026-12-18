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
    pagina_errore($e->getMessage(), 'index.php');
}
$testo = (string)($_POST['testo'] ?? '');
$esito = esegui_chiamata($chiamata, (string)$config['OPENWA_API_KEY']);
$risultato = ripristina_testo($testo, $tabella);
$tabellaJson = (string)json_encode($tabella, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
?><!doctype html>
<html lang="it">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>5. Testo ripristinato</title><link rel="stylesheet" href="stile.css"></head>
<body>
<main>
  <header><strong>5. Ripristino</strong><span class="small">ripristina.php</span></header>
  <h1>Testo ripristinato</h1>
  <?= render_builder($chiamata, $esito, 'ripristina.php', ['tabella' => $tabellaJson, 'testo' => $testo]) ?>

  <section class="card">
    <h2>Risultato del ripristino</h2>
    <label>Testo risultante
      <textarea rows="8" readonly><?= h($risultato) ?></textarea>
    </label>
    <p class="small">I placeholder con un valore disponibile tornano al dato originale; placeholder sconosciuti e valori non disponibili restano invariati.</p>
  </section>
  <section class="card">
    <h2>Tabella di mapping ricevuta</h2>
    <label>Tabella JSON (hidden <code>tabella</code>)
      <textarea class="raw" rows="8" readonly><?= h((string)json_encode($tabella, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?></textarea>
    </label>
  </section>
  <form method="post" action="index.php">
    <input type="hidden" name="ricomincia" value="1">
    <button type="submit">Ricomincia</button>
  </form>
  <footer><p class="small">Fine del flusso a 5 pagine: tutti i passaggi sono avvenuti con form POST classici.</p></footer>
</main>
</body>
</html>
