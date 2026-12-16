<?php
/**
 * Insigna NETOPIA: normalizarea codului lipit în setări și adresa iframe-ului.
 * Rulare: php tests/test_netopia_badge.php
 */
define( 'ABSPATH', __DIR__ );
define( 'TECHSTORE_DIR', dirname( __DIR__ ) . '/blocksy-child-techstore' );
$GLOBALS['opts'] = array();
function techstore_opt( $k ) { return $GLOBALS['opts'][ $k ] ?? ''; }
function add_action() {}
function add_filter() {}
function register_nav_menus() {}
function __( $s ) { return $s; }
$src = file_get_contents( TECHSTORE_DIR . '/inc/footer.php' );
preg_match( '/function techstore_netopia_badge_normalize\(.*?\n}\n/s', $src, $a );
preg_match( '/function techstore_netopia_badge_src\(.*?\n}\n/s', $src, $b );
eval( $a[0] . $b[0] );

$fail = 0;
function same( $name, $got, $want ) {
	global $fail;
	$ok = $got === $want;
	$fail += $ok ? 0 : 1;
	echo ( $ok ? 'ok   ' : 'FAIL ' ) . $name . ( $ok ? '' : ' [got=' . var_export( $got, true ) . ' want=' . var_export( $want, true ) . ']' ) . "\n";
}

$iframe = '<iframe src="https://mny.ro/npId.html?color=%23ffffff&version=vertical&secret=123456" style="border: none;width:100px;height:80px;" title="NETOPIA Payments"></iframe>';
same( 'codul iframe -> secret + verticală', techstore_netopia_badge_normalize( $iframe ), 'secret=123456&version=vertical' );
same( 'codul cu &amp; (din HTML) -> la fel', techstore_netopia_badge_normalize( str_replace( '&', '&amp;', $iframe ) ), 'secret=123456&version=vertical' );
same( 'doar adresa, orizontală', techstore_netopia_badge_normalize( 'https://mny.ro/npId.html?version=horizontal&secret=abc_9' ), 'secret=abc_9&version=horizontal' );
same( 'doar numărul secret', techstore_netopia_badge_normalize( ' 123456 ' ), 'secret=123456&version=vertical' );
same( 'valoarea deja salvată rămâne aceeași', techstore_netopia_badge_normalize( 'secret=123456&version=vertical' ), 'secret=123456&version=vertical' );
same( 'gol', techstore_netopia_badge_normalize( '' ), '' );
same( 'fără secret -> gol', techstore_netopia_badge_normalize( '<iframe src="https://mny.ro/npId.html?color=%23ffffff"></iframe>' ), '' );
same( 'secret cu caractere ciudate -> respins', techstore_netopia_badge_normalize( 'https://mny.ro/npId.html?secret=1"><script>' ), 'secret=1&version=vertical' );
$GLOBALS['opts']['netopia_badge'] = 'secret=123456&version=vertical';
same( 'adresa iframe: culoarea footer-ului (sigla albă)', techstore_netopia_badge_src(), 'https://mny.ro/npId.html?color=%2305080d&version=vertical&secret=123456' );
$GLOBALS['opts']['netopia_badge'] = '';
same( 'fără insignă: nicio adresă', techstore_netopia_badge_src(), '' );

echo $fail ? "\n$fail FAILED\n" : "\nALL PASSED\n";
exit( $fail ? 1 : 0 );
