<?php
/**
 * Stocarea setărilor: citire, validare, salvare, resetare, backup, export/import.
 *
 * Toate setările stau într-o singură opțiune: `techstore_settings`.
 * Înainte de orice resetare sau import, setările curente sunt salvate în
 * `techstore_settings_backup`, ca să poată fi restaurate dintr-un click.
 *
 * @package techstore
 */

defined( 'ABSPATH' ) || exit;

const TECHSTORE_OPTION        = 'techstore_settings';
const TECHSTORE_OPTION_BACKUP = 'techstore_settings_backup';

/**
 * Valorile implicite.
 *
 * @param string|null $tab Doar un tab (opțional).
 * @return array<string, mixed>
 */
function techstore_settings_defaults( $tab = null ) {
	$defaults = array();
	foreach ( techstore_settings_fields() as $key => $field ) {
		if ( null === $tab || $field['tab'] === $tab ) {
			$defaults[ $key ] = $field['default'];
		}
	}
	return $defaults;
}

/**
 * Toate setările, completate cu valorile implicite.
 * Câmpurile sincronizate cu WooCommerce se citesc din WooCommerce.
 *
 * @param bool $refresh Recitește din baza de date (după salvare).
 * @return array<string, mixed>
 */
function techstore_settings( $refresh = false ) {
	static $cache = null;
	if ( null !== $cache && ! $refresh ) {
		return $cache;
	}

	$saved = get_option( TECHSTORE_OPTION, null );
	if ( null === $saved ) {
		$saved = techstore_settings_migrate();
	}
	$settings = array_merge( techstore_settings_defaults(), is_array( $saved ) ? $saved : array() );

	foreach ( techstore_settings_fields() as $key => $field ) {
		if ( ! empty( $field['woo'] ) && techstore_woo_active() ) {
			$value = get_option( $field['woo'], null );
			if ( null !== $value && false !== $value ) {
				$settings[ $key ] = $value;
			}
		}
	}

	$cache = $settings;
	return $cache;
}

/**
 * O setare.
 *
 * @param string $key Cheia.
 * @return mixed
 */
function techstore_opt( $key ) {
	$settings = techstore_settings();
	$value    = $settings[ $key ] ?? null;

	// În engleză și maghiară, textele din setări (ex. „Livrare în 24–48h”) se afișează traduse.
	// Setările „lang_*” nu se traduc (sunt chiar traducerile proprii; altfel am intra într-un ciclu).
	if ( is_string( $value ) && 0 !== strpos( (string) $key, 'lang_' ) && function_exists( 'techstore_i18n_translate_option' ) ) {
		return techstore_i18n_translate_option( $key, $value );
	}
	return $value;
}

/**
 * Un modul e activ dacă setarea lui e bifată și modul sigur e oprit.
 *
 * @param string $key Cheia setării.
 * @return bool
 */
function techstore_module_on( $key ) {
	if ( techstore_opt( 'safe_mode' ) ) {
		return false;
	}
	return (bool) techstore_opt( $key );
}

/**
 * WooCommerce e activ?
 *
 * @return bool
 */
function techstore_woo_active() {
	return class_exists( 'WooCommerce' );
}

/**
 * Preia setările din versiunea 1.x (Customizer) la prima rulare.
 *
 * @return array<string, mixed>
 */
function techstore_settings_migrate() {
	$map = array(
		'utility_text'       => 'utility_text',
		'phone'              => 'phone',
		'email'              => 'email',
		'whatsapp'           => 'whatsapp',
		'whatsapp_message'   => 'whatsapp_message',
		'free_shipping_min'  => 'free_shipping_min',
		'show_utility_bar'   => 'utility_bar',
		'show_whatsapp'      => 'whatsapp_enabled',
		'show_trust_box'     => 'trust_box',
		'show_sticky_atc'    => 'sticky_atc',
		'own_stock_label'    => 'own_stock_label',
		'own_stock_delivery' => 'own_stock_delivery',
		'supplier_label'     => 'supplier_label',
		'supplier_delivery'  => 'supplier_delivery',
		'warranty_text'      => 'warranty_text',
		'return_text'        => 'return_text',
		'payment_text'       => 'payment_text',
		'support_text'       => 'support_text',
	);
	$migrated = array();
	foreach ( $map as $old => $new ) {
		$value = get_theme_mod( 'techstore_' . $old, null );
		if ( null !== $value ) {
			$migrated[ $new ] = $value;
		}
	}
	if ( $migrated ) {
		update_option( TECHSTORE_OPTION, techstore_settings_sanitize( $migrated, true ), false );
	}
	return $migrated;
}

/**
 * Validează valorile primite. Câmpurile lipsă primesc valoarea curentă
 * (sau implicită, dacă $fill_defaults e true).
 *
 * @param array $input         Valori brute.
 * @param bool  $fill_defaults Completează cu implicitele în loc de valorile curente.
 * @param array $only_keys     Validează doar aceste chei (tabul trimis).
 * @return array<string, mixed>
 */
