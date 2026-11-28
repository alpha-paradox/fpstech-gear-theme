<?php
/**
 * Sursa stocului, din administrare: pe produs, în masă și în lista de produse.
 *
 *  - Produse → editare → Date produs → Inventar: „Sursa stocului” și „Termen de livrare”.
 *  - Produse → bifați mai multe → Acțiuni în masă → Editează: „Sursă stoc”.
 *  - Lista de produse: coloana „Sursă stoc” (Propriu / Furnizor / Automat).
 *
 * Datele sunt aceleași meta-uri pe care le scrie și pluginul de import/sincronizare:
 *   _ts_stock_source   own | supplier   (lipsă = Automat: doar „În stoc”, fără sursă)
 *   _ts_delivery_text  text opțional care înlocuiește termenul implicit al sursei
 *
 * Etichetele și termenele implicite se schimbă în Tech Store → Setări → Magazin.
 *
 * @package techstore
 */

defined( 'ABSPATH' ) || exit;

/** Lungimea maximă a termenului de livrare personalizat. */
const TECHSTORE_DELIVERY_MAX = 120;

/**
 * Sursele de stoc selectabile (cheie => etichetă). Cheia goală înseamnă „Automat”.
 *
 * @return array<string, string>
 */
function techstore_stock_source_options() {
	return array(
		''         => __( 'Automat (doar „În stoc”)', 'techstore' ),
		'own'      => __( 'Stoc propriu', 'techstore' ),
		'supplier' => __( 'Stoc furnizor', 'techstore' ),
	);
}

/**
 * Valoarea trimisă de formular → sursa de salvat.
 *
 * @param mixed $raw Valoarea brută.
 * @return string|null 'own' | 'supplier' | '' (automat) sau null dacă valoarea e invalidă (se ignoră).
 */
function techstore_normalize_stock_source( $raw ) {
	if ( ! is_scalar( $raw ) ) {
		return null;
	}
	$value = strtolower( trim( (string) $raw ) );
	if ( '' === $value || 'auto' === $value ) {
		return '';
	}
	return in_array( $value, array( 'own', 'supplier' ), true ) ? $value : null;
}

/**
 * Curăță termenul de livrare personalizat.
 *
 * @param mixed $raw Valoarea brută.
 * @return string
 */
function techstore_normalize_delivery_text( $raw ) {
	if ( ! is_scalar( $raw ) ) {
		return '';
	}
	$text = trim( sanitize_text_field( (string) $raw ) );
	return function_exists( 'mb_substr' ) ? mb_substr( $text, 0, TECHSTORE_DELIVERY_MAX ) : substr( $text, 0, TECHSTORE_DELIVERY_MAX );
}

/**
 * Scrie sau șterge un meta. Gol = ștergere (produsul revine la comportamentul implicit).
 *
 * @param WC_Product $product Produsul.
 * @param string     $key     Cheia meta.
 * @param string     $value   Valoarea.
 */
function techstore_set_product_meta( $product, $key, $value ) {
	if ( '' === $value ) {
		$product->delete_meta_data( $key );
	} else {
		$product->update_meta_data( $key, $value );
	}
}

/* -------------------------------------------------------------------------
 * 1. Editorul de produs: tabul Inventar
 * ---------------------------------------------------------------------- */

add_action( 'woocommerce_product_options_stock_status', 'techstore_product_stock_fields' );
/**
 * Câmpurile de sub „Stare stoc”.
 */
function techstore_product_stock_fields() {
	global $post;
	$product = $post ? wc_get_product( $post->ID ) : null;

	woocommerce_wp_select(
		array(
			'id'          => '_ts_stock_source',
			'label'       => __( 'Sursa stocului', 'techstore' ),
			'description' => __( 'Stoc propriu: eticheta verde „În stoc” și termenul de livrare rapidă. Stoc furnizor: eticheta albastră „Stoc furnizor” și termenul furnizorului. Automat: doar „În stoc”.', 'techstore' ),
			'desc_tip'    => true,
			'options'     => techstore_stock_source_options(),
			'value'       => $product ? (string) $product->get_meta( '_ts_stock_source' ) : '',
		)
	);

	woocommerce_wp_text_input(
		array(
			'id'          => '_ts_delivery_text',
			'label'       => __( 'Termen de livrare', 'techstore' ),
			'description' => __( 'Opțional, doar pentru acest produs (ex. „Livrare în 3–5 zile lucrătoare”). Gol = termenul implicit al sursei, din Tech Store → Setări → Magazin.', 'techstore' ),
			'desc_tip'    => true,
			'placeholder' => __( 'Termenul implicit al sursei', 'techstore' ),
			'value'       => $product ? (string) $product->get_meta( '_ts_delivery_text' ) : '',
			'custom_attributes' => array( 'maxlength' => (string) TECHSTORE_DELIVERY_MAX ),
		)
	);
}

add_action( 'woocommerce_admin_process_product_object', 'techstore_save_product_stock_fields' );
/**
 * Salvează câmpurile. WooCommerce a verificat deja nonce-ul formularului de produs.
 *
 * @param WC_Product $product Produsul care se salvează.
 */
