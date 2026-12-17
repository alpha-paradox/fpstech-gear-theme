<?php
/**
 * Prima secțiune a paginii principale cu calculatorul și lumini LED (din 3.9.0).
 *
 * Pagina principală e conținut în baza de date, deci nu o modificăm: la afișare, grupul cu clasa
 * „ts-hero” (pattern-ul „Hero magazin”) primește fundalul cu lumini și poza calculatorului în dreapta.
 * Textul, butoanele și reperele rămân cele din pagină (și traducerile lor). Setările sunt în
 * Tech Store → Setări → Design: hero_pc, hero_pc_image, hero_pc_alt, hero_pc_motion.
 *
 * Poza din temă: assets/img/hero-pc.webp (1000 × 1054) și hero-pc-640.webp (640 × 675),
 * decupate pe fundal transparent.
 *
 * @package techstore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Secțiunea e pornită: setarea bifată, modul sigur oprit, CSS-ul temei încărcat.
 *
 * @return bool
 */
function techstore_hero_pc_on() {
	return techstore_module_on( 'hero_pc' ) && techstore_module_on( 'load_css' );
}

/**
 * Poza calculatorului: adresa, variantele pentru ecrane mici și dimensiunile.
 *
 * @return array{src:string, srcset:string, sizes:string, width:int, height:int, alt:string}
 */
function techstore_hero_pc_image() {
	$alt    = trim( (string) techstore_opt( 'hero_pc_alt' ) );
	$custom = trim( (string) techstore_opt( 'hero_pc_image' ) );
	if ( '' !== $custom ) {
		$width  = 0;
		$height = 0;
		$id     = function_exists( 'attachment_url_to_postid' ) ? (int) attachment_url_to_postid( $custom ) : 0;
		if ( $id ) {
			$meta   = wp_get_attachment_metadata( $id );
			$width  = (int) ( $meta['width'] ?? 0 );
			$height = (int) ( $meta['height'] ?? 0 );
		}
		return array( 'src' => $custom, 'srcset' => '', 'sizes' => '', 'width' => $width, 'height' => $height, 'alt' => $alt );
	}
	$base = TECHSTORE_URI . '/assets/img/';
	return array(
		'src'    => $base . 'hero-pc.webp',
		'srcset' => $base . 'hero-pc-640.webp 640w, ' . $base . 'hero-pc.webp 1000w',
		'sizes'  => '(max-width: 900px) 78vw, 520px',
		'width'  => 1000,
		'height' => 1054,
		'alt'    => $alt,
	);
}

/**
 * Eticheta <img> a calculatorului.
 *
 * @param array $img Rezultatul techstore_hero_pc_image().
 * @return string
 */
function techstore_hero_pc_img_tag( $img ) {
	$attrs = array(
		'src'           => esc_url( $img['src'] ),
		'alt'           => esc_attr( $img['alt'] ),
		'class'         => 'ts-hero__pc-img',
		'fetchpriority' => 'high',
		'decoding'      => 'async',
	);
	if ( $img['srcset'] ) {
		$attrs['srcset'] = esc_attr( $img['srcset'] );
		$attrs['sizes']  = esc_attr( $img['sizes'] );
	}
	if ( $img['width'] && $img['height'] ) {
		$attrs['width']  = (int) $img['width'];
		$attrs['height'] = (int) $img['height'];
	}
	$out = '<img';
	foreach ( $attrs as $name => $value ) {
		$out .= ' ' . $name . '="' . $value . '"';
	}
	return $out . '>';
}

/**
 * Pune luminile și poza în jurul conținutului grupului „ts-hero” (funcție pură, testabilă).
 *
 * Din   <div class="wp-block-group ts-hero …">CONȚINUT</div>
 * face  <div class="wp-block-group ts-hero ts-hero--pc …"><div class="ts-hero__fx">…</div>
 *         <div class="ts-hero__grid"><div class="ts-hero__text">CONȚINUT</div><div class="ts-hero__pc">POZA</div></div></div>
 *
 * @param string $html    HTML-ul grupului.
 * @param string $img_tag Eticheta <img>.
 * @param bool   $motion  Animațiile sunt pornite.
 * @return string HTML-ul nou sau cel primit, dacă structura nu e cea așteptată.
 */
