# Laboratorio: OpenWA + mini-app PHP a 5 pagine

Questa repository unisce **OpenWA** (gateway WhatsApp self-hosted, fork del progetto upstream) e una mini-app PHP di laboratorio nella cartella [`lab/`](lab/). Il laboratorio è pensato per l'aula: si usano un account WhatsApp di prova dedicato, solo chiamate API **GET** di sola lettura e dati di prova.

Il README originale di OpenWA è stato spostato in [`README.openwa.md`](README.openwa.md) e resta la guida di riferimento del gateway (installazione, dashboard, sessioni, API, avvertenze).

## Spiegazione del laboratorio

L'app `lab/` è composta da **5 pagine PHP collegate da form POST classici**:

1. `lab/index.php` — password locale (`APP_PASSWORD`) e composizione della chiamata elenco gruppi;
2. `lab/gruppi.php` — esecuzione della chiamata gruppi, elenco e selezione del gruppo;
3. `lab/contatti.php` — dettagli gruppo, contatti/LID e tabella di pseudonimizzazione;
4. `lab/chat.php` — messaggi del gruppo in stile WhatsApp con placeholder;
5. `lab/ripristina.php` — ripristino del testo con i placeholder tramite la tabella.

In **ogni pagina**:

- ci sono i **campi per comporre la chiamata API** (`Metodo` GET, `Base URL` `OPENWA_BASE_URL`, `UUID sessione` `OPENWA_SESSION_ID`, `Percorso`, `Parametri query`; header `X-API-Key` da `OPENWA_API_KEY` lato server);
- viene mostrato l'**URL composto** e lo **status HTTP**;
- i dati restituiti dall'API sono mostrati **in forma grezza in una casella di testo** (`<textarea readonly>` con JSON o corpo/errore);
- la **chiamata funzionante viene passata alla pagina successiva** in un campo hidden JSON `chiamata`, insieme agli altri dati necessari (es. `group_id`, `tabella` di mapping, `testo`).

La tabella di pseudonimizzazione associa a ogni partecipante tre placeholder distinti per **nome utente, telefono e LID** (`{{U_...}}`, `{{T_...}}`, `{{L_...}}`) generati con tre metodi confrontabili: contatore (M1), hash deterministico (M2), `random_bytes` con controllo unicità (M3).

Nella chat i nomi vengono sostituiti solo dopo `@` (mantenendo la chiocciola), i telefoni sempre (anche formattati), i LID numerici `@<cifre>` sempre con il placeholder LID; i mittenti sconosciuti diventano `<utente non mappato>`. In pagina 5 i placeholder tornano ai valori originali tramite la tabella ricevuta.

L'header `X-API-Key` viene aggiunto lato server da `.env.lab`/`config.php` e **non** viene mai inserito nei campi o negli hidden field. Non viene inviato alcun messaggio e nessun dato viene salvato su disco. Gli hidden field sono visibili nel sorgente HTML: è un limite didattico accettabile solo in laboratorio locale con dati di prova.

Dettagli tecnici del flusso e delle chiamate: [`README-lab.md`](README-lab.md) e [`lab/README.md`](lab/README.md).

## Obiettivi didattici

| ID | Obiettivo | Evidenza |
| --- | --- | --- |
| D1 | Comporre una chiamata API GET di elenco scegliendo base URL (`OPENWA_BASE_URL`), UUID sessione (`OPENWA_SESSION_ID`), percorso e parametri query; eseguirla e leggere status e risposta grezza. | Chiamate funzionanti nelle pagine + quaderno E1. |
| D2 | Passare la chiamata funzionante alla pagina successiva con form POST e hidden JSON `chiamata`, riusandola/modificandola. | Flusso 1→5 con chiamata passata e rieseguita. |
| D3 | Avviare la repo unica OpenWA + lab con il compose e configurare i segreti locali. | Checklist F0, OpenWA healthy, app su 8080. |
| D4 | Mostrare in ogni pagina i campi della chiamata, l'anteprima URL e la risposta grezza in una casella di testo. | 5 pagine con builder + textarea grezza. |
| D5 | Mantenere tabella nome/telefono/LID con placeholder, chat pseudonimizzata e ripristino del testo. | Tabella, chat e testo ripristinato verificati. |
| P1 | Prevedere codice e corpo atteso prima di eseguire e correggere con l'evidenza. | Previsione e correzione in E1. |
| T1 | Usare solo GET, tenere la chiave API lato server, fare escape dell'output e non salvare dati. | Checklist sicurezza ed exit ticket V2. |

