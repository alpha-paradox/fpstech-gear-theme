<?php
/**
 * Configurator PC: [techstore_configurator]
 *
 * Clientul alege piesele pe categorii; compatibilitatea (socket, tip memorie,
 * format placă/carcasă, socket cooler, putere sursă) se verifică pe loc, din
 * atributele produselor. La final adaugă toată configurația în coș.
 *
 * Atribute folosite (Produse → Atribute):
 *   pa_socket       procesor, placă de bază, cooler (cooler: toate socket-urile suportate)
 *   pa_tip-memorie  procesor, placă de bază, memorie RAM (DDR4 / DDR5)
 *   pa_format       placă de bază (ATX / Micro-ATX / Mini-ITX), carcasă (formatele suportate)
 *   pa_putere       procesor (TDP), placă video (consum), sursă (putere nominală)
 *
 * @package techstore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Pozițiile din configurator: cheie => [etichetă, slug categorie, iconiță, obligatoriu].
 *
 * @return array<string, array{label:string, category:string, icon:string, required:bool, hint:string}>
 */
function techstore_configurator_slots() {
	return apply_filters(
		'techstore_configurator_slots',
		array(
			'cpu'    => array( 'label' => __( 'Procesor', 'techstore' ), 'category' => 'procesoare', 'icon' => 'cpu', 'required' => true, 'hint' => __( 'Începeți cu procesorul: stabilește socket-ul plăcii de bază.', 'techstore' ) ),
			'mb'     => array( 'label' => __( 'Placă de bază', 'techstore' ), 'category' => 'placi-de-baza', 'icon' => 'board', 'required' => true, 'hint' => __( 'Trebuie să aibă același socket ca procesorul.', 'techstore' ) ),
			'ram'    => array( 'label' => __( 'Memorie RAM', 'techstore' ), 'category' => 'memorii-ram', 'icon' => 'ram', 'required' => true, 'hint' => __( 'DDR4 sau DDR5, după placa de bază.', 'techstore' ) ),
			'gpu'    => array( 'label' => __( 'Placă video', 'techstore' ), 'category' => 'placi-video', 'icon' => 'gpu', 'required' => false, 'hint' => __( 'Opțională dacă procesorul are grafică integrată.', 'techstore' ) ),
			'ssd'    => array( 'label' => __( 'Stocare (SSD)', 'techstore' ), 'category' => 'ssd-stocare', 'icon' => 'ssd', 'required' => true, 'hint' => __( 'Recomandat: SSD NVMe pentru sistem.', 'techstore' ) ),
			'psu'    => array( 'label' => __( 'Sursă', 'techstore' ), 'category' => 'surse', 'icon' => 'psu', 'required' => true, 'hint' => __( 'Puterea recomandată se calculează automat.', 'techstore' ) ),
			'case'   => array( 'label' => __( 'Carcasă', 'techstore' ), 'category' => 'carcase', 'icon' => 'case', 'required' => true, 'hint' => __( 'Trebuie să suporte formatul plăcii de bază.', 'techstore' ) ),
			'cooler' => array( 'label' => __( 'Răcire procesor', 'techstore' ), 'category' => 'racire', 'icon' => 'cooler', 'required' => false, 'hint' => __( 'Opțională dacă procesorul vine cu cooler în cutie.', 'techstore' ) ),
		)
	);
}

/* -------------------------------------------------------------------------
 * Date pentru configurator (REST)
 * ---------------------------------------------------------------------- */

add_action( 'rest_api_init', 'techstore_configurator_routes' );
/**
 * Rutele REST (doar citire, publice: listează produse deja publice).
 */
function techstore_configurator_routes() {
	register_rest_route(
		'techstore/v1',
		'/configurator/products',
		array(
			'methods'             => 'GET',
			'permission_callback' => '__return_true',
			'callback'            => 'techstore_configurator_rest_products',
			'args'                => array(
				'slot'   => array( 'type' => 'string', 'required' => true ),
				'search' => array( 'type' => 'string', 'default' => '' ),
			),
		)
	);
	register_rest_route(
		'techstore/v1',
		'/configurator/items',
		array(
			'methods'             => 'GET',
			'permission_callback' => '__return_true',
			'callback'            => 'techstore_configurator_rest_items',
			'args'                => array(
				'ids' => array( 'type' => 'string', 'required' => true ),
			),
		)
	);
}

