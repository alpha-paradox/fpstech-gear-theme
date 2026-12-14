<?php
/**
 * Formularul de contact de pe pagina Contact (sub cardurile cu telefon, WhatsApp, email).
 *
 * Apare automat în [techstore_contact] și se poate pune oriunde cu [techstore_formular_contact].
 * Mesajul pleacă pe email la adresa magazinului, cu toate datele clientului și cu „Reply-To” = clientul,
 * deci un simplu „Răspunde” din email ajunge la el. O copie se păstrează în Tech Store → Mesaje contact
 * (dacă emailul nu ajunge, mesajul nu se pierde); copiile mai vechi de 12 luni se șterg automat.
 *
 * Ca la formularul de retragere: fără nonce pentru vizitatori (pagina e în cache), cu câmp-capcană,
 * limită pe IP (doar hash) și acord obligatoriu cu Politica de confidențialitate.
 *
 * @package techstore
 */

defined( 'ABSPATH' ) || exit;

const TECHSTORE_CONTACT_CPT   = 'ts_mesaj';
const TECHSTORE_CONTACT_LIMIT = 5; // Mesaje pe oră, de la aceeași adresă IP.

/**
 * Formularul e pornit?
 *
 * @return bool
 */
function techstore_cf_on() {
	return (bool) techstore_opt( 'contact_form' );
}

add_action( 'init', 'techstore_cf_register' );
/**
 * Copiile mesajelor: articole private, vizibile doar administratorilor.
 */
function techstore_cf_register() {
	$can = current_user_can( 'manage_options' );
	register_post_type(
		TECHSTORE_CONTACT_CPT,
		array(
			'labels'              => array(
				'name'          => __( 'Mesaje contact', 'techstore' ),
				'singular_name' => __( 'Mesaj contact', 'techstore' ),
				'menu_name'     => __( 'Mesaje contact', 'techstore' ),
				'edit_item'     => __( 'Mesaj contact', 'techstore' ),
				'search_items'  => __( 'Caută mesaje', 'techstore' ),
				'not_found'     => __( 'Niciun mesaj.', 'techstore' ),
			),
			'public'              => false,
			'publicly_queryable'  => false,
			'exclude_from_search' => true,
			'show_in_rest'        => false,
			'show_in_nav_menus'   => false,
			'show_ui'             => $can,
			'show_in_menu'        => $can ? 'techstore' : false,
			'capability_type'     => 'post',
			'capabilities'        => array( 'create_posts' => 'do_not_allow' ),
			'map_meta_cap'        => true,
			'supports'            => array( 'title', 'editor' ),
			'rewrite'             => false,
			'query_var'           => false,
		)
	);
}

/**
 * Subiectele din listă: cheie => text.
 *
 * @return array<string,string>
 */
function techstore_cf_subjects() {
	return array(
		'produs'   => __( 'Întrebare despre un produs', 'techstore' ),
		'oferta'   => __( 'Ofertă pentru o configurație PC', 'techstore' ),
		'comanda'  => __( 'Comandă sau livrare', 'techstore' ),
		'retur'    => __( 'Retur sau garanție', 'techstore' ),
		'service'  => __( 'Service', 'techstore' ),
		'gdpr'     => __( 'Date personale (GDPR)', 'techstore' ),
		'altceva'  => __( 'Altceva', 'techstore' ),
	);
}

/**
 * Câmpurile: cheie => [etichetă, tip, obligatoriu].
 *
 * @return array<string, array{0:string,1:string,2:bool}>
 */
function techstore_cf_fields() {
	return array(
		'name'    => array( __( 'Nume și prenume', 'techstore' ), 'text', true ),
		'email'   => array( __( 'Email', 'techstore' ), 'email', true ),
		'phone'   => array( __( 'Telefon', 'techstore' ), 'tel', false ),
		'order'   => array( __( 'Număr comandă (dacă e cazul)', 'techstore' ), 'text', false ),
		'subject' => array( __( 'Subiect', 'techstore' ), 'select', true ),
		'message' => array( __( 'Mesajul dumneavoastră', 'techstore' ), 'textarea', true ),
	);
}

/**
 * Valorile trimise, curățate.
 *
 * @param array $src $_POST.
 * @return array<string,string>
 */
