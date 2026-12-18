<?php
declare(strict_types=1);
require_once __DIR__ . '/funzioni.php';
session_start();
guardia_autenticazione();

$config = carica_config();
$errore = '';
$chiamata = chiamata_predefinita($config, '/groups', 'limit=1000&offset=0');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $chiamata = isset($_POST['percorso']) ? normalizza_chiamata($_POST) : chiamata_da_post();
    } catch (Throwable $e) {
        $errore = $e->getMessage();
    }
}
$esito = $errore === '' ? esegui_chiamata($chiamata, (string)$config['OPENWA_API_KEY']) : null;
$gruppi = ($esito !== null && $esito['status'] >= 200 && $esito['status'] < 300) ? estrai_gruppi($esito['json']) : [];
?><!doctype html>
<html lang="it">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>2. Elenco gruppi</title><link rel="stylesheet" href="stile.css"></head>
<body>
<main>
  <header><strong>2. Elenco gruppi</strong><span class="small">gruppi.php</span></header>
  <h1>Elenco gruppi e selezione</h1>
  <?php if ($errore !== ''): ?><p class="error"><?= h($errore) ?></p><?php endif; ?>
  <?= render_builder($chiamata, $esito, 'gruppi.php') ?>
  <section class="card">
    <h2>Scegli un gruppo per la pagina 3</h2>
    <?php if (!$gruppi): ?>
      <p class="notice">Nessun gruppo disponibile: controlla UUID, chiave o endpoint e riesegui la chiamata.</p>
    <?php else: ?>
      <?php foreach ($gruppi as $g):
        $gid = (string)($g['id'] ?? $g['groupId'] ?? '');
        if ($gid === '') continue;
        $nome = (string)($g['name'] ?? $g['subject'] ?? '');
        $prossima = normalizza_chiamata([
            'metodo' => 'GET',
            'base_url' => $chiamata['base_url'],
            'session_id' => $chiamata['session_id'],
            'percorso' => '/groups/' . rawurlencode($gid),
            'query' => '',
        ]);
      ?>
      <div class="list-row">
        <div><strong><?= h($nome !== '' ? $nome : '(senza nome)') ?></strong><br><code><?= h($gid) ?></code></div>
        <form method="post" action="contatti.php">
          <input type="hidden" name="group_id" value="<?= h($gid) ?>">
          <input type="hidden" name="chiamata" value="<?= chiamata_a_campo($prossima) ?>">
          <button type="submit">Scegli questo gruppo</button>
        </form>
      </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </section>
  <form method="post" action="index.php"><button type="submit" class="secondary">Torna all'accesso</button></form>
  <footer><p class="small">Passaggio pagina: hidden <code>chiamata</code> = GET dettagli gruppo</p></footer>
</main>
</body>
</html>
