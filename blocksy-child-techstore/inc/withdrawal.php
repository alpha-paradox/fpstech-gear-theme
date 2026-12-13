<?php
/**
 * Funcția online de retragere din contract (art. 11¹ din OUG nr. 34/2014, în vigoare din 19 iunie 2026).
 *
 * Shortcode-ul [techstore_retragere] (pus pe pagina „Retragere din contract”) afișează butonul
 * „Retrageți-vă din contract aici”, formularul și butonul de confirmare „Confirmați retragerea”.
 * La trimitere:
 *  - declarația se păstrează ca articol privat (WooCommerce → Retrageri din contract);
 *  - magazinul primește un email, iar clientul o confirmare de primire, pe email (suport durabil),
 *    cu conținutul declarației, data și ora;
 *  - dacă numărul comenzii și emailul se potrivesc cu o comandă, declarația apare ca notă în comandă.
 *
 * Pagina e servită din cache (LiteSpeed), deci formularul nu folosește nonce pentru vizitatori
 * (nonce-ul ar expira în pagina din cache); protecția e un câmp-capcană și o limită pe IP.
 * Pentru utilizatorii autentificați (fără cache) se verifică și nonce-ul.
 *
 * @package techstore
 */

defined( 'ABSPATH' ) || exit;

const TECHSTORE_WITHDRAW_CPT   = 'ts_retragere';
const TECHSTORE_WITHDRAW_SLUG  = 'retragere-din-contract';
const TECHSTORE_WITHDRAW_LIMIT = 5; // Declarații pe oră, de la aceeași adresă IP.

/**
 * Funcția e pornită?
 *
 * @return bool
 */
function techstore_withdraw_on() {
	return (bool) techstore_opt( 'withdraw_enabled' );
}

add_action( 'init', 'techstore_withdraw_register' );
/**
 * Tipul de conținut privat în care se păstrează declarațiile.
 */
