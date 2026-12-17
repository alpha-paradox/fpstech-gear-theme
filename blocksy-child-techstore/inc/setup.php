<?php
/**
 * Încărcarea stilurilor și scripturilor, în funcție de modulele active.
 *
 * @package techstore
 */

defined( 'ABSPATH' ) || exit;

add_action( 'after_setup_theme', 'techstore_setup', 20 );
/**
 * Configurarea de bază a temei.
 */
function techstore_setup() {
	load_child_theme_textdomain( 'techstore', TECHSTORE_DIR . '/languages' );

	add_image_size( 'techstore-card', 600, 600, false );

	add_theme_support( 'editor-styles' );
	add_editor_style( 'assets/css/tokens.css' );
}

add_action( 'wp_enqueue_scripts', 'techstore_enqueue_assets', 30 );
/**
 * Stiluri și scripturi pentru front-end.
 *
 * Prioritatea 30: după Blocksy și WooCommerce, deci regulile temei câștigă la specificitate egală.
 * În „Mod sigur” nu se încarcă nimic.
 */
function techstore_enqueue_assets() {
	if ( techstore_opt( 'safe_mode' ) ) {
		return;
	}

	$ver = TECHSTORE_VERSION;
	$css = TECHSTORE_URI . '/assets/css/';

	if ( techstore_local_font_active() ) {
		wp_register_style( 'techstore-font', false, array(), null );
		wp_enqueue_style( 'techstore-font' );
		wp_add_inline_style( 'techstore-font', techstore_local_font_css( TECHSTORE_URI . '/assets/fonts' ) );
	} elseif ( techstore_opt( 'google_font' ) ) {
		wp_enqueue_style( 'techstore-font', 'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap', array(), null );
	}

	// Variabilele (inclusiv cele din setări) se încarcă mereu: celelalte fișiere depind de ele.
	wp_enqueue_style( 'techstore-tokens', $css . 'tokens.css', array(), $ver );
	wp_add_inline_style( 'techstore-tokens', techstore_design_css() );

	if ( techstore_module_on( 'palette_override' ) ) {
		wp_enqueue_style( 'techstore-palette', $css . 'blocksy-palette.css', array( 'techstore-tokens' ), $ver );
	}
	if ( techstore_module_on( 'load_css' ) ) {
		wp_enqueue_style( 'techstore-main', $css . 'main.css', array( 'techstore-tokens' ), $ver );
	}
	if ( techstore_module_on( 'style_header_footer' ) ) {
		wp_enqueue_style( 'techstore-header-footer', $css . 'header-footer.css', array( 'techstore-tokens' ), $ver );
	}
	if ( techstore_woo_active() && techstore_module_on( 'load_woo_css' ) ) {
		wp_enqueue_style( 'techstore-woo', $css . 'woocommerce.css', array( 'techstore-tokens' ), $ver );
	}
	if ( techstore_module_on( 'load_js' ) ) {
		wp_enqueue_script( 'techstore-main', TECHSTORE_URI . '/assets/js/main.js', array(), $ver, array( 'strategy' => 'defer', 'in_footer' => true ) );
	}
}

add_filter( 'wp_resource_hints', 'techstore_resource_hints', 10, 2 );
/**
 * Preconnect la Google Fonts.
 *
 * @param array  $urls          URL-uri.
 * @param string $relation_type Tip.
 * @return array
 */
function techstore_resource_hints( $urls, $relation_type ) {
	if ( 'preconnect' === $relation_type && ! techstore_opt( 'safe_mode' ) && techstore_opt( 'google_font' ) && ! techstore_local_font_active() ) {
		$urls[] = array( 'href' => 'https://fonts.gstatic.com', 'crossorigin' );
	}
	return $urls;
}

add_action( 'wp_footer', 'techstore_debug_panel', 99 );
/**
 * Panou mic de depanare pentru administratori.
 */
function techstore_debug_panel() {
	if ( ! techstore_opt( 'admin_debug' ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	global $template;

	$modules = array();
	foreach ( techstore_settings_fields() as $key => $field ) {
		if ( 'modules' === $field['tab'] && 'checkbox' === $field['type'] && ! in_array( $key, array( 'safe_mode', 'admin_debug' ), true ) ) {
			$modules[] = ( techstore_module_on( $key ) ? '✔ ' : '✘ ' ) . $field['label'];
		}
	}
	$rows = array(
		'Șablon'       => $template ? basename( $template ) : '—',
		'ID obiect'    => (string) get_queried_object_id(),
		'Pagină'       => is_front_page() ? 'pagina principală' : ( function_exists( 'is_product' ) && is_product() ? 'produs' : ( function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() ) ? 'listă produse' : 'altă pagină' ) ),
		'Mod sigur'    => techstore_opt( 'safe_mode' ) ? 'ACTIV' : 'oprit',
		'Schemă'       => (string) techstore_opt( 'scheme' ),
		'Tema copil'   => TECHSTORE_VERSION,
	);
	?>
	<details style="position:fixed;left:12px;bottom:12px;z-index:99999;max-width:320px;background:#111;color:#eee;font:12px/1.5 ui-monospace,monospace;border:1px solid #444;border-radius:8px;padding:8px 12px;box-shadow:0 8px 24px rgba(0,0,0,.5)">
		<summary style="cursor:pointer;font-weight:700">Tech Store · depanare</summary>
		<?php foreach ( $rows as $label => $value ) : ?>
			<div><span style="color:#999"><?php echo esc_html( $label ); ?>:</span> <?php echo esc_html( $value ); ?></div>
		<?php endforeach; ?>
		<div style="margin-top:6px;color:#999">Module:</div>
		<?php foreach ( $modules as $line ) : ?>
			<div><?php echo esc_html( $line ); ?></div>
		<?php endforeach; ?>
		<div style="margin-top:6px"><a style="color:#6cf" href="<?php echo esc_url( admin_url( 'admin.php?page=techstore&tab=tools' ) ); ?>">Deschide setările →</a></div>
	</details>
	<?php
}
