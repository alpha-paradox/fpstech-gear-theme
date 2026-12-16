<?php
/**
 * Tech Store → Produse: descrieri și specificații dintr-un Excel (v3.6.0).
 *
 * Citirea fișierului și deciziile (ce se înlocuiește, ordinea atributelor) sunt în inc/products-data.php
 * (testabile fără WordPress); aici sunt previzualizarea, scrierea în WooCommerce și formularul.
 * Nu atinge prețul, stocul, titlul, categoriile, costurile sau SEO.
 *
 * @package techstore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Slug-ul atributului global pentru o etichetă din fișier: întâi atributele existente (după nume),
 * apoi cele ale temei, altfel unul nou din etichetă.
 *
 * @param string $label Eticheta (ex. „Control turație”).
 * @return string
 */
function techstore_texts_global_slug( $label ) {
	$fold = techstore_products_fold( $label );
	if ( function_exists( 'wc_get_attribute_taxonomies' ) ) {
		foreach ( (array) wc_get_attribute_taxonomies() as $tax ) {
			if ( techstore_products_fold( $tax->attribute_label ) === $fold ) {
				return (string) $tax->attribute_name;
			}
		}
	}
	foreach ( techstore_products_attribute_labels() as $slug => $name ) {
		if ( techstore_products_fold( $name ) === $fold ) {
			return $slug;
		}
	}
	return substr( sanitize_title( $label ), 0, 28 );
}

/**
 * Previzualizare: ce s-ar schimba la fiecare produs, fără nicio scriere.
 *
 * @param array $items SKU => short/long/specs.
 * @param array $opts  overwrite_texts, specs.
 * @return array<int, array<string, mixed>>
 */
function techstore_texts_preview( $items, $opts ) {
	$out = array();
	foreach ( $items as $sku => $item ) {
		$id      = (int) wc_get_product_id_by_sku( $sku );
		$product = $id ? wc_get_product( $id ) : false;
		$row     = array( 'sku' => $sku, 'name' => $product ? $product->get_name() : '', 'found' => (bool) $product, 'short' => 'none', 'long' => 'none', 'specs' => 0, 'globals' => 0 );
		if ( $product ) {
			$plan         = techstore_texts_plan( $item, array( 'short' => $product->get_short_description( 'edit' ), 'long' => $product->get_description( 'edit' ), 'sku' => $sku ), $opts );
			$row['short'] = $plan['short'];
			$row['long']  = $plan['long'];
		}
		if ( ! empty( $opts['specs'] ) ) {
			$row['specs']   = count( $item['specs'] );
			$row['globals'] = count( array_filter( $item['specs'], function ( $s ) { return $s[2]; } ) );
		}
		$out[] = $row;
	}
	return $out;
}

/**
 * Scrie descrierile și specificațiile unui produs existent.
 *
 * @param string $sku  SKU.
 * @param array  $item short, long, specs.
 * @param array  $opts overwrite_texts, specs.
 * @return string updated | missing
 */
function techstore_texts_apply_one( $sku, $item, $opts ) {
	$id      = (int) wc_get_product_id_by_sku( $sku );
	$product = $id ? wc_get_product( $id ) : false;
	if ( ! $product ) {
		return 'missing';
	}
	$plan = techstore_texts_plan( $item, array( 'short' => $product->get_short_description( 'edit' ), 'long' => $product->get_description( 'edit' ), 'sku' => $sku ), $opts );
	if ( in_array( $plan['short'], array( 'set', 'replace_generic', 'overwrite' ), true ) ) {
		$product->set_short_description( wp_kses_post( $item['short'] ) );
	}
	if ( in_array( $plan['long'], array( 'set', 'replace_generic', 'overwrite' ), true ) ) {
		$product->set_description( wp_kses_post( $item['long'] ) );
	}

	if ( ! empty( $opts['specs'] ) && $item['specs'] ) {
		$incoming = array();
		foreach ( $item['specs'] as $spec ) {
			list( $label, $value, $global ) = $spec;
			$label     = sanitize_text_field( $label );
			$value     = sanitize_text_field( $value );
			$attribute = new WC_Product_Attribute();
			if ( $global ) {
				$slug    = techstore_texts_global_slug( $label );
				$attr_id = techstore_ensure_attribute( $slug, $label );
				$tax     = wc_attribute_taxonomy_name( $slug );
				$term_id = $attr_id ? techstore_ensure_term( $value, sanitize_title( $value ), $tax ) : 0;
				if ( ! $term_id ) {
					continue;
				}
				$attribute->set_id( $attr_id );
				$attribute->set_name( $tax );
				$attribute->set_options( array( $term_id ) );
				$key = $tax;
			} else {
				$attribute->set_id( 0 );
				$attribute->set_name( $label );
				$attribute->set_options( array( $value ) );
				$key = 'c:' . techstore_products_fold( $label );
			}
			$attribute->set_visible( true );
			$attribute->set_variation( false );
			$incoming[] = array( 'key' => $key, 'data' => $attribute );
		}
		$existing = array();
		foreach ( $product->get_attributes() as $attr ) {
			$existing[] = array( 'key' => $attr->is_taxonomy() ? $attr->get_name() : 'c:' . techstore_products_fold( $attr->get_name() ), 'data' => $attr );
		}
		$list = array_column( techstore_texts_merge( $existing, $incoming ), 'data' );
		foreach ( $list as $pos => $attr ) {
			$attr->set_position( $pos );
		}
		$product->set_attributes( $list );
	}
	$product->update_meta_data( '_ts_texts_imported', gmdate( 'Y-m-d' ) );
	$product->save();
	return 'updated';
}