/**
 * Valorile unui atribut, ca listă.
 *
 * @param WC_Product $product  Produs.
 * @param string     $taxonomy Taxonomia atributului.
 * @return string[]
 */
function techstore_attr_list( $product, $taxonomy ) {
	$value = (string) $product->get_attribute( $taxonomy );
	if ( '' === $value ) {
		return array();
	}
	return array_values( array_filter( array_map( 'trim', preg_split( '/[,|]/', $value ) ) ) );
}

/**
 * Datele unui produs pentru configurator.
 *
 * @param WC_Product $product Produs.
 * @return array
 */
function techstore_configurator_product_data( $product ) {
	$image_id = $product->get_image_id();
	$image    = $image_id ? wp_get_attachment_image_url( $image_id, 'woocommerce_thumbnail' ) : wc_placeholder_img_src( 'woocommerce_thumbnail' );

	$watt  = null;
	$power = techstore_attr_list( $product, 'pa_putere' );
	if ( $power && preg_match( '/(\d{2,4})/', $power[0], $m ) ) {
		$watt = (int) $m[1];
	}

	$specs = array();
	foreach ( techstore_card_spec_attributes() as $taxonomy ) {
		$list = techstore_attr_list( $product, $taxonomy );
		if ( $list ) {
			$specs[] = $list[0];
		}
		if ( count( $specs ) >= 4 ) {
			break;
		}
	}

	$stock = function_exists( 'techstore_stock_info' ) ? techstore_stock_info( $product ) : null;

	return array(
		'id'     => $product->get_id(),
		'name'   => $product->get_name(),
		'url'    => $product->get_permalink(),
		'image'  => $image,
		'price'  => (float) wc_get_price_to_display( $product ),
		'stock'  => $stock ? array( 'state' => $stock['state'], 'label' => $stock['label'] ) : null,
		'specs'  => $specs,
		'socket' => techstore_attr_list( $product, 'pa_socket' ),
		'mem'    => techstore_attr_list( $product, 'pa_tip-memorie' ),
		'form'   => techstore_attr_list( $product, 'pa_format' ),
		'watt'   => $watt,
	);
}

/**
 * Un produs poate fi pus în configurație?
 *
 * @param WC_Product|false $product Produs.
 * @return bool
 */
function techstore_configurator_allowed( $product ) {
	return $product instanceof WC_Product
		&& $product->is_type( 'simple' )
		&& 'publish' === $product->get_status()
		&& $product->is_purchasable()
		&& $product->is_in_stock();
}

/**
 * GET /configurator/products?slot=cpu&search=
 *
 * @param WP_REST_Request $request Cererea.
 * @return WP_REST_Response|WP_Error
 */
function techstore_configurator_rest_products( $request ) {
	$slots = techstore_configurator_slots();
	$slot  = sanitize_key( $request['slot'] );
	if ( ! isset( $slots[ $slot ] ) ) {
		return new WP_Error( 'slot', __( 'Poziție necunoscută.', 'techstore' ), array( 'status' => 400 ) );
	}
	$search = mb_substr( sanitize_text_field( (string) $request['search'] ), 0, 80 );

	$cache_key = 'ts_cfg_' . md5( get_option( 'techstore_cfg_ver', '1' ) . '|' . $slot . '|' . $search );
	$items     = get_transient( $cache_key );

	if ( false === $items ) {
		$query = new WP_Query(
			array(
				'post_type'      => 'product',
				'post_status'    => 'publish',
				'posts_per_page' => 200,
				'fields'         => 'ids',
				's'              => $search,
				'no_found_rows'  => true,
				'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery
					array(
						'taxonomy'         => 'product_cat',
						'field'            => 'slug',
						'terms'            => array( $slots[ $slot ]['category'] ),
						'include_children' => true,
					),
				),
			)
		);
		$items = array();
		foreach ( $query->posts as $id ) {
			$product = wc_get_product( $id );
			if ( techstore_configurator_allowed( $product ) ) {
				$items[] = techstore_configurator_product_data( $product );
			}
		}
		usort(
			$items,
			function ( $a, $b ) {
				return $a['price'] <=> $b['price'];
			}
		);
		set_transient( $cache_key, $items, 10 * MINUTE_IN_SECONDS );
	}

	return rest_ensure_response( array( 'slot' => $slot, 'items' => $items ) );
}

