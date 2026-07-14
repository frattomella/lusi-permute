# Guida email

Lusi Permute usa l'API `wp_mail()` e resta compatibile con WP Mail SMTP e con il trasporto configurato dal provider.

1. Configurare SMTP a livello WordPress o hosting.
2. Aprire **Lusi Permute → Email**.
3. Impostare destinatario, mittente, Reply-To, oggetti e testi.
4. Abilitare la copia cliente e il PDF soltanto se necessari.
5. Salvare e usare **Invia email di test**.

Un esito positivo indica che WordPress ha accettato il messaggio, non garantisce la consegna. Controllare log SMTP, SPF, DKIM e DMARC del dominio. Non inserire password Gmail nel plugin.

Placeholder disponibili nei testi: `{request_code}`, `{customer_name}`, `{customer_surname}`, `{vehicle_brand}`, `{vehicle_model}`, `{vehicle_year}`, `{mileage}`, `{request_type}`, `{request_url}`.

