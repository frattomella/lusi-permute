# Risoluzione problemi e checklist qualità

## Il modulo non compare

- Verificare che il plugin sia attivo.
- Usare esattamente `[lusi_permuta]`.
- Svuotare cache pagina/minificazione e controllare la console JavaScript.

## Upload non riuscito

- Verificare scrittura di `wp-content/uploads`.
- Controllare `upload_max_filesize`, `post_max_size` e il limite del plugin.
- GD/Imagick è consigliato per ridimensionare le immagini.
- HEIC richiede supporto del server; in assenza di supporto usare JPEG/WebP.

## Email non ricevuta

- Eseguire il test da **Lusi Permute → Email**.
- Controllare log del plugin SMTP, cartella spam e DNS SPF/DKIM/DMARC.
- Usare un mittente appartenente al dominio del sito.
- Aprire la card **Notifiche** della richiesta per vedere tentativi, ultimo errore e prossimo retry.
- Controllare in **Stato sistema** destinatario effettivo, plugin SMTP rilevato e ultimo errore `wp_mail_failed`.

La richiesta non viene eliminata se email o WhatsApp falliscono. Dopo quattro tentativi la notifica passa a **Da verificare** ed è reinviabile manualmente.

## Aggiornamento non rilevato

- Verificare che la release non sia draft/prerelease.
- Verificare il tag semantico e l'asset esatto `lusi-permute.zip`.
- Svuotare la cache da **Stato sistema**.
- Controllare che il server possa raggiungere `api.github.com`.

## Checklist prima di una release

- Lint di tutti i file PHP e controllo sintassi JavaScript.
- Invio completo del wizard con avanti/indietro e ripristino bozza.
- Test viewport 320, 360, 375, 390, 414, 768, 1024, 1280 e 1440 px.
- Test JPEG, PNG, WebP, HEIC se supportato, PDF, file invalido e file troppo grande.
- Controllo salvataggio database, allegati, email, WhatsApp e PDF.
- Controllo dashboard, filtri, CSV, stati, assegnazione, note e valutazione.
- Test nonce, capability, XSS, SQL injection, upload pericoloso, rate limit e duplicati.
- Installazione dello ZIP su WordPress pulito e aggiornamento dalla versione precedente.
- Verifica commit, tag, release pubblica, asset scaricabile e updater WordPress.
