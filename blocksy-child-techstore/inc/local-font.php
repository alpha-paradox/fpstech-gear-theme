<?php
/**
 * Fontul Inter servit de pe site (v3.10.2), fără Google Fonts.
 *
 * Fișierele sunt în assets/fonts/ (Inter, licență SIL OFL, vezi Inter-OFL.txt): fontul variabil
 * (greutăți 100–900) în două părți, „latin” și „latin-ext” (ă, â, î, ș, ț, ő, ű sunt în a doua).
 * Faptul că vine de pe același site înseamnă: nicio adresă IP trimisă la Google (GDPR) și nicio
 * cerere către alt server. Cele două fișiere se încarcă din timp (preload), iar un font de rezervă
 * cu aceleași dimensiuni ca Inter („Inter Fallback”) face ca textul să nu se mute când fontul
 * apare (altfel titlul din prima secțiune „sare”).
 *
 * Se aplică doar dacă sunt bifate „Fontul Inter” și „Fontul Inter de pe site” din Design.
 *
 * @package techstore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Se folosește fontul de pe site?
 *
 * @return bool
 */
function techstore_local_font_active() {
	return ! techstore_opt( 'safe_mode' ) && techstore_opt( 'google_font' ) && techstore_opt( 'font_local' );
}

/**
 * Fișierele fontului: nume => interval de caractere.
 *
 * @return array<string,string>
 */
function techstore_local_font_files() {
	return array(
		'inter-latin-wght-normal.woff2'     => 'U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+0304,U+0308,U+0329,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD',
		'inter-latin-ext-wght-normal.woff2' => 'U+0100-02BA,U+02BD-02C5,U+02C7-02CC,U+02CE-02D7,U+02DD-02FF,U+0304,U+0308,U+0329,U+1D00-1DBF,U+1E00-1E9F,U+1EF2-1EFF,U+2020,U+20A0-20AB,U+20AD-20C0,U+2113,U+2C60-2C7F,U+A720-A7FF',
	);
}

/**
 * CSS-ul fontului (funcție pură, testabilă).
 *
 * @param string $base Adresa folderului cu fonturi, fără „/” la final.
 * @return string
 */
function techstore_local_font_css( $base ) {
	$css = '';
	foreach ( techstore_local_font_files() as $file => $range ) {
		$css .= '@font-face{font-family:Inter;font-style:normal;font-weight:100 900;font-display:swap;src:url(' . $base . '/' . $file . ') format("woff2");unicode-range:' . $range . ';}';
	}
	// Rezerva cu dimensiunile lui Inter: textul nu se mută când se încarcă fontul adevărat.
	$css .= '@font-face{font-family:"Inter Fallback";src:local("Arial"),local("Helvetica Neue"),local("Helvetica");size-adjust:107.4%;ascent-override:90.2%;descent-override:22.5%;line-gap-override:0%;}';
	return $css;
}

add_action( 'wp_head', 'techstore_local_font_preload', 1 );
/**
 * Fișierele fontului se cer din timp, înainte ca browserul să descopere textul.
 */
function techstore_local_font_preload() {
	if ( ! techstore_local_font_active() ) {
		return;
	}
	foreach ( array_keys( techstore_local_font_files() ) as $file ) {
		printf( "<link rel=\"preload\" href=\"%s\" as=\"font\" type=\"font/woff2\" crossorigin>\n", esc_url( TECHSTORE_URI . '/assets/fonts/' . $file ) );
	}
}