/**
 * Aplică lista pe produse.
 *
 * @param array $items SKU => short/long/specs.
 * @param array $opts  overwrite_texts, specs.
 * @return array{updated:int, missing:int, errors:string[]}
 */
function techstore_texts_apply( $items, $opts ) {
	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 120 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, Squiz.PHP.DiscouragedFunctions
	}
	$report = array( 'updated' => 0, 'missing' => 0, 'errors' => array() );
	foreach ( array_slice( $items, 0, 300, true ) as $sku => $item ) {
		try {
			$res = techstore_texts_apply_one( (string) $sku, $item, $opts );
			++$report[ $res ];
		} catch ( Exception $e ) {
			$report['errors'][] = $sku . ': ' . $e->getMessage();
		}
	}
	return $report;
}

/**
 * Cardul „Descrieri și specificații din Excel” (apelat din pagina Produse).
 */
function techstore_products_render_texts() {
	$preview = null;
	if ( isset( $_GET['preview_texts'] ) && current_user_can( 'manage_options' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		$saved = get_transient( 'techstore_texts_rows_' . get_current_user_id() );
		if ( is_array( $saved ) ) {
			$preview = techstore_texts_preview( $saved['items'], $saved['opts'] );
		}
	}
	$status = array(
		'none'            => '–',
		'set'             => __( 'se adaugă (era goală)', 'techstore' ),
		'replace_generic' => __( 'înlocuiește textul generic', 'techstore' ),
		'overwrite'       => __( 'se suprascrie', 'techstore' ),
		'keep'            => __( 'rămâne (text scris de dumneavoastră)', 'techstore' ),
	);
	?>
	<div class="ts-admin__card">
		<h2><?php esc_html_e( 'Descrieri și specificații din Excel', 'techstore' ); ?></h2>
		<p class="description"><?php esc_html_e( 'Actualizează produsele care există deja (după SKU): descrierea scurtă, descrierea lungă și specificațiile tehnice. Prețul, stocul, titlul, categoriile, costurile și SEO nu se ating. Specificațiile se adaugă la atributele produsului; cele cu același nume se înlocuiesc, restul rămân.', 'techstore' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
			<input type="hidden" name="action" value="techstore_products_texts">
			<?php wp_nonce_field( 'techstore_products_texts' ); ?>
			<table class="form-table" role="presentation"><tbody>
				<tr>
					<th scope="row"><?php esc_html_e( 'Fișierul cu texte', 'techstore' ); ?></th>
					<td>
						<input type="file" name="texts_file" accept=".xlsx" required>
						<p class="description"><?php esc_html_e( 'Excel (.xlsx) cu foaia „Produse” (coloanele SKU, Descriere scurtă, Descriere lungă – dacă sunt două coloane pentru descrierea lungă, se folosește cea cu HTML) și, opțional, foaia „Specificații” (SKU, Specificație, Valoare, Tip). Un Tip care conține „global” înseamnă atribut-filtru al magazinului (Producător, Culoare etc.), altfel e o specificație liberă. Maximum 300 de produse.', 'techstore' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Ce actualizez', 'techstore' ); ?></th>
					<td><label><input type="checkbox" name="specs" value="1" checked> <?php esc_html_e( 'Specificațiile tehnice (atribute)', 'techstore' ); ?></label></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Descrieri deja scrise', 'techstore' ); ?></th>
					<td>
						<label><input type="radio" name="overwrite_texts" value="0" checked> <?php esc_html_e( 'Protejez: înlocuiesc doar descrierile goale sau cele generate de import; ce ați scris dumneavoastră rămâne', 'techstore' ); ?></label><br>
						<label><input type="radio" name="overwrite_texts" value="1"> <?php esc_html_e( 'Suprascriu toate descrierile cu cele din fișier', 'techstore' ); ?></label>
					</td>
				</tr>
			</tbody></table>
			<p class="submit ts-admin__actions">
				<button type="submit" name="ts_do" value="preview" class="button button-large"><?php esc_html_e( 'Previzualizează (nu scrie nimic)', 'techstore' ); ?></button>
			</p>
		</form>

		<?php if ( is_array( $preview ) ) : ?>
			<h3><?php esc_html_e( 'Previzualizare', 'techstore' ); ?></h3>
			<table class="widefat striped ts-products-preview">
				<thead><tr>
					<th><?php esc_html_e( 'Produs', 'techstore' ); ?></th><th><?php esc_html_e( 'Descriere scurtă', 'techstore' ); ?></th><th><?php esc_html_e( 'Descriere lungă', 'techstore' ); ?></th><th><?php esc_html_e( 'Specificații', 'techstore' ); ?></th>
				</tr></thead>
				<tbody>
				<?php foreach ( $preview as $p ) : ?>
					<tr>
						<td><strong><?php echo esc_html( $p['found'] ? $p['name'] : __( '(nu există pe site)', 'techstore' ) ); ?></strong><br><code><?php echo esc_html( $p['sku'] ); ?></code></td>
						<?php if ( $p['found'] ) : ?>
							<td><?php echo esc_html( $status[ $p['short'] ] ); ?></td>
							<td><?php echo esc_html( $status[ $p['long'] ] ); ?></td>
							<td><?php echo $p['specs'] ? esc_html( sprintf( /* translators: 1: total, 2: atribute-filtru */ __( '%1$d (din care %2$d filtre)', 'techstore' ), $p['specs'], $p['globals'] ) ) : '–'; ?></td>
						<?php else : ?>
							<td colspan="3"><?php esc_html_e( 'sărit: creați întâi produsul (importul de mai sus)', 'techstore' ); ?></td>
						<?php endif; ?>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="techstore_products_texts">
				<?php wp_nonce_field( 'techstore_products_texts' ); ?>
				<p class="submit"><button type="submit" name="ts_do" value="import_preview" class="button button-primary button-large"><?php esc_html_e( 'Aplică exact ce vedeți mai sus', 'techstore' ); ?></button></p>
			</form>
		<?php endif; ?>
	</div>
	<?php
}

add_action( 'admin_post_techstore_products_texts', 'techstore_products_handle_texts' );
/**
 * Previzualizare / aplicare pentru descrieri și specificații.
 */
function techstore_products_handle_texts() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Nu aveți dreptul să faceți asta.', 'techstore' ) );
	}
	check_admin_referer( 'techstore_products_texts' );
	if ( ! techstore_woo_active() ) {
		techstore_products_redirect( 'error', array( 'text' => __( 'WooCommerce nu este activ.', 'techstore' ) ) );
	}
	$key = 'techstore_texts_rows_' . get_current_user_id();

	if ( isset( $_POST['ts_do'] ) && 'import_preview' === $_POST['ts_do'] ) {
		$saved = get_transient( $key );
		if ( ! is_array( $saved ) || empty( $saved['items'] ) ) {
			techstore_products_redirect( 'error', array( 'text' => __( 'Previzualizarea a expirat. Alegeți din nou fișierul.', 'techstore' ) ) );
		}
		delete_transient( $key );
		techstore_products_redirect( 'texts', techstore_texts_apply( $saved['items'], $saved['opts'] ) );
	}

	if ( empty( $_FILES['texts_file']['tmp_name'] ) || ! is_uploaded_file( $_FILES['texts_file']['tmp_name'] ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		techstore_products_redirect( 'error', array( 'text' => __( 'Alegeți un fișier .xlsx.', 'techstore' ) ) );
	}
	$name = sanitize_file_name( wp_unslash( $_FILES['texts_file']['name'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	if ( 'xlsx' !== strtolower( pathinfo( $name, PATHINFO_EXTENSION ) ) ) {
		techstore_products_redirect( 'error', array( 'text' => __( 'Pentru descrieri și specificații încărcați un fișier .xlsx.', 'techstore' ) ) );
	}
	if ( (int) $_FILES['texts_file']['size'] > 5 * 1024 * 1024 ) {
		techstore_products_redirect( 'error', array( 'text' => __( 'Fișierul e prea mare (maximum 5 MB).', 'techstore' ) ) );
	}
	$parsed = techstore_texts_read_xlsx( (string) file_get_contents( $_FILES['texts_file']['tmp_name'] ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions, WordPress.Security.ValidatedSanitizedInput
	if ( $parsed['error'] ) {
		$errors = array(
			'bad_xlsx'        => __( 'Fișierul .xlsx nu a putut fi citit sau nu are foaia „Produse”.', 'techstore' ),
			'no_header'       => __( 'Nu am găsit rândul de antet cu coloana „SKU” în foaia „Produse”.', 'techstore' ),
			'no_text_columns' => __( 'Foaia „Produse” nu are coloanele „Descriere scurtă” sau „Descriere lungă”.', 'techstore' ),
			'no_rows'         => __( 'Fișierul nu conține produse (rânduri cu SKU).', 'techstore' ),
		);
		techstore_products_redirect( 'error', array( 'text' => $errors[ $parsed['error'] ] ?? $parsed['error'] ) );
	}
	$opts = array(
		'overwrite_texts' => ! empty( $_POST['overwrite_texts'] ),
		'specs'           => ! empty( $_POST['specs'] ),
	);
	set_transient( $key, array( 'items' => array_slice( $parsed['items'], 0, 300, true ), 'opts' => $opts ), 900 );
	wp_safe_redirect( add_query_arg( array( 'page' => 'techstore-products', 'preview_texts' => 1 ), admin_url( 'admin.php' ) ) );
	exit;
}
