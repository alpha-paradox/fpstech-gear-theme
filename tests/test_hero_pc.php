<?php
/**
 * Teste pentru prima secțiune cu calculatorul și lumini LED (inc/hero-pc.php).
 * Fără WordPress, cu simulări minime.
 *
 * Rulare: php tests/test_hero_pc.php
 */

define( 'ABSPATH', __DIR__ );
$GLOBALS['hooks'] = array();
function add_action( $tag, $fn, $prio = 10, $args = 1 ) { $GLOBALS['hooks'][ $tag ][] = $fn; }
function add_filter( $tag, $fn, $prio = 10, $args = 1 ) { $GLOBALS['hooks'][ $tag ][] = $fn; }
function esc_url( $u ) { return htmlspecialchars( (string) $u, ENT_QUOTES ); }
function esc_attr( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); }

require dirname( __DIR__ ) . '/blocksy-child-techstore/inc/hero-pc.php';

$fail = 0;
function same( $name, $got, $want ) {
	global $fail;
	if ( $got === $want ) {
		echo "ok   $name\n";
	} else {
		$fail++;
		echo "FAIL $name [got=" . json_encode( $got ) . ' want=' . json_encode( $want ) . "]\n";
	}
}
function has( $name, $haystack, $needle ) {
	same( $name, false !== strpos( $haystack, $needle ), true );
}

// Grupul „ts-hero” așa cum îl afișează WordPress (cu clasele de aranjare).
$group = "\n" . '<div class="wp-block-group ts-hero is-layout-constrained wp-block-group-is-layout-constrained">'
	. '<p class="ts-eyebrow">Componente PC</p><h1 class="wp-block-heading ts-hero__title">Titlu</h1>'
	. '<div class="wp-block-buttons ts-hero__actions"><div class="wp-block-button"><a href="/shop/">Vezi</a></div></div>'
	. '</div>' . "\n";
$img = '<img src="x.webp" alt="PC">';
$out = techstore_hero_pc_wrap( $group, $img, true );

has( 'clasa ts-hero--pc pe grup', $out, 'class="wp-block-group ts-hero is-layout-constrained wp-block-group-is-layout-constrained ts-hero--pc"' );
has( 'luminile la începutul grupului', $out, 'wp-block-group-is-layout-constrained ts-hero--pc"><div class="ts-hero__fx" aria-hidden="true">' );
has( 'textul în coloana stângă, neschimbat', $out, '<div class="ts-hero__grid"><div class="ts-hero__text"><p class="ts-eyebrow">Componente PC</p>' );
has( 'butoanele rămân în text', $out, '<a href="/shop/">Vezi</a></div></div></div><div class="ts-hero__pc">' );
has( 'poza în coloana dreaptă', $out, '<span class="ts-hero__podium" aria-hidden="true"></span><img src="x.webp" alt="PC"></div></div></div></div>' );
same( 'etichete <div> echilibrate', substr_count( $out, '<div' ), substr_count( $out, '</div>' ) );
same( 'textul de după grup rămâne', substr( $out, -1 ), "\n" );
same( 'fără „still” cu animațiile pornite', false === strpos( $out, 'ts-hero--still' ), true );

$still = techstore_hero_pc_wrap( $group, $img, false );
has( 'animații oprite: ts-hero--still', $still, 'ts-hero--pc ts-hero--still"' );

same( 'a doua trecere nu schimbă nimic', techstore_hero_pc_wrap( $out, $img, true ), $out );
same( 'alt grup: neschimbat', techstore_hero_pc_wrap( '<div class="wp-block-group ts-section">x</div>', $img ), '<div class="wp-block-group ts-section">x</div>' );
same( 'ts-hero-extra nu e ts-hero', techstore_hero_pc_wrap( '<div class="ts-hero-extra">x</div>', $img ), '<div class="ts-hero-extra">x</div>' );
same( 'fără închidere: neschimbat', techstore_hero_pc_wrap( '<div class="ts-hero">x', $img ), '<div class="ts-hero">x' );
same( 'nu e text: neschimbat', techstore_hero_pc_wrap( null, $img ), null );

// Eticheta <img>.
$tag = techstore_hero_pc_img_tag( array( 'src' => 'https://a.ro/p.webp', 'srcset' => 'https://a.ro/p-640.webp 640w, https://a.ro/p.webp 1000w', 'sizes' => '(max-width: 900px) 78vw, 520px', 'width' => 1000, 'height' => 1054, 'alt' => 'Calculator "gaming"' ) );
has( 'img: src', $tag, 'src="https://a.ro/p.webp"' );
has( 'img: alt scăpat', $tag, 'alt="Calculator &quot;gaming&quot;"' );
has( 'img: srcset', $tag, 'srcset="https://a.ro/p-640.webp 640w, https://a.ro/p.webp 1000w"' );
has( 'img: dimensiuni', $tag, 'width="1000" height="1054"' );
has( 'img: prioritate mare', $tag, 'fetchpriority="high"' );
$tag = techstore_hero_pc_img_tag( array( 'src' => 'https://a.ro/c.png', 'srcset' => '', 'sizes' => '', 'width' => 0, 'height' => 0, 'alt' => '' ) );
same( 'img proprie fără dimensiuni și srcset', false === strpos( $tag, 'width=' ) && false === strpos( $tag, 'srcset=' ), true );

echo $fail ? "\n$fail teste au eșuat\n" : "\nToate testele au trecut\n";
exit( $fail ? 1 : 0 );
