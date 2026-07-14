<?php
defined( 'ABSPATH' ) || exit;

$is_compact = 'compact' === $atts['layout'];
$plate_mode = $settings['plate_mode'];
$accident_mode = $settings['accident_mode'];
$city_field = lusi_perm_form_field_setting( 'city', __( 'Comune', 'lusi-permute' ) );
$province_field = lusi_perm_form_field_setting( 'province', __( 'Provincia', 'lusi-permute' ) );
$trim_field = lusi_perm_form_field_setting( 'trim', __( 'Versione / allestimento', 'lusi-permute' ) );
$color_field = lusi_perm_form_field_setting( 'color', __( 'Colore', 'lusi-permute' ) );
$owners_field = lusi_perm_form_field_setting( 'owners', __( 'Numero proprietari', 'lusi-permute' ) );
$engine_field = lusi_perm_form_field_setting( 'engine_size', __( 'Cilindrata', 'lusi-permute' ) );
$power_field = lusi_perm_form_field_setting( 'power_kw', __( 'Potenza kW', 'lusi-permute' ) );
$vin_field = lusi_perm_form_field_setting( 'vin', __( 'Numero di telaio', 'lusi-permute' ) );
$mechanical_field = lusi_perm_form_field_setting( 'mechanical_issues', __( 'Problemi meccanici o spie accese', 'lusi-permute' ) );
$budget_field = lusi_perm_form_field_setting( 'budget', __( 'Budget', 'lusi-permute' ) );
?>
<div
	id="<?php echo esc_attr( $instance_id ); ?>"
	class="lusi-perm-app<?php echo $is_compact ? ' lusi-perm-app--compact' : ''; ?><?php echo empty( $settings['animations'] ) ? ' lusi-perm-app--no-motion' : ''; ?>"
	data-source-page="<?php echo esc_attr( get_the_ID() ); ?>"
	data-source-url="<?php echo esc_url( get_permalink() ); ?>"
	data-site-location="<?php echo esc_attr( $atts['sede'] ); ?>"
	data-vehicle-id="<?php echo esc_attr( $atts['veicolo_id'] ); ?>"
	data-category="<?php echo esc_attr( $atts['categoria'] ); ?>"
	data-recipient="<?php echo esc_attr( $atts['destinatario'] ); ?>"
