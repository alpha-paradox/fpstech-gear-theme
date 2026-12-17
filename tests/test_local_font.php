<?php
/**
 * Teste pentru inc/local-font.php (fontul Inter de pe site).
 * Rulare: php tests/test_local_font.php
 */

define( 'ABSPATH', __DIR__ );
define( 'TECHSTORE_URI', 'https://example.test/wp-content/themes/blocksy-child-techstore' );
function add_action( $tag, $fn, $prio = 10, $args = 1 ) {}

$GLOBALS['opts'] = array();
function techstore_opt( $k ) { return $GLOBALS['opts'][ $k ] ?? false; }
function esc_url( $u ) { return $u; }

require dirname( __DIR__ ) . '/blocksy-child-techstore/inc/local-font.php';

$fail = 0;
function same( $name, $got, $want ) {
	global $fail;
	if ( $got === $want ) { echo "ok   $name\n"; } else { $fail++; echo "FAIL $name [got=" . json_encode( $got ) . ' want=' . json_encode( $want ) . "]\n"; }
}
function check( $name, $cond ) { same( $name, (bool) $cond, true ); }

$GLOBALS['opts'] = array( 'google_font' => true, 'font_local' => true );
same( 'activ: Inter + local bifate', techstore_local_font_active(), true );
$GLOBALS['opts']['font_local'] = false;
same( 'oprit: fontul revine la Google', techstore_local_font_active(), false );
$GLOBALS['opts'] = array( 'google_font' => false, 'font_local' => true );
same( 'fără „Fontul Inter”: nu se încarcă nimic', techstore_local_font_active(), false );
$GLOBALS['opts'] = array( 'google_font' => true, 'font_local' => true, 'safe_mode' => true );
same( 'modul sigur: nimic', techstore_local_font_active(), false );

$css = techstore_local_font_css( 'https://example.test/f' );
same( 'două fișiere, ambele se cer din temă', substr_count( $css, 'url(https://example.test/f/inter-' ), 2 );
same( 'fără nicio adresă Google', preg_match( '/google|gstatic/i', $css ), 0 );
check( 'font variabil 100–900, display swap', false !== strpos( $css, 'font-weight:100 900;font-display:swap' ) );
check( 'ă (U+0103), ș (U+0219), ț (U+021B) intră în latin-ext', false !== strpos( $css, 'U+0100-02BA' ) );
check( 'font de rezervă cu dimensiunile lui Inter', false !== strpos( $css, 'font-family:"Inter Fallback"' ) && false !== strpos( $css, 'size-adjust:107.4%' ) );

foreach ( array_keys( techstore_local_font_files() ) as $file ) {
	check( "fișierul există: $file", is_file( dirname( __DIR__ ) . '/blocksy-child-techstore/assets/fonts/' . $file ) );
	check( "e woff2 real: $file", 'wOF2' === file_get_contents( dirname( __DIR__ ) . '/blocksy-child-techstore/assets/fonts/' . $file, false, null, 0, 4 ) );
}
check( 'licența OFL e inclusă', is_file( dirname( __DIR__ ) . '/blocksy-child-techstore/assets/fonts/Inter-OFL.txt' ) );

$GLOBALS['opts'] = array( 'google_font' => true, 'font_local' => true );
ob_start();
techstore_local_font_preload();
$out = ob_get_clean();
same( 'preload pentru ambele fișiere, cu crossorigin', array( substr_count( $out, 'rel="preload"' ), substr_count( $out, 'crossorigin' ) ), array( 2, 2 ) );
$GLOBALS['opts']['font_local'] = false;
ob_start();
techstore_local_font_preload();
same( 'fără preload când e oprit', ob_get_clean(), '' );

echo $fail ? "\n$fail TESTE ESUATE\n" : "\nALL PASSED\n";
exit( $fail ? 1 : 0 );
