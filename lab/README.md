# Lab — mini-app PHP a 5 pagine con compositore di chiamate API

Questa cartella contiene le 5 pagine PHP collegate da form POST classici e un compose che le avvia insieme a OpenWA (dalla repo OpenWA in cui si trova).

## Avvio rapido con Docker Compose

1. Crea il file dei segreti locali (ignorato da Git):

```powershell
Copy-Item lab\.env.lab.example lab\.env.lab
```

2. Avvia OpenWA (servizio `openwa` di `docker-compose.dev.yml`) e la lab:

```powershell
docker compose -f docker-compose.dev.yml -f docker-compose.lab.yml up -d --build
```

3. Apri il dashboard OpenWA su `http://127.0.0.1:2785`, crea una sessione WhatsApp (account di prova), collega il QR, crea una API key **Viewer** (`OPENWA_API_KEY`) limitata alla sessione e copia UUID sessione (`OPENWA_SESSION_ID`) e chiave in `lab/.env.lab`.
4. Ricrea solo il servizio lab:

```powershell
docker compose -f docker-compose.dev.yml -f docker-compose.lab.yml up -d --force-recreate lab
```

5. Apri `http://127.0.0.1:8080/index.php`.

## Avvio senza Docker per la lab

Copia `lab/config.example.php` in `lab/config.php`, inserisci password locale (`APP_PASSWORD`), `OPENWA_BASE_URL` (es. `http://localhost:2785/api`), UUID sessione (`OPENWA_SESSION_ID`) e chiave Viewer (`OPENWA_API_KEY`), poi dalla cartella `lab/`:

```powershell
php -S 127.0.0.1:8080
```

## Flusso e chiamate API

| Pagina | File | Chiamata composta/passata | Dati grezzi |
| --- | --- | --- | --- |
| 1 | `index.php` | `GET /sessions/{UUID}/groups?limit=1000&offset=0` | `<textarea>` risposta JSON |
| 2 | `gruppi.php` | riceve chiamata gruppi; passa `GET /sessions/{UUID}/groups/{groupId}` | `<textarea>` risposta JSON |
| 3 | `contatti.php` | riceve dettagli gruppo; passa `GET /sessions/{UUID}/messages/{groupId}/history?limit=50` | `<textarea>` risposta JSON + tabella placeholder |
| 4 | `chat.php` | riceve chiamata messaggi; passa tabella, testo e chiamata a `ripristina.php` | `<textarea>` risposta JSON + chat pseudonimizzata |
| 5 | `ripristina.php` | riesegue la chiamata messaggi ricevuta per mostrare il grezzo | `<textarea>` risposta JSON + testo ripristinato |

- Ogni pagina contiene i campi **Metodo (GET)**, **Base URL** (`OPENWA_BASE_URL`), **UUID sessione** (`OPENWA_SESSION_ID`), **Percorso**, **Parametri query**; l'header `X-API-Key` viene aggiunto lato server da `OPENWA_API_KEY` e non finisce nel HTML.
- La chiamata funzionante viaggia nei form tra le pagine nel campo hidden `chiamata` (JSON); la tabella di associazione viaggia nel campo hidden `tabella`.
- Sono ammesse solo chiamate `GET`: nessun messaggio viene inviato e nessun dato viene salvato su disco.
- In pagina 4, se `history` non è disponibile (es. 501 su Baileys), modifica i campi: percorso `/messages`, query `chatId=<groupId>&limit=50&offset=0&inlineMedia=false` e riesegui.
- `config.php` e `.env.lab` contengono segreti locali e sono in `.gitignore`.
