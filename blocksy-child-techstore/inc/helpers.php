<?php
/**
 * Funcții ajutătoare folosite în toată tema.
 *
 * @package techstore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Link WhatsApp (wa.me) din numărul setat în Customizer.
 *
 * @param string $message Mesaj precompletat (opțional).
 * @return string URL sau șir gol dacă nu e setat numărul.
 */
function techstore_whatsapp_url( $message = '' ) {
	$number = preg_replace( '/\D+/', '', (string) techstore_opt( 'whatsapp' ) );
	if ( '' === $number ) {
		return '';
	}
	// Număr românesc scris local (07xx...) → format internațional.
	if ( str_starts_with( $number, '07' ) ) {
		$number = '4' . $number;
	}
	$message = $message ? $message : (string) techstore_opt( 'whatsapp_message' );
	return 'https://wa.me/' . $number . ( $message ? '?text=' . rawurlencode( $message ) : '' );
}

/**
 * Link tel: dintr-un număr afișat.
 *
 * @param string $phone Numărul, în orice format.
 * @return string
 */
function techstore_tel_url( $phone ) {
	$clean = preg_replace( '/[^\d+]/', '', (string) $phone );
	return $clean ? 'tel:' . $clean : '';
}

/**
 * Iconițe SVG inline (fără fișiere externe, fără fonturi de iconițe).
 *
 * @param string $name Numele iconiței.
 * @return string Markup SVG (sigur, generat local).
 */
function techstore_icon( $name ) {
	$paths = array(
		'truck'    => '<path d="M3 7h11v8H3zM14 10h4l3 3v2h-7z"/><circle cx="7" cy="17" r="1.6"/><circle cx="17" cy="17" r="1.6"/>',
		'shield'   => '<path d="M12 3l7 3v5c0 4.5-3 8-7 10-4-2-7-5.5-7-10V6z"/><path d="M9 12l2 2 4-4"/>',
		'return'   => '<path d="M4 9h11a5 5 0 010 10H9"/><path d="M8 5L4 9l4 4"/>',
		'card'     => '<rect x="3" y="6" width="18" height="12" rx="2"/><path d="M3 10h18M7 15h3"/>',
		'chat'     => '<path d="M4 5h16v11H9l-5 4z"/><path d="M8 10h8M8 13h5"/>',
		'phone'    => '<path d="M6 3h3l2 5-2 1a11 11 0 006 6l1-2 5 2v3a2 2 0 01-2 2A17 17 0 014 5a2 2 0 012-2z"/>',
		'mail'     => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
		'check'    => '<path d="M5 12l4 4 10-10"/>',
		'clock'    => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
		'cpu'      => '<rect x="6" y="6" width="12" height="12" rx="2"/><rect x="9.5" y="9.5" width="5" height="5"/><path d="M9 3v3M15 3v3M9 18v3M15 18v3M3 9h3M3 15h3M18 9h3M18 15h3"/>',
		'gpu'      => '<rect x="2" y="7" width="20" height="10" rx="2"/><circle cx="9" cy="12" r="2.5"/><circle cx="16" cy="12" r="2.5"/><path d="M5 17v3"/>',
		'board'    => '<rect x="4" y="3" width="16" height="18" rx="2"/><rect x="7" y="6" width="5" height="5"/><path d="M15 6h2M15 9h2M7 14h10M7 17h10"/>',
		'ram'      => '<rect x="2" y="7" width="20" height="9" rx="1"/><path d="M6 10v3M10 10v3M14 10v3M18 10v3M5 16v2M19 16v2"/>',
		'ssd'      => '<rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="8" cy="12" r="1"/><path d="M12 9h6M12 12h6M12 15h4"/>',
		'psu'      => '<rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="10" cy="12" r="4"/><path d="M10 8v8M6 12h8M17 9v6"/>',
		'case'     => '<rect x="6" y="2" width="12" height="20" rx="2"/><circle cx="12" cy="15" r="3"/><path d="M9 6h6"/>',
		'monitor'  => '<rect x="2" y="4" width="20" height="13" rx="2"/><path d="M8 21h8M12 17v4"/>',
		'keyboard' => '<rect x="2" y="6" width="20" height="12" rx="2"/><path d="M6 10h.01M10 10h.01M14 10h.01M18 10h.01M7 14h10"/>',
		'cooler'   => '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="2"/><path d="M12 10c0-4 3-5 4-4M14 12c4 0 5 3 4 4M12 14c0 4-3 5-4 4M10 12c-4 0-5-3-4-4"/>',
		'laptop'   => '<rect x="4" y="5" width="16" height="11" rx="1.5"/><path d="M2 19h20"/>',
		'wrench'   => '<path d="M14 6a4 4 0 005 5l-8 8a2 2 0 01-3-3l8-8a4 4 0 01-2-2z"/>',
		'arrow'    => '<path d="M5 12h14M13 6l6 6-6 6"/>',
		'bolt'     => '<path d="M13 2L4 14h7l-1 8 9-12h-7z"/>',
		'pin'      => '<path d="M12 21s7-6.2 7-11a7 7 0 10-14 0c0 4.8 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/>',
		'globe'    =>'<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3 3 15 0 18M12 3c-3 3-3 15 0 18"/>',
		'gamepad'  => '<rect x="2" y="7" width="20" height="10" rx="5"/><path d="M7 10v4M5 12h4M16 11h.01M18 13h.01"/>',
		'users'    => '<circle cx="9" cy="8" r="3"/><path d="M3 20c0-3.3 2.7-6 6-6s6 2.7 6 6"/><circle cx="17" cy="9" r="2.5"/><path d="M17 14c2.5 0 4.5 2 4.5 4.5"/>',
	);
	if ( ! isset( $paths[ $name ] ) ) {
		return '';
	}
	return '<svg class="ts-icon ts-icon--' . esc_attr( $name ) . '" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths[ $name ] . '</svg>';
}