>
	<section class="lusi-perm-intro" data-lp-intro>
		<?php if ( ! empty( $settings['logo_url'] ) ) : ?><img class="lusi-perm-intro__logo" src="<?php echo esc_url( $settings['logo_url'] ); ?>" alt="<?php echo esc_attr( $settings['dealer_name'] ); ?>"><?php endif; ?>
		<div class="lusi-perm-intro__icon" aria-hidden="true">↗</div>
		<p class="lusi-perm-eyebrow"><?php esc_html_e( 'Valutazione veicolo', 'lusi-permute' ); ?></p>
		<h2><?php echo esc_html( $atts['titolo'] ?: $settings['intro_title'] ); ?></h2>
		<p class="lusi-perm-lead"><?php echo esc_html( $settings['intro_text'] ); ?></p>
		<ul class="lusi-perm-benefits">
			<li><span aria-hidden="true">✓</span><?php esc_html_e( 'Compilazione rapida', 'lusi-permute' ); ?></li>
			<li><span aria-hidden="true">✓</span><?php esc_html_e( 'Nessun impegno', 'lusi-permute' ); ?></li>
			<li><span aria-hidden="true">✓</span><?php esc_html_e( 'Foto direttamente dallo smartphone', 'lusi-permute' ); ?></li>
			<li><span aria-hidden="true">✓</span><?php esc_html_e( 'Risposta dal concessionario', 'lusi-permute' ); ?></li>
		</ul>
		<p class="lusi-perm-time"><span aria-hidden="true">◷</span> <?php esc_html_e( 'Tempo medio di compilazione: circa 3 minuti', 'lusi-permute' ); ?></p>
		<button type="button" class="lusi-perm-btn lusi-perm-btn--primary" data-lp-start><?php echo esc_html( $settings['intro_button'] ); ?> <span aria-hidden="true">→</span></button>
		<p class="lusi-perm-draft-note"><?php esc_html_e( 'I dati inseriti vengono salvati temporaneamente su questo dispositivo.', 'lusi-permute' ); ?></p>
	</section>

	<form class="lusi-perm-form" data-lp-form hidden novalidate>
		<input type="text" name="website" class="lusi-perm-honeypot" tabindex="-1" autocomplete="off" aria-hidden="true">
		<input type="hidden" name="form_started" value="<?php echo esc_attr( time() ); ?>">
		<header class="lusi-perm-progress-wrap">
			<div class="lusi-perm-progress-meta"><span data-lp-step-label><?php esc_html_e( 'Passaggio 1 di 6', 'lusi-permute' ); ?></span><span data-lp-percent>17%</span></div>
			<div class="lusi-perm-progress" role="progressbar" aria-valuemin="1" aria-valuemax="6" aria-valuenow="1"><span data-lp-progress></span></div>
		</header>

		<div class="lusi-perm-alert" data-lp-resume hidden role="status">
			<span><?php esc_html_e( 'Abbiamo ripristinato la tua bozza.', 'lusi-permute' ); ?></span>
			<button type="button" data-lp-clear-draft><?php esc_html_e( 'Ricomincia', 'lusi-permute' ); ?></button>
		</div>

		<section class="lusi-perm-step is-active" data-lp-step="1" aria-labelledby="<?php echo esc_attr( $instance_id ); ?>-step-1">
			<p class="lusi-perm-eyebrow"><?php esc_html_e( 'Conosciamoci', 'lusi-permute' ); ?></p>
			<h2 id="<?php echo esc_attr( $instance_id ); ?>-step-1" tabindex="-1"><?php esc_html_e( 'Come possiamo contattarti?', 'lusi-permute' ); ?></h2>
			<p class="lusi-perm-step__subtitle"><?php esc_html_e( 'Useremo questi dati soltanto per gestire la tua richiesta.', 'lusi-permute' ); ?></p>
			<div class="lusi-perm-grid lusi-perm-grid--2">
				<label class="lusi-perm-field"><span><?php esc_html_e( 'Nome', 'lusi-permute' ); ?> *</span><input name="name" autocomplete="given-name" required data-error="<?php esc_attr_e( 'Inserisci il tuo nome.', 'lusi-permute' ); ?>"><small class="lusi-perm-error"></small></label>
				<label class="lusi-perm-field"><span><?php esc_html_e( 'Cognome', 'lusi-permute' ); ?> *</span><input name="surname" autocomplete="family-name" required data-error="<?php esc_attr_e( 'Inserisci il tuo cognome.', 'lusi-permute' ); ?>"><small class="lusi-perm-error"></small></label>
				<label class="lusi-perm-field"><span><?php esc_html_e( 'Telefono', 'lusi-permute' ); ?> *</span><input type="tel" name="phone" inputmode="tel" autocomplete="tel" required pattern="[0-9+() .-]{7,}" data-error="<?php esc_attr_e( 'Inserisci un numero di telefono per permettere al concessionario di contattarti.', 'lusi-permute' ); ?>"><small class="lusi-perm-error"></small></label>
				<label class="lusi-perm-field"><span><?php esc_html_e( 'Email', 'lusi-permute' ); ?> *</span><input type="email" name="email" inputmode="email" autocomplete="email" required data-error="<?php esc_attr_e( 'Inserisci un indirizzo email valido.', 'lusi-permute' ); ?>"><small class="lusi-perm-error"></small></label>
				<?php if ( 'hidden' !== $city_field['mode'] ) : ?><label class="lusi-perm-field"><span><?php echo esc_html( $city_field['label'] ); ?><?php echo 'required' === $city_field['mode'] ? ' *' : ''; ?></span><input name="city" autocomplete="address-level2" <?php echo 'required' === $city_field['mode'] ? 'required' : ''; ?> data-error="<?php echo esc_attr( sprintf( __( 'Completa il campo “%s”.', 'lusi-permute' ), $city_field['label'] ) ); ?>"><small class="lusi-perm-error"></small></label><?php endif; ?>
				<?php if ( 'hidden' !== $province_field['mode'] ) : ?><label class="lusi-perm-field"><span><?php echo esc_html( $province_field['label'] ); ?><?php echo 'required' === $province_field['mode'] ? ' *' : ''; ?></span><input name="province" autocomplete="address-level1" maxlength="2" <?php echo 'required' === $province_field['mode'] ? 'required' : ''; ?> data-error="<?php echo esc_attr( sprintf( __( 'Completa il campo “%s”.', 'lusi-permute' ), $province_field['label'] ) ); ?>"><small class="lusi-perm-error"></small></label><?php endif; ?>
				<label class="lusi-perm-field"><span><?php esc_html_e( 'Fascia oraria preferita', 'lusi-permute' ); ?></span><select name="preferred_time"><option value=""><?php esc_html_e( 'Nessuna preferenza', 'lusi-permute' ); ?></option><option><?php esc_html_e( 'Mattina', 'lusi-permute' ); ?></option><option><?php esc_html_e( 'Pomeriggio', 'lusi-permute' ); ?></option><option><?php esc_html_e( 'Sera', 'lusi-permute' ); ?></option></select></label>
				<label class="lusi-perm-field"><span><?php esc_html_e( 'Note sul contatto', 'lusi-permute' ); ?></span><input name="contact_notes"></label>
			</div>
			<fieldset class="lusi-perm-fieldset"><legend><?php esc_html_e( 'Metodo di contatto preferito', 'lusi-permute' ); ?></legend><div class="lusi-perm-choice-grid lusi-perm-choice-grid--3">
				<label class="lusi-perm-choice"><input type="radio" name="preferred_contact" value="whatsapp" checked><span><b>WhatsApp</b><small><?php esc_html_e( 'Messaggio rapido', 'lusi-permute' ); ?></small></span></label>
				<label class="lusi-perm-choice"><input type="radio" name="preferred_contact" value="phone"><span><b><?php esc_html_e( 'Telefono', 'lusi-permute' ); ?></b><small><?php esc_html_e( 'Chiamata diretta', 'lusi-permute' ); ?></small></span></label>
				<label class="lusi-perm-choice"><input type="radio" name="preferred_contact" value="email"><span><b>Email</b><small><?php esc_html_e( 'Risposta scritta', 'lusi-permute' ); ?></small></span></label>
			</div></fieldset>
		</section>

		<section class="lusi-perm-step" data-lp-step="2" aria-labelledby="<?php echo esc_attr( $instance_id ); ?>-step-2" hidden>
			<p class="lusi-perm-eyebrow"><?php esc_html_e( 'Il tuo veicolo', 'lusi-permute' ); ?></p>
			<h2 id="<?php echo esc_attr( $instance_id ); ?>-step-2" tabindex="-1"><?php esc_html_e( 'Raccontaci i dati essenziali', 'lusi-permute' ); ?></h2>
			<p class="lusi-perm-step__subtitle"><?php esc_html_e( 'Bastano le informazioni che conosci: i dettagli tecnici sono facoltativi.', 'lusi-permute' ); ?></p>
			<div class="lusi-perm-grid lusi-perm-grid--2">
				<label class="lusi-perm-field"><span><?php esc_html_e( 'Marca', 'lusi-permute' ); ?> *</span><input name="brand" autocomplete="off" required data-error="<?php esc_attr_e( 'Inserisci la marca del veicolo.', 'lusi-permute' ); ?>"><small class="lusi-perm-error"></small></label>
				<label class="lusi-perm-field"><span><?php esc_html_e( 'Modello', 'lusi-permute' ); ?> *</span><input name="model" required data-error="<?php esc_attr_e( 'Inserisci il modello del veicolo.', 'lusi-permute' ); ?>"><small class="lusi-perm-error"></small></label>
				<label class="lusi-perm-field"><span><?php esc_html_e( 'Anno di immatricolazione', 'lusi-permute' ); ?> *</span><input type="number" name="year" inputmode="numeric" min="1900" max="<?php echo esc_attr( wp_date( 'Y' ) + 1 ); ?>" required data-error="<?php esc_attr_e( 'Inserisci un anno di immatricolazione valido.', 'lusi-permute' ); ?>"><small class="lusi-perm-error"></small></label>
				<label class="lusi-perm-field"><span><?php esc_html_e( 'Mese', 'lusi-permute' ); ?></span><select name="month"><option value=""><?php esc_html_e( 'Non indicato', 'lusi-permute' ); ?></option><?php for ( $month = 1; $month <= 12; $month++ ) : ?><option value="<?php echo esc_attr( $month ); ?>"><?php echo esc_html( $month ); ?></option><?php endfor; ?></select></label>
				<label class="lusi-perm-field"><span><?php esc_html_e( 'Chilometri', 'lusi-permute' ); ?> *</span><input type="number" name="mileage" inputmode="numeric" min="0" step="1" required data-error="<?php esc_attr_e( 'Inserisci i chilometri del veicolo.', 'lusi-permute' ); ?>"><small class="lusi-perm-error"></small></label>
				<label class="lusi-perm-field"><span><?php esc_html_e( 'Alimentazione', 'lusi-permute' ); ?> *</span><select name="fuel_type" required data-error="<?php esc_attr_e( 'Scegli l’alimentazione.', 'lusi-permute' ); ?>"><option value=""><?php esc_html_e( 'Seleziona', 'lusi-permute' ); ?></option><option><?php esc_html_e( 'Benzina', 'lusi-permute' ); ?></option><option><?php esc_html_e( 'Diesel', 'lusi-permute' ); ?></option><option><?php esc_html_e( 'Ibrida', 'lusi-permute' ); ?></option><option><?php esc_html_e( 'Elettrica', 'lusi-permute' ); ?></option><option>GPL</option><option>Metano</option><option><?php esc_html_e( 'Altro', 'lusi-permute' ); ?></option></select><small class="lusi-perm-error"></small></label>
				<label class="lusi-perm-field"><span><?php esc_html_e( 'Cambio', 'lusi-permute' ); ?> *</span><select name="transmission" required data-error="<?php esc_attr_e( 'Scegli il tipo di cambio.', 'lusi-permute' ); ?>"><option value=""><?php esc_html_e( 'Seleziona', 'lusi-permute' ); ?></option><option><?php esc_html_e( 'Manuale', 'lusi-permute' ); ?></option><option><?php esc_html_e( 'Automatico', 'lusi-permute' ); ?></option><option><?php esc_html_e( 'Semiautomatico', 'lusi-permute' ); ?></option></select><small class="lusi-perm-error"></small></label>
				<?php if ( 'hidden' !== $plate_mode ) : ?><label class="lusi-perm-field"><span><?php esc_html_e( 'Targa', 'lusi-permute' ); ?><?php echo 'required' === $plate_mode ? ' *' : ''; ?></span><input name="license_plate" maxlength="12" autocapitalize="characters" <?php echo 'required' === $plate_mode ? 'required' : ''; ?> data-error="<?php esc_attr_e( 'Inserisci la targa del veicolo.', 'lusi-permute' ); ?>"><small class="lusi-perm-error"></small></label><?php endif; ?>
				<?php if ( 'hidden' !== $trim_field['mode'] ) : ?><label class="lusi-perm-field"><span><?php echo esc_html( $trim_field['label'] ); ?><?php echo 'required' === $trim_field['mode'] ? ' *' : ''; ?></span><input name="trim" <?php echo 'required' === $trim_field['mode'] ? 'required' : ''; ?>><small class="lusi-perm-error"></small></label><?php endif; ?>
				<?php if ( 'hidden' !== $color_field['mode'] ) : ?><label class="lusi-perm-field"><span><?php echo esc_html( $color_field['label'] ); ?><?php echo 'required' === $color_field['mode'] ? ' *' : ''; ?></span><input name="color" <?php echo 'required' === $color_field['mode'] ? 'required' : ''; ?>><small class="lusi-perm-error"></small></label><?php endif; ?>
				<?php if ( 'hidden' !== $owners_field['mode'] ) : ?><label class="lusi-perm-field"><span><?php echo esc_html( $owners_field['label'] ); ?><?php echo 'required' === $owners_field['mode'] ? ' *' : ''; ?></span><input type="number" name="owners" inputmode="numeric" min="1" max="20" <?php echo 'required' === $owners_field['mode'] ? 'required' : ''; ?>><small class="lusi-perm-error"></small></label><?php endif; ?>
			</div>
			<details class="lusi-perm-details"><summary><?php esc_html_e( 'Aggiungi dettagli tecnici (facoltativo)', 'lusi-permute' ); ?></summary><div class="lusi-perm-grid lusi-perm-grid--2">
				<?php if ( 'hidden' !== $engine_field['mode'] ) : ?><label class="lusi-perm-field"><span><?php echo esc_html( $engine_field['label'] ); ?><?php echo 'required' === $engine_field['mode'] ? ' *' : ''; ?></span><input type="number" name="engine_size" inputmode="numeric" <?php echo 'required' === $engine_field['mode'] ? 'required' : ''; ?>><small class="lusi-perm-error"></small></label><?php endif; ?>
				<?php if ( 'hidden' !== $power_field['mode'] ) : ?><label class="lusi-perm-field"><span><?php echo esc_html( $power_field['label'] ); ?><?php echo 'required' === $power_field['mode'] ? ' *' : ''; ?></span><input type="number" name="power_kw" inputmode="numeric" <?php echo 'required' === $power_field['mode'] ? 'required' : ''; ?>><small class="lusi-perm-error"></small></label><?php endif; ?>
				<?php if ( 'hidden' !== $vin_field['mode'] ) : ?><label class="lusi-perm-field"><span><?php echo esc_html( $vin_field['label'] ); ?><?php echo 'required' === $vin_field['mode'] ? ' *' : ''; ?></span><input name="vin" <?php echo 'required' === $vin_field['mode'] ? 'required' : ''; ?>><small class="lusi-perm-error"></small></label><?php endif; ?>
				<label class="lusi-perm-field"><span><?php esc_html_e( 'Provenienza', 'lusi-permute' ); ?></span><select name="origin"><option value=""><?php esc_html_e( 'Non indicata', 'lusi-permute' ); ?></option><option><?php esc_html_e( 'Italiana', 'lusi-permute' ); ?></option><option><?php esc_html_e( 'Estera', 'lusi-permute' ); ?></option></select></label>
			</div></details>
		</section>

		<section class="lusi-perm-step" data-lp-step="3" aria-labelledby="<?php echo esc_attr( $instance_id ); ?>-step-3" hidden>
			<p class="lusi-perm-eyebrow"><?php esc_html_e( 'Condizioni', 'lusi-permute' ); ?></p>
			<h2 id="<?php echo esc_attr( $instance_id ); ?>-step-3" tabindex="-1"><?php esc_html_e( 'Com’è oggi la tua auto?', 'lusi-permute' ); ?></h2>
			<p class="lusi-perm-step__subtitle"><?php esc_html_e( 'Non serve una perizia: scegli la risposta che descrive meglio il veicolo.', 'lusi-permute' ); ?></p>
			<?php
			$questions = array(
				'running' => array( __( 'L’auto è marciante?', 'lusi-permute' ), array( 'yes' => __( 'Sì', 'lusi-permute' ), 'no' => __( 'No', 'lusi-permute' ), 'partial' => __( 'Parzialmente', 'lusi-permute' ) ) ),
				'body_condition' => array( __( 'Come valuti la carrozzeria?', 'lusi-permute' ), array( 'excellent' => __( 'Ottima', 'lusi-permute' ), 'good' => __( 'Buona', 'lusi-permute' ), 'marks' => __( 'Con piccoli segni', 'lusi-permute' ), 'damaged' => __( 'Con danni evidenti', 'lusi-permute' ) ) ),
				'interior_condition' => array( __( 'Come valuti gli interni?', 'lusi-permute' ), array( 'excellent' => __( 'Ottimi', 'lusi-permute' ), 'good' => __( 'Buoni', 'lusi-permute' ), 'worn' => __( 'Usurati', 'lusi-permute' ), 'damaged' => __( 'Danneggiati', 'lusi-permute' ) ) ),
			);
			foreach ( $questions as $name => $question ) :
			?>
			<fieldset class="lusi-perm-fieldset"><legend><?php echo esc_html( $question[0] ); ?></legend><div class="lusi-perm-choice-grid">
				<?php foreach ( $question[1] as $value => $label ) : ?><label class="lusi-perm-choice"><input type="radio" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>"><span><b><?php echo esc_html( $label ); ?></b></span></label><?php endforeach; ?>
			</div></fieldset>
			<?php endforeach; ?>
			<?php if ( 'hidden' !== $accident_mode ) : ?><fieldset class="lusi-perm-fieldset"><legend><?php esc_html_e( 'L’auto ha avuto incidenti importanti?', 'lusi-permute' ); ?><?php echo 'required' === $accident_mode ? ' *' : ''; ?></legend><div class="lusi-perm-choice-grid lusi-perm-choice-grid--3">
				<?php foreach ( array( 'no' => __( 'No', 'lusi-permute' ), 'yes' => __( 'Sì', 'lusi-permute' ), 'unknown' => __( 'Non lo so', 'lusi-permute' ) ) as $value => $label ) : ?><label class="lusi-perm-choice"><input type="radio" name="accidents" value="<?php echo esc_attr( $value ); ?>" <?php echo 'required' === $accident_mode ? 'required' : ''; ?>><span><b><?php echo esc_html( $label ); ?></b></span></label><?php endforeach; ?>
			</div><small class="lusi-perm-error"></small></fieldset>
			<div class="lusi-perm-conditional" data-condition="accidents:yes" hidden><div class="lusi-perm-grid lusi-perm-grid--2"><label class="lusi-perm-field"><span><?php esc_html_e( 'Breve descrizione', 'lusi-permute' ); ?></span><textarea name="accident_description" rows="3"></textarea></label><label class="lusi-perm-field"><span><?php esc_html_e( 'Parti interessate', 'lusi-permute' ); ?></span><textarea name="accident_parts" rows="3"></textarea></label><label class="lusi-perm-check"><input type="checkbox" name="accident_repaired" value="1"><span><?php esc_html_e( 'La riparazione è stata effettuata', 'lusi-permute' ); ?></span></label></div></div><?php endif; ?>
			<fieldset class="lusi-perm-fieldset"><legend><?php esc_html_e( 'Il veicolo presenta attualmente danni visibili?', 'lusi-permute' ); ?></legend><div class="lusi-perm-choice-grid">
				<?php foreach ( array( 'no' => __( 'No', 'lusi-permute' ), 'marks' => __( 'Piccoli segni', 'lusi-permute' ), 'yes' => __( 'Sì', 'lusi-permute' ), 'unknown' => __( 'Non lo so', 'lusi-permute' ) ) as $value => $label ) : ?><label class="lusi-perm-choice"><input type="radio" name="visible_damage" value="<?php echo esc_attr( $value ); ?>"><span><b><?php echo esc_html( $label ); ?></b></span></label><?php endforeach; ?>
			</div></fieldset>
			<details class="lusi-perm-details"><summary><?php esc_html_e( 'Altre informazioni sulle condizioni', 'lusi-permute' ); ?></summary><div class="lusi-perm-grid lusi-perm-grid--2">
				<?php if ( 'hidden' !== $mechanical_field['mode'] ) : ?><label class="lusi-perm-field"><span><?php echo esc_html( $mechanical_field['label'] ); ?><?php echo 'required' === $mechanical_field['mode'] ? ' *' : ''; ?></span><textarea name="mechanical_issues" rows="3" <?php echo 'required' === $mechanical_field['mode'] ? 'required' : ''; ?>></textarea><small class="lusi-perm-error"></small></label><?php endif; ?>
				<label class="lusi-perm-field"><span><?php esc_html_e( 'Ultima manutenzione', 'lusi-permute' ); ?></span><input name="last_service"></label>
				<label class="lusi-perm-check"><input type="checkbox" name="regular_service" value="1"><span><?php esc_html_e( 'Tagliandi regolari', 'lusi-permute' ); ?></span></label>
				<label class="lusi-perm-check"><input type="checkbox" name="double_keys" value="1"><span><?php esc_html_e( 'Doppie chiavi disponibili', 'lusi-permute' ); ?></span></label>
				<label class="lusi-perm-check"><input type="checkbox" name="finance_active" value="1"><span><?php esc_html_e( 'Finanziamento o leasing in corso', 'lusi-permute' ); ?></span></label>
				<label class="lusi-perm-field"><span><?php esc_html_e( 'Importo residuo', 'lusi-permute' ); ?></span><input type="number" name="finance_residual" inputmode="decimal" min="0"></label>
			</div></details>
		</section>

		<section class="lusi-perm-step" data-lp-step="4" aria-labelledby="<?php echo esc_attr( $instance_id ); ?>-step-4" hidden>
			<p class="lusi-perm-eyebrow"><?php esc_html_e( 'Fotografie', 'lusi-permute' ); ?></p>
			<h2 id="<?php echo esc_attr( $instance_id ); ?>-step-4" tabindex="-1"><?php esc_html_e( 'Aggiungi qualche foto', 'lusi-permute' ); ?></h2>
			<p class="lusi-perm-step__subtitle"><?php esc_html_e( 'Scatta le foto adesso o sceglile dalla galleria. Le immagini aiutano a rendere la valutazione più precisa.', 'lusi-permute' ); ?></p>
			<div class="lusi-perm-upload-grid">
				<?php foreach ( array( 'front' => __( 'Anteriore', 'lusi-permute' ), 'rear' => __( 'Posteriore', 'lusi-permute' ), 'right' => __( 'Fiancata destra', 'lusi-permute' ), 'left' => __( 'Fiancata sinistra', 'lusi-permute' ) ) as $slot => $label ) : ?>
				<label class="lusi-perm-upload" data-upload-slot="<?php echo esc_attr( $slot ); ?>"><input type="file" accept="image/jpeg,image/png,image/webp" capture="environment"><span class="lusi-perm-upload__preview" aria-hidden="true">＋</span><b><?php echo esc_html( $label ); ?></b><small><?php echo 'required' === $settings['primary_photos_mode'] ? esc_html__( 'Obbligatoria', 'lusi-permute' ) : esc_html__( 'Consigliata', 'lusi-permute' ); ?></small><button type="button" class="lusi-perm-upload__remove" hidden><?php esc_html_e( 'Elimina', 'lusi-permute' ); ?></button></label>
				<?php endforeach; ?>
			</div>
				<label class="lusi-perm-upload lusi-perm-upload--wide" data-upload-slot="additional"><input type="file" accept="image/jpeg,image/png,image/webp,image/heic,image/heif,application/pdf" multiple><span class="lusi-perm-upload__icon" aria-hidden="true">＋</span><span><b><?php esc_html_e( 'Foto e documenti aggiuntivi', 'lusi-permute' ); ?></b><small><?php esc_html_e( 'Interni, cruscotto, bagagliaio, danni o libretto', 'lusi-permute' ); ?></small></span></label>
			<div class="lusi-perm-additional-previews" data-lp-additional-previews></div>
			<p class="lusi-perm-file-note"><?php echo esc_html( sprintf( __( 'Massimo %1$d file, %2$d MB ciascuno. Formati: %3$s.', 'lusi-permute' ), absint( $settings['max_photos'] ), absint( $settings['max_file_size'] ), strtoupper( $settings['allowed_types'] ) ) ); ?></p>
			<div class="lusi-perm-error lusi-perm-error--block" data-lp-photo-error role="alert"></div>
		</section>

		<section class="lusi-perm-step" data-lp-step="5" aria-labelledby="<?php echo esc_attr( $instance_id ); ?>-step-5" hidden>
			<p class="lusi-perm-eyebrow"><?php esc_html_e( 'La tua richiesta', 'lusi-permute' ); ?></p>
			<h2 id="<?php echo esc_attr( $instance_id ); ?>-step-5" tabindex="-1"><?php esc_html_e( 'Cosa vorresti fare?', 'lusi-permute' ); ?></h2>
			<p class="lusi-perm-step__subtitle"><?php esc_html_e( 'Scegli l’opzione più vicina alle tue esigenze. Non è vincolante.', 'lusi-permute' ); ?></p>
			<?php if ( is_array( $interested_vehicle ) && ! empty( $interested_vehicle['title'] ) ) : ?><div class="lusi-perm-vehicle-card"><?php if ( ! empty( $interested_vehicle['image'] ) ) : ?><img src="<?php echo esc_url( $interested_vehicle['image'] ); ?>" alt="" loading="lazy"><?php endif; ?><div><small><?php esc_html_e( 'Veicolo di interesse', 'lusi-permute' ); ?></small><strong><?php echo esc_html( $interested_vehicle['title'] ); ?></strong><?php if ( ! empty( $interested_vehicle['price'] ) ) : ?><span><?php echo esc_html( $interested_vehicle['price'] ); ?></span><?php endif; ?><?php if ( ! empty( $interested_vehicle['reference'] ) ) : ?><small><?php echo esc_html( $interested_vehicle['reference'] ); ?></small><?php endif; ?></div></div><?php endif; ?>
			<fieldset class="lusi-perm-fieldset"><legend class="screen-reader-text"><?php esc_html_e( 'Tipo di richiesta', 'lusi-permute' ); ?></legend><div class="lusi-perm-choice-grid lusi-perm-choice-grid--commercial">
				<label class="lusi-perm-choice lusi-perm-choice--large"><input type="radio" name="request_type" value="trade" required><span><i aria-hidden="true">⇄</i><b><?php esc_html_e( 'Voglio dare l’auto in permuta', 'lusi-permute' ); ?></b><small><?php esc_html_e( 'Per acquistare un altro veicolo', 'lusi-permute' ); ?></small></span></label>
				<label class="lusi-perm-choice lusi-perm-choice--large"><input type="radio" name="request_type" value="sell" required><span><i aria-hidden="true">€</i><b><?php esc_html_e( 'Voglio vendere l’auto', 'lusi-permute' ); ?></b><small><?php esc_html_e( 'Senza acquistare un altro veicolo', 'lusi-permute' ); ?></small></span></label>
				<label class="lusi-perm-choice lusi-perm-choice--large"><input type="radio" name="request_type" value="valuation" required><span><i aria-hidden="true">⌁</i><b><?php esc_html_e( 'Voglio solo una valutazione', 'lusi-permute' ); ?></b><small><?php esc_html_e( 'Per conoscere il valore indicativo', 'lusi-permute' ); ?></small></span></label>
			</div><small class="lusi-perm-error"></small></fieldset>
			<div class="lusi-perm-grid lusi-perm-grid--2">
				<label class="lusi-perm-field"><span><?php esc_html_e( 'Valore desiderato', 'lusi-permute' ); ?></span><div class="lusi-perm-input-prefix"><span>€</span><input type="number" name="desired_value" inputmode="decimal" min="0"></div></label>
				<label class="lusi-perm-field"><span><?php esc_html_e( 'Veicolo del concessionario di interesse', 'lusi-permute' ); ?></span><input name="interested_vehicle_id" value="<?php echo esc_attr( $atts['veicolo_id'] ); ?>" placeholder="<?php esc_attr_e( 'Codice o modello', 'lusi-permute' ); ?>"></label>
				<?php if ( 'hidden' !== $budget_field['mode'] ) : ?><label class="lusi-perm-field"><span><?php echo esc_html( $budget_field['label'] ); ?><?php echo 'required' === $budget_field['mode'] ? ' *' : ''; ?></span><input type="number" name="budget" inputmode="decimal" min="0" <?php echo 'required' === $budget_field['mode'] ? 'required' : ''; ?>><small class="lusi-perm-error"></small></label><?php endif; ?>
				<label class="lusi-perm-field"><span><?php esc_html_e( 'Tempistica prevista', 'lusi-permute' ); ?></span><select name="timing"><option value=""><?php esc_html_e( 'Non indicata', 'lusi-permute' ); ?></option><option><?php esc_html_e( 'Subito', 'lusi-permute' ); ?></option><option><?php esc_html_e( 'Entro 30 giorni', 'lusi-permute' ); ?></option><option><?php esc_html_e( 'Entro 3 mesi', 'lusi-permute' ); ?></option><option><?php esc_html_e( 'Sto valutando', 'lusi-permute' ); ?></option></select></label>
				<label class="lusi-perm-check"><input type="checkbox" name="financing_needed" value="1"><span><?php esc_html_e( 'Potrei avere bisogno di un finanziamento', 'lusi-permute' ); ?></span></label>
				<label class="lusi-perm-field lusi-perm-field--full"><span><?php esc_html_e( 'Note commerciali', 'lusi-permute' ); ?></span><textarea name="commercial_notes" rows="4"></textarea></label>
			</div>
		</section>

		<section class="lusi-perm-step" data-lp-step="6" aria-labelledby="<?php echo esc_attr( $instance_id ); ?>-step-6" hidden>
			<p class="lusi-perm-eyebrow"><?php esc_html_e( 'Quasi fatto', 'lusi-permute' ); ?></p>
			<h2 id="<?php echo esc_attr( $instance_id ); ?>-step-6" tabindex="-1"><?php esc_html_e( 'Controlla e invia', 'lusi-permute' ); ?></h2>
			<p class="lusi-perm-step__subtitle"><?php esc_html_e( 'Verifica il riepilogo. Puoi tornare a qualsiasi sezione per modificare i dati.', 'lusi-permute' ); ?></p>
			<div class="lusi-perm-summary" data-lp-summary></div>
			<div class="lusi-perm-disclaimer"><?php echo esc_html( $settings['disclaimer'] ); ?></div>
			<label class="lusi-perm-check lusi-perm-check--consent"><input type="checkbox" name="privacy" value="1" required data-error="<?php esc_attr_e( 'Il consenso privacy è necessario per gestire la richiesta.', 'lusi-permute' ); ?>"><span><?php echo esc_html( $settings['privacy_text'] ); ?> *</span><small class="lusi-perm-error"></small></label>
			<label class="lusi-perm-check lusi-perm-check--consent"><input type="checkbox" name="marketing" value="1"><span><?php esc_html_e( 'Acconsento a ricevere comunicazioni commerciali (facoltativo).', 'lusi-permute' ); ?></span></label>
			<?php if ( $settings['declaration_enabled'] ) : ?><label class="lusi-perm-check lusi-perm-check--consent"><input type="checkbox" name="data_declaration" value="1" required data-error="<?php esc_attr_e( 'Conferma che i dati inseriti sono corretti.', 'lusi-permute' ); ?>"><span><?php esc_html_e( 'Dichiaro che i dati inseriti sono corretti per quanto a mia conoscenza.', 'lusi-permute' ); ?> *</span><small class="lusi-perm-error"></small></label><?php endif; ?>
			<div class="lusi-perm-submit-error" data-lp-submit-error role="alert" hidden></div>
		</section>

		<footer class="lusi-perm-actions">
			<button type="button" class="lusi-perm-btn lusi-perm-btn--ghost" data-lp-back hidden><span aria-hidden="true">←</span> <?php esc_html_e( 'Indietro', 'lusi-permute' ); ?></button>
			<button type="button" class="lusi-perm-btn lusi-perm-btn--primary" data-lp-next><?php esc_html_e( 'Continua', 'lusi-permute' ); ?> <span aria-hidden="true">→</span></button>
			<button type="submit" class="lusi-perm-btn lusi-perm-btn--primary" data-lp-submit hidden><span class="lusi-perm-btn__label"><?php esc_html_e( 'Invia la richiesta', 'lusi-permute' ); ?></span><span class="lusi-perm-spinner" hidden aria-hidden="true"></span></button>
		</footer>
		<div class="lusi-perm-sr-status screen-reader-text" aria-live="polite" data-lp-status></div>
	</form>

	<section class="lusi-perm-success" data-lp-success hidden aria-live="polite">
		<div class="lusi-perm-success__check" aria-hidden="true"><span>✓</span></div>
		<p class="lusi-perm-eyebrow"><?php esc_html_e( 'Operazione completata', 'lusi-permute' ); ?></p>
		<h2 data-lp-success-title><?php echo esc_html( $settings['success_title'] ); ?></h2>
		<p class="lusi-perm-lead" data-lp-success-text><?php echo esc_html( $settings['success_text'] ); ?></p>
		<div class="lusi-perm-success__warning" data-success-warnings hidden role="alert"></div>
		<div class="lusi-perm-success__details">
			<div><small><?php esc_html_e( 'Numero richiesta', 'lusi-permute' ); ?></small><b data-success-code></b></div>
			<div><small><?php esc_html_e( 'Data', 'lusi-permute' ); ?></small><b data-success-date></b></div>
			<div><small><?php esc_html_e( 'Veicolo', 'lusi-permute' ); ?></small><b data-success-vehicle></b></div>
			<div><small><?php esc_html_e( 'Contatto scelto', 'lusi-permute' ); ?></small><b data-success-contact></b></div>
		</div>
		<details class="lusi-perm-success__summary"><summary><?php esc_html_e( 'Visualizza il riepilogo', 'lusi-permute' ); ?></summary><div class="lusi-perm-summary" data-success-summary-content></div></details>
		<div class="lusi-perm-success__actions"><a class="lusi-perm-btn lusi-perm-btn--whatsapp" data-success-whatsapp hidden target="_blank" rel="noopener">WhatsApp</a><a class="lusi-perm-btn lusi-perm-btn--ghost" data-success-pdf><?php esc_html_e( 'Scarica la ricevuta PDF', 'lusi-permute' ); ?></a><a class="lusi-perm-btn lusi-perm-btn--primary" data-success-return><?php esc_html_e( 'Torna al sito', 'lusi-permute' ); ?></a></div>
	</section>
</div>