function techstore_save_product_stock_fields( $product ) {
	if ( ! $product instanceof WC_Product || ! current_user_can( 'edit_post', $product->get_id() ) ) {
		return;
	}

	// phpcs:disable WordPress.Security.NonceVerification -- verificat de WooCommerce înainte de acest hook.
	if ( isset( $_POST['_ts_stock_source'] ) ) {
		$source = techstore_normalize_stock_source( wp_unslash( $_POST['_ts_stock_source'] ) );
		if ( null !== $source ) { // Valoare invalidă: lăsăm produsul neschimbat.
			techstore_set_product_meta( $product, '_ts_stock_source', $source );
		}
	}
	if ( isset( $_POST['_ts_delivery_text'] ) ) {
		techstore_set_product_meta( $product, '_ts_delivery_text', techstore_normalize_delivery_text( wp_unslash( $_POST['_ts_delivery_text'] ) ) );
	}
	// phpcs:enable WordPress.Security.NonceVerification
}

/* -------------------------------------------------------------------------
 * 2. Editarea în masă
 * ---------------------------------------------------------------------- */

add_action( 'woocommerce_product_bulk_edit_end', 'techstore_bulk_edit_field' );
/**
 * Câmpul „Sursă stoc” din panoul „Editează” al acțiunilor în masă.
 */
function techstore_bulk_edit_field() {
	?>
	<div class="inline-edit-group">
		<label class="alignleft">
			<span class="title"><?php esc_html_e( 'Sursă stoc', 'techstore' ); ?></span>
			<span class="input-text-wrap">
				<select class="ts_stock_source_bulk" name="_ts_stock_source_bulk">
					<option value=""><?php esc_html_e( '— Fără schimbare —', 'techstore' ); ?></option>
					<option value="auto"><?php esc_html_e( 'Automat (doar „În stoc”)', 'techstore' ); ?></option>
					<option value="own"><?php esc_html_e( 'Stoc propriu', 'techstore' ); ?></option>
					<option value="supplier"><?php esc_html_e( 'Stoc furnizor', 'techstore' ); ?></option>
				</select>
			</span>
		</label>
	</div>
	<?php
}

add_action( 'woocommerce_product_bulk_edit_save', 'techstore_bulk_edit_save' );
/**
 * Aplică sursa aleasă tuturor produselor bifate. WooCommerce a verificat nonce-ul editării în masă
 * și salvează produsul după acest hook. „Fără schimbare” (valoare goală) nu atinge nimic.
 *
 * @param WC_Product $product Produsul.
 */
function techstore_bulk_edit_save( $product ) {
	if ( ! $product instanceof WC_Product || ! current_user_can( 'edit_post', $product->get_id() ) ) {
		return;
	}
	// phpcs:ignore WordPress.Security.NonceVerification -- verificat de WooCommerce înainte de acest hook.
	$raw = isset( $_REQUEST['_ts_stock_source_bulk'] ) ? wp_unslash( $_REQUEST['_ts_stock_source_bulk'] ) : '';
	if ( ! is_scalar( $raw ) || '' === trim( (string) $raw ) ) {
		return;
	}
	$source = techstore_normalize_stock_source( $raw );
	if ( null !== $source ) {
		techstore_set_product_meta( $product, '_ts_stock_source', $source );
	}
}

/* -------------------------------------------------------------------------
 * 3. Coloana din lista de produse
 * ---------------------------------------------------------------------- */

add_filter( 'manage_edit-product_columns', 'techstore_product_columns', 20 );
/**
 * Coloana „Sursă stoc”, după coloana de stoc (sau după preț).
 *
 * @param array $columns Coloanele.
 * @return array
 */
function techstore_product_columns( $columns ) {
	$out = array();
	foreach ( $columns as $key => $label ) {
		$out[ $key ] = $label;
		if ( 'is_in_stock' === $key ) {
			$out['ts_stock_source'] = __( 'Sursă stoc', 'techstore' );
		}
	}
	if ( ! isset( $out['ts_stock_source'] ) ) {
		$out['ts_stock_source'] = __( 'Sursă stoc', 'techstore' );
	}
	return $out;
}

add_action( 'manage_product_posts_custom_column', 'techstore_product_column_content', 10, 2 );
/**
 * Conținutul coloanei.
 *
 * @param string $column  Coloana.
 * @param int    $post_id Produsul.
 */
function techstore_product_column_content( $column, $post_id ) {
	if ( 'ts_stock_source' !== $column ) {
		return;
	}
	$source = (string) get_post_meta( $post_id, '_ts_stock_source', true );
	$custom = trim( (string) get_post_meta( $post_id, '_ts_delivery_text', true ) );

	$map = array(
		'own'      => array( 'ts-src--own', __( 'Propriu', 'techstore' ) ),
		'supplier' => array( 'ts-src--supplier', __( 'Furnizor', 'techstore' ) ),
	);
	$cls = $map[ $source ][0] ?? 'ts-src--auto';
	$txt = $map[ $source ][1] ?? __( 'Automat', 'techstore' );

	printf( '<span class="ts-src %1$s">%2$s</span>', esc_attr( $cls ), esc_html( $txt ) );
	if ( '' !== $custom ) {
		printf( '<br><small class="ts-src__note">%s</small>', esc_html( $custom ) );
	}
}

add_action( 'admin_head-edit.php', 'techstore_product_column_styles' );
/**
 * Stilul etichetelor, doar pe lista de produse.
 */
function techstore_product_column_styles() {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || 'edit-product' !== $screen->id ) {
		return;
	}
	?>
	<style>
		.column-ts_stock_source { width: 11%; }
		.ts-src { display: inline-block; padding: 2px 9px; border-radius: 999px; font-size: 12px; font-weight: 600; line-height: 1.6; }
		.ts-src--own { background: #e3f6ec; color: #0b6b3e; }
		.ts-src--supplier { background: #e1eefe; color: #0b4fa8; }
		.ts-src--auto { background: #eef0f3; color: #50575e; }
		.ts-src__note { color: #646970; }
	</style>
	<?php
}