function techstore_withdraw_register() {
	$can = current_user_can( 'manage_woocommerce' ) || current_user_can( 'manage_options' );
	register_post_type(
		TECHSTORE_WITHDRAW_CPT,
		array(
			'labels'              => array(
				'name'          => __( 'Retrageri din contract', 'techstore' ),
				'singular_name' => __( 'Retragere din contract', 'techstore' ),
				'menu_name'     => __( 'Retrageri din contract', 'techstore' ),
				'edit_item'     => __( 'Declarație de retragere', 'techstore' ),
				'search_items'  => __( 'Caută declarații', 'techstore' ),
				'not_found'     => __( 'Nicio declarație de retragere.', 'techstore' ),
			),
			'public'              => false,
			'publicly_queryable'  => false,
			'exclude_from_search' => true,
			'show_in_rest'        => false,
			'show_in_nav_menus'   => false,
			'show_ui'             => $can,
			'show_in_menu'        => $can ? ( class_exists( 'WooCommerce' ) ? 'woocommerce' : true ) : false,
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
 * Adresa paginii cu formularul (sau șir gol dacă pagina nu există / nu e publicată).
 *
 * @return string
 */
function techstore_withdraw_page_url() {
	$page = get_page_by_path( TECHSTORE_WITHDRAW_SLUG );
	if ( ! $page || 'publish' !== $page->post_status ) {
		return '';
	}
	return (string) get_permalink( $page ); // Prefixul limbii (/en/, /hu/) îl pune filtrul home_url din inc/i18n.php.
}

/**
 * Emailul care primește declarațiile.
 *
 * @return string
 */
function techstore_withdraw_shop_email() {
	foreach ( array( techstore_opt( 'withdraw_email' ), techstore_opt( 'email' ), get_option( 'admin_email' ) ) as $email ) {
		if ( is_email( (string) $email ) ) {
			return (string) $email;
		}
	}
	return '';
}

/**
 * Câmpurile formularului: cheie => [etichetă, tip, obligatoriu].
 *
 * @return array<string, array{0:string,1:string,2:bool}>
 */
function techstore_withdraw_fields() {
	return array(
		'name'     => array( __( 'Nume și prenume', 'techstore' ), 'text', true ),
		'email'    => array( __( 'Email (aici primiți confirmarea)', 'techstore' ), 'email', true ),
		'phone'    => array( __( 'Telefon', 'techstore' ), 'tel', false ),
		'order'    => array( __( 'Numărul comenzii', 'techstore' ), 'text', true ),
		'received' => array( __( 'Data primirii produselor', 'techstore' ), 'date', false ),
		'products' => array( __( 'Produsele pentru care vă retrageți (gol = toată comanda)', 'techstore' ), 'textarea', false ),
		'iban'     => array( __( 'IBAN și titular cont, pentru rambursare (doar dacă ați plătit ramburs)', 'techstore' ), 'text', false ),
		'message'  => array( __( 'Alte mențiuni', 'techstore' ), 'textarea', false ),
	);
}

/**
 * Valorile trimise, curățate.
 *
 * @param array $src $_POST sau valori de precompletare.
 * @return array<string,string>
 */
function techstore_withdraw_clean( $src ) {
	$out = array();
	foreach ( techstore_withdraw_fields() as $key => $field ) {
		$raw = isset( $src[ 'ts_w_' . $key ] ) ? wp_unslash( $src[ 'ts_w_' . $key ] ) : '';
		$raw = is_string( $raw ) ? $raw : '';
		if ( 'textarea' === $field[1] ) {
			$out[ $key ] = mb_substr( sanitize_textarea_field( $raw ), 0, 2000 );
		} elseif ( 'email' === $field[1] ) {
			$out[ $key ] = sanitize_email( $raw );
		} else {
			$out[ $key ] = mb_substr( sanitize_text_field( $raw ), 0, 200 );
		}
	}
	$out['order'] = ltrim( $out['order'], '#' );
	if ( '' !== $out['received'] && ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $out['received'] ) ) {
		$out['received'] = '';
	}
	return $out;
}

/**
 * Validează valorile.
 *
 * @param array<string,string> $values Valori curățate.
 * @return string[] Erori.
 */
function techstore_withdraw_validate( $values ) {
	$errors = array();
	foreach ( techstore_withdraw_fields() as $key => $field ) {
		if ( $field[2] && '' === trim( $values[ $key ] ) ) {
			/* translators: %s: numele câmpului */
			$errors[] = sprintf( __( 'Completați câmpul „%s”.', 'techstore' ), $field[0] );
		}
	}
	if ( '' !== $values['email'] && ! is_email( $values['email'] ) ) {
		$errors[] = __( 'Adresa de email nu pare corectă.', 'techstore' );
	}
	return $errors;
}

/**
 * Cheia limitei pe IP (adresa nu se păstrează, doar un hash).
 *
 * @return string
 */
function techstore_withdraw_rate_key() {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	return 'ts_wd_' . substr( hash_hmac( 'sha256', $ip, wp_salt( 'nonce' ) ), 0, 24 );
}

/**
 * Starea formularului în cererea curentă (erori și valori, după o trimitere nereușită).
 *
 * @param array|null $set Valoare nouă.
 * @return array
 */
function techstore_withdraw_state( $set = null ) {
	static $state = array();
	if ( null !== $set ) {
		$state = $set;
	}
	return $state;
}

add_action( 'template_redirect', 'techstore_withdraw_handle', 5 );
/**
 * Primește declarația.
 */
function techstore_withdraw_handle() {
	// phpcs:disable WordPress.Security.NonceVerification -- vezi comentariul din antetul fișierului.
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || empty( $_POST['ts_withdraw_submit'] ) || ! techstore_withdraw_on() ) {
		return;
	}
	if ( function_exists( 'nocache_headers' ) ) {
		nocache_headers();
	}
	do_action( 'litespeed_control_set_nocache', 'techstore withdrawal form' );

	$values = techstore_withdraw_clean( $_POST );

	// Câmp-capcană: roboții îl completează; nu salvăm nimic și afișăm un mesaj general.
	if ( ! empty( $_POST['ts_w_website'] ) ) {
		techstore_withdraw_state( array( 'errors' => array( __( 'Declarația nu a putut fi trimisă. Vă rugăm să ne scrieți pe email.', 'techstore' ) ), 'values' => $values ) );
		return;
	}
	// phpcs:enable

	$errors = techstore_withdraw_validate( $values );
	if ( is_user_logged_in() && ! wp_verify_nonce( isset( $_POST['ts_w_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['ts_w_nonce'] ) ) : '', 'ts_withdraw' ) ) {
		$errors[] = __( 'Sesiunea a expirat. Reîncărcați pagina și trimiteți din nou.', 'techstore' );
	}
	$rate_key = techstore_withdraw_rate_key();
	$count    = (int) get_transient( $rate_key );
	if ( $count >= TECHSTORE_WITHDRAW_LIMIT ) {
		$errors[] = __( 'Prea multe declarații trimise de la această conexiune. Încercați din nou peste o oră sau scrieți-ne pe email.', 'techstore' );
	}
	if ( $errors ) {
		techstore_withdraw_state( array( 'errors' => $errors, 'values' => $values ) );
		return;
	}
	set_transient( $rate_key, $count + 1, HOUR_IN_SECONDS );

	$result = techstore_withdraw_save( $values );
	if ( is_wp_error( $result ) ) {
		techstore_withdraw_state( array( 'errors' => array( $result->get_error_message() ), 'values' => $values ) );
		return;
	}

	$token = strtolower( wp_generate_password( 24, false ) );
	set_transient( 'ts_wd_done_' . $token, $result, HOUR_IN_SECONDS );
	$back = wp_get_referer();
	$back = $back ? $back : techstore_withdraw_page_url();
	$back = $back ? $back : home_url( '/' );
	wp_safe_redirect( add_query_arg( 'retragere', $token, remove_query_arg( array( 'retragere', 'comanda' ), $back ) ) . '#retragere' );
	exit;
}

/**
 * Textul declarației (același în email, în arhivă și în nota din comandă).
 *
 * @param array<string,string> $values Valori.
 * @param string               $ref    Numărul de înregistrare.
 * @param string               $when   Data și ora.
 * @return string
 */
function techstore_withdraw_text( $values, $ref, $when ) {
	$name  = (string) techstore_opt( 'company_name' );
	$lines = array(
		/* translators: 1: numărul de înregistrare, 2: data și ora */
		sprintf( __( 'Declarație de retragere din contract nr. %1$s, primită la %2$s.', 'techstore' ), $ref, $when ),
		'',
		/* translators: %s: denumirea firmei */
		sprintf( __( 'Către %s:', 'techstore' ), $name ? $name : get_bloginfo( 'name' ) ),
		__( 'Vă informez prin prezenta despre retragerea mea din contractul de vânzare a produselor de mai jos.', 'techstore' ),
		'',
	);
	foreach ( techstore_withdraw_fields() as $key => $field ) {
		if ( '' !== $values[ $key ] ) {
			$lines[] = $field[0] . ': ' . $values[ $key ];
		}
	}
	return implode( "\n", $lines );
}

/**
 * Salvează declarația, trimite emailurile și o leagă de comandă.
 *
 * @param array<string,string> $values Valori validate.
 * @return array{ref:string, when:string, order:string, mailed:bool}|WP_Error
 */
function techstore_withdraw_save( $values ) {
	$when = wp_date( 'j F Y, H:i' );
	$id   = wp_insert_post(
		array(
			'post_type'   => TECHSTORE_WITHDRAW_CPT,
			'post_status' => 'private',
			'post_title'  => $values['name'] . ' – #' . $values['order'],
		),
		true
	);
	if ( is_wp_error( $id ) || ! $id ) {
		return new WP_Error( 'save', __( 'Declarația nu a putut fi înregistrată. Vă rugăm să ne scrieți pe email; termenul de retragere se respectă și așa.', 'techstore' ) );
	}
	$ref  = 'R-' . wp_date( 'Ymd' ) . '-' . $id;
	$text = techstore_withdraw_text( $values, $ref, $when );

	wp_update_post(
		wp_slash(
			array(
				'ID'           => $id,
				'post_title'   => $ref . ' – ' . $values['name'] . ' – #' . $values['order'],
				'post_content' => $text,
			)
		)
	);
	update_post_meta( $id, '_ts_withdraw_values', $values );
	update_post_meta( $id, '_ts_withdraw_ref', $ref );
	update_post_meta( $id, '_ts_withdraw_lang', function_exists( 'techstore_lang' ) ? techstore_lang() : '' );

	// Legătura cu comanda: doar dacă și emailul se potrivește (fără să spunem vizitatorului dacă există).
	if ( function_exists( 'wc_get_order' ) && ctype_digit( $values['order'] ) ) {
		$order = wc_get_order( (int) $values['order'] );
		if ( $order && 0 === strcasecmp( (string) $order->get_billing_email(), $values['email'] ) ) {
			/* translators: %s: numărul de înregistrare */
			$order->add_order_note( sprintf( __( 'Clientul a trimis online declarația de retragere din contract %s. Detalii în WooCommerce → Retrageri din contract.', 'techstore' ), $ref ) . "\n\n" . $text );
			update_post_meta( $id, '_ts_withdraw_order_id', $order->get_id() );
		}
	}

	$site    = get_bloginfo( 'name' );
	$shop    = techstore_withdraw_shop_email();
	$headers = array( 'Content-Type: text/plain; charset=UTF-8' );

	// Confirmarea pentru client (suport durabil): conținutul, data și ora.
	$body = __( 'Bună ziua,', 'techstore' ) . "\n\n"
		. __( 'Am primit declarația dumneavoastră de retragere din contract. Mai jos găsiți conținutul ei, data și ora primirii.', 'techstore' ) . "\n\n"
		. $text . "\n\n"
		. __( 'Ce urmează: vă contactăm cu instrucțiunile de returnare. Trimiteți produsele în cel mult 14 zile de la această declarație. Rambursăm sumele plătite în cel mult 14 zile de la primirea declarației; putem amâna rambursarea până primim produsele sau dovada expedierii lor.', 'techstore' ) . "\n\n"
		. $site . ( $shop ? ' – ' . $shop : '' );
	$customer_headers = $headers;
	if ( $shop ) {
		$customer_headers[] = 'Reply-To: ' . $shop;
	}
	/* translators: 1: numărul de înregistrare, 2: numele site-ului */
	$mailed = wp_mail( $values['email'], sprintf( __( 'Confirmare de primire – retragere din contract %1$s – %2$s', 'techstore' ), $ref, $site ), $body, $customer_headers );

	if ( $shop ) {
		$shop_headers   = $headers;
		$shop_headers[] = 'Reply-To: ' . $values['name'] . ' <' . $values['email'] . '>';
		wp_mail(
			$shop,
			/* translators: 1: numărul de înregistrare, 2: numărul comenzii */
			sprintf( __( 'Declarație nouă de retragere din contract %1$s (comanda #%2$s)', 'techstore' ), $ref, $values['order'] ),
			$text . "\n\n" . admin_url( 'post.php?post=' . $id . '&action=edit' ),
			$shop_headers
		);
	}
	update_post_meta( $id, '_ts_withdraw_mailed', $mailed ? 1 : 0 );

	return array(
		'ref'    => $ref,
		'when'   => $when,
		'order'  => $values['order'],
		'mailed' => (bool) $mailed,
	);
}

add_shortcode( 'techstore_retragere', 'techstore_withdraw_shortcode' );
/**
 * [techstore_retragere] – butonul, formularul și confirmarea.
 *
 * @return string
 */
function techstore_withdraw_shortcode() {
	if ( ! techstore_withdraw_on() ) {
		$email = (string) techstore_opt( 'email' );
		return $email ? '<p>' . sprintf(
			/* translators: %s: email */
			esc_html__( 'Pentru retragerea din contract, scrieți-ne la %s.', 'techstore' ),
			'<a href="' . esc_url( 'mailto:' . $email ) . '">' . esc_html( $email ) . '</a>'
		) . '</p>' : '';
	}

	$out = '<div class="ts-withdraw" id="retragere">';

	// Confirmarea, după trimitere.
	$token = isset( $_GET['retragere'] ) ? sanitize_key( wp_unslash( $_GET['retragere'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$done  = $token ? get_transient( 'ts_wd_done_' . $token ) : false;
	if ( $token ) {
		do_action( 'litespeed_control_set_nocache', 'techstore withdrawal confirmation' );
	}
	if ( is_array( $done ) ) {
		$out .= '<div class="ts-withdraw__done" role="status">';
		$out .= '<p class="ts-withdraw__done-title">' . esc_html__( 'Declarația de retragere a fost înregistrată.', 'techstore' ) . '</p>';
		$out .= '<p>' . sprintf(
			/* translators: 1: numărul de înregistrare, 2: data și ora, 3: numărul comenzii */
			esc_html__( 'Număr de înregistrare: %1$s · primită la %2$s · comanda #%3$s.', 'techstore' ),
			'<strong>' . esc_html( $done['ref'] ) . '</strong>',
			esc_html( $done['when'] ),
			esc_html( $done['order'] )
		) . '</p>';
		$out .= '<p>' . ( $done['mailed']
			? esc_html__( 'V-am trimis pe email confirmarea de primire, cu conținutul declarației, data și ora. Dacă nu o găsiți, verificați și dosarul Spam.', 'techstore' )
			: esc_html__( 'Declarația este înregistrată, dar emailul de confirmare nu a putut fi trimis acum. Păstrați numărul de înregistrare de mai sus; vă contactăm noi.', 'techstore' ) ) . '</p>';
		$out .= '</div></div>';
		return $out;
	}

	$state  = techstore_withdraw_state();
	$errors = $state['errors'] ?? array();
	$values = $state['values'] ?? techstore_withdraw_prefill();

	$out .= '<details class="ts-withdraw__box"' . ( $errors || ! empty( $values['order'] ) ? ' open' : '' ) . '>';
	$out .= '<summary class="ts-withdraw__open">' . esc_html__( 'Retrageți-vă din contract aici', 'techstore' ) . '</summary>';
	$out .= '<form class="ts-withdraw__form" method="post" action="' . esc_url( techstore_withdraw_page_url() ? techstore_withdraw_page_url() : '' ) . '#retragere" novalidate>';

	if ( $errors ) {
		$out .= '<div class="ts-withdraw__errors" role="alert"><ul>';
		foreach ( $errors as $error ) {
			$out .= '<li>' . esc_html( $error ) . '</li>';
		}
		$out .= '</ul></div>';
	}

	$out .= '<p class="ts-withdraw__intro">' . esc_html__( 'Câmpurile marcate cu * sunt obligatorii. După „Confirmați retragerea” primiți imediat pe email confirmarea de primire.', 'techstore' ) . '</p>';
	$out .= '<div class="ts-withdraw__grid">';
	foreach ( techstore_withdraw_fields() as $key => $field ) {
		$id    = 'ts-w-' . $key;
		$name  = 'ts_w_' . $key;
		$value = $values[ $key ] ?? '';
		$req   = $field[2] ? ' required aria-required="true"' : '';
		$wide  = 'textarea' === $field[1] || 'iban' === $key ? ' ts-withdraw__field--wide' : '';
		$out  .= '<p class="ts-withdraw__field' . $wide . '"><label for="' . esc_attr( $id ) . '">' . esc_html( $field[0] ) . ( $field[2] ? ' <span aria-hidden="true">*</span>' : '' ) . '</label>';
		if ( 'textarea' === $field[1] ) {
			$out .= '<textarea id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" rows="3"' . $req . '>' . esc_textarea( $value ) . '</textarea>';
		} else {
			$auto = array( 'name' => 'name', 'email' => 'email', 'phone' => 'tel' );
			$out .= '<input type="' . esc_attr( $field[1] ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '"' . ( isset( $auto[ $key ] ) ? ' autocomplete="' . esc_attr( $auto[ $key ] ) . '"' : '' ) . $req . '>';
		}
		$out .= '</p>';
	}
	$out .= '</div>';

	// Câmp-capcană, ascuns pentru oameni.
	$out .= '<p class="ts-withdraw__hp" aria-hidden="true"><label>Website <input type="text" name="ts_w_website" tabindex="-1" autocomplete="off" value=""></label></p>';
	if ( is_user_logged_in() ) {
		$out .= '<input type="hidden" name="ts_w_nonce" value="' . esc_attr( wp_create_nonce( 'ts_withdraw' ) ) . '">';
	}
	$out .= '<p class="ts-withdraw__actions"><button type="submit" name="ts_withdraw_submit" value="1" class="button ts-withdraw__confirm">' . esc_html__( 'Confirmați retragerea', 'techstore' ) . '</button></p>';
	$out .= '</form></details></div>';

	return $out;
}

/**
 * Precompletare din linkul „Retrageți-vă din contract aici” din pagina comenzii (doar pentru proprietarul comenzii).
 *
 * @return array<string,string>
 */
function techstore_withdraw_prefill() {
	$values = array_fill_keys( array_keys( techstore_withdraw_fields() ), '' );
	$number = isset( $_GET['comanda'] ) ? absint( wp_unslash( $_GET['comanda'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
	if ( ! $number || ! is_user_logged_in() || ! function_exists( 'wc_get_order' ) ) {
		return $values;
	}
	$order = wc_get_order( $number );
	if ( ! $order || (int) $order->get_customer_id() !== get_current_user_id() ) {
		return $values;
	}
	$values['order'] = (string) $order->get_order_number();
	$values['name']  = trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() );
	$values['email'] = (string) $order->get_billing_email();
	$values['phone'] = (string) $order->get_billing_phone();
	return $values;
}

add_action( 'woocommerce_order_details_after_order_table', 'techstore_withdraw_order_link', 20 );
/**
 * Linkul către formular în pagina comenzii (Contul meu → Comenzi → Vezi și pagina de mulțumire).
 *
 * @param WC_Order $order Comanda.
 */
function techstore_withdraw_order_link( $order ) {
	if ( ! techstore_withdraw_on() || ! $order instanceof WC_Order || in_array( $order->get_status(), array( 'cancelled', 'refunded', 'failed' ), true ) ) {
		return;
	}
	$created = $order->get_date_created();
	if ( $created && $created->getTimestamp() < time() - 60 * DAY_IN_SECONDS ) {
		return; // Termenul de 14 zile de la primire a trecut sigur.
	}
	$url = techstore_withdraw_page_url();
	if ( ! $url ) {
		return;
	}
	echo '<p class="ts-withdraw-link"><a href="' . esc_url( add_query_arg( 'comanda', $order->get_id(), $url ) . '#retragere' ) . '">' . esc_html__( 'Retrageți-vă din contract aici', 'techstore' ) . '</a></p>';
}
