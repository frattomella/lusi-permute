# Privacy e sicurezza

Le richieste contengono dati personali. Il titolare deve indicare finalità, base giuridica, destinatari e tempi di conservazione nella propria informativa.

- L'IP non è salvato in chiaro: viene conservato un hash HMAC per rate limiting e audit minimo.
- Gli input sono sanificati e gli output sottoposti a escaping.
- Gli invii richiedono nonce, honeypot e rispettano un limite per origine.
- Gli upload sono controllati per tipo reale, dimensione ed estensione e ricevono nomi casuali.
- I token non sono esportati o registrati.
- La cancellazione automatica è disattivata per impostazione predefinita.
- Le pratiche marcate “conserva dati” sono escluse dalla retention e dalla cancellazione privacy automatica.

Gli strumenti WordPress **Esporta dati personali** e **Cancella dati personali** includono Lusi Permute. Gli allegati vengono rimossi quando una pratica viene cancellata o anonimizzata, salvo conservazione esplicita.

Le URL degli allegati WordPress restano tecnicamente pubbliche ma non enumerabili. Per documentazione altamente riservata configurare regole server, autenticazione o storage privato in base alle politiche aziendali.

