<?php
declare(strict_types=1);
require_once __DIR__ . '/funzioni.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ricomincia'])) {
    $_SESSION = [];
    session_destroy();
    session_start();
}

$errore = '';
$esito = null;
$config = carica_config();
$chiamata = chiamata_predefinita($config, '/groups', 'limit=1000&offset=0');
$autenticato = !empty($_SESSION['autenticato']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $password = (string)($_POST['password'] ?? '');
        if (!$autenticato) {
            if (!hash_equals((string)$config['APP_PASSWORD'], $password)) {
                throw new RuntimeException('Password non corretta.');
            }
            $_SESSION['autenticato'] = true;
            $autenticato = true;
        }
        if (isset($_POST['percorso'])) {
            $chiamata = normalizza_chiamata($_POST);
        } else {
            $chiamata = chiamata_da_post();
        }
        $esito = esegui_chiamata($chiamata, (string)$config['OPENWA_API_KEY']);
    } catch (Throwable $e) {
        $errore = $e->getMessage();
        if (isset($_POST['percorso'])) {
            try { $chiamata = normalizza_chiamata($_POST); } catch (Throwable) {}
        }
    }
}

$prepend = '';
if (!$autenticato) {
    $prepend = '<label>Password locale (APP_PASSWORD)<input type="password" name="password" required autocomplete="current-password"></label>';
}
?><!doctype html>
<html lang="it">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>1. Accesso e chiamata gruppi</title><link rel="stylesheet" href="stile.css"></head>
<body>
<main>
  <header><strong>1. Accesso</strong><span class="small">index.php</span></header>
  <h1>Mini-app OpenWA a 5 pagine</h1>
  <?php if ($errore !== ''): ?><p class="error"><?= h($errore) ?></p><?php endif; ?>
  <p class="notice">Inserisci la password locale (<code>APP_PASSWORD</code>) e osserva la chiamata di elenco gruppi composta con le API della guida. I campi usano le stesse chiavi di <code>.env.lab</code>: <code>OPENWA_BASE_URL</code>, <code>OPENWA_SESSION_ID</code>, <code>OPENWA_API_KEY</code> (lato server). Ogni pagina mostra la risposta grezza e passa la chiamata funzionante alla pagina successiva.</p>
  <?= render_builder($chiamata, $esito, 'index.php', [], $prepend) ?>
  <?php if ($esito !== null && $autenticato): ?>
  <section class="card">
    <h2>Passa alla pagina 2</h2>
    <p class="small">La chiamata funzionante viene passata in un campo hidden JSON; la pagina 2 la userà per caricare l'elenco gruppi.</p>
    <form method="post" action="gruppi.php">
      <input type="hidden" name="chiamata" value="<?= chiamata_a_campo($chiamata) ?>">
      <button type="submit">Continua: elenco gruppi</button>
    </form>
  </section>
  <?php endif; ?>
  <footer><p class="small">Solo uso locale dimostrativo · chiamate GET · nessun invio di messaggi</p></footer>
</main>
</body>
</html>
