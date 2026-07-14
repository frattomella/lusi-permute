# Guida email

Lusi Permute usa l'API `wp_mail()` e resta compatibile con WP Mail SMTP, Post SMTP, FluentSMTP e con il trasporto configurato dal provider.

1. Configurare SMTP a livello WordPress o hosting.
2. Aprire **Lusi Permute → Email**.
3. Impostare destinatario, mittente, Reply-To, oggetti e testi. Il mittente deve appartenere al dominio del sito; l'email cliente viene usata come `Reply-To`, non come `From`.
4. Abilitare la copia cliente e il PDF soltanto se necessari.
5. Salvare e usare **Invia email di test**.

Un esito positivo indica che WordPress ha accettato il messaggio, non garantisce la consegna. Per questo la dashboard usa “Inviata a WordPress” e non “Consegnata”. Controllare log SMTP, SPF, DKIM e DMARC del dominio. Non inserire password Gmail nel plugin.

Ogni tentativo è registrato nella tabella notifiche e nella cronologia della pratica. In caso di errore il plugin conserva la richiesta e pianifica tentativi dopo 5 minuti, 30 minuti e 2 ore. Dalla scheda richiesta è possibile reinviare separatamente l'email concessionario o cliente.

## Causa corretta nella 1.0.1

La 1.0.0 passava a `wp_mail()` destinatari e header non completamente validati, poteva usare un `From` non coerente con il dominio, ignorava i dettagli di `wp_mail_failed` e non conservava l'esito oltre a un booleano. La 1.0.1 centralizza le impostazioni, valida destinatari/CC/BCC, applica un fallback esplicito, intercetta gli errori e separa il salvataggio della richiesta dall'elaborazione delle notifiche.

Placeholder disponibili nei testi: `{request_code}`, `{customer_name}`, `{customer_surname}`, `{customer_phone}`, `{vehicle_brand}`, `{vehicle_model}`, `{vehicle_year}`, `{mileage}`, `{request_type}`, `{request_url}`.