/**
 * GET /configurator/items?ids=1,2,3 – pentru configurațiile salvate sau trimise prin link.
 *
 * @param WP_REST_Request $request Cererea.
 * @return WP_REST_Response
 */
function techstore_configurator_rest_items( $request ) {
	$ids   = array_slice( array_filter( array_map( 'absint', explode( ',', (string) $request['ids'] ) ) ), 0, 12 );
	$items = array();
	foreach ( $ids as $id ) {
		$product = wc_get_product( $id );
		if ( techstore_configurator_allowed( $product ) ) {
			$items[] = techstore_configurator_product_data( $product );
		}
	}
	return rest_ensure_response( array( 'items' => $items ) );
}

/**
 * Golește cache-ul configuratorului la orice modificare de produs, preț sau stoc.
 */
function techstore_configurator_bump_cache() {
	update_option( 'techstore_cfg_ver', (string) microtime( true ), false );
	// Pagina configuratorului e servită din cache LiteSpeed; o golim la modificarea produselor.
	do_action( 'litespeed_purge_url', home_url( '/configurator-pc/' ) );
}
add_action( 'save_post_product', 'techstore_configurator_bump_cache' );
add_action( 'woocommerce_update_product', 'techstore_configurator_bump_cache' );
add_action( 'woocommerce_product_set_stock_status', 'techstore_configurator_bump_cache' );
add_action( 'woocommerce_product_set_stock', 'techstore_configurator_bump_cache' );

/* -------------------------------------------------------------------------
 * Adăugarea configurației în coș
 * ---------------------------------------------------------------------- */

add_action( 'wp_loaded', 'techstore_configurator_add_to_cart', 25 );
/**
 * POST cu ts_config_add=1 și ts_ids[] → toate produsele în coș, apoi redirect la coș.
 */