function techstore_cf_clean( $src ) {
	$out = array();
	foreach ( techstore_cf_fields() as $key => $field ) {
		$raw = isset( $src[ 'ts_cf_' . $key ] ) ? wp_unslash( $src[ 'ts_cf_' . $key ] ) : '';
		$raw = is_string( $raw ) ? $raw : '';
		if ( 'textarea' === $field[1] ) {
			$out[ $key ] = mb_substr( sanitize_textarea_field( $raw ), 0, 5000 );
		} elseif ( 'email' === $field[1] ) {
			$out[ $key ] = sanitize_email( $raw );
		} else {
			$out[ $key ] = mb_substr( sanitize_text_field( $raw ), 0, 200 );
		}
	}
	if ( ! isset( techstore_cf_subjects()[ $out['subject'] ] ) ) {
		$out['subject'] = '';
	}
	$out['consent'] = empty( $src['ts_cf_consent'] ) ? '' : '1';
	return $out;
}

/**
 * Validează.
 *
 * @param array<string,string> $values Valori curățate.
 * @return string[] Erori.
 */
function techstore_cf_validate( $values ) {
	$errors = array();
	foreach ( techstore_cf_fields() as $key => $field ) {
		if ( $field[2] && '' === trim( $values[ $key ] ) ) {
			/* translators: %s: numele câmpului */
			$errors[] = sprintf( __( 'Completați câmpul „%s”.', 'techstore' ), $field[0] );
		}
	}
	if ( '' !== $values['email'] && ! is_email( $values['email'] ) ) {
		$errors[] = __( 'Adresa de email nu pare corectă.', 'techstore' );
	}
	if ( '' !== $values['message'] && mb_strlen( trim( $values['message'] ) ) < 10 ) {
		$errors[] = __( 'Mesajul este prea scurt. Scrieți-ne câteva detalii.', 'techstore' );
	}
	if ( '1' !== $values['consent'] ) {
		$errors[] = __( 'Bifați acordul pentru folosirea datelor, ca să vă putem răspunde.', 'techstore' );
	}
	return $errors;
}

/**
 * Starea formularului în cererea curentă (după o trimitere nereușită).
 *
 * @param array|null $set Valoare nouă.
 * @return array
 */
function techstore_cf_state( $set = null ) {
	static $state = array();
	if ( null !== $set ) {
		$state = $set;
	}
	return $state;
}

/**
 * Emailul care primește mesajele.
 *
 * @return string
 */
function techstore_cf_to() {
	foreach ( array( techstore_opt( 'contact_form_email' ), techstore_opt( 'email' ), get_option( 'admin_email' ) ) as $email ) {
		if ( is_email( (string) $email ) ) {
			return (string) $email;
		}
	}
	return '';
}

add_action( 'template_redirect', 'techstore_cf_handle', 5 );
/**
 * Primește mesajul.
 */
