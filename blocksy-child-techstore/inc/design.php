<?php
/**
 * Transformă setările din tabul Design în variabile CSS.
 *
 * Din culoarea de accent aleasă se calculează automat: varianta pentru butoane
 * (cu contrast ≥ 4,5:1 față de text alb), hover, varianta pentru link-uri
 * (lizibilă pe fundalul schemei) și transparențele.
 *
 * @package techstore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Hex → [r, g, b].
 *
 * @param string $hex Culoare hex.
 * @return int[]
 */
function techstore_hex_to_rgb( $hex ) {
	$hex = ltrim( (string) $hex, '#' );
	if ( 3 === strlen( $hex ) ) {
		$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
	}
	if ( 6 !== strlen( $hex ) || ! ctype_xdigit( $hex ) ) {
		return array( 22, 130, 255 );
	}
	return array( hexdec( substr( $hex, 0, 2 ) ), hexdec( substr( $hex, 2, 2 ) ), hexdec( substr( $hex, 4, 2 ) ) );
}

/**
 * [r, g, b] → hex.
 *
 * @param array $rgb Culoare.
 * @return string
 */
function techstore_rgb_to_hex( $rgb ) {
	$c = array_map(
		function ( $v ) {
			return max( 0, min( 255, (int) round( $v ) ) );
		},
		$rgb
	);
	return sprintf( '#%02x%02x%02x', $c[0], $c[1], $c[2] );
}

/**
 * Amestecă o culoare cu alta.
 *
 * @param array $rgb    Culoarea.
 * @param array $target Ținta (ex. negru sau alb).
 * @param float $amount 0..1.
 * @return float[]
 */
function techstore_mix( $rgb, $target, $amount ) {
	return array(
		$rgb[0] + ( $target[0] - $rgb[0] ) * $amount,
		$rgb[1] + ( $target[1] - $rgb[1] ) * $amount,
		$rgb[2] + ( $target[2] - $rgb[2] ) * $amount,
	);
}

/**
 * Luminanța relativă (WCAG).
 *
 * @param array $rgb Culoarea.
 * @return float
 */
function techstore_luminance( $rgb ) {
	$lin = array_map(
		function ( $v ) {
			$v = max( 0, min( 255, $v ) ) / 255;
			return $v <= 0.03928 ? $v / 12.92 : pow( ( $v + 0.055 ) / 1.055, 2.4 );
		},
		$rgb
	);
	return 0.2126 * $lin[0] + 0.7152 * $lin[1] + 0.0722 * $lin[2];
}

/**
 * Contrastul dintre două culori (1..21).
 *
 * @param array $a Culoarea A.
 * @param array $b Culoarea B.
 * @return float
 */
function techstore_contrast( $a, $b ) {
	$la = techstore_luminance( $a );
	$lb = techstore_luminance( $b );
	return ( max( $la, $lb ) + 0.05 ) / ( min( $la, $lb ) + 0.05 );
}

/**
 * Ajustează o culoare spre $target până atinge contrastul cerut față de $against.
 *
 * @param array $rgb     Culoarea.
 * @param array $against Fundalul sau textul de comparat.
 * @param array $target  Spre ce se ajustează (negru sau alb).
 * @param float $ratio   Contrastul minim.
 * @return float[]
 */
function techstore_ensure_contrast( $rgb, $against, $target, $ratio = 4.5 ) {
	for ( $i = 0; $i < 30 && techstore_contrast( $rgb, $against ) < $ratio; $i++ ) {
		$rgb = techstore_mix( $rgb, $target, 0.06 );
	}
	return $rgb;
}

/**
 * CSS-ul generat din setări.
 *
 * @return string
 */