function techstore_configurator_add_to_cart() {
	if ( empty( $_POST['ts_config_add'] ) || is_admin() || ! function_exists( 'WC' ) || ! WC()->cart ) { // phpcs:ignore WordPress.Security.NonceVerification -- echivalent cu ?add-to-cart= din WooCommerce.
		return;
	}

	$ids = isset( $_POST['ts_ids'] ) ? array_slice( array_filter( array_map( 'absint', (array) wp_unslash( $_POST['ts_ids'] ) ) ), 0, 12 ) : array(); // phpcs:ignore WordPress.Security.NonceVerification

	$assembly = (int) techstore_opt( 'assembly_product_id' );
	if ( $assembly && ! empty( $_POST['ts_assembly'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		$ids[] = $assembly;
	}

	$added  = 0;
	$failed = array();
	foreach ( array_unique( $ids ) as $id ) {
		$product = wc_get_product( $id );
		$ok      = ( techstore_configurator_allowed( $product ) || ( $id === $assembly && $product && $product->is_purchasable() ) )
			&& false !== WC()->cart->add_to_cart( $id, 1 );
		if ( $ok ) {
			++$added;
		} else {
			$failed[] = $product ? $product->get_name() : '#' . $id;
		}
	}

	wc_clear_notices();
	if ( $added ) {
		/* translators: %d: număr produse */
		wc_add_notice( sprintf( _n( 'Configurația a fost adăugată în coș (%d produs).', 'Configurația a fost adăugată în coș (%d produse).', $added, 'techstore' ), $added ), 'success' );
	}
	if ( $failed ) {
		/* translators: %s: produse */
		wc_add_notice( sprintf( __( 'Nu au putut fi adăugate (stoc epuizat sau indisponibile): %s', 'techstore' ), implode( ', ', $failed ) ), 'error' );
	}

	wp_safe_redirect( wc_get_cart_url() );
	exit;
}

/* -------------------------------------------------------------------------
 * Shortcode și resurse
 * ---------------------------------------------------------------------- */

add_action( 'wp_enqueue_scripts', 'techstore_configurator_assets', 40 );
/**
 * CSS/JS doar pe paginile care conțin configuratorul.
 */
function techstore_configurator_assets() {
	if ( ! is_singular() || techstore_opt( 'safe_mode' ) ) {
		return;
	}
	$post = get_post();
	if ( ! $post || ! has_shortcode( (string) $post->post_content, 'techstore_configurator' ) ) {
		return;
	}
	wp_enqueue_style( 'techstore-configurator', TECHSTORE_URI . '/assets/css/configurator.css', array( 'techstore-tokens' ), TECHSTORE_VERSION );
	wp_enqueue_script( 'techstore-configurator', TECHSTORE_URI . '/assets/js/configurator.js', array(), TECHSTORE_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
}

add_shortcode( 'techstore_configurator', 'techstore_configurator_shortcode' );
/**
 * Textele din configurator.js (cheia = textul românesc din apelurile t('…') din JavaScript).
 * Lista trebuie să rămână identică cu literalele t('…') din assets/js/configurator.js
 * (verificat de tests/test_i18n_catalog.py).
 *
 * @return string[]
 */
function techstore_configurator_js_strings() {
	return array(
		'procesor',
		'placa video',
		'Socket diferit: procesorul e %1$s, placa de bază e %2$s.',
		'Socket-ul nu a putut fi verificat (lipsește la %1$s).',
		'Memoria %1$s nu e suportată de placa de bază (%2$s).',
		'Tipul memoriei nu a putut fi verificat cu placa de bază.',
		'Procesorul suportă %1$s, nu %2$s.',
		'Placa de bază (%1$s) nu încape în carcasă (%2$s).',
		'Formatul plăcii de bază nu a putut fi verificat cu carcasa.',
		'Coolerul nu suportă socket-ul %1$s.',
		'Puterea sursei nu e specificată; verificați-o manual.',
		'Sursa de %1$s W e sub puterea recomandată (%2$s W).',
		'Eliminați toate cele %1$s componente alese?',
		'Eliminați componenta aleasă?',
		'Eliminați serviciul de asamblare ales?',
		'Toate componentele au fost eliminate.',
		'opțional',
		'Schimbă',
		'Elimină',
		'Alege %1$s',
		'Alegeți prima componentă, de preferat procesorul.',
		'O incompatibilitate de rezolvat.',
		'%1$s incompatibilități de rezolvat.',
		'Compatibil până acum. Mai lipsesc: %1$s.',
		'Configurație completă și compatibilă.',
		'Consum estimat ~%1$s W · sursă recomandată ≥ %2$s W',
		'(estimare: lipsește consumul pentru %1$s)',
		'Fără placă video: procesorul trebuie să aibă grafică integrată.',
		'Fără cooler separat: verificați că procesorul include cooler în cutie (varianta „Box”).',
		'Rezolvați incompatibilitățile',
		'Adaugă configurația în coș',
		'Adaugă %1$s (%2$s)',
		'Cere verificare pe WhatsApp',
		'Cere verificare pe email',
		'Copiază link-ul configurației',
		'Elimină tot',
		'Rezumat configurație',
		'Configurația ta',
		'Total',
		'Prețuri cu TVA inclus. Transportul se calculează în coș.',
		'%1$s din %2$s componente alese',
		'Vezi rezumatul',
		'Închide',
		'Caută după nume, model…',
		'Caută',
		'Arată și produsele incompatibile',
		'Se încarcă produsele…',
		'Niciun produs găsit pentru „%1$s”.',
		'Nu există încă produse disponibile în această categorie.',
		'Niciun produs compatibil cu componentele alese. Bifați „Arată și produsele incompatibile” sau schimbați o componentă aleasă anterior.',
		'%1$s compatibile · %2$s ascunse (incompatibile)',
		'Ales',
		'Incompatibil',
		'Alege',
		'Produsele nu au putut fi încărcate. Reîncercați peste câteva secunde.',
		'Bună ziua! Vă rog să verificați această configurație:',
		'Total: %1$s',
		'Verificare configurație PC',
		'Link copiat ✓',
		'Copiați link-ul:',
		'placa de bază',
	);
}

/**
 * Traducerile pentru JavaScript: în română nu trimitem nimic (textele din JS sunt deja în română).
 *
 * @return array<string, string>
 */
function techstore_configurator_i18n() {
	if ( ! techstore_is_translated_lang() ) {
		return array();
	}
	$map = array();
	foreach ( techstore_configurator_js_strings() as $text ) {
		$map[ $text ] = techstore_t( $text );
	}
	return $map;
}

/**
 * Containerul configuratorului; restul interfeței e construit de configurator.js.
 *
 * @return string
 */
function techstore_configurator_shortcode() {
	if ( ! function_exists( 'WC' ) ) {
		return '<p>' . esc_html__( 'Configuratorul necesită WooCommerce.', 'techstore' ) . '</p>';
	}

	$slots = array();
	foreach ( techstore_configurator_slots() as $key => $slot ) {
		$slots[] = array(
			'key'      => $key,
			'label'    => $slot['label'],
			'required' => $slot['required'],
			'hint'     => $slot['hint'],
			'icon'     => techstore_icon( $slot['icon'] ),
		);
	}

	$assembly    = null;
	$assembly_id = (int) techstore_opt( 'assembly_product_id' );
	$asm_product = $assembly_id ? wc_get_product( $assembly_id ) : null;
	if ( $asm_product && $asm_product->is_purchasable() ) {
		$assembly = array( 'id' => $assembly_id, 'name' => $asm_product->get_name(), 'price' => (float) wc_get_price_to_display( $asm_product ) );
	}

	$config = array(
		'rest'     => esc_url_raw( techstore_is_translated_lang() ? add_query_arg( 'ts_lang', techstore_lang(), rest_url( 'techstore/v1/configurator/' ) ) : rest_url( 'techstore/v1/configurator/' ) ),
		'lang'     => techstore_lang(),
		'i18n'     => techstore_configurator_i18n(),
		'cartUrl'  => esc_url_raw( wc_get_cart_url() ),
		'slots'    => $slots,
		'assembly' => $assembly,
		'whatsapp' => techstore_whatsapp_url( ' ' ),
		'email'    => (string) techstore_opt( 'email' ),
		'currency' => array(
			'symbol'   => html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ),
			'pos'      => (string) get_option( 'woocommerce_currency_pos', 'right_space' ),
			'thousand' => wc_get_price_thousand_separator(),
			'decimal'  => wc_get_price_decimal_separator(),
			'decimals' => wc_get_price_decimals(),
			'trim'     => (bool) techstore_opt( 'trim_zeros' ),
		),
		'psuHeadroom' => 1.4,
		'icons'       => array(
			'check' => techstore_icon( 'check' ),
			'arrow' => techstore_icon( 'arrow' ),
			'bolt'  => techstore_icon( 'bolt' ),
		),
	);

	ob_start();
	?>
	<div class="tsc" data-ts-configurator>
		<script type="application/json" class="tsc-config"><?php echo wp_json_encode( $config, JSON_HEX_TAG | JSON_HEX_AMP ); ?></script>
		<div class="tsc__head">
			<p class="ts-eyebrow"><?php esc_html_e( 'Configurator PC', 'techstore' ); ?></p>
			<h1 class="tsc__title"><?php esc_html_e( 'Configurează-ți calculatorul, piesă cu piesă.', 'techstore' ); ?></h1>
			<p class="tsc__lead"><?php esc_html_e( 'Alege componentele în ordine. Îți arătăm doar piesele compatibile cu ce ai ales deja, iar prețul total se actualizează pe loc.', 'techstore' ); ?></p>
		</div>
		<div class="tsc__app" aria-live="polite">
			<p class="tsc__loading"><?php esc_html_e( 'Se încarcă configuratorul…', 'techstore' ); ?></p>
		</div>
		<noscript><p><?php esc_html_e( 'Configuratorul are nevoie de JavaScript activat.', 'techstore' ); ?></p></noscript>
	</div>
	<?php
	return (string) ob_get_clean();
}

/* -------------------------------------------------------------------------
 * Configurare inițială
 * ---------------------------------------------------------------------- */

add_action( 'admin_init', 'techstore_configurator_autosetup' );
/**
 * O singură dată, după instalarea/actualizarea temei: dacă pagina configuratorului
 * lipsește, o creăm (configuratorul nu trebuie să depindă de o bifă din formular).
 */
function techstore_configurator_autosetup() {
	if ( get_option( 'techstore_cfg_autosetup' ) || ! current_user_can( 'manage_options' ) || wp_doing_ajax() ) {
		return;
	}
	update_option( 'techstore_cfg_autosetup', time(), false );
	if ( get_page_by_path( 'configurator-pc' ) ) {
		return;
	}
	set_transient( 'techstore_cfg_autosetup_note', techstore_setup_configurator(), 600 );
}

add_action(
	'admin_notices',
	function () {
		$note = get_transient( 'techstore_cfg_autosetup_note' );
		if ( ! $note || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		delete_transient( 'techstore_cfg_autosetup_note' );
		$page = get_page_by_path( 'configurator-pc' );
		printf(
			'<div class="notice notice-success is-dismissible"><p><strong>Tech Store:</strong> %s %s</p></div>',
			esc_html( $note ),
			$page ? '<a href="' . esc_url( get_permalink( $page ) ) . '" target="_blank">' . esc_html__( 'Deschide configuratorul', 'techstore' ) . '</a>' : ''
		);
	}
);

/**
 * Creează pagina „Configurator PC”, leagă butonul din pagina principală și o adaugă în meniu.
 *
 * @return string
 */
function techstore_setup_configurator() {
	$page = get_page_by_path( 'configurator-pc' );
	if ( $page ) {
		$page_id = (int) $page->ID;
		if ( 'publish' !== $page->post_status ) {
			wp_update_post( array( 'ID' => $page_id, 'post_status' => 'publish' ) );
		}
		$note = __( 'Pagina „Configurator PC” exista deja.', 'techstore' );
	} else {
		$page_id = (int) wp_insert_post(
			wp_slash(
				array(
					'post_type'    => 'page',
					'post_title'   => 'Configurator PC',
					'post_name'    => 'configurator-pc',
					'post_status'  => 'publish',
					'post_content' => "<!-- wp:shortcode -->\n[techstore_configurator]\n<!-- /wp:shortcode -->",
				)
			)
		);
		$note = __( 'Pagina „Configurator PC” a fost creată.', 'techstore' );
	}
	if ( ! $page_id ) {
		return __( 'Pagina configuratorului nu a putut fi creată.', 'techstore' );
	}
	update_post_meta( $page_id, '_wp_page_template', 'template-landing.php' );
	$link = get_permalink( $page_id );

	// Butonul din pagina principală: „Cere o configurație” → configurator.
	$front_id = (int) get_option( 'page_on_front' );
	if ( $front_id ) {
		$front   = get_post( $front_id );
		$content = $front ? (string) $front->post_content : '';
		$updated = preg_replace(
			'#href="[^"]*"(>)(?:Cere o configurație|Configurează-ți PC-ul)(</a>)#u',
			'href="' . esc_url( $link ) . '"$1Configurează-ți PC-ul$2',
			$content
		);
		if ( $updated && $updated !== $content ) {
			wp_update_post( wp_slash( array( 'ID' => $front_id, 'post_content' => $updated ) ) );
			$note .= ' ' . __( 'Butonul din pagina principală duce acum la configurator.', 'techstore' );
		}
	}

	// În meniul principal, dacă nu e deja.
	$menu = wp_get_nav_menu_object( 'Meniu principal' );
	if ( $menu ) {
		$in_menu = false;
		foreach ( (array) wp_get_nav_menu_items( $menu->term_id ) as $item ) {
			if ( (int) $item->object_id === $page_id ) {
				$in_menu = true;
			}
		}
		if ( ! $in_menu ) {
			wp_update_nav_menu_item(
				$menu->term_id,
				0,
				array(
					'menu-item-type'      => 'post_type',
					'menu-item-object'    => 'page',
					'menu-item-object-id' => $page_id,
					'menu-item-title'     => __( 'Configurator PC', 'techstore' ),
					'menu-item-status'    => 'publish',
				)
			);
			$note .= ' ' . __( 'Adăugată în meniul principal.', 'techstore' );
		}
	}

	return $note;
}
