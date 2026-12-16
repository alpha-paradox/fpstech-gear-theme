<?php
/**
 * Tech Store → Produse: gestiunea produselor (costuri, stoc, preț, marjă), importul listei
 * (Excel/CSV) cu atribute și SEO, câmpurile de cost de pe pagina produsului din WooCommerce.
 *
 * Câmpurile de cost se păstrează ca meta pe produs:
 *   _ts_cost_net       preț de achiziție fără TVA (lei)
 *   _ts_stamp_net      timbru verde fără TVA (lei)
 *   _ts_packaging      ambalaj pe bucată (lei)
 *   _ts_transport      transport furnizor pe bucată, cu TVA (lei)
 *   _ts_market_ref     preț de referință din piață (lei)
 *   _ts_supplier       numele furnizorului
 *   _ts_supplier_row   „Rând ofertă” / codul din inventarul furnizorului
 *   _ts_supplier_ref   prețul de raft al furnizorului, cu TVA
 *   _ts_source_url     adresa de unde s-a luat prețul de reper
 *   _ts_supplier_note  nota din listă (decizie)
 *   _ts_ean            EAN (în plus față de câmpul GTIN din WooCommerce)
 *   _ts_stock_source   own | supplier (există din v2.6.0)
 *
 * @package techstore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Cheile meta de cost și tipul lor.
 *
 * @return array<string, string> cheie => number | text | url
 */
function techstore_product_cost_meta() {
	return array(
		'_ts_cost_net'      => 'number',
		'_ts_stamp_net'     => 'number',
		'_ts_packaging'     => 'number',
		'_ts_transport'     => 'number',
		'_ts_market_ref'    => 'number',
		'_ts_supplier_ref'  => 'number',
		'_ts_supplier'      => 'text',
		'_ts_supplier_row'  => 'text',
		'_ts_supplier_note' => 'text',
		'_ts_source_url'    => 'url',
		'_ts_ean'           => 'text',
	);
}

/**
 * Valoare curățată pentru o cheie meta de cost.
 *
 * @param string $key Cheia.
 * @param mixed  $raw Valoarea brută.
 * @return string
 */
function techstore_product_cost_clean( $key, $raw ) {
	$type = techstore_product_cost_meta()[ $key ] ?? 'text';
	$raw  = is_scalar( $raw ) ? trim( (string) $raw ) : '';
	if ( '' === $raw ) {
		return '';
	}
	if ( 'number' === $type ) {
		$num = techstore_products_number( $raw );
		return null === $num || $num < 0 ? '' : (string) round( $num, 4 );
	}
	if ( 'url' === $type ) {
		return esc_url_raw( $raw );
	}
	return sanitize_text_field( $raw );
}

/* -------------------------------------------------------------------------
 * Pagina produsului din WooCommerce: câmpuri de cost
 * ---------------------------------------------------------------------- */

add_action( 'woocommerce_product_options_pricing', 'techstore_product_cost_fields' );
/**
 * „Costuri și furnizor” sub prețurile produsului.
 */
function techstore_product_cost_fields() {
	global $product_object;
	$get = static function ( $key ) use ( $product_object ) {
		return $product_object ? (string) $product_object->get_meta( $key ) : '';
	};
	echo '<div class="options_group show_if_simple show_if_external">';
	echo '<p class="form-field"><strong>' . esc_html__( 'Costuri și furnizor (Tech Store)', 'techstore' ) . '</strong><br><span class="description">' . esc_html__( 'Nu se văd pe site. Cu ele se calculează marja și prețul recomandat.', 'techstore' ) . '</span></p>';
	$fields = array(
		'_ts_cost_net'     => array( __( 'Achiziție fără TVA (lei)', 'techstore' ), 'decimal' ),
		'_ts_stamp_net'    => array( __( 'Timbru verde fără TVA (lei)', 'techstore' ), 'decimal' ),
		'_ts_packaging'    => array( __( 'Ambalaj / buc. (lei)', 'techstore' ), 'decimal' ),
		'_ts_transport'    => array( __( 'Transport furnizor / buc. (lei)', 'techstore' ), 'decimal' ),
		'_ts_market_ref'   => array( __( 'Preț de reper din piață (lei)', 'techstore' ), 'decimal' ),
		'_ts_supplier'     => array( __( 'Furnizor', 'techstore' ), 'text' ),
		'_ts_supplier_row' => array( __( 'Cod / rând în inventarul furnizorului', 'techstore' ), 'text' ),
	);
	foreach ( $fields as $key => $def ) {
		woocommerce_wp_text_input(
			array(
				'id'        => $key,
				'label'     => $def[0],
				'value'     => $get( $key ),
				'data_type' => 'decimal' === $def[1] ? 'price' : '',
			)
		);
	}
	if ( $product_object && $product_object->get_id() ) {
		printf(
			'<p class="form-field"><label>&nbsp;</label><a href="%s" class="button">%s</a></p>',
			esc_url( admin_url( 'admin.php?page=techstore-calculator&product=' . (int) $product_object->get_id() ) ),
			esc_html__( 'Deschide în Calculator preț', 'techstore' )
		);
	}
	echo '</div>';
}

add_action( 'woocommerce_admin_process_product_object', 'techstore_product_cost_save' );
/**
 * Salvează câmpurile de cost.
 *
 * @param WC_Product $product Produsul.
 */