function techstore_design_css() {
	$black = array( 0, 0, 0 );
	$white = array( 255, 255, 255 );
	$light = 'light' === techstore_opt( 'scheme' );

	$accent = techstore_hex_to_rgb( techstore_opt( 'accent' ) );
	$solid  = techstore_ensure_contrast( $accent, $white, $black, 4.5 );
	$hover  = techstore_mix( $solid, $black, 0.14 );
	$bg     = $light ? techstore_hex_to_rgb( '#f4f6fa' ) : techstore_hex_to_rgb( '#070b12' );
	$bright = $light
		? techstore_ensure_contrast( $accent, $bg, $black, 4.5 )
		: techstore_ensure_contrast( techstore_mix( $accent, $white, 0.25 ), $bg, $white, 4.5 );
	list( $r, $g, $b ) = $accent;
	list( $sr, $sg, $sb ) = array_map( 'intval', $solid );

	$radius = max( 0, (int) techstore_opt( 'radius' ) );

	$vars = array(
		'--ts-accent'        => techstore_rgb_to_hex( $accent ),
		'--ts-accent-solid'  => techstore_rgb_to_hex( $solid ),
		'--ts-accent-hover'  => techstore_rgb_to_hex( $hover ),
		'--ts-accent-bright' => techstore_rgb_to_hex( $bright ),
		'--ts-accent-soft'   => sprintf( 'rgba(%d, %d, %d, 0.12)', $r, $g, $b ),
		'--ts-glow'          => sprintf( '0 10px 30px rgba(%d, %d, %d, 0.3)', $sr, $sg, $sb ),
		'--ts-sale'          => (string) techstore_opt( 'sale_color' ),
		'--ts-image-well'    => (string) techstore_opt( 'image_well' ),
		'--ts-radius'        => $radius . 'px',
		'--ts-radius-sm'     => round( $radius * 0.6 ) . 'px',
		'--ts-radius-xs'     => round( $radius * 0.4 ) . 'px',
		'--ts-shell'         => (int) techstore_opt( 'container_width' ) . 'px',
	);

	if ( $light ) {
		$vars += array(
			'color-scheme'       => 'light',
			'--ts-bg'            => '#f4f6fa',
			'--ts-bg-soft'       => '#eef2f7',
			'--ts-surface'       => '#ffffff',
			'--ts-surface-2'     => '#f6f8fb',
			'--ts-surface-3'     => '#eaeff5',
			'--ts-line'          => 'rgba(15, 30, 55, 0.1)',
			'--ts-line-strong'   => 'rgba(15, 30, 55, 0.2)',
			'--ts-line-solid'    => '#dde3ec',
			'--ts-text'          => '#0b1220',
			'--ts-text-2'        => '#334155',
			'--ts-muted'         => '#5b6b80',
			'--ts-strong'        => '#05080d',
			'--ts-header-bg'     => 'rgba(255, 255, 255, 0.92)',
			'--ts-overlay'       => 'rgba(255, 255, 255, 0.97)',
			'--ts-banner-end'    => techstore_rgb_to_hex( techstore_mix( $accent, $white, 0.86 ) ),
			'--ts-green'         => '#0f8a52',
			'--ts-amber'         => '#a7650b',
			'--ts-red'           => '#c92a3a',
			'--ts-shadow'        => '0 24px 60px rgba(15, 30, 55, 0.12)',
			'--ts-shadow-hover'  => '0 18px 40px rgba(15, 30, 55, 0.14)',
		);
	}

	$css = ':root{';
	foreach ( $vars as $name => $value ) {
		$css .= $name . ':' . $value . ';';
	}
	return $css . '}';
}

add_filter( 'body_class', 'techstore_body_classes' );
/**
 * Clase pe <body> pentru schemă și opțiuni.
 *
 * @param string[] $classes Clase.
 * @return string[]
 */
function techstore_body_classes( $classes ) {
	if ( techstore_opt( 'safe_mode' ) ) {
		$classes[] = 'ts-safe-mode';
		return $classes;
	}
	$classes[] = 'ts-scheme-' . ( 'light' === techstore_opt( 'scheme' ) ? 'light' : 'dark' );
	if ( ! techstore_opt( 'glow' ) ) {
		$classes[] = 'ts-no-glow';
	}
	// Banda de sus din Magazin și din categorii, pe fundal închis cu lumini (3.10.0).
	if ( techstore_module_on( 'shop_banner_led' ) && techstore_module_on( 'load_css' )
		&& function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() ) ) {
		$classes[] = 'ts-shop-led';
		if ( ! techstore_opt( 'hero_pc_motion' ) ) {
			$classes[] = 'ts-shop-led--still';
		}
	}
	return $classes;
}
