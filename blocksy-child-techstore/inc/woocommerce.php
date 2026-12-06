<?php
/**
 * Afișarea WooCommerce adaptată pentru componente PC:
 * badge-uri de stoc propriu / furnizor, specificații cheie pe carduri,
 * reducere în procente, caseta de încredere, livrare gratuită, bară fixă pe mobil.
 *
 * Fiecare funcție se poate opri din Tech Store → Magazin.
 *
 * Datele (sursa stocului, termenul de livrare) sunt scrise de pluginul de
 * import/sincronizare în meta-urile de mai jos. Tema doar le afișează.
 *
 *   _ts_stock_source   'own' (stoc propriu) | 'supplier' (dropshipping)
 *   _ts_delivery_text  text opțional care înlocuiește termenul implicit
 *
 * @package techstore
 */

defined( 'ABSPATH' ) || exit;

/* -------------------------------------------------------------------------
 * 1. Sursa stocului și termenul de livrare
 * ---------------------------------------------------------------------- */

/**
 * Informațiile de stoc afișate pentru un produs.
 *
 * @param WC_Product $product Produsul.
 * @return array{state:string,label:string,delivery:string}|null
 */
function techstore_stock_info( $product ) {
	if ( ! $product instanceof WC_Product ) {
		return null;
	}

	$status = $product->get_stock_status();

	if ( 'outofstock' === $status ) {
		$info = array(
			'state'    => 'out',
			'label'    => __( 'Stoc epuizat', 'techstore' ),
			'delivery' => '',
		);
	} elseif ( 'onbackorder' === $status ) {
		$info = array(
			'state'    => 'backorder',
			'label'    => __( 'La comandă', 'techstore' ),
			'delivery' => __( 'Termen confirmat telefonic', 'techstore' ),
		);
	} else {
		$source = $product->get_meta( '_ts_stock_source' );
		if ( ! $source && $product->get_parent_id() ) {
			$parent = wc_get_product( $product->get_parent_id() );
			$source = $parent ? $parent->get_meta( '_ts_stock_source' ) : '';
		}

		if ( 'supplier' === $source ) {
			$info = array(
				'state'    => 'supplier',
				'label'    => (string) techstore_opt( 'supplier_label' ),
				'delivery' => (string) techstore_opt( 'supplier_delivery' ),
			);
		} elseif ( 'own' === $source ) {
			$info = array(
				'state'    => 'own',
				'label'    => (string) techstore_opt( 'own_stock_label' ),
				'delivery' => (string) techstore_opt( 'own_stock_delivery' ),
			);
		} else {
			// Fără informație de la pluginul de import: doar „În stoc”, fără termen promis.
			$info = array(
				'state'    => 'own',
				'label'    => __( 'În stoc', 'techstore' ),
				'delivery' => '',
			);
		}

		$custom = (string) $product->get_meta( '_ts_delivery_text' );
		if ( $custom ) {
			$info['delivery'] = $custom;
		}
	}

	/**
	 * Permite pluginurilor să modifice ce se afișează.
	 *
	 * @param array      $info    Starea, eticheta și termenul.
	 * @param WC_Product $product Produsul.
	 */
	return apply_filters( 'techstore_stock_info', $info, $product );
}

/**
 * Markup-ul badge-ului de stoc.
 *
 * @param WC_Product $product Produsul.
 * @param bool       $compact Varianta scurtă (pentru carduri).
 * @return string
 */
function techstore_stock_badge_html( $product, $compact = false ) {
	$info = techstore_stock_info( $product );
	if ( ! $info ) {
		return '';
	}
	$html  = '<div class="ts-stock ts-stock--' . esc_attr( $info['state'] ) . ( $compact ? ' ts-stock--compact' : '' ) . '">';
	$html .= '<span class="ts-stock__dot" aria-hidden="true"></span>';
	$html .= '<span class="ts-stock__label">' . esc_html( $info['label'] ) . '</span>';
	if ( $info['delivery'] && ! $compact ) {
		$html .= '<span class="ts-stock__delivery">' . techstore_icon( 'truck' ) . esc_html( $info['delivery'] ) . '</span>';
	}
	$html .= '</div>';
	return $html;
}

/* -------------------------------------------------------------------------
 * 2. Cardul de produs din listări
 * ---------------------------------------------------------------------- */

/**
 * Atributele afișate ca „specificații cheie” pe card, în ordinea preferinței.
 * Slug-urile corespund atributelor globale din Produse → Atribute.
 *
 * @return string[]
 */
function techstore_card_spec_attributes() {
	return apply_filters(
		'techstore_card_spec_attributes',
		array(
			'pa_socket',
			'pa_chipset',
			'pa_nuclee',
			'pa_memorie-video',
			'pa_tip-memorie',
			'pa_capacitate',
			'pa_frecventa',
			'pa_putere',
			'pa_certificare',
			'pa_format',
			'pa_diagonala',
			'pa_rata-refresh',
			'pa_interfata',
		)
	);
}