function techstore_product_cost_save( $product ) {
	if ( ! current_user_can( 'edit_products' ) ) {
		return;
	}
	foreach ( array_keys( techstore_product_cost_meta() ) as $key ) {
		if ( isset( $_POST[ $key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- verificat de WooCommerce.
			$value = techstore_product_cost_clean( $key, wp_unslash( $_POST[ $key ] ) ); // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
			if ( '' === $value ) {
				$product->delete_meta_data( $key );
			} else {
				$product->update_meta_data( $key, $value );
			}
		}
	}
}

/* -------------------------------------------------------------------------
 * Lista de produse din WordPress: coloana „Cost → marjă”
 * ---------------------------------------------------------------------- */

add_filter( 'manage_edit-product_columns', 'techstore_product_margin_column', 30 );
/**
 * @param array $columns Coloane.
 * @return array
 */
function techstore_product_margin_column( $columns ) {
	$columns['ts_margin'] = __( 'Cost / marjă', 'techstore' );
	return $columns;
}

add_action( 'manage_product_posts_custom_column', 'techstore_product_margin_column_content', 10, 2 );
/**
 * @param string $column  Coloana.
 * @param int    $post_id Produsul.
 */
function techstore_product_margin_column_content( $column, $post_id ) {
	if ( 'ts_margin' !== $column ) {
		return;
	}
	$product = wc_get_product( $post_id );
	if ( ! $product ) {
		return;
	}
	$info = techstore_product_margin_info( $product );
	if ( null === $info ) {
		echo '<span aria-hidden="true">–</span>';
		return;
	}
	printf(
		'<span class="ts-margin ts-margin--%1$s">%2$s %3$s</span><br><small>%4$s %5$s</small>',
		esc_attr( $info['level'] ),
		esc_html( number_format_i18n( $info['margin'] * 100, 1 ) . '%' ),
		esc_html__( 'marjă', 'techstore' ),
		esc_html__( 'cost cu TVA', 'techstore' ),
		esc_html( number_format_i18n( $info['cost'], 2 ) )
	);
}

/* -------------------------------------------------------------------------
 * Import (scriere în baza de date)
 * ---------------------------------------------------------------------- */

/**
 * Categoria (și părinții ei) din magazin; le creează dacă lipsesc.
 *
 * @param array $cat Rezultat techstore_products_category().
 * @return int ID termen.
 */
function techstore_products_ensure_category( $cat ) {
	$grand = 0;
	if ( $cat['parent_slug_of_parent'] ) {
		$known = function_exists( 'techstore_setup_categories' ) ? techstore_setup_categories() : array();
		$grand = techstore_ensure_term( $known[ $cat['parent_slug_of_parent'] ][0] ?? 'Componente PC', $cat['parent_slug_of_parent'], 'product_cat' );
	}
	$parent = 0;
	if ( $cat['parent'] ) {
		$parent = techstore_ensure_term( $cat['parent_name'], $cat['parent'], 'product_cat', $grand );
	}
	return techstore_ensure_term( $cat['name'], $cat['slug'], 'product_cat', $parent );
}

/**
 * Previzualizare: ce s-ar întâmpla cu fiecare rând, fără nicio scriere.
 *
 * @param array $rows Rânduri normalizate.
 * @param array $opts publish: recommended | draft; overwrite: bool.
 * @return array<int, array<string, mixed>>
 */
function techstore_products_import_preview( $rows, $opts ) {
	$out = array();
	foreach ( $rows as $row ) {
		$plan   = techstore_products_plan( $row, $opts );
		$id     = (int) wc_get_product_id_by_sku( $row['sku'] );
		$action = ! $id ? 'create' : ( ! empty( $opts['overwrite'] ) ? 'update_all' : 'update_costs' );
		$out[]  = array(
			'sku'    => $row['sku'],
			'name'   => $row['name'],
			'cat'    => techstore_products_category( $row['category'] )['name'],
			'action' => $action,
			'status' => $plan['status'],
			'source' => $plan['source'],
			'qty'    => $plan['qty'],
			'price'  => techstore_products_price( $row ),
			'reason' => $plan['reason'],
		);
	}
	return $out;
}

/**
 * Scrie un produs din rândul normalizat.
 *
 * @param array $row  Rând normalizat.
 * @param array $opts publish, overwrite, supplier.
 * @return array{id:int, action:string, status:string}
 * @throws Exception La erori WooCommerce (SKU duplicat etc.).
 */
function techstore_products_import_one( $row, $opts ) {
	$plan     = techstore_products_plan( $row, $opts );
	$price    = techstore_products_price( $row );
	$existing = (int) wc_get_product_id_by_sku( $row['sku'] );
	$is_new   = ! $existing;
	$product  = $is_new ? new WC_Product_Simple() : wc_get_product( $existing );
	if ( ! $product ) {
		throw new Exception( 'produs inexistent' );
	}
	$full  = $is_new || ! empty( $opts['overwrite'] );
	$texts = techstore_products_texts( $row, get_bloginfo( 'name' ) );

	if ( $full ) {
		$product->set_name( $row['name'] );
		$product->set_status( $plan['status'] );
		if ( $is_new ) {
			$product->set_sku( $row['sku'] );
		}
		if ( null !== $price ) {
			$product->set_regular_price( (string) $price );
		}
		$product->set_short_description( $texts['short'] );
		$product->set_description( $texts['long'] );
		$product->set_category_ids( array( techstore_products_ensure_category( techstore_products_category( $row['category'] ) ) ) );

		$labels     = techstore_products_attribute_labels();
		$attributes = array();
		foreach ( techstore_products_attributes( $row ) as $slug => $value ) {
			$attr_id = techstore_ensure_attribute( $slug, $labels[ $slug ] ?? $slug );
			$tax     = wc_attribute_taxonomy_name( $slug );
			$term_id = $attr_id ? techstore_ensure_term( $value, sanitize_title( $value ), $tax ) : 0;
			if ( ! $term_id ) {
				continue;
			}
			$attribute = new WC_Product_Attribute();
			$attribute->set_id( $attr_id );
			$attribute->set_name( $tax );
			$attribute->set_options( array( $term_id ) );
			$attribute->set_visible( true );
			$attribute->set_variation( false );
			$attributes[] = $attribute;
		}
		$product->set_attributes( $attributes );

		if ( $plan['manage'] ) {
			$product->set_manage_stock( true );
			$product->set_stock_quantity( $plan['qty'] );
			$product->set_stock_status( 'instock' );
		} else {
			$product->set_manage_stock( false );
			$product->set_stock_status( $plan['stock_status'] );
		}
		$product->update_meta_data( '_ts_stock_source', $plan['source'] );

		if ( ! empty( $row['ean'] ) && method_exists( $product, 'set_global_unique_id' ) ) {
			try {
				$product->set_global_unique_id( $row['ean'] );
			} catch ( Exception $e ) {
				unset( $e ); // GTIN deja folosit de alt produs: rămâne în câmpul propriu _ts_ean.
			}
		}
	}

	$supplier = isset( $opts['supplier'] ) && '' !== $opts['supplier'] ? $opts['supplier'] : (string) techstore_opt( 'supplier_name' );
	$meta     = array(
		'_ts_cost_net'      => $row['buy'],
		'_ts_stamp_net'     => $row['stamp'],
		'_ts_packaging'     => $row['packaging'],
		'_ts_market_ref'    => $row['market'],
		'_ts_supplier_ref'  => $row['supplier_ref'],
		'_ts_supplier'      => $supplier,
		'_ts_supplier_row'  => $row['row'],
		'_ts_supplier_note' => $row['note'],
		'_ts_source_url'    => $row['source_url'],
		'_ts_ean'           => $row['ean'],
	);
	foreach ( $meta as $key => $value ) {
		$clean = techstore_product_cost_clean( $key, $value );
		if ( '' !== $clean ) {
			$product->update_meta_data( $key, $clean );
		}
	}
	$product->update_meta_data( '_ts_imported', gmdate( 'Y-m-d' ) );
	$product->save();
	$id = (int) $product->get_id();

	if ( $full && $id ) {
		// Rank Math: descriere, cuvinte-cheie. Se completează doar ce e gol, ca să nu calce munca din Rank Math.
		if ( '' === (string) get_post_meta( $id, 'rank_math_description', true ) || ! empty( $opts['overwrite'] ) ) {
			update_post_meta( $id, 'rank_math_description', $texts['seo_description'] );
		}
		if ( '' === (string) get_post_meta( $id, 'rank_math_focus_keyword', true ) || ! empty( $opts['overwrite'] ) ) {
			update_post_meta( $id, 'rank_math_focus_keyword', $texts['focus_keyword'] );
		}
	}
	return array( 'id' => $id, 'action' => $is_new ? 'created' : ( $full ? 'updated' : 'costs' ), 'status' => $plan['status'] );
}

/**
 * Importă o listă de rânduri.
 *
 * @param array $rows Rânduri normalizate.
 * @param array $opts Opțiuni.
 * @return array{created:int, updated:int, costs:int, drafts:int, errors:string[]}
 */
function techstore_products_import_apply( $rows, $opts ) {
	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 120 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, Squiz.PHP.DiscouragedFunctions
	}
	$report = array( 'created' => 0, 'updated' => 0, 'costs' => 0, 'drafts' => 0, 'errors' => array() );
	foreach ( array_slice( $rows, 0, 300 ) as $row ) {
		try {
			$res = techstore_products_import_one( $row, $opts );
			++$report[ $res['action'] ];
			if ( 'draft' === $res['status'] && 'costs' !== $res['action'] ) {
				++$report['drafts'];
			}
		} catch ( Exception $e ) {
			$report['errors'][] = $row['sku'] . ': ' . $e->getMessage();
		}
	}
	if ( function_exists( 'wc_delete_product_transients' ) ) {
		delete_transient( 'wc_products_onsale' );
	}
	return $report;
}

/* -------------------------------------------------------------------------
 * Pagina „Produse”
 * ---------------------------------------------------------------------- */

add_action( 'admin_menu', 'techstore_products_menu', 11 );
/**
 * Tech Store → Produse.
 */
function techstore_products_menu() {
	add_submenu_page( 'techstore', __( 'Produse', 'techstore' ), __( 'Produse', 'techstore' ), 'manage_options', 'techstore-products', 'techstore_products_page' );
}

/**
 * Redirecționează înapoi la pagina Produse, cu un raport.
 *
 * @param string $msg    Cod mesaj.
 * @param array  $report Date pentru mesaj.
 * @param array  $args   Parametri suplimentari în adresă.
 */
function techstore_products_redirect( $msg, $report = array(), $args = array() ) {
	set_transient( 'techstore_products_report_' . get_current_user_id(), array( 'msg' => $msg, 'data' => $report ), 300 );
	wp_safe_redirect( add_query_arg( array_merge( array( 'page' => 'techstore-products' ), $args ), admin_url( 'admin.php' ) ) );
	exit;
}

/**
 * Mesajul de după o acțiune.
 */
function techstore_products_notice() {
	$key    = 'techstore_products_report_' . get_current_user_id();
	$report = get_transient( $key );
	if ( ! $report ) {
		return;
	}
	delete_transient( $key );
	$d     = $report['data'];
	$class = 'notice-success';
	switch ( $report['msg'] ) {
		case 'imported':
			/* translators: 1: produse noi, 2: actualizate complet, 3: doar costuri, 4: ciorne */
			$text = sprintf( __( 'Import terminat: %1$d produse noi, %2$d actualizate complet, %3$d cu costuri actualizate. Dintre cele scrise, %4$d sunt ciorne (nu se văd pe site până nu le publicați).', 'techstore' ), $d['created'], $d['updated'], $d['costs'], $d['drafts'] );
			if ( ! empty( $d['errors'] ) ) {
				$class = 'notice-warning';
				$text .= ' ' . __( 'Erori:', 'techstore' ) . ' ' . implode( '; ', array_map( 'sanitize_text_field', $d['errors'] ) );
			}
			break;
		case 'texts':
				/* translators: 1: produse actualizate, 2: SKU fără produs pe site */
				$text = sprintf( __( 'Descrieri și specificații: %1$d produse actualizate, %2$d SKU fără produs pe site (sărite).', 'techstore' ), (int) $d['updated'], (int) $d['missing'] );
				if ( ! empty( $d['errors'] ) ) {
					$class = 'notice-warning';
					$text .= ' ' . __( 'Erori:', 'techstore' ) . ' ' . implode( '; ', array_map( 'sanitize_text_field', $d['errors'] ) );
				}
				break;
			case 'saved':
			/* translators: %d: număr produse */
			$text = sprintf( __( 'Salvat: %d produse modificate.', 'techstore' ), (int) $d['changed'] );
			if ( ! empty( $d['errors'] ) ) {
				$class = 'notice-warning';
				$text .= ' ' . implode( ' ', array_map( 'sanitize_text_field', $d['errors'] ) );
			}
			break;
		case 'recalc':
			/* translators: 1: recalculate, 2: sărite */
			$text = sprintf( __( 'Preț recalculat pentru %1$d produse (%2$d sărite: fără cost de achiziție).', 'techstore' ), (int) $d['done'], (int) $d['skipped'] );
			break;
		case 'bulk':
			/* translators: %d: număr produse */
			$text = sprintf( __( 'Stare schimbată pentru %d produse.', 'techstore' ), (int) $d['done'] );
			break;
		case 'error':
		default:
			$class = 'notice-error';
			$text  = isset( $d['text'] ) ? (string) $d['text'] : __( 'Acțiune nereușită.', 'techstore' );
	}
	printf( '<div class="notice %s is-dismissible"><p>%s</p></div>', esc_attr( $class ), esc_html( $text ) );
}

/**
 * Pagina Produse.
 */
function techstore_products_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	?>
	<div class="wrap ts-admin">
		<h1 class="ts-admin__title"><?php esc_html_e( 'Produse', 'techstore' ); ?> <span class="ts-admin__ver">v<?php echo esc_html( TECHSTORE_VERSION ); ?></span></h1>
		<?php techstore_products_notice(); ?>
		<?php if ( ! techstore_woo_active() ) : ?>
			<div class="notice notice-warning"><p><?php esc_html_e( 'WooCommerce nu este activ. Activați-l ca să gestionați produse.', 'techstore' ); ?></p></div>
		<?php else : ?>
			<p class="ts-admin__intro"><?php esc_html_e( 'Aici gestionați toate produsele într-un singur loc: stocul, costurile, prețul și marja. Mai jos puteți importa produse noi dintr-o listă Excel sau CSV, cu atribute, descrieri și SEO completate. Tot ce apare aici se poate edita și din pagina fiecărui produs.', 'techstore' ); ?></p>
			<?php techstore_products_render_import(); ?>
			<?php techstore_products_render_texts(); ?>
			<?php techstore_products_render_table(); ?>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Secțiunea de import (previzualizare + import).
 */
function techstore_products_render_import() {
	$preview = null;
	if ( isset( $_GET['preview'] ) && current_user_can( 'manage_options' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		$token = get_transient( 'techstore_products_rows_' . get_current_user_id() );
		if ( is_array( $token ) ) {
			$preview = techstore_products_import_preview( $token['rows'], $token['opts'] );
		}
	}
	?>
	<div class="ts-admin__card">
		<h2><?php esc_html_e( 'Adaugă produse noi', 'techstore' ); ?></h2>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
			<input type="hidden" name="action" value="techstore_products_import">
			<?php wp_nonce_field( 'techstore_products_import' ); ?>
			<table class="form-table" role="presentation"><tbody>
				<tr>
					<th scope="row"><?php esc_html_e( 'Sursa listei', 'techstore' ); ?></th>
					<td>
						<strong><?php esc_html_e( 'Fișierul cu produse:', 'techstore' ); ?></strong>
						<input type="file" name="list_file" accept=".xlsx,.csv,.txt" required>
						<p class="description"><?php esc_html_e( 'Excel (.xlsx, foaia „Produse”, ca fișierul FPSTech_Gear_Calculator_Preturi) sau CSV. Coloane recunoscute: Categorie, Produs, SKU, EAN, Distribuție fără TVA, Timbru fără TVA, Cantitate extins, Preț țintă client, Reper piață observat, Ambalaj/unitate, Decizie / sursă. Maximum 300 de rânduri pe import.', 'techstore' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Ce se publică', 'techstore' ); ?></th>
					<td>
						<label><input type="radio" name="publish" value="recommended" checked> <?php esc_html_e( 'Recomandat: se publică produsele de vândut (cu stoc propriu sau „la comandă”); restul rămân ciorne', 'techstore' ); ?></label><br>
						<label><input type="radio" name="publish" value="draft"> <?php esc_html_e( 'Toate ca ciorne (le publicați voi, pe rând)', 'techstore' ); ?></label>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Produse care există deja (același SKU)', 'techstore' ); ?></th>
					<td>
						<label><input type="radio" name="overwrite" value="0" checked> <?php esc_html_e( 'Actualizez doar costurile și datele furnizorului (prețul, stocul și textele rămân)', 'techstore' ); ?></label><br>
						<label><input type="radio" name="overwrite" value="1"> <?php esc_html_e( 'Suprascriu tot: nume, preț, stoc, descrieri, categorii, atribute, SEO', 'techstore' ); ?></label>
					</td>
				</tr>
			</tbody></table>
			<p class="submit ts-admin__actions">
				<button type="submit" name="ts_do" value="preview" class="button button-large"><?php esc_html_e( 'Previzualizează (nu scrie nimic)', 'techstore' ); ?></button>
				<button type="submit" name="ts_do" value="import" class="button button-primary button-large"><?php esc_html_e( 'Importă produsele', 'techstore' ); ?></button>
			</p>
		</form>

		<?php if ( is_array( $preview ) ) : ?>
			<h3><?php esc_html_e( 'Previzualizare', 'techstore' ); ?></h3>
			<table class="widefat striped ts-products-preview">
				<thead><tr>
					<th><?php esc_html_e( 'Produs', 'techstore' ); ?></th><th><?php esc_html_e( 'Categorie', 'techstore' ); ?></th><th><?php esc_html_e( 'Acțiune', 'techstore' ); ?></th>
					<th><?php esc_html_e( 'Stare', 'techstore' ); ?></th><th><?php esc_html_e( 'Stoc', 'techstore' ); ?></th><th><?php esc_html_e( 'Preț', 'techstore' ); ?></th><th><?php esc_html_e( 'De ce', 'techstore' ); ?></th>
				</tr></thead>
				<tbody>
				<?php
				$actions = array(
					'create'       => __( 'se creează', 'techstore' ),
					'update_costs' => __( 'doar costuri', 'techstore' ),
					'update_all'   => __( 'se suprascrie', 'techstore' ),
				);
				foreach ( $preview as $p ) :
					?>
					<tr>
						<td><strong><?php echo esc_html( $p['name'] ); ?></strong><br><code><?php echo esc_html( $p['sku'] ); ?></code></td>
						<td><?php echo esc_html( $p['cat'] ); ?></td>
						<td><?php echo esc_html( $actions[ $p['action'] ] ); ?></td>
						<td><?php echo 'publish' === $p['status'] ? esc_html__( 'publicat', 'techstore' ) : esc_html__( 'ciornă', 'techstore' ); ?></td>
						<td><?php echo 'own' === $p['source'] ? esc_html( sprintf( /* translators: %d: bucăți */ __( 'propriu: %d buc.', 'techstore' ), $p['qty'] ) ) : esc_html__( 'la furnizor', 'techstore' ); ?></td>
						<td><?php echo null === $p['price'] ? '–' : esc_html( number_format_i18n( $p['price'], 2 ) ); ?></td>
						<td><?php echo esc_html( $p['reason'] ); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="techstore_products_import">
				<?php wp_nonce_field( 'techstore_products_import' ); ?>
				<p class="submit"><button type="submit" name="ts_do" value="import_preview" class="button button-primary button-large"><?php esc_html_e( 'Importă exact ce vedeți mai sus', 'techstore' ); ?></button></p>
			</form>
		<?php endif; ?>
	</div>
	<?php
}

add_action( 'admin_post_techstore_products_import', 'techstore_products_handle_import' );
/**
 * Previzualizare / import.
 */
function techstore_products_handle_import() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Nu aveți dreptul să faceți asta.', 'techstore' ) );
	}
	check_admin_referer( 'techstore_products_import' );
	if ( ! techstore_woo_active() ) {
		techstore_products_redirect( 'error', array( 'text' => __( 'WooCommerce nu este activ.', 'techstore' ) ) );
	}

	if ( isset( $_POST['ts_do'] ) && 'import_preview' === $_POST['ts_do'] ) {
		$saved = get_transient( 'techstore_products_rows_' . get_current_user_id() );
		if ( ! is_array( $saved ) || empty( $saved['rows'] ) ) {
			techstore_products_redirect( 'error', array( 'text' => __( 'Previzualizarea a expirat. Alegeți din nou fișierul.', 'techstore' ) ) );
		}
		delete_transient( 'techstore_products_rows_' . get_current_user_id() );
		techstore_products_redirect( 'imported', techstore_products_import_apply( $saved['rows'], $saved['opts'] ) );
	}

	$opts = array(
		'publish'   => isset( $_POST['publish'] ) && 'draft' === $_POST['publish'] ? 'draft' : 'recommended',
		'overwrite' => ! empty( $_POST['overwrite'] ),
	);
	$rows = array();

	if ( empty( $_FILES['list_file']['tmp_name'] ) || ! is_uploaded_file( $_FILES['list_file']['tmp_name'] ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		techstore_products_redirect( 'error', array( 'text' => __( 'Alegeți un fișier .xlsx sau .csv.', 'techstore' ) ) );
	}
	$name = sanitize_file_name( wp_unslash( $_FILES['list_file']['name'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	if ( (int) $_FILES['list_file']['size'] > 5 * 1024 * 1024 ) {
		techstore_products_redirect( 'error', array( 'text' => __( 'Fișierul e prea mare (maximum 5 MB).', 'techstore' ) ) );
	}
	$bytes  = (string) file_get_contents( $_FILES['list_file']['tmp_name'] ); // phpcs:ignore WordPress.WP.AlternativeFunctions, WordPress.Security.ValidatedSanitizedInput
	$parsed = techstore_products_read_upload( $name, $bytes );
	if ( $parsed['error'] ) {
		$errors = array(
			'bad_type'  => __( 'Tip de fișier necunoscut. Încărcați .xlsx sau .csv.', 'techstore' ),
			'bad_xlsx'  => __( 'Fișierul .xlsx nu a putut fi citit. Salvați-l din nou din Excel sau folosiți CSV.', 'techstore' ),
			'no_header' => __( 'Nu am găsit rândul de antet (trebuie să conțină cel puțin „Produs” și „SKU”).', 'techstore' ),
			'no_rows'   => __( 'Fișierul nu conține produse (rânduri cu nume și SKU).', 'techstore' ),
		);
		techstore_products_redirect( 'error', array( 'text' => $errors[ $parsed['error'] ] ?? $parsed['error'] ) );
	}
	$rows = $parsed['rows'];

	// Un fișier fără niciun preț sau cost (de ex. cel cu descrieri) ar crea ciorne goale: îl trimitem la cardul potrivit.
	if ( ! array_filter( $rows, function ( $r ) { return null !== $r['buy'] || null !== $r['price']; } ) ) {
		techstore_products_redirect( 'error', array( 'text' => __( 'Fișierul nu are prețuri sau costuri. Dacă are descrieri și specificații, folosiți cardul „Descrieri și specificații din Excel” de mai jos.', 'techstore' ) ) );
	}

	if ( isset( $_POST['ts_do'] ) && 'preview' === $_POST['ts_do'] ) {
		set_transient( 'techstore_products_rows_' . get_current_user_id(), array( 'rows' => $rows, 'opts' => $opts ), 900 );
		wp_safe_redirect( add_query_arg( array( 'page' => 'techstore-products', 'preview' => 1 ), admin_url( 'admin.php' ) ) );
		exit;
	}

	delete_transient( 'techstore_products_rows_' . get_current_user_id() );
	techstore_products_redirect( 'imported', techstore_products_import_apply( $rows, $opts ) );
}

/**
 * Stările de publicare afișate în tabel.
 *
 * @return array<string, string>
 */
function techstore_products_status_options() {
	return array(
		'publish' => __( 'Publicat', 'techstore' ),
		'draft'   => __( 'Ciornă', 'techstore' ),
		'pending' => __( 'În așteptare', 'techstore' ),
		'private' => __( 'Privat', 'techstore' ),
	);
}

/**
 * Stările de stoc.
 *
 * @return array<string, string>
 */
function techstore_products_stock_status_options() {
	return array(
		'instock'     => __( 'În stoc', 'techstore' ),
		'outofstock'  => __( 'Stoc epuizat', 'techstore' ),
		'onbackorder' => __( 'Precomandă', 'techstore' ),
	);
}

/**
 * Cât se mai poate adăuga la preț: până la marja dorită și până la reperul din piață.
 *
 * @param WC_Product $product Produsul.
 * @return array{recommended:float|null, to_target:float|null, to_market:float|null}
 */
function techstore_product_headroom( $product ) {
	$inputs = techstore_product_price_inputs( $product );
	$price  = (float) $product->get_price();
	$out    = array( 'recommended' => null, 'to_target' => null, 'to_market' => null );
	if ( $price <= 0 ) {
		return $out;
	}
	if ( '' !== $inputs['buy'] && $inputs['buy'] > 0 ) {
		$calc = techstore_price_calc( array_merge( array_filter( $inputs, 'is_numeric' ), array( 'mode' => 'margin' ) ) );
		if ( $calc['ok'] ) {
			$out['recommended'] = $calc['price'];
			$out['to_target']   = round( $calc['price'] - $price, 2 );
		}
	}
	if ( '' !== $inputs['market'] && $inputs['market'] > 0 ) {
		$out['to_market'] = round( $inputs['market'] - $price, 2 );
	}
	return $out;
}

/**
 * Stocul unui produs din rândul trimis de tabel.
 * Dacă produsul numără bucățile, WooCommerce deduce singur starea din cantitate; altfel se ia starea aleasă.
 *
 * @param WC_Product $product Produsul.
 * @param array      $row     Rândul trimis.
 */
function techstore_products_apply_stock( $product, $row ) {
	$qty_posted = array_key_exists( 'qty', $row ) ? trim( (string) $row['qty'] ) : null;
	$allowed    = array_keys( techstore_products_stock_status_options() );
	$new_status = isset( $row['stock_status'] ) && in_array( $row['stock_status'], $allowed, true ) ? $row['stock_status'] : '';
	$changed    = '' !== $new_status && $new_status !== $product->get_stock_status();

	if ( null !== $qty_posted ) {
		if ( '' === $qty_posted ) {
			$product->set_manage_stock( false );
		} else {
			$product->set_manage_stock( true );
			$product->set_stock_quantity( max( 0, (int) $qty_posted ) );
		}
	}
	if ( $changed ) {
		if ( 'instock' === $new_status ) {
			$product->set_backorders( 'no' );
			if ( $product->managing_stock() && (int) $product->get_stock_quantity() <= 0 ) {
				$product->set_manage_stock( false ); // „în stoc” cu 0 bucăți numărate nu are sens: nu mai numărăm.
			}
		} else {
			$product->set_backorders( 'onbackorder' === $new_status ? 'notify' : 'no' );
			if ( $product->managing_stock() ) {
				$product->set_stock_quantity( 0 );
			}
		}
	}
	if ( ! $product->managing_stock() && '' !== $new_status ) {
		$product->set_stock_status( $new_status );
	}
}

/**
 * Ce se compară ca să știm dacă un rând s-a schimbat.
 *
 * @param WC_Product $product Produsul.
 * @return string
 */
function techstore_products_snapshot( $product ) {
	return md5(
		wp_json_encode(
			array(
				$product->get_name( 'edit' ), $product->get_description( 'edit' ), $product->get_short_description( 'edit' ), $product->get_status( 'edit' ), $product->get_sku( 'edit' ),
				$product->get_regular_price( 'edit' ), $product->get_sale_price( 'edit' ), $product->get_manage_stock( 'edit' ), $product->get_stock_quantity( 'edit' ), $product->get_stock_status( 'edit' ), $product->get_backorders( 'edit' ),
				$product->get_meta( '_ts_stock_source' ), techstore_product_price_inputs( $product ), $product->get_featured( 'edit' ),
			)
		)
	);
}

add_action( 'admin_enqueue_scripts', 'techstore_products_assets' );
/**
 * Scripturile tabelului de produse (doar pe pagina lui).
 *
 * @param string $hook Pagina.
 */
function techstore_products_assets( $hook ) {
	if ( false === strpos( (string) $hook, 'techstore-products' ) ) {
		return;
	}
	wp_enqueue_script( 'techstore-price-calc', TECHSTORE_URI . '/assets/js/price-calc.js', array(), TECHSTORE_VERSION, true );
	wp_enqueue_script( 'techstore-products', TECHSTORE_URI . '/assets/js/products-admin.js', array( 'techstore-price-calc' ), TECHSTORE_VERSION, true );
	$d = techstore_price_defaults();
	wp_add_inline_script(
		'techstore-products',
		'window.tsProducts = ' . wp_json_encode(
			array(
				'rates' => array( 'vat' => $d['vat'], 'commission' => $d['commission'], 'reserve' => $d['reserve'], 'margin' => $d['margin'], 'packaging' => $d['packaging'], 'ending' => $d['ending'] ),
				'msg'   => array(
					'enter'      => __( 'Ecran complet', 'techstore' ),
					'exit'       => __( 'Ieși din ecran complet', 'techstore' ),
					'to_target'  => __( 'până la marja dorită', 'techstore' ),
					'reached'    => __( 'marja dorită e atinsă', 'techstore' ),
					'to_market'  => __( 'până la reperul din piață', 'techstore' ),
					'over_market' => __( 'peste reperul din piață', 'techstore' ),
					'lei'        => __( 'lei', 'techstore' ),
				),
			)
		) . ';',
		'before'
	);
}

/**
 * Tabelul de gestiune.
 */
function techstore_products_render_table() {
	$page   = isset( $_GET['paged'] ) ? max( 1, (int) $_GET['paged'] ) : 1; // phpcs:ignore WordPress.Security.NonceVerification
	$search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$state  = isset( $_GET['state'] ) ? sanitize_key( wp_unslash( $_GET['state'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$per    = isset( $_GET['per'] ) ? (int) $_GET['per'] : 50; // phpcs:ignore WordPress.Security.NonceVerification
	$per    = in_array( $per, array( 25, 50, 100 ), true ) ? $per : 50;
	$states = techstore_products_status_options();
	$stocks = techstore_products_stock_status_options();

	$args = array(
		'limit'    => $per,
		'page'     => $page,
		'paginate' => true,
		'orderby'  => 'title',
		'order'    => 'ASC',
		'status'   => isset( $states[ $state ] ) ? array( $state ) : array_keys( $states ),
		'type'     => array( 'simple', 'external' ),
	);
	if ( '' !== $search ) {
		$args['s'] = $search;
	}
	$result   = wc_get_products( $args );
	$products = $result->products;
	$defaults = techstore_price_defaults();
	$base     = admin_url( 'admin.php?page=techstore-products' );
	$types    = function_exists( 'wc_get_product_types' ) ? wc_get_product_types() : array();
	$keep     = array( 's' => $search, 'state' => $state, 'per' => $per );
	$lei      = __( 'lei', 'techstore' );
	?>
	<div class="ts-admin__card ts-products-card">
		<div id="ts-products-wrap" class="ts-products-wrap">
			<div class="ts-products-head">
				<h2><?php esc_html_e( 'Produsele magazinului', 'techstore' ); ?> <small>(<?php echo (int) $result->total; ?>)</small></h2>
				<button type="button" id="ts-products-full" class="button button-secondary"><?php esc_html_e( 'Ecran complet', 'techstore' ); ?></button>
			</div>

			<form method="get" class="ts-products-filter">
				<input type="hidden" name="page" value="techstore-products">
				<input type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Caută după nume sau SKU', 'techstore' ); ?>">
				<select name="state">
					<option value=""><?php esc_html_e( 'Toate stările', 'techstore' ); ?></option>
					<?php foreach ( $states as $key => $label ) : ?>
						<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $state, $key ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
				<select name="per" title="<?php esc_attr_e( 'Produse pe pagină', 'techstore' ); ?>">
					<?php foreach ( array( 25, 50, 100 ) as $n ) : ?>
						<option value="<?php echo (int) $n; ?>" <?php selected( $per, $n ); ?>><?php
						/* translators: %d: număr produse */
						echo esc_html( sprintf( __( '%d pe pagină', 'techstore' ), $n ) ); ?></option>
					<?php endforeach; ?>
				</select>
				<button class="button"><?php esc_html_e( 'Filtrează', 'techstore' ); ?></button>
			</form>

			<?php if ( ! $products ) : ?>
				<p><?php esc_html_e( 'Niciun produs. Importați lista de mai sus sau adăugați produse din WooCommerce.', 'techstore' ); ?></p>
			<?php else : ?>
			<form method="post" id="ts-products-form" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="techstore_products_save">
				<input type="hidden" name="return" value="<?php echo esc_attr( add_query_arg( array_merge( $keep, array( 'paged' => $page ) ), $base ) ); ?>">
				<?php wp_nonce_field( 'techstore_products_save' ); ?>

				<div class="ts-products-scroll">
				<table class="widefat striped ts-products">
					<thead><tr>
						<td class="check-column ts-c-check"><input type="checkbox" class="ts-check-all"></td>
						<th class="ts-c-id"><?php esc_html_e( 'ID', 'techstore' ); ?></th>
						<th class="ts-c-img"><?php esc_html_e( 'Poză', 'techstore' ); ?></th>
						<th class="ts-c-title"><?php esc_html_e( 'Titlu', 'techstore' ); ?></th>
						<th><?php esc_html_e( 'Descriere', 'techstore' ); ?></th>
						<th><?php esc_html_e( 'Descriere scurtă', 'techstore' ); ?></th>
						<th><?php esc_html_e( 'Tip produs', 'techstore' ); ?></th>
						<th><?php esc_html_e( 'Status', 'techstore' ); ?></th>
						<th title="<?php esc_attr_e( 'Da = apare în „Recomandate acum” pe prima pagină (dacă e în stoc)', 'techstore' ); ?>"><?php esc_html_e( 'Pe prima pagină', 'techstore' ); ?></th>
						<th title="<?php esc_attr_e( 'Din comenzile plătite; cu ele se aleg cele mai populare produse', 'techstore' ); ?>"><?php esc_html_e( 'Vândute', 'techstore' ); ?></th>
						<th><?php esc_html_e( 'Achiziție fără TVA', 'techstore' ); ?></th>
						<th><?php esc_html_e( 'Timbru', 'techstore' ); ?></th>
						<th><?php esc_html_e( 'Ambalaj', 'techstore' ); ?></th>
						<th><?php esc_html_e( 'Cost cu TVA', 'techstore' ); ?></th>
						<th><?php esc_html_e( 'Preț vânzare', 'techstore' ); ?></th>
						<th><?php esc_html_e( 'Preț redus', 'techstore' ); ?></th>
						<th><?php esc_html_e( 'Marjă de câștig', 'techstore' ); ?></th>
						<th><?php esc_html_e( 'Cât se mai poate adăuga', 'techstore' ); ?></th>
						<th><?php esc_html_e( 'SKU', 'techstore' ); ?></th>
						<th><?php esc_html_e( 'Stare stoc', 'techstore' ); ?></th>
						<th><?php esc_html_e( 'Cantitate stoc', 'techstore' ); ?></th>
						<th><?php esc_html_e( 'Sursa stocului', 'techstore' ); ?></th>
						<th><?php esc_html_e( 'Reper piață', 'techstore' ); ?></th>
						<th></th>
					</tr></thead>
					<tbody>
					<?php
					foreach ( $products as $product ) :
						$id     = (int) $product->get_id();
						$inputs = techstore_product_price_inputs( $product );
						$info   = techstore_product_margin_info( $product );
						$room   = techstore_product_headroom( $product );
						$source = (string) $product->get_meta( '_ts_stock_source' );
						$name   = 'p[' . $id . ']';
						$status = $product->get_status();
						?>
						<tr data-id="<?php echo (int) $id; ?>" data-transport="<?php echo esc_attr( '' === $inputs['transport'] ? '0' : (string) $inputs['transport'] ); ?>">
							<th scope="row" class="check-column ts-c-check"><input type="checkbox" name="sel[]" value="<?php echo (int) $id; ?>"></th>
							<td class="ts-c-id"><a href="<?php echo esc_url( get_edit_post_link( $id ) ); ?>"><?php echo (int) $id; ?></a></td>
							<td class="ts-c-img"><a href="<?php echo esc_url( get_edit_post_link( $id ) ); ?>"><?php echo wp_kses_post( $product->get_image( array( 48, 48 ) ) ); ?></a></td>
							<td class="ts-c-title"><textarea rows="2" class="ts-ta ts-ta--title" name="<?php echo esc_attr( $name ); ?>[name]"><?php echo esc_textarea( $product->get_name() ); ?></textarea></td>
							<td><textarea rows="3" class="ts-ta" name="<?php echo esc_attr( $name ); ?>[description]"><?php echo esc_textarea( $product->get_description() ); ?></textarea></td>
							<td><textarea rows="3" class="ts-ta" name="<?php echo esc_attr( $name ); ?>[short_description]"><?php echo esc_textarea( $product->get_short_description() ); ?></textarea></td>
							<td class="ts-c-type"><?php echo esc_html( $types[ $product->get_type() ] ?? $product->get_type() ); ?></td>
							<td>
								<select name="<?php echo esc_attr( $name ); ?>[status]">
									<?php if ( ! isset( $states[ $status ] ) ) : ?><option value="<?php echo esc_attr( $status ); ?>" selected disabled><?php echo esc_html( $status ); ?></option><?php endif; ?>
									<?php foreach ( $states as $key => $label ) : ?>
										<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $status, $key ); ?>><?php echo esc_html( $label ); ?></option>
									<?php endforeach; ?>
								</select>
							</td>
							<td>
								<select name="<?php echo esc_attr( $name ); ?>[featured]">
									<option value="0" <?php selected( ! $product->get_featured() ); ?>><?php esc_html_e( 'Nu', 'techstore' ); ?></option>
									<option value="1" <?php selected( $product->get_featured() ); ?>><?php esc_html_e( 'Da', 'techstore' ); ?></option>
								</select>
							</td>
							<td class="ts-c-sales"><?php echo (int) $product->get_total_sales(); ?></td>
							<?php foreach ( array( 'buy' => '_ts_cost_net', 'stamp' => '_ts_stamp_net', 'packaging' => '_ts_packaging' ) as $k => $meta ) : ?>
								<td><input type="text" inputmode="decimal" class="small-text" data-f="<?php echo esc_attr( $k ); ?>" name="<?php echo esc_attr( $name . '[' . $meta . ']' ); ?>" value="<?php echo esc_attr( '' === $inputs[ $k ] ? '' : (string) $inputs[ $k ] ); ?>"></td>
							<?php endforeach; ?>
							<td class="ts-cell-cost"><?php echo $info ? esc_html( number_format_i18n( $info['cost'], 2 ) ) : '–'; ?></td>
							<td><input type="text" inputmode="decimal" class="small-text" data-f="regular" name="<?php echo esc_attr( $name ); ?>[regular_price]" value="<?php echo esc_attr( $product->get_regular_price() ); ?>"></td>
							<td><input type="text" inputmode="decimal" class="small-text" data-f="sale" name="<?php echo esc_attr( $name ); ?>[sale_price]" value="<?php echo esc_attr( $product->get_sale_price() ); ?>"></td>
							<td class="ts-cell-margin"><?php
							if ( $info ) {
								printf( '<span class="ts-margin ts-margin--%s">%s%%</span><br><small>%s %s</small>', esc_attr( $info['level'] ), esc_html( number_format_i18n( $info['margin'] * 100, 1 ) ), esc_html( number_format_i18n( $info['contribution'], 2 ) ), esc_html( $lei ) );
							} else {
								echo '–';
							}
							?></td>
							<td class="ts-cell-room"><?php
							if ( null !== $room['to_target'] ) {
								echo $room['to_target'] > 0
									? '<strong>+' . esc_html( number_format_i18n( $room['to_target'], 2 ) ) . ' ' . esc_html( $lei ) . '</strong> ' . esc_html__( 'până la marja dorită', 'techstore' )
									: esc_html__( 'marja dorită e atinsă', 'techstore' );
								echo '<br>';
							}
							if ( null !== $room['to_market'] ) {
								echo $room['to_market'] >= 0
									? '<small>+' . esc_html( number_format_i18n( $room['to_market'], 2 ) ) . ' ' . esc_html( $lei ) . ' ' . esc_html__( 'până la reperul din piață', 'techstore' ) . '</small>'
									: '<small>' . esc_html( number_format_i18n( abs( $room['to_market'] ), 2 ) ) . ' ' . esc_html( $lei ) . ' ' . esc_html__( 'peste reperul din piață', 'techstore' ) . '</small>';
							}
							if ( null === $room['to_target'] && null === $room['to_market'] ) {
								echo '–';
							}
							?></td>
							<td><input type="text" class="regular-text ts-in-sku" name="<?php echo esc_attr( $name ); ?>[sku]" value="<?php echo esc_attr( $product->get_sku() ); ?>"></td>
							<td>
								<select name="<?php echo esc_attr( $name ); ?>[stock_status]">
									<?php foreach ( $stocks as $key => $label ) : ?>
										<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $product->get_stock_status(), $key ); ?>><?php echo esc_html( $label ); ?></option>
									<?php endforeach; ?>
								</select>
							</td>
							<td><input type="number" min="0" step="1" class="small-text" name="<?php echo esc_attr( $name ); ?>[qty]" value="<?php echo $product->managing_stock() ? (int) $product->get_stock_quantity() : ''; ?>" placeholder="–" title="<?php esc_attr_e( 'Bucăți în stoc (gol = nu se numără)', 'techstore' ); ?>"></td>
							<td>
								<select name="<?php echo esc_attr( $name ); ?>[source]">
									<option value="own" <?php selected( $source, 'own' ); ?>><?php esc_html_e( 'Stoc propriu', 'techstore' ); ?></option>
									<option value="supplier" <?php selected( 'own' !== $source ); ?>><?php esc_html_e( 'Stoc furnizor', 'techstore' ); ?></option>
								</select>
							</td>
							<td><input type="text" inputmode="decimal" class="small-text" data-f="market" name="<?php echo esc_attr( $name ); ?>[_ts_market_ref]" value="<?php echo esc_attr( '' === $inputs['market'] ? '' : (string) $inputs['market'] ); ?>"></td>
							<td><a class="button button-small" href="<?php echo esc_url( add_query_arg( array( 'page' => 'techstore-calculator', 'product' => $id ), admin_url( 'admin.php' ) ) ); ?>"><?php esc_html_e( 'Calculator', 'techstore' ); ?></a></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
				</div>
				<input type="hidden" name="ts_end" value="1">

				<p class="description"><?php
				/* translators: %s: marja țintă */
				printf( esc_html__( 'Marja este contribuția (după marfă, ambalaj, comision și rezervă) împărțită la preț; verde = peste marja dorită (%s%%), portocaliu = sub ea, roșu = pierdere. Nu este profit net. „Cât se mai poate adăuga” arată cu cât puteți crește prețul până la marja dorită și până la reperul din piață. Se salvează doar rândurile pe care le-ați modificat.', 'techstore' ), esc_html( number_format_i18n( $defaults['margin'] * 100, 0 ) ) ); ?></p>

				<p class="submit ts-admin__actions ts-products-actions">
					<button type="submit" name="ts_do" value="save" class="button button-primary button-large"><?php esc_html_e( 'Salvează modificările din tabel', 'techstore' ); ?></button>
					<select name="bulk">
						<option value=""><?php esc_html_e( 'Pentru produsele bifate…', 'techstore' ); ?></option>
						<option value="recalc"><?php esc_html_e( 'Recalculează prețul din calculator (marja din setări)', 'techstore' ); ?></option>
						<option value="publish"><?php esc_html_e( 'Publică', 'techstore' ); ?></option>
						<option value="draft"><?php esc_html_e( 'Treci în ciornă', 'techstore' ); ?></option>
					</select>
					<button type="submit" name="ts_do" value="bulk" class="button button-large"><?php esc_html_e( 'Aplică', 'techstore' ); ?></button>
				</p>
			</form>

			<?php
			$pages = (int) $result->max_num_pages;
			if ( $pages > 1 ) {
				echo '<div class="tablenav"><div class="tablenav-pages">' . wp_kses_post( paginate_links( array( 'base' => add_query_arg( 'paged', '%#%', add_query_arg( $keep, $base ) ), 'format' => '', 'current' => $page, 'total' => $pages ) ) ) . '</div></div>';
			}
			?>
			<?php endif; ?>
		</div>
	</div>
	<?php
}

add_action( 'admin_post_techstore_products_save', 'techstore_products_handle_save' );
/**
 * Salvarea tabelului și acțiunile în masă.
 */
function techstore_products_handle_save() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Nu aveți dreptul să faceți asta.', 'techstore' ) );
	}
	check_admin_referer( 'techstore_products_save' );
	$return = isset( $_POST['return'] ) ? esc_url_raw( wp_unslash( $_POST['return'] ) ) : admin_url( 'admin.php?page=techstore-products' );
	if ( 0 !== strpos( $return, admin_url() ) ) {
		$return = admin_url( 'admin.php?page=techstore-products' );
	}
	$do = isset( $_POST['ts_do'] ) ? sanitize_key( wp_unslash( $_POST['ts_do'] ) ) : 'save';

	if ( 'bulk' === $do ) {
		$ids  = isset( $_POST['sel'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['sel'] ) ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$bulk = isset( $_POST['bulk'] ) ? sanitize_key( wp_unslash( $_POST['bulk'] ) ) : '';
		$done = 0;
		$skip = 0;
		foreach ( $ids as $id ) {
			$product = $id ? wc_get_product( $id ) : null;
			if ( ! $product ) {
				continue;
			}
			if ( 'recalc' === $bulk ) {
				$calc = techstore_price_calc( techstore_product_price_inputs( $product ) );
				if ( $calc['ok'] ) {
					$product->set_regular_price( (string) $calc['price'] );
					$product->save();
					++$done;
				} else {
					++$skip;
				}
			} elseif ( in_array( $bulk, array( 'publish', 'draft' ), true ) ) {
				$product->set_status( $bulk );
				$product->save();
				++$done;
			}
		}
		set_transient( 'techstore_products_report_' . get_current_user_id(), array( 'msg' => 'recalc' === $bulk ? 'recalc' : 'bulk', 'data' => array( 'done' => $done, 'skipped' => $skip ) ), 300 );
		wp_safe_redirect( $return );
		exit;
	}

	if ( empty( $_POST['ts_end'] ) ) {
		techstore_products_redirect( 'error', array( 'text' => __( 'Formularul a ajuns incomplet la server (limita max_input_vars din PHP). Nu s-a salvat nimic: alegeți mai puține produse pe pagină sau cereți firmei de hosting să mărească limita.', 'techstore' ) ), array( 'paged' => 1 ) );
	}
	$rows    = isset( $_POST['p'] ) && is_array( $_POST['p'] ) ? wp_unslash( $_POST['p'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$changed = 0;
	$errors  = array();
	$norm    = static function ( $text ) {
		return trim( str_replace( "\r\n", "\n", (string) $text ) );
	};
	foreach ( $rows as $id => $row ) {
		$product = wc_get_product( absint( $id ) );
		if ( ! $product || ! is_array( $row ) ) {
			continue;
		}
		$before = techstore_products_snapshot( $product );

		if ( isset( $row['name'] ) ) {
			$title = trim( sanitize_text_field( $row['name'] ) );
			if ( '' !== $title && $title !== $product->get_name( 'edit' ) ) {
				$product->set_name( $title );
			}
		}
		foreach ( array( 'description' => 'set_description', 'short_description' => 'set_short_description' ) as $field => $setter ) {
			if ( isset( $row[ $field ] ) ) {
				$html    = wp_kses_post( $row[ $field ] );
				$current = 'description' === $field ? $product->get_description( 'edit' ) : $product->get_short_description( 'edit' );
				if ( $norm( $html ) !== $norm( $current ) ) {
					$product->$setter( $html );
				}
			}
		}
		if ( isset( $row['status'] ) && isset( techstore_products_status_options()[ $row['status'] ] ) && $row['status'] !== $product->get_status( 'edit' ) ) {
			$product->set_status( $row['status'] );
		}
		if ( isset( $row['sku'] ) ) {
			$sku = trim( wc_clean( $row['sku'] ) );
			if ( $sku !== $product->get_sku( 'edit' ) ) {
				try {
					$product->set_sku( $sku );
				} catch ( Exception $e ) {
					/* translators: 1: SKU, 2: produs */
					$errors[] = sprintf( __( 'SKU „%1$s” nu s-a schimbat la produsul %2$d: %3$s', 'techstore' ), $sku, (int) $id, wp_strip_all_tags( $e->getMessage() ) );
				}
			}
		}
		foreach ( array( 'regular_price' => 'set_regular_price', 'sale_price' => 'set_sale_price' ) as $field => $setter ) {
			if ( array_key_exists( $field, $row ) ) {
				$num = techstore_products_number( $row[ $field ] );
				$product->$setter( null === $num || $num <= 0 ? '' : (string) round( $num, 2 ) );
			}
		}
		foreach ( array( '_ts_cost_net', '_ts_stamp_net', '_ts_packaging', '_ts_market_ref' ) as $key ) {
			if ( array_key_exists( $key, $row ) ) {
				$value = techstore_product_cost_clean( $key, $row[ $key ] );
				'' === $value ? $product->delete_meta_data( $key ) : $product->update_meta_data( $key, $value );
			}
		}
		if ( isset( $row['featured'] ) ) {
			$product->set_featured( '1' === (string) $row['featured'] );
		}
		if ( isset( $row['source'] ) ) {
			$product->update_meta_data( '_ts_stock_source', 'own' === $row['source'] ? 'own' : 'supplier' );
		}
		techstore_products_apply_stock( $product, $row );

		if ( techstore_products_snapshot( $product ) !== $before ) {
			try {
				$product->save();
				++$changed;
			} catch ( Exception $e ) {
				/* translators: 1: produs, 2: motiv */
				$errors[] = sprintf( __( 'Produsul %1$d nu s-a salvat: %2$s', 'techstore' ), (int) $id, wp_strip_all_tags( $e->getMessage() ) );
			}
		}
	}
	set_transient( 'techstore_products_report_' . get_current_user_id(), array( 'msg' => 'saved', 'data' => array( 'changed' => $changed, 'errors' => $errors ) ), 300 );
	wp_safe_redirect( $return );
	exit;
}
