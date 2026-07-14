=== Lusi Permute ===
Contributors: frattomella
Tags: permuta, valutazione auto, concessionario, veicoli, lead
Requires at least: 6.4
Tested up to: 7.0
Requires PHP: 7.4
Stable tag: 1.0.0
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
* email tramite wp_mail e link WhatsApp;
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

No. La versione iniziale usa link `wa.me`. I campi Business API sono predisposti ma non attivi.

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

= 1.0.0 =
* Prima release stabile.
* Wizard pubblico, upload, database, dashboard, email, WhatsApp, PDF, privacy e updater GitHub.

== Upgrade Notice ==

= 1.0.0 =
Prima release stabile.
