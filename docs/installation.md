# Installazione e prima configurazione

1. Verificare WordPress 6.4+, PHP 7.4+ e scrittura nella directory upload.
2. Installare `lusi-permute.zip` da **Plugin → Aggiungi plugin → Carica plugin**.
3. Attivare il plugin. L'attivazione crea le tabelle e assegna le capability all'amministratore.
4. Configurare **Impostazioni**, **Campi modulo**, **Aspetto**, **Email**, **WhatsApp** e **Privacy e sicurezza**.
5. Creare una pagina e inserire `[lusi_permuta]`.
6. Inviare una richiesta di prova, verificare dashboard, allegati, email, PDF e WhatsApp.

Per l'uso della fotocamera da smartphone pubblicare la pagina in HTTPS. Se gli upload falliscono, confrontare il limite configurato nel plugin con `upload_max_filesize` e `post_max_size` di PHP.

