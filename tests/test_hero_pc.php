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

// Al patrulea reper (migrarea 3.10.0).
$page = "<!-- wp:list {\"className\":\"ts-hero__points\"} -->\n<ul class=\"wp-block-list ts-hero__points\"><!-- wp:list-item -->\n<li>Garanție</li>\n<!-- /wp:list-item -->\n\n<!-- wp:list-item -->\n<li>Plată cu cardul sau ramburs</li>\n<!-- /wp:list-item --></ul>\n<!-- /wp:list -->\n<p>Altceva</p>";
$new  = techstore_hero_points_add( $page, 'Livrare în toată țara prin curier' );
has( 'reper: adăugat după plată', $new, "<li>Plată cu cardul sau ramburs</li>\n<!-- /wp:list-item -->\n\n<!-- wp:list-item -->\n<li>Livrare în toată țara prin curier</li>\n<!-- /wp:list-item --></ul>" );
same( 'reper: 3 elemente în listă', substr_count( $new, '<!-- wp:list-item -->' ), 3 );
same( 'reper: restul paginii rămâne', substr( $new, -14 ), '<p>Altceva</p>' );
same( 'reper: a doua oară nu se dublează', techstore_hero_points_add( $new, 'Livrare în toată țara prin curier' ), $new );
$noplata = str_replace( 'Plată cu cardul sau ramburs', 'Altă plată', $page );
has( 'reper: fără plată, la final', techstore_hero_points_add( $noplata, 'X' ), "<li>X</li>\n<!-- /wp:list-item --></ul>" );
same( 'reper: fără listă, neschimbat', techstore_hero_points_add( '<p>a</p>', 'X' ), '<p>a</p>' );

echo $fail ? "\n$fail teste au eșuat\n" : "\nToate testele au trecut\n";
exit( $fail ? 1 : 0 );
