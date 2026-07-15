=== Lusi Permute ===
Contributors: frattomella
Tags: permuta, valutazione auto, concessionario, veicoli, lead
Requires at least: 6.4
Tested up to: 7.0
Requires PHP: 7.4
Stable tag: 1.0.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Raccoglie e gestisce richieste di valutazione, vendita e permuta veicoli con un wizard mobile-first.

== Description ==

Lusi Permute offre un modulo pubblico a sei passaggi, upload foto e documenti, salvataggio nel database, dashboard operativa, email, WhatsApp, PDF e strumenti privacy.

Caratteristiche:

* wizard responsive e accessibile;
* shortcode per Gutenberg, editor classico ed Elementor;
* bozza temporanea nel browser;
* upload sicuro con controllo MIME e ridimensionamento;
* dashboard, filtri, CSV, note, attività e valutazione interna;
* email tramite wp_mail con log, retry e reinvio; link WhatsApp o Business API;
* ricevuta PDF cliente;
* ruoli e capability dedicate;
* aggiornamenti da release GitHub pubbliche.

== Installation ==

1. Caricare `lusi-permute.zip` da Plugin > Aggiungi plugin > Carica plugin.
2. Attivare il plugin.
3. Configurare Lusi Permute > Impostazioni.
4. Aggiungere `[lusi_permuta]` a una pagina.

== Frequently Asked Questions ==

= Dove sono conservate le richieste? =

In tabelle dedicate nel database WordPress. Email e WhatsApp sono soltanto canali di notifica e comunicazione.

= Serve un account WhatsApp Business API? =

No. La modalità `wa.me` richiede un clic. Per notifiche automatiche è disponibile una modalità Business API separata e configurabile.

= Il plugin invia direttamente tramite Gmail? =

Usa `wp_mail()`. Configurare SMTP tramite hosting o plugin dedicato; nessuna password Gmail viene salvata dal plugin.

= I dati vengono cancellati alla disinstallazione? =

No, l'impostazione predefinita è Conserva dati. L'amministratore può scegliere di eliminare impostazioni o tutto.

== Screenshots ==

1. Schermata introduttiva del wizard.
2. Caricamento foto ottimizzato per smartphone.
3. Dashboard con metriche e richieste recenti.
4. Scheda pratica e valutazione interna.

== Changelog ==

= 1.0.2 =
* Rimossa dal wizard pubblico l'opzione di sola valutazione.
* Ottimizzato il layout desktop con larghezza fluida, spaziature adattive e due scelte commerciali bilanciate.
* Limitati i nuovi invii ai tipi permuta e vendita, preservando lo storico delle richieste esistenti.

= 1.0.1 =
* Corretto l'invio delle notifiche email per le nuove richieste.
* Aggiunta validazione destinatari, mittente sicuro e gestione di `wp_mail_failed`.
* Distinti i link WhatsApp dall'invio automatico tramite Business API.
* Aggiunti log persistenti, diagnostica, reinvio manuale e retry automatici.

= 1.0.0 =
* Prima release stabile.
* Wizard pubblico, upload, database, dashboard, email, WhatsApp, PDF, privacy e updater GitHub.

== Upgrade Notice ==

= 1.0.2 =
Il wizard propone ora soltanto permuta e vendita e sfrutta meglio lo spazio disponibile sui desktop.

= 1.0.1 =
Aggiornamento critico: rende affidabili e tracciabili email e WhatsApp senza perdere le richieste in caso di errore.

= 1.0.0 =
Prima release stabile.