/**
 * Specificațiile cheie (max. 3) și badge-ul de stoc, sub titlul cardului.
 */
function techstore_loop_card_extras() {
	global $product;
	$show_specs = techstore_module_on( 'card_specs' );
	$show_badge = techstore_module_on( 'stock_badges' );
	if ( ! $product instanceof WC_Product || ( ! $show_specs && ! $show_badge ) ) {
		return;
	}

	// Blocksy și WooCommerce pot rula ambele hook-uri; afișăm o singură dată per produs.
	static $done = array();
	if ( isset( $done[ $product->get_id() ] ) ) {
		return;
	}
	$done[ $product->get_id() ] = true;

	$specs = array();
	$limit = max( 1, (int) techstore_opt( 'card_specs_count' ) );
	foreach ( ( $show_specs ? techstore_card_spec_attributes() : array() ) as $taxonomy ) {
		$value = $product->get_attribute( $taxonomy );
		if ( '' !== $value ) {
			$first   = trim( explode( ',', $value )[0] );
			$specs[] = $first;
		}
		if ( count( $specs ) >= $limit ) {
			break;
		}
	}

	if ( $specs ) {
		echo '<ul class="ts-card-specs">';
		foreach ( $specs as $spec ) {
			echo '<li>' . esc_html( $spec ) . '</li>';
		}
		echo '</ul>';
	}

	if ( $show_badge ) {
		echo techstore_stock_badge_html( $product, true ); // phpcs:ignore WordPress.Security.EscapeOutput -- escapat în funcție.
	}
}
add_action( 'woocommerce_after_shop_loop_item_title', 'techstore_loop_card_extras', 4 );
add_action( 'blocksy:woocommerce:product-card:title:after', 'techstore_loop_card_extras', 10 );

add_filter( 'woocommerce_sale_flash', 'techstore_sale_flash_percent', 20, 3 );
/**
 * Badge de reducere în procente („-12%”) în loc de „Reducere!”.
 *
 * @param string     $html    Markup implicit.
 * @param WP_Post    $post    Postarea.
 * @param WC_Product $product Produsul.
 * @return string
 */
function techstore_sale_flash_percent( $html, $post, $product ) {
	if ( ! $product instanceof WC_Product || ! techstore_module_on( 'sale_percent' ) ) {
		return $html;
	}

	$percent = 0;
	if ( $product->is_type( 'variable' ) ) {
		foreach ( $product->get_children() as $child_id ) {
			$child = wc_get_product( $child_id );
			if ( $child && $child->is_on_sale() ) {
				$percent = max( $percent, techstore_discount_percent( $child ) );
			}
		}
	} else {
		$percent = techstore_discount_percent( $product );
	}

	if ( $percent < 1 ) {
		return $html;
	}
	return '<span class="onsale ts-sale">-' . esc_html( (string) $percent ) . '%</span>';
}

/**
 * Procentul de reducere al unui produs simplu sau al unei variații.
 *
 * @param WC_Product $product Produsul.
 * @return int
 */
function techstore_discount_percent( $product ) {
	$regular = (float) $product->get_regular_price();
	$sale    = (float) $product->get_sale_price();
	if ( $regular <= 0 || $sale <= 0 || $sale >= $regular ) {
		return 0;
	}
	return (int) round( ( ( $regular - $sale ) / $regular ) * 100 );
}

/* -------------------------------------------------------------------------
 * 3. Pagina de produs
 * ---------------------------------------------------------------------- */

add_action( 'woocommerce_single_product_summary', 'techstore_single_stock_badge', 25 );
/**
 * Badge-ul de stoc cu termen de livrare, sub preț.
 */
function techstore_single_stock_badge() {
	global $product;
	if ( ! techstore_module_on( 'stock_badges' ) ) {
		return;
	}
	echo techstore_stock_badge_html( $product ); // phpcs:ignore WordPress.Security.EscapeOutput -- escapat în funcție.
}

/*
 * Ascundem textul de stoc implicit WooCommerce („5 în stoc”), înlocuit de badge.
 * Pentru variații îl lăsăm, ca să se actualizeze la schimbarea opțiunii.
 */
add_filter(
	'woocommerce_get_stock_html',
	function ( $html, $product ) {
		if ( ! techstore_module_on( 'stock_badges' ) ) {
			return $html;
		}
		return ( $product instanceof WC_Product && $product->is_type( 'variation' ) ) ? $html : '';
	},
	10,
	2
);