## Uso di OpenWA

Prerequisiti: **Docker Desktop** e un **account WhatsApp di prova dedicato** fornito dal docente. Non usare il numero personale: OpenWA è un client non ufficiale e comporta un rischio non nullo di limitazioni dell'account (vedi [`README.openwa.md`](README.openwa.md)).

### 1. Avvio di OpenWA e della lab

```powershell
Copy-Item lab\.env.lab.example lab\.env.lab
docker compose -f docker-compose.dev.yml -f docker-compose.lab.yml up -d --build
```

- OpenWA (servizio `openwa`, container `openwa-api`): dashboard e API su `http://127.0.0.1:2785`.
- Lab (servizio `lab`, container `pseudo-lab-5pagine`): app su `http://127.0.0.1:8080`.

Il servizio `openwa` e la configurazione sono definiti in [`docker-compose.dev.yml`](docker-compose.dev.yml); la lab è aggiunta con [`docker-compose.lab.yml`](docker-compose.lab.yml) e [`lab/Dockerfile`](lab/Dockerfile).

### 2. Ottenere chiavi, sessione e UUID

1. Apri il dashboard OpenWA: `http://127.0.0.1:2785`.
2. Al primo avvio la chiave amministrativa è generata e salvata in `/app/data/.api-key`; recuperala con:
   ```powershell
   docker exec openwa-api cat /app/data/.api-key
   ```
   Non incollarla in chat, screenshot o file condivisi.
3. Accedi alla dashboard, crea una sessione di prova (es. `lab-pseudo`), avviala e scansiona il QR con il numero di prova; attendi lo stato `ready`.
4. Copia l'**UUID sessione** (`OPENWA_SESSION_ID`; dalla dashboard, in alternativa `GET /api/sessions` con la chiave admin).
5. In **API Keys** crea una chiave **Viewer** (`OPENWA_API_KEY`) limitata alla sessione e copiala: è mostrata per intero una sola volta.
6. Inserisci in `lab/.env.lab`:
   ```ini
   APP_PASSWORD=una_password_locale_lunga
   OPENWA_SESSION_ID=uuid-della-sessione
   OPENWA_API_KEY=chiave-viewer-completa
   ```
7. Ricrea solo la lab:
   ```powershell
   docker compose -f docker-compose.dev.yml -f docker-compose.lab.yml up -d --force-recreate lab
   ```
8. Apri `http://127.0.0.1:8080/index.php`.

Controllo rapido del gateway: `curl.exe -sS http://127.0.0.1:2785/api/health/ready`.

Secrets: `lab/.env.lab` e `lab/config.php` sono ignorati da Git. Per un avvio senza Docker della sola lab: copia `lab/config.example.php` in `lab/config.php` con `OPENWA_BASE_URL=http://localhost:2785/api` e avvia `php -S 127.0.0.1:8080` da `lab/`.

### API OpenWA usate dalla lab

Tutte le chiamate sono `GET` e richiedono l'header `X-API-Key` (aggiunto lato server):