function techstore_cf_handle() {
	// phpcs:disable WordPress.Security.NonceVerification -- vezi antetul fișierului.
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || empty( $_POST['ts_cf_submit'] ) || ! techstore_cf_on() ) {
		return;
	}
	nocache_headers();
	do_action( 'litespeed_control_set_nocache', 'techstore contact form' );

	$values = techstore_cf_clean( $_POST );
	if ( ! empty( $_POST['ts_cf_website'] ) ) {
		techstore_cf_state( array( 'errors' => array( __( 'Mesajul nu a putut fi trimis. Vă rugăm să ne scrieți direct pe email.', 'techstore' ) ), 'values' => $values ) );
		return;
	}
	// phpcs:enable

	$errors = techstore_cf_validate( $values );
	if ( is_user_logged_in() && ! wp_verify_nonce( isset( $_POST['ts_cf_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['ts_cf_nonce'] ) ) : '', 'ts_contact_form' ) ) {
		$errors[] = __( 'Sesiunea a expirat. Reîncărcați pagina și trimiteți din nou.', 'techstore' );
	}
	$ip       = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$rate_key = 'ts_cf_' . substr( hash_hmac( 'sha256', $ip, wp_salt( 'nonce' ) ), 0, 24 );
	$count    = (int) get_transient( $rate_key );
	if ( $count >= TECHSTORE_CONTACT_LIMIT ) {
		$errors[] = __( 'Prea multe mesaje trimise de la această conexiune. Încercați din nou peste o oră sau scrieți-ne direct pe email.', 'techstore' );
	}
	if ( $errors ) {
		techstore_cf_state( array( 'errors' => $errors, 'values' => $values ) );
		return;
	}
	set_transient( $rate_key, $count + 1, HOUR_IN_SECONDS );

	$back  = techstore_form_back_url();
	$sent  = techstore_cf_send( $values, $back );
	$token = strtolower( wp_generate_password( 24, false ) );
	set_transient( 'ts_cf_done_' . $token, array( 'sent' => $sent ), HOUR_IN_SECONDS );

	wp_safe_redirect( add_query_arg( 'mesaj', $token, remove_query_arg( 'mesaj', $back ) ) . '#formular-contact' );
	exit;
}

/**
 * Adresa paginii pe care a fost trimis formularul (pentru redirecționarea de după trimitere).
 * wp_get_referer() nu ajută aici: întoarce „false” când referer-ul e chiar pagina curentă.
 *
 * @return string
 */
function techstore_form_back_url() {
	$back = wp_validate_redirect( (string) wp_get_raw_referer(), '' );
	if ( ! $back ) {
		$id   = get_queried_object_id();
		$back = $id ? (string) get_permalink( $id ) : '';
	}
	return $back ? $back : home_url( '/' );
}

/**
 * Trimite mesajul pe email și păstrează o copie.
 *
 * @param array<string,string> $values Valori validate.
 * @param string               $page   Pagina de pe care s-a trimis.
 * @return bool Emailul a plecat.
 */
function techstore_cf_send( $values, $page = '' ) {
	// Emailul către magazin e mereu în română (textele din cod sunt în română), oricare ar fi limba
	// paginii; limba clientului apare în email. Catalogul limbii paginii se reîncarcă la final.
	$lang = function_exists( 'techstore_lang' ) ? techstore_lang() : '';
	$swap = $lang && function_exists( 'techstore_is_translated_lang' ) && techstore_is_translated_lang();
	if ( $swap ) {
		$saved = $GLOBALS['l10n']['techstore'] ?? null;
		$GLOBALS['l10n']['techstore'] = new NOOP_Translations();
	}
	$subjects = techstore_cf_subjects();
	$subject  = $subjects[ $values['subject'] ] ?? '';
	$site     = get_bloginfo( 'name' );
	$when     = wp_date( 'j F Y, H:i' );

	$lines = array(
		/* translators: 1: numele site-ului, 2: data și ora */
		sprintf( __( 'Mesaj nou din formularul de contact %1$s, trimis la %2$s.', 'techstore' ), $site, $when ),
		'',
	);
	foreach ( techstore_cf_fields() as $key => $field ) {
		$value = 'subject' === $key ? $subject : $values[ $key ];
		if ( '' !== $value && 'message' !== $key ) {
			$lines[] = $field[0] . ': ' . $value;
		}
	}
	$lines[] = __( 'Pagina', 'techstore' ) . ': ' . esc_url_raw( $page );
	$lines[] = __( 'Limba site-ului', 'techstore' ) . ': ' . ( $lang ? $lang : get_locale() );
	$lines[] = '';
	$lines[] = __( 'Mesajul clientului', 'techstore' ) . ':';
	$lines[] = $values['message'];
	$lines[] = '';
	$lines[] = __( 'Clientul a fost de acord cu folosirea datelor pentru a primi răspuns (Politica de confidențialitate). Pentru a-i răspunde, folosiți „Răspunde” în acest email.', 'techstore' );
	$body = implode( "\n", $lines );
	/* translators: 1: numele site-ului, 2: subiectul, 3: numele clientului */
	$mail_subject = sprintf( __( '[%1$s] %2$s – %3$s', 'techstore' ), $site, $subject, $values['name'] );
	if ( $swap ) {
		if ( null !== $saved ) {
			$GLOBALS['l10n']['techstore'] = $saved;
		} else {
			unset( $GLOBALS['l10n']['techstore'] );
		}
	}

	$id = wp_insert_post(
		array(
			'post_type'    => TECHSTORE_CONTACT_CPT,
			'post_status'  => 'private',
			'post_title'   => $values['name'] . ' – ' . $subject,
			'post_content' => $body,
		)
	);

	$to = techstore_cf_to();
	if ( ! $to ) {
		return false;
	}
	$headers = array(
		'Content-Type: text/plain; charset=UTF-8',
		'Reply-To: ' . str_replace( array( "\r", "\n", '<', '>', ',' ), '', $values['name'] ) . ' <' . $values['email'] . '>',
	);
	$sent = wp_mail( $to, $mail_subject, $body, $headers );
	if ( $id && ! is_wp_error( $id ) ) {
		update_post_meta( $id, '_ts_cf_sent', $sent ? 1 : 0 );
		update_post_meta( $id, '_ts_cf_email', $values['email'] );
	}
	return (bool) $sent;
}

add_shortcode( 'techstore_formular_contact', 'techstore_cf_render' );
/**
 * Formularul (sau confirmarea, după trimitere).
 *
 * @return string
 */
function techstore_cf_render() {
	if ( ! techstore_cf_on() ) {
		return '';
	}
	static $rendered = false;
	if ( $rendered ) {
		return ''; // O singură dată pe pagină (shortcode-ul și pagina Contact pot coincide).
	}
	$rendered = true;

	$out   = '<section class="ts-cf" id="formular-contact" aria-labelledby="ts-cf-title">';
	$out  .= '<h2 class="ts-cf__title" id="ts-cf-title">' . esc_html__( 'Trimite-ne un mesaj', 'techstore' ) . '</h2>';
	$token = isset( $_GET['mesaj'] ) ? sanitize_key( wp_unslash( $_GET['mesaj'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$done  = $token ? get_transient( 'ts_cf_done_' . $token ) : false;
	if ( $token ) {
		do_action( 'litespeed_control_set_nocache', 'techstore contact confirmation' );
	}
	if ( is_array( $done ) ) {
		$email = (string) techstore_opt( 'email' );
		$out  .= '<div class="ts-cf__done" role="status"><p class="ts-cf__done-title">' . esc_html__( 'Mulțumim! Mesajul a fost trimis.', 'techstore' ) . '</p><p>'
			. ( $done['sent']
				? esc_html__( 'Vă răspundem cât mai repede, de regulă în aceeași zi lucrătoare, la adresa de email indicată.', 'techstore' )
				: sprintf(
					/* translators: %s: email */
					esc_html__( 'Mesajul a fost înregistrat, dar emailul de notificare nu a plecat acum. Dacă este urgent, scrieți-ne la %s.', 'techstore' ),
					$email ? '<a href="' . esc_url( 'mailto:' . $email ) . '">' . esc_html( $email ) . '</a>' : ''
				) )
			. '</p></div></section>';
		return $out;
	}

	$state  = techstore_cf_state();
	$errors = $state['errors'] ?? array();
	$values = $state['values'] ?? array();

	$out .= '<form class="ts-cf__form" method="post" action="#formular-contact" novalidate>';
	if ( $errors ) {
		$out .= '<div class="ts-cf__errors" role="alert"><ul>';
		foreach ( $errors as $error ) {
			$out .= '<li>' . esc_html( $error ) . '</li>';
		}
		$out .= '</ul></div>';
	}
	$out .= '<div class="ts-cf__grid">';
	foreach ( techstore_cf_fields() as $key => $field ) {
		$id    = 'ts-cf-' . $key;
		$name  = 'ts_cf_' . $key;
		$value = $values[ $key ] ?? '';
		$req   = $field[2] ? ' required aria-required="true"' : '';
		$wide  = 'message' === $key || 'subject' === $key ? ' ts-cf__field--wide' : '';
		$out  .= '<p class="ts-cf__field' . $wide . '"><label for="' . esc_attr( $id ) . '">' . esc_html( $field[0] ) . ( $field[2] ? ' <span class="ts-cf__req" aria-hidden="true">*</span>' : '' ) . '</label>';
		if ( 'textarea' === $field[1] ) {
			$out .= '<textarea id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" rows="6" maxlength="5000"' . $req . '>' . esc_textarea( $value ) . '</textarea>';
		} elseif ( 'select' === $field[1] ) {
			$out .= '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '"' . $req . '><option value="">' . esc_html__( 'Alegeți subiectul', 'techstore' ) . '</option>';
			foreach ( techstore_cf_subjects() as $k => $label ) {
				$out .= '<option value="' . esc_attr( $k ) . '"' . selected( $value, $k, false ) . '>' . esc_html( $label ) . '</option>';
			}
			$out .= '</select>';
		} else {
			$auto = array( 'name' => 'name', 'email' => 'email', 'phone' => 'tel' );
			$out .= '<input type="' . esc_attr( $field[1] ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '"' . ( isset( $auto[ $key ] ) ? ' autocomplete="' . esc_attr( $auto[ $key ] ) . '"' : '' ) . $req . '>';
		}
		$out .= '</p>';
	}
	$out .= '</div>';

	$privacy = get_page_by_path( 'politica-de-confidentialitate' );
	$link    = $privacy && 'publish' === $privacy->post_status
		? '<a href="' . esc_url( get_permalink( $privacy ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Politica de confidențialitate', 'techstore' ) . '</a>'
		: esc_html__( 'Politica de confidențialitate', 'techstore' );
	$out .= '<p class="ts-cf__consent"><label><input type="checkbox" name="ts_cf_consent" value="1" required aria-required="true"' . checked( $values['consent'] ?? '', '1', false ) . '> '
		. sprintf(
			/* translators: %s: link către Politica de confidențialitate */
			esc_html__( 'Sunt de acord ca datele de mai sus să fie folosite pentru a-mi răspunde (detalii în %s).', 'techstore' ),
			$link
		) . ' <span class="ts-cf__req" aria-hidden="true">*</span></label></p>';
	$out .= '<p class="ts-cf__hp" aria-hidden="true"><label>Website <input type="text" name="ts_cf_website" tabindex="-1" autocomplete="off" value=""></label></p>';
	if ( is_user_logged_in() ) {
		$out .= '<input type="hidden" name="ts_cf_nonce" value="' . esc_attr( wp_create_nonce( 'ts_contact_form' ) ) . '">';
	}
	$out .= '<p class="ts-cf__actions"><button type="submit" name="ts_cf_submit" value="1" class="button ts-cf__send">' . esc_html__( 'Trimite mesajul', 'techstore' ) . '</button>';
	$out .= '<span class="ts-cf__note">' . esc_html__( 'Câmpurile marcate cu * sunt obligatorii.', 'techstore' ) . '</span></p>';
	$out .= '</form></section>';
	return $out;
}

add_filter( 'techstore_contact_after_cards', 'techstore_cf_append' );
/**
 * Formularul, sub cardurile de pe pagina Contact.
 *
 * @param string $html HTML-ul de după carduri.
 * @return string
 */
function techstore_cf_append( $html ) {
	return $html . techstore_cf_render();
}

add_filter( 'the_content', 'techstore_cf_contact_page_fallback', 25 );
/**
 * Dacă pagina „contact” a fost editată și nu mai are [techstore_contact], formularul se adaugă la final.
 *
 * @param string $content Conținutul.
 * @return string
 */
function techstore_cf_contact_page_fallback( $content ) {
	if ( ! techstore_cf_on() || ! is_page( 'contact' ) || ! in_the_loop() || ! is_main_query() || false !== strpos( (string) $content, 'ts-cf' ) ) {
		return $content;
	}
	return $content . techstore_cf_render();
}

add_action( 'admin_init', 'techstore_cf_cleanup' );
/**
 * Șterge copiile mai vechi de 12 luni (o dată pe zi). Emailurile din căsuța magazinului nu sunt atinse.
 */
function techstore_cf_cleanup() {
	if ( get_transient( 'ts_cf_cleanup' ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	set_transient( 'ts_cf_cleanup', 1, DAY_IN_SECONDS );
	$old = get_posts(
		array(
			'post_type'      => TECHSTORE_CONTACT_CPT,
			'post_status'    => 'any',
			'posts_per_page' => 200,
			'fields'         => 'ids',
			'date_query'     => array( array( 'before' => '12 months ago' ) ),
		)
	);
	foreach ( $old as $id ) {
		wp_delete_post( $id, true );
	}
}
