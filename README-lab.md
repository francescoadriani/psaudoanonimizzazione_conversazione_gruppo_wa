# README-lab — OpenWA + mini-app PHP a 5 pagine

La cartella `lab/` aggiunge alla repo OpenWA una mini-app PHP a 5 pagine collegate da form POST classici. Ogni pagina permette di comporre ed eseguire una chiamata GET, mostra la risposta grezza in una casella di testo e passa la chiamata funzionante alla pagina successiva in un campo hidden JSON.

## Avvio

Prerequisiti: Docker Desktop, account WhatsApp di prova dedicato.

1. Copia il file locale dei segreti della lab (ignorato da Git):
   `Copy-Item lab\.env.lab.example lab\.env.lab`
2. Avvia OpenWA e la lab con il compose combinato:
   `docker compose -f docker-compose.dev.yml -f docker-compose.lab.yml up -d --build`
3. Apri `http://127.0.0.1:2785` (dashboard OpenWA), crea la sessione, collega il QR con il numero di prova, crea una API key **Viewer** limitata alla sessione.
4. Inserisci `APP_PASSWORD`, `OPENWA_SESSION_ID` e `OPENWA_API_KEY` in `lab/.env.lab`, poi ricrea la lab:
   `docker compose -f docker-compose.dev.yml -f docker-compose.lab.yml up -d --force-recreate lab`
5. Apri `http://127.0.0.1:8080/index.php`.

Dettagli del flusso, dei campi e delle chiamate API: `lab/README.md`.

Nota: `lab/config.php` e `lab/.env.lab` non vanno committati; la chiave API non viene mai passata nei campi hidden.