add_action( 'woocommerce_after_add_to_cart_form', 'techstore_trust_box', 10 );
/**
 * Caseta de încredere: garanție, retur, plată, consultanță.
 */
function techstore_trust_box() {
	if ( ! techstore_module_on( 'trust_box' ) ) {
		return;
	}
	$items = array(
		'shield' => techstore_opt( 'warranty_text' ),
		'return' => techstore_opt( 'return_text' ),
		'card'   => techstore_opt( 'payment_text' ),
		'chat'   => techstore_opt( 'support_text' ),
	);
	echo '<ul class="ts-trust">';
	foreach ( $items as $icon => $text ) {
		if ( $text ) {
			echo '<li>' . techstore_icon( $icon ) . '<span>' . esc_html( $text ) . '</span></li>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
	}
	echo '</ul>';
}

add_filter( 'woocommerce_product_tabs', 'techstore_product_tabs', 98 );
/**
 * „Informații suplimentare” devine „Specificații tehnice” și trece primul:
 * la componente PC, cumpărătorii caută întâi specificațiile.
 *
 * @param array $tabs Taburile produsului.
 * @return array
 */
function techstore_product_tabs( $tabs ) {
	if ( ! techstore_module_on( 'specs_tab_first' ) ) {
		return $tabs;
	}
	if ( isset( $tabs['additional_information'] ) ) {
		$tabs['additional_information']['title']    = __( 'Specificații tehnice', 'techstore' );
		$tabs['additional_information']['priority'] = 5;
	}
	if ( isset( $tabs['description'] ) ) {
		$tabs['description']['priority'] = 10;
	}
	return $tabs;
}

add_filter(
	'woocommerce_product_additional_information_heading',
	function ( $heading ) {
		return techstore_module_on( 'specs_tab_first' ) ? '' : $heading;
	}
);

add_filter( 'body_class', 'techstore_sticky_atc_body_class' );
/**
 * Clasă pe <body> când bara fixă a temei e activă pe pagina de produs
 * (folosită ca să ascundem bara dublă „Floating bar” Blocksy pe mobil).
 *
 * @param string[] $classes Clase.
 * @return string[]
 */
function techstore_sticky_atc_body_class( $classes ) {
	if ( ! function_exists( 'is_product' ) || ! is_product() || ! techstore_module_on( 'sticky_atc' ) || ! techstore_module_on( 'load_js' ) ) {
		return $classes;
	}
	$product = wc_get_product( get_queried_object_id() );
	if ( $product && $product->is_purchasable() && $product->is_in_stock() ) {
		$classes[] = 'ts-has-sticky-atc';
	}
	return $classes;
}

add_action( 'wp_footer', 'techstore_sticky_add_to_cart', 15 );
/**
 * Bară fixă jos pe mobil cu preț și „Adaugă în coș”.
 * Butonul declanșează formularul principal (JS), deci funcționează și cu variații.
 */
function techstore_sticky_add_to_cart() {
	if ( ! techstore_module_on( 'sticky_atc' ) || ! techstore_module_on( 'load_js' ) || ! is_product() ) {
		return;
	}
	$product = wc_get_product( get_queried_object_id() );
	if ( ! $product || ! $product->is_purchasable() || ! $product->is_in_stock() ) {
		return;
	}
	?>
	<div class="ts-sticky-atc" data-ts-sticky-atc hidden>
		<div class="ts-sticky-atc__info">
			<span class="ts-sticky-atc__title"><?php echo esc_html( $product->get_name() ); ?></span>
			<span class="ts-sticky-atc__price"><?php echo wp_kses_post( $product->get_price_html() ); ?></span>
		</div>
		<button type="button" class="ts-btn ts-btn--primary" data-ts-sticky-atc-button>
			<?php echo $product->is_type( 'variable' ) ? esc_html__( 'Alege opțiunea', 'techstore' ) : esc_html__( 'Adaugă în coș', 'techstore' ); ?>
		</button>
	</div>
	<?php
}

/* -------------------------------------------------------------------------
 * 3b. Imagine de rezervă pentru produsele fără poză
 * ---------------------------------------------------------------------- */

add_filter( 'woocommerce_placeholder_img_src', 'techstore_placeholder_src', 20 );
/**
 * Adresa imaginii de rezervă a temei, în locul celei implicite WooCommerce.
 *
 * @param string $src Adresa curentă.
 * @return string
 */
function techstore_placeholder_src( $src ) {
	if ( ! techstore_module_on( 'placeholder_img' ) ) {
		return $src;
	}
	return techstore_placeholder_url();
}

/**
 * Adresa imaginii de rezervă, în limba curentă (textul „Imagine în curând” e în imagine).
 *
 * @return string
 */
function techstore_placeholder_url() {
	$lang = techstore_lang();
	$file = in_array( $lang, array( 'en', 'hu' ), true ) ? 'placeholder-' . $lang . '.svg' : 'placeholder.svg';
	return TECHSTORE_URI . '/assets/img/' . $file;
}

add_filter( 'woocommerce_placeholder_img', 'techstore_placeholder_markup', 20, 3 );
/**
 * Markup-ul imaginii de rezervă: SVG-ul temei, fără srcset (nu există variante rasterizate).
 *
 * @param string       $html Markup-ul curent.
 * @param string|array $size Dimensiunea cerută.
 * @param string|array $dimensions Dimensiunile calculate.
 * @return string
 */
function techstore_placeholder_markup( $html, $size = 'woocommerce_thumbnail', $dimensions = array() ) {
	if ( ! techstore_module_on( 'placeholder_img' ) ) {
		return $html;
	}
	$w = isset( $dimensions['width'] ) ? (int) $dimensions['width'] : 600;
	$h = isset( $dimensions['height'] ) ? (int) $dimensions['height'] : 600;
	return '<img src="' . esc_url( techstore_placeholder_url() ) . '" alt="' . esc_attr__( 'Imagine în curând', 'techstore' ) . '" width="' . max( 1, $w ) . '" height="' . max( 1, $h ) . '" class="woocommerce-placeholder wp-post-image ts-placeholder" decoding="async" />';
}

/* -------------------------------------------------------------------------
 * 4. Coș: progres spre livrarea gratuită
 * ---------------------------------------------------------------------- */

/**
 * Bara de progres până la livrarea gratuită.
 *
 * @return string
 */
function techstore_free_shipping_html() {
	$min = (float) techstore_opt( 'free_shipping_min' );
	if ( $min <= 0 || ! WC()->cart || ! techstore_module_on( 'free_shipping_bar' ) ) {
		return '';
	}
	$total   = (float) WC()->cart->get_displayed_subtotal();
	$percent = min( 100, (int) floor( ( $total / $min ) * 100 ) );
	$left    = max( 0, $min - $total );

	if ( $left > 0 ) {
		/* translators: %s: suma rămasă */
		$text = sprintf( __( 'Mai adaugă produse de %s pentru livrare gratuită', 'techstore' ), wc_price( $left ) );
	} else {
		$text = __( 'Ai livrare gratuită pentru această comandă', 'techstore' );
	}

	return '<div class="ts-freeship' . ( $left > 0 ? '' : ' is-done' ) . '">'
		. '<p>' . techstore_icon( 'truck' ) . '<span>' . wp_kses_post( $text ) . '</span></p>'
		. '<div class="ts-freeship__bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="' . esc_attr( (string) $percent ) . '"><span style="width:' . esc_attr( (string) $percent ) . '%"></span></div>'
		. '</div>';
}

add_action(
	'woocommerce_before_cart_table',
	function () {
		echo techstore_free_shipping_html(); // phpcs:ignore WordPress.Security.EscapeOutput
	}
);
add_action(
	'woocommerce_before_mini_cart_contents',
	function () {
		echo techstore_free_shipping_html(); // phpcs:ignore WordPress.Security.EscapeOutput
	}
);

/* -------------------------------------------------------------------------
 * Cache: pagina produsului se reîmprospătează la orice schimbare de stoc / preț
 * ---------------------------------------------------------------------- */

/**
 * Șterge cache-ul unui produs (pagina lui, categoriile și listele).
 * WooCommerce salvează schimbările doar de stoc/preț fără să „actualizeze articolul”, iar LiteSpeed Cache
 * (pagini păstrate 7 zile) nu observă asta singur: pagina publică ar rămâne cu starea veche de stoc.
 *
 * @param int|WC_Product $product Produsul sau ID-ul lui.
 */
function techstore_purge_product_cache( $product ) {
	$id = $product instanceof WC_Product ? $product->get_id() : absint( $product );
	if ( $id <= 0 ) {
		return;
	}

	$parent = wp_get_post_parent_id( $id ); // variație → produsul-părinte.
	foreach ( array_filter( array( $id, $parent ) ) as $post_id ) {
		clean_post_cache( $post_id );
		if ( function_exists( 'wc_delete_product_transients' ) ) {
			wc_delete_product_transients( $post_id );
		}
		do_action( 'litespeed_purge_post', $post_id ); // LiteSpeed Cache, dacă e activ.
	}
}

add_action(
	'woocommerce_update_product',
	function ( $product_id ) {
		techstore_purge_product_cache( $product_id );
	},
	99
);
add_action(
	'woocommerce_product_set_stock_status',
	function ( $product_id ) {
		techstore_purge_product_cache( $product_id );
	},
	99
);
add_action(
	'woocommerce_product_set_stock',
	function ( $product ) {
		techstore_purge_product_cache( $product );
	},
	99
);