- `GET /api/health/ready` — stato del gateway;
- `GET /api/sessions` — elenco sessioni (chiave admin, per ricavare l'UUID);
- `GET /api/sessions/{sessionId}/groups?limit=1000&offset=0` — elenco gruppi;
- `GET /api/sessions/{sessionId}/groups/{groupId}` — dettagli gruppo e partecipanti;
- `GET /api/sessions/{sessionId}/contacts/{contactId}` — nome/numero contatto;
- `GET /api/sessions/{sessionId}/contacts/{lid}@lid/phone` — risoluzione LID→numero;
- `GET /api/sessions/{sessionId}/messages/{groupId}/history?limit=50` — messaggi (cronologia live);
- `GET /api/sessions/{sessionId}/messages?chatId={groupId}&limit=50&offset=0&inlineMedia=false` — fallback messaggi persistiti.

Documentazione API completa: `docs/06-api-specification.md`, `docs/07-api-collection.md`, Swagger su `http://127.0.0.1:2785/api/docs`.

## Utilizzo di YARC per provare le API

**YARC** (Yet Another REST Client) è il client REST per browser usato in aula; va bene anche un client equivalente. Prima di aprire YARC verifica che OpenWA sia attivo (`http://127.0.0.1:2785`), la sessione sia `ready` e di avere l'UUID sessione (`OPENWA_SESSION_ID`) e una API key **Viewer** (`OPENWA_API_KEY`; o chiave admin per `GET /api/sessions`).

### Cosa impostare in YARC

Nella schermata di YARC compila i campi così:

| Campo YARC | Cosa inserire |
| --- | --- |
| **Method / Comando** | `GET` per tutte le chiamate di questa lab (maiuscolo) |
| **URL / URI** | l'URI completo riportato nella tabella sotto, sostituendo `<...>` con UUID, ID gruppo/contatto o LID reali; esempio base: `http://127.0.0.1:2785/api` |
| **Headers** | aggiungi una riga con Key `X-API-Key` e Value `<OPENWA_API_KEY>` (la stessa chiave Viewer salvata in `.env.lab`; tranne per `health/ready` e per `GET /api/sessions` con chiave admin). Non mettere la chiave nell'URI |
| **Body / Payload** | **vuoto / nessuno (None)**: tutte le chiamate sono `GET` e non hanno body |
| **Send** | premi Send e leggi **Status** e **Response body**; confronta con la colonna «Codice e corpo atteso» |

Regole pratiche:

- Copia la chiave dalla dashboard solo in locale e non salvarla in screenshot, chat o file versionati; se usi il client come estensione browser, evita di lasciare la chiave salvata nella cronologia condivisa.
- Se l'UUID o l'ID gruppo/contatto contengono `@` o caratteri speciali, YARC di solito li accetta così come sono; in caso di errore prova la codifica URL (`@` → `%40`).
- Ogni risposta è JSON grezzo; `timestamp` dei messaggi è in secondi epoch.
- `401` = chiave mancante/errata; `403` = chiave non autorizzata alla sessione; `404` = UUID/groupId/contatto errato; `501` sulla rotta `history` = engine non supportato → usa il fallback.

### Chiamate da provare in YARC

| # | Scopo | Method / Comando | URI | Header | Payload | Codice e corpo atteso |
| --- | --- | --- | --- | --- | --- | --- |
| Y0 | Gateway pronto | `GET` | `http://127.0.0.1:2785/api/health/ready` | nessuno | nessuno | `200` oggetto con `status` e `details` |
| Y1a | Elenco sessioni (per trovare l'UUID) | `GET` | `http://127.0.0.1:2785/api/sessions` | `X-API-Key: <CHIAVE_ADMIN>` | nessuno | `200` array di sessioni con `id`, `name`, `status`, ... |
| Y1b | Stato sessione | `GET` | `http://127.0.0.1:2785/api/sessions/<OPENWA_SESSION_ID>` | `X-API-Key: <OPENWA_API_KEY>` | nessuno | `200` oggetto con `id`, `name`, `status` (`ready`), ... |
| Y2 | Elenco gruppi | `GET` | `http://127.0.0.1:2785/api/sessions/<OPENWA_SESSION_ID>/groups?limit=1000&offset=0` | `X-API-Key: <OPENWA_API_KEY>` | nessuno | `200` array di `{ "id": "<...>@g.us", "name": "...", "linkedParentJID": null }` |
| Y3 | Dettagli gruppo e partecipanti | `GET` | `http://127.0.0.1:2785/api/sessions/<OPENWA_SESSION_ID>/groups/<GROUP_ID>` | `X-API-Key: <OPENWA_API_KEY>` | nessuno | `200` oggetto con `id`, `name`, `participants: [{ "id", "number", "isAdmin", "isSuperAdmin" }]` |
| Y4 | Contatto | `GET` | `http://127.0.0.1:2785/api/sessions/<OPENWA_SESSION_ID>/contacts/<CONTACT_ID>` | `X-API-Key: <OPENWA_API_KEY>` | nessuno | `200` `{ "id", "pushName", "number", "isMyContact", "isBlocked" }`; `404` se assente |
| Y5 | Telefono da LID | `GET` | `http://127.0.0.1:2785/api/sessions/<OPENWA_SESSION_ID>/contacts/<LID>@lid/phone` | `X-API-Key: <OPENWA_API_KEY>` | nessuno | `200` `{ "contactId": "<LID>@lid", "phone": "<cifre>" }` oppure `phone: null` |
| Y6 | Messaggi del gruppo (history live) | `GET` | `http://127.0.0.1:2785/api/sessions/<OPENWA_SESSION_ID>/messages/<GROUP_ID>/history?limit=20` | `X-API-Key: <OPENWA_API_KEY>` | nessuno | `200` array di messaggi con `author`, `body`, `timestamp`, `fromMe`, `type`, `contact.pushName`; `501` possibile su Baileys |
| Y7 | Fallback messaggi persistiti | `GET` | `http://127.0.0.1:2785/api/sessions/<OPENWA_SESSION_ID>/messages?chatId=<GROUP_ID>&limit=20&offset=0&inlineMedia=false` | `X-API-Key: <OPENWA_API_KEY>` | nessuno | `200` `{ "messages": [ { "author", "body", "type", "direction", "timestamp", ... } ], "total": N }` |

Esempio completo per Y2 in YARC:

- **Method / Comando:** `GET`
- **URL / URI:** `http://127.0.0.1:2785/api/sessions/<OPENWA_SESSION_ID>/groups?limit=1000&offset=0`
- **Headers:** `X-API-Key` = `<OPENWA_API_KEY>`
- **Body / Payload:** vuoto

Equivalente con `curl.exe` (Windows PowerShell) per confronto:

```powershell
curl.exe -sS -H "X-API-Key: <OPENWA_API_KEY>" "http://127.0.0.1:2785/api/sessions/<OPENWA_SESSION_ID>/groups?limit=1000&offset=0"
```

Suggerimenti per leggere le risposte in YARC:

- In Y6 `author` può essere un `@lid` (es. `134827630194899@lid`) e nel `body` le menzioni possono essere `@<cifre>` (LID numerico): risolvile con Y5 e abbinale al numero in tabella.
- Il campo `contact.pushName` di Y6 può fornire il nome visualizzato quando la tabella lo ha vuoto; il prefisso `~` mostrato da WhatsApp per i contatti non salvati non fa parte del pushName dell'API.
- Non usare mai rotte `POST`/`DELETE` o `send-*` in questa attività: la lab effettua solo letture.

## Struttura della repository

```text
.
├── README.md                # questa guida
├── README.openwa.md         # README originale OpenWA (spostato)
├── README-lab.md            # guida estesa della lab
├── docker-compose.dev.yml   # OpenWA
├── docker-compose.lab.yml   # servizio lab aggiuntivo
├── lab/                     # mini-app PHP a 5 pagine
└── [sorgenti e docs OpenWA]
```

## Guide e riferimenti

- [`README.openwa.md`](README.openwa.md) — guida originale di OpenWA (installazione, dashboard, API, sicurezza, avvertenze).
- [`README-lab.md`](README-lab.md) — guida operativa della mini-app e riferimenti alle guide didattiche.
- [`lab/README.md`](lab/README.md) — dettaglio tecnico di pagine, campi e chiamate.
- [`../materiali/attivita-repo-unica/`](../materiali/attivita-repo-unica/) — materiali didattici nella repository principale:
  - `studenti/01-attivita.md`, `02-quaderno-di-lavoro.md`, `03-supporti.md`, `04-pratica-e-verifica.md`;
  - `docente/01-guida-docente.md`, `02-soluzioni-e-valutazione.md`, `03-fonti-e-allineamento.md`;
  - `00-progetto-approvato.md`, `starter/`.

## Verifiche rapide

```powershell
php -l lab\index.php lab\gruppi.php lab\contatti.php lab\chat.php lab\ripristina.php lab\funzioni.php
docker compose -f docker-compose.dev.yml -f docker-compose.lab.yml config -q
```
