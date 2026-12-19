# README-lab — OpenWA + mini-app PHP a 5 pagine

Questa repository contiene **OpenWA** (fork del progetto upstream) e la cartella `lab/` con una mini-app PHP a 5 pagine collegate da form POST classici. Ogni pagina permette di comporre ed eseguire una chiamata GET (metodo, base URL `OPENWA_BASE_URL`, UUID sessione `OPENWA_SESSION_ID`, percorso, parametri query), mostra la risposta grezza in una casella di testo e passa alla pagina successiva la chiamata funzionante in un campo hidden JSON `chiamata`.

## Prerequisiti

- Docker Desktop con Compose.
- PHP 8.2+ solo se vuoi eseguire la `lab/` senza Docker.
- Account WhatsApp di **prova dedicato** fornito dal docente (non usare numeri personali).
- Porte locali libere: `2785` (OpenWA) e `8080` (lab), entrambe su `127.0.0.1`.

## Guida all'avvio

### 1. Configurare i segreti locali

Copia il modello (il file risultante è ignorato da Git):

```powershell
Copy-Item lab\.env.lab.example lab\.env.lab
```

Dentro `lab/.env.lab` imposta (stesse chiavi usate dalle pagine):

```ini
APP_PASSWORD=una_password_locale_lunga
OPENWA_SESSION_ID=uuid-della-sessione
OPENWA_API_KEY=chiave-viewer-completa
```

`OPENWA_BASE_URL` viene impostato dal compose a `http://openwa:2785/api` (rete interna). Per l'avvio della lab senza Docker, copia `lab/config.example.php` in `lab/config.php` e usa `OPENWA_BASE_URL=http://localhost:2785/api`.

### 2. Avviare OpenWA e la lab

```powershell
docker compose -f docker-compose.dev.yml -f docker-compose.lab.yml up -d --build
docker ps
```

- OpenWA (servizio `openwa`, container `openwa-api`): dashboard e API su `http://127.0.0.1:2785`.
- Lab (servizio `lab`, container `pseudo-lab-5pagine`): app su `http://127.0.0.1:8080`.

### 3. Creare sessione e chiave API in OpenWA

1. Apri `http://127.0.0.1:2785`.
2. Recupera la chiave amministrativa iniziale (se primo avvio): `docker exec openwa-api cat /app/data/.api-key`. Non condividerla.
3. Crea una sessione WhatsApp di prova, collegala con il QR dal numero di prova, attendi lo stato `ready` e copia l'UUID sessione (`OPENWA_SESSION_ID`).
4. In **API Keys** crea una chiave **Viewer** (`OPENWA_API_KEY`) limitata alla sessione e copia la stringa completa solo in `lab/.env.lab`.

### 4. Riavviare la lab con i valori locali

```powershell
docker compose -f docker-compose.dev.yml -f docker-compose.lab.yml up -d --force-recreate lab
```

Apri `http://127.0.0.1:8080/index.php`.

Verifiche rapide:

```powershell
curl.exe -sS http://127.0.0.1:2785/api/health/ready
```

- `lab/.env.lab` e `lab/config.php` non vanno committati.
- La chiave API (`OPENWA_API_KEY`) è aggiunta lato server nell'header `X-API-Key` (`lab/funzioni.php` → `esegui_chiamata`) e non viene mai inserita nei campi o negli hidden field.

## Flusso delle 5 pagine

| Pagina | File | Chiamata composta/eseguita | Passa alla pagina successiva |
| --- | --- | --- | --- |
| 1 | `lab/index.php` | `GET /sessions/{UUID}/groups?limit=1000&offset=0` | hidden `chiamata` = chiamata gruppi |
| 2 | `lab/gruppi.php` | riceve/esegue la chiamata gruppi; per il gruppo scelto prepara `GET /sessions/{UUID}/groups/{groupId}` | hidden `chiamata` + `group_id` |
| 3 | `lab/contatti.php` | riceve/esegue dettagli gruppo; arricchisce contatti/LID; genera tabella con placeholder U/T/L; prepara `GET /messages/{groupId}/history?limit=50` | hidden `tabella` + `chiamata` + `group_id` |
| 4 | `lab/chat.php` | riceve/esegue la chiamata messaggi (history o fallback `/messages?chatId=...&limit=50&offset=0&inlineMedia=false`) | hidden `tabella` + `chiamata` + `testo` |
| 5 | `lab/ripristina.php` | riceve/riesegue la chiamata messaggi per mostrare la risposta grezza | ripristino e form «Ricomincia» |

In ogni pagina sono presenti:

- i **campi della chiamata**: `Metodo` (GET), `Base URL` (`OPENWA_BASE_URL`), `UUID sessione` (`OPENWA_SESSION_ID`), `Percorso`, `Parametri query`; header `X-API-Key` da `OPENWA_API_KEY` lato server;
- l'**anteprima dell'URL composto**;
- `Status HTTP` e `<textarea readonly>` con la **risposta grezza (JSON)**;
- componenti specifici: elenco gruppi, tabella di pseudonimizzazione, chat in stile WhatsApp, textarea per il testo con placeholder.

## Dettagli utili

- **API di supporto in pagina 3**: `contacts/{id}`, `contacts/{lid}@lid/phone`, `messages/{groupId}/history`; se la history non è disponibile (es. 501 su Baileys) in pagina 4 si modificano i campi a `/messages` con query `chatId=<groupId>&limit=50&offset=0&inlineMedia=false`.
- **Tabella di pseudonimizzazione**: colonne `nome_utente`, `telefono`, `lid`, `placeholder_utente`, `placeholder_telefono`, `placeholder_lid`; metodi M1 contatore, M2 hash deterministico, M3 `random_bytes` con controllo unicità.
- **Sostituzioni nel testo**: nomi utente solo dopo `@` (mantenendo `@`, case-insensitive); telefoni sempre, anche formattati; LID numerici `@<cifre>` sempre con placeholder LID; mittenti sconosciuti `<utente non mappato>`; messaggi uscenti `Tu`.
- **Ripristino**: placeholder utente/telefono/LID tornano ai valori originali; valori vuoti e placeholder sconosciuti restano invariati.
- **Sicurezza**: solo chiamate GET; nessun salvataggio di messaggi o tabella su file/DB; output escapato con `h()`; `lab/.env.lab` e `lab/config.php` esclusi da Git.
- **Limite dichiarato**: hidden field `chiamata` e `tabella` sono visibili nel sorgente HTML; adatti solo al laboratorio locale con dati di prova (in produzione servirebbero sessione/database protetto e token CSRF).

## Verifiche e test

```powershell
php -l lab\index.php lab\gruppi.php lab\contatti.php lab\chat.php lab\ripristina.php lab\funzioni.php
docker compose -f docker-compose.dev.yml -f docker-compose.lab.yml config -q
```

Test manuale del flusso: pagina 1 login → elenco gruppi → seleziona gruppo → tabella → chat → textarea con placeholder → testo ripristinato; verificare che in ogni pagina i campi della chiamata, l'anteprima URL e la risposta grezza siano visibili.

## Guide e riferimenti

Riferimenti interni alla repo:

- [`lab/README.md`](lab/README.md) — dettaglio tecnico delle pagine, campi e chiamate.
- [`docker-compose.lab.yml`](docker-compose.lab.yml) e [`docker-compose.dev.yml`](docker-compose.dev.yml) — stack OpenWA + lab.
- Documentazione OpenWA: [`README.openwa.md`](README.openwa.md), `docs/06-api-specification.md`, `docs/07-api-collection.md`.

Guide didattiche dell'attività (nella repository principale `pseudoanonimizzazione-gruppo-wa/materiali/attivita-repo-unica/`):

- [`00-progetto-approvato.md`](../materiali/attivita-repo-unica/00-progetto-approvato.md) — obiettivi, asset, decisioni.
- [`studenti/01-attivita.md`](../materiali/attivita-repo-unica/studenti/01-attivita.md) — scheda attività e fasi.
- [`studenti/02-quaderno-di-lavoro.md`](../materiali/attivita-repo-unica/studenti/02-quaderno-di-lavoro.md) — quaderno.
- [`studenti/03-supporti.md`](../materiali/attivita-repo-unica/studenti/03-supporti.md) — guida operativa, scheda API, helper.
- [`studenti/04-pratica-e-verifica.md`](../materiali/attivita-repo-unica/studenti/04-pratica-e-verifica.md) — verifiche V0–V3.
- [`docente/01-guida-docente.md`](../materiali/attivita-repo-unica/docente/01-guida-docente.md) — regia docente.
- [`docente/02-soluzioni-e-valutazione.md`](../materiali/attivita-repo-unica/docente/02-soluzioni-e-valutazione.md) — soluzioni e rubriche.
- [`docente/03-fonti-e-allineamento.md`](../materiali/attivita-repo-unica/docente/03-fonti-e-allineamento.md) — fonti e allineamento.
- Soluzione di riferimento della lab: `lab/` su questo branch `lab-5-pagine` (commit `8d2c0c6ec`), copiata anche in `materiali/attivita-repo-unica/docente/soluzioni/lab/`.
- Starter studenti: `materiali/attivita-repo-unica/starter/`.
