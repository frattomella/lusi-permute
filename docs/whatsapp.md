# Guida WhatsApp

Lusi Permute distingue due modalità che non devono essere confuse.

## Link WhatsApp

Il link `https://wa.me/` apre una conversazione precompilata sul dispositivo. Non invia messaggi dal server e la dashboard registra soltanto **Link disponibile**.

1. Aprire **Lusi Permute → WhatsApp**.
2. Abilitare WhatsApp e scegliere **Link WhatsApp**.
3. Inserire il numero con prefisso internazionale, ad esempio `+39 333 123 4567`.
4. Personalizzare i messaggi e salvare.
5. Usare **Apri test WhatsApp** e inviare manualmente dalla conversazione aperta.

Il numero viene normalizzato in `393331234567`, senza `+`, spazi, parentesi o trattini. Il testo viene codificato con `rawurlencode()`.

## WhatsApp Business API

Questa modalità esegue una chiamata server reale con `wp_remote_post()` e richiede provider, endpoint (o Phone number ID Meta), numero destinatario, token, template, lingua e timeout. Con provider `meta` viene usato il formato WhatsApp Cloud API; per altri provider il payload è generico e l'endpoint resta configurabile.

Il plugin gestisce timeout, `WP_Error`, risposte HTTP 4xx/5xx, rate limiting e ID messaggio. Il token non compare nei log, negli export o nella UI. Usare **Invia messaggio WhatsApp di test** prima di attivare il flusso automatico.

Placeholder: `{request_code}`, `{customer_name}`, `{customer_surname}`, `{customer_phone}`, `{vehicle_brand}`, `{vehicle_model}`, `{vehicle_year}`, `{mileage}`, `{request_type}`, `{request_url}`.