function techstore_hero_pc_wrap( $html, $img_tag, $motion = true ) {
	if ( ! is_string( $html ) || false !== strpos( $html, 'ts-hero--pc' ) ) {
		return $html;
	}
	// Clasa „ts-hero” întreagă (nu ts-hero__title sau ts-hero-extra).
	if ( ! preg_match( '/^\s*<div\b[^>]*\bclass="((?:[^"]*\s)?ts-hero(?:\s[^"]*)?)"[^>]*>/', $html, $open ) ) {
		return $html;
	}
	$close = strrpos( $html, '</div>' );
	$start = strlen( $open[0] );
	if ( false === $close || $close < $start ) {
		return $html;
	}

	$classes  = $open[1] . ' ts-hero--pc' . ( $motion ? '' : ' ts-hero--still' );
	$open_tag = str_replace( 'class="' . $open[1] . '"', 'class="' . $classes . '"', $open[0] );

	$fx = '<div class="ts-hero__fx" aria-hidden="true">'
		. '<span class="ts-hero__glow ts-hero__glow--main"></span>'
		. '<span class="ts-hero__glow ts-hero__glow--violet"></span>'
		. '<span class="ts-hero__glow ts-hero__glow--cyan"></span>'
		. '<span class="ts-hero__floor"></span>'
		. '<span class="ts-hero__led ts-hero__led--1"></span>'
		. '<span class="ts-hero__led ts-hero__led--2"></span>'
		. '<span class="ts-hero__led ts-hero__led--3"></span>'
		. '<span class="ts-hero__led ts-hero__led--4"></span>'
		. '<span class="ts-hero__led ts-hero__led--v"></span>'
		. '<span class="ts-hero__dots"><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i></span>'
		. '</div>';

	$pc = '<div class="ts-hero__pc"><div class="ts-hero__pc-wrap">'
		. '<span class="ts-hero__podium" aria-hidden="true"></span>'
		. $img_tag
		. '</div></div>';

	return $open_tag
		. $fx
		. '<div class="ts-hero__grid"><div class="ts-hero__text">'
		. substr( $html, $start, $close - $start )
		. '</div>' . $pc . '</div>'
		. substr( $html, $close );
}

// Prioritatea 20: după ce WordPress a pus clasele de aranjare (is-layout-constrained) pe grup.
add_filter( 'render_block', 'techstore_hero_pc_render', 20, 2 );
/**
 * Grupul „ts-hero” de pe site primește luminile și poza.
 *
 * @param string $content HTML-ul blocului.
 * @param array  $block   Blocul.
 * @return string
 */
function techstore_hero_pc_render( $content, $block ) {
	if ( is_admin() || 'core/group' !== ( $block['blockName'] ?? '' ) ) {
		return $content;
	}
	$class = (string) ( $block['attrs']['className'] ?? '' );
	if ( ! preg_match( '/(^|\s)ts-hero(\s|$)/', $class ) || ! techstore_hero_pc_on() ) {
		return $content;
	}
	$img = techstore_hero_pc_image();
	return techstore_hero_pc_wrap( $content, techstore_hero_pc_img_tag( $img ), (bool) techstore_opt( 'hero_pc_motion' ) );
}

add_action( 'wp_head', 'techstore_hero_pc_preload', 2 );
/**
 * Pe pagina principală, browserul începe să descarce poza imediat (e cel mai mare element vizibil).
 */
function techstore_hero_pc_preload() {
	if ( ! is_front_page() || ! techstore_hero_pc_on() ) {
		return;
	}
	$front = (int) get_option( 'page_on_front' );
	if ( ! $front || false === strpos( (string) get_post_field( 'post_content', $front ), 'ts-hero' ) ) {
		return;
	}
	$img = techstore_hero_pc_image();
	if ( $img['srcset'] ) {
		printf(
			'<link rel="preload" as="image" href="%1$s" imagesrcset="%2$s" imagesizes="%3$s" fetchpriority="high">' . "\n",
			esc_url( $img['src'] ),
			esc_attr( $img['srcset'] ),
			esc_attr( $img['sizes'] )
		);
	} else {
		printf( '<link rel="preload" as="image" href="%s" fetchpriority="high">' . "\n", esc_url( $img['src'] ) );
	}
}

/**
 * Adaugă un reper la lista „ts-hero__points” din conținutul paginii (funcție pură, pentru migrarea 3.10.0).
 *
 * Noul element se pune după „Plată cu cardul…” (dacă există), altfel la finalul listei. Dacă textul e
 * deja în listă sau lista lipsește, conținutul rămâne neschimbat.
 *
 * @param string $content Conținutul paginii (blocuri Gutenberg).
 * @param string $text    Textul reperului.
 * @return string
 */
function techstore_hero_points_add( $content, $text ) {
	if ( ! is_string( $content ) || '' === $text ) {
		return $content;
	}
	if ( ! preg_match( '/<ul\b[^>]*\bts-hero__points\b[^>]*>.*?<\/ul>/s', $content, $list, PREG_OFFSET_CAPTURE ) ) {
		return $content;
	}
	$ul = $list[0][0];
	if ( false !== strpos( $ul, '<li>' . $text . '</li>' ) ) {
		return $content;
	}
	$item = "\n\n<!-- wp:list-item -->\n<li>" . $text . "</li>\n<!-- /wp:list-item -->";
	if ( preg_match( '/<li>Plată cu cardul[^<]*<\/li>\s*<!-- \/wp:list-item -->/u', $ul, $after, PREG_OFFSET_CAPTURE ) ) {
		$pos = $after[0][1] + strlen( $after[0][0] );
	} else {
		$pos = strrpos( $ul, '</ul>' );
	}
	$new_ul = substr( $ul, 0, $pos ) . $item . substr( $ul, $pos );
	return substr( $content, 0, $list[0][1] ) . $new_ul . substr( $content, $list[0][1] + strlen( $ul ) );
}