function techstore_settings_sanitize( $input, $fill_defaults = false, $only_keys = array() ) {
	$fields  = techstore_settings_fields();
	$current = $fill_defaults ? techstore_settings_defaults() : techstore_settings();
	$clean   = array();

	foreach ( $fields as $key => $field ) {
		$in_scope = ! $only_keys || in_array( $key, $only_keys, true );

		if ( ! $in_scope || ( ! array_key_exists( $key, $input ) && 'checkbox' !== $field['type'] ) ) {
			$clean[ $key ] = $current[ $key ] ?? $field['default'];
			continue;
		}

		$raw = $input[ $key ] ?? null;

		switch ( $field['type'] ) {
			case 'checkbox':
				$clean[ $key ] = ! empty( $raw );
				break;

			case 'number':
				$value = is_numeric( $raw ) ? (int) $raw : (int) $field['default'];
				if ( isset( $field['min'] ) ) {
					$value = max( (int) $field['min'], $value );
				}
				if ( isset( $field['max'] ) ) {
					$value = min( (int) $field['max'], $value );
				}
				$clean[ $key ] = $value;
				break;

			case 'decimal':
				$value         = str_replace( ',', '.', (string) $raw );
				$clean[ $key ] = ( is_numeric( $value ) && (float) $value > 0 ) ? (string) round( (float) $value, 4 ) : (string) $field['default'];
				break;

			case 'select':
				$raw           = (string) $raw;
				$clean[ $key ] = array_key_exists( $raw, $field['options'] ) ? $raw : (string) $field['default'];
				break;

			case 'color':
				$color         = sanitize_hex_color( (string) $raw );
				$clean[ $key ] = $color ? $color : (string) $field['default'];
				break;

			case 'email':
				$clean[ $key ] = sanitize_email( (string) $raw );
				break;

			case 'textarea':
				// Text pe mai multe rânduri (ex. traducerile proprii); fără etichete HTML, limitat ca mărime.
				$clean[ $key ] = mb_substr( sanitize_textarea_field( (string) $raw ), 0, 20000 );
				break;

			default:
				if ( 'netopia_badge' === $key && function_exists( 'techstore_netopia_badge_normalize' ) ) {
					// Codul <iframe> ar fi șters de sanitize_text_field: păstrăm doar secretul și varianta.
					$clean[ $key ] = techstore_netopia_badge_normalize( (string) $raw );
					break;
				}
				// Separatorii pot fi un singur spațiu: nu le aplicăm trim.
				$clean[ $key ] = in_array( $key, array( 'thousand_sep', 'decimal_sep' ), true )
					? wp_strip_all_tags( (string) $raw )
					: sanitize_text_field( (string) $raw );
		}
	}

	return $clean;
}

/**
 * Salvează setările și sincronizează câmpurile WooCommerce.
 *
 * @param array $settings Setări validate.
 */
function techstore_settings_save( $settings ) {
	$theme_only = array();
	foreach ( techstore_settings_fields() as $key => $field ) {
		if ( ! empty( $field['woo'] ) ) {
			if ( techstore_woo_active() ) {
				update_option( $field['woo'], $settings[ $key ] );
			}
			continue;
		}
		$theme_only[ $key ] = $settings[ $key ];
	}
	update_option( TECHSTORE_OPTION, $theme_only, false );
	techstore_settings( true );

	// Setările schimbă aspectul paginilor: golim cache-ul LiteSpeed (dacă pluginul e activ).
	do_action( 'litespeed_purge_all' );

	/**
	 * După salvare (ex. replanificarea cursului BNR).
	 *
	 * @param array $settings Setările salvate.
	 */
	do_action( 'techstore_settings_saved', $settings );
}

/**
 * Salvează o copie a setărilor curente (înainte de reset sau import).
 *
 * @param string $reason Motivul (afișat la restaurare).
 */
function techstore_settings_backup( $reason ) {
	update_option(
		TECHSTORE_OPTION_BACKUP,
		array(
			'time'     => time(),
			'reason'   => $reason,
			'settings' => techstore_settings(),
		),
		false
	);
}

/**
 * Resetează la valorile implicite (tot sau doar un tab).
 *
 * @param string|null $tab Tab sau null pentru tot.
 */
function techstore_settings_reset( $tab = null ) {
	techstore_settings_backup( $tab ? 'reset_tab_' . $tab : 'reset_all' );

	$settings = techstore_settings();
	foreach ( techstore_settings_defaults( $tab ) as $key => $default ) {
		$settings[ $key ] = $default;
	}
	techstore_settings_save( $settings );
}

/**
 * Restaurează copia de dinainte de ultimul reset sau import.
 *
 * @return bool
 */
function techstore_settings_restore_backup() {
	$backup = get_option( TECHSTORE_OPTION_BACKUP );
	if ( empty( $backup['settings'] ) || ! is_array( $backup['settings'] ) ) {
		return false;
	}
	techstore_settings_save( techstore_settings_sanitize( $backup['settings'], true ) );
	delete_option( TECHSTORE_OPTION_BACKUP );
	return true;
}

/**
 * Export JSON.
 *
 * @return string
 */
function techstore_settings_export() {
	return (string) wp_json_encode(
		array(
			'theme'    => 'blocksy-child-techstore',
			'version'  => TECHSTORE_VERSION,
			'exported' => gmdate( 'c' ),
			'settings' => techstore_settings(),
		),
		JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
	);
}

/**
 * Import JSON.
 *
 * @param string $json Conținutul exportat anterior.
 * @return true|WP_Error
 */
function techstore_settings_import( $json ) {
	$data = json_decode( $json, true );
	if ( ! is_array( $data ) ) {
		return new WP_Error( 'invalid', __( 'Textul nu este un JSON valid.', 'techstore' ) );
	}
	$settings = $data['settings'] ?? $data;
	if ( ! is_array( $settings ) ) {
		return new WP_Error( 'invalid', __( 'Nu am găsit setări în fișier.', 'techstore' ) );
	}
	techstore_settings_backup( 'import' );
	// Câmpurile care lipsesc din fișier își păstrează valoarea curentă; bifele lipsă devin debifate doar dacă există în fișier.
	$merged = array_merge( techstore_settings(), array_intersect_key( $settings, techstore_settings_fields() ) );
	techstore_settings_save( techstore_settings_sanitize( $merged, true ) );
	return true;
}
