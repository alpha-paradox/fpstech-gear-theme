<?php
/**
 * Tech Store → Conexiune inventar: toate variabilele de care aveți nevoie ca să legați magazinul
 * de inventarul principal (adrese, token, câmpuri, exemple), plus comutatorul și tokenul API-ului.
 * API-ul propriu-zis este în inc/inventory-api.php.
 *
 * @package techstore
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', 'techstore_inventory_menu', 11 );
/**
 * Meniul.
 */
function techstore_inventory_menu() {
	add_submenu_page( 'techstore', __( 'Conexiune inventar', 'techstore' ), __( 'Conexiune inventar', 'techstore' ), 'manage_options', 'techstore-inventory', 'techstore_inventory_page' );
}

/**
 * Variabilele de conexiune: nume => [valoare, explicație].
 *
 * @param string $token Tokenul de afișat (în clar doar imediat după generare).
 * @return array<string, array{0:string, 1:string}>
 */
function techstore_inventory_variables( $token ) {
	$settings = techstore_inventory_settings();
	$shown    = $token ? $token : ( $settings['hash'] ? 'fpsgear_••••••••' . $settings['hint'] : '' );
	return array(
		'FPS_SITE_URL'        => array( untrailingslashit( home_url() ), __( 'Adresa magazinului.', 'techstore' ) ),
		'FPS_API_BASE'        => array( untrailingslashit( rest_url( 'techstore/v1' ) ), __( 'Baza API-ului de inventar al temei (citire și actualizare stoc/preț).', 'techstore' ) ),
		'FPS_API_INVENTORY'   => array( rest_url( 'techstore/v1/inventory' ), __( 'GET = lista produselor; POST = actualizează produse (max. 200 pe cerere).', 'techstore' ) ),
		'FPS_API_PING'        => array( rest_url( 'techstore/v1/ping' ), __( 'Test de conexiune: răspunde {"ok":true} dacă tokenul e bun.', 'techstore' ) ),
		'FPS_API_TOKEN'       => array( $shown ? $shown : __( '(nu e generat încă)', 'techstore' ), __( 'Tokenul. Se trimite ca „Authorization: Bearer …” sau ca antetul „X-FPS-Token”. Se arată în clar o singură dată, la generare.', 'techstore' ) ),
		'FPS_WC_API_BASE'     => array( untrailingslashit( rest_url( 'wc/v3' ) ), __( 'API-ul nativ WooCommerce (produse, comenzi, clienți). Se folosește cu chei din WooCommerce → Setări → Avansat → REST API.', 'techstore' ) ),
		'FPS_WEBHOOKS_URL'    => array( admin_url( 'admin.php?page=wc-settings&tab=advanced&section=webhooks' ), __( 'Aici configurați webhook-uri WooCommerce (de ex. „Produs actualizat”, „Comandă creată”) către inventarul principal.', 'techstore' ) ),
		'FPS_KEYS_URL'        => array( admin_url( 'admin.php?page=wc-settings&tab=advanced&section=keys' ), __( 'Aici creați cheile REST WooCommerce (consumer key / secret).', 'techstore' ) ),
		'FPS_ID_FIELD'        => array( 'sku', __( 'Câmpul după care se potrivesc produsele între sisteme. Alternative: ean, id.', 'techstore' ) ),
		'FPS_CURRENCY'        => array( function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : 'RON', __( 'Moneda prețurilor.', 'techstore' ) ),
		'FPS_VAT_RATE'        => array( (string) techstore_opt( 'price_vat_pct' ) . '%', __( 'TVA-ul de achiziție folosit în calculator.', 'techstore' ) ),
		'FPS_SUPPLIER'        => array( (string) techstore_opt( 'supplier_name' ), __( 'Furnizorul implicit al produselor importate.', 'techstore' ) ),
		'FPS_STOCK_OWN_KEY'   => array( '_ts_stock_source = own', __( 'Produs cu stoc propriu: cantitatea din „stock_quantity” este numărată în magazin.', 'techstore' ) ),
		'FPS_STOCK_SUPPLIER_KEY' => array( '_ts_stock_source = supplier', __( 'Produs livrat de la furnizor („la comandă”): fără cantitate numărată.', 'techstore' ) ),
	);
}

/**
 * Câmpurile API-ului: nume => explicație (pentru tabelul din pagină).
 *
 * @return array<string, string>
 */
function techstore_inventory_fields_doc() {
	return array(
		'id'             => __( 'ID-ul produsului în WordPress (doar citire sau pentru potrivire).', 'techstore' ),
		'sku'            => __( 'Codul produsului; cheia obișnuită de potrivire cu inventarul principal.', 'techstore' ),
		'ean'            => __( 'Cod de bare EAN (potrivire alternativă).', 'techstore' ),
		'name'           => __( 'Numele produsului (doar citire).', 'techstore' ),
		'status'         => __( 'publish = se vede pe site; draft = ciornă. Se poate actualiza.', 'techstore' ),
		'stock_source'   => __( 'own (stoc propriu) sau supplier (la furnizor). Se poate actualiza.', 'techstore' ),
		'stock_quantity' => __( 'Bucăți în stoc propriu; null = stocul nu se numără. Se poate actualiza; cu cantitate, starea devine automat „în stoc” / „stoc epuizat”.', 'techstore' ),
		'stock_status'   => __( 'instock, outofstock sau onbackorder. Se poate actualiza (când stocul nu se numără).', 'techstore' ),
		'regular_price'  => __( 'Prețul de vânzare, în lei, cu TVA-ul inclus în preț. Se poate actualiza.', 'techstore' ),
		'sale_price'     => __( 'Prețul redus (null sau gol = fără reducere). Se poate actualiza.', 'techstore' ),
		'cost_net'       => __( 'Achiziția fără TVA. Se poate actualiza.', 'techstore' ),
		'stamp_net'      => __( 'Timbrul verde fără TVA. Se poate actualiza.', 'techstore' ),
		'packaging'      => __( 'Ambalaj pe bucată. Se poate actualiza.', 'techstore' ),
		'transport'      => __( 'Transport furnizor pe bucată. Se poate actualiza.', 'techstore' ),
		'market_ref'     => __( 'Preț de reper din piață. Se poate actualiza.', 'techstore' ),
		'margin'         => __( 'Marja la prețul curent (doar citire).', 'techstore' ),
	);
}

/**
 * Mesajele după acțiuni.
 */
function techstore_inventory_notice() {
	$key  = 'techstore_inv_msg_' . get_current_user_id();
	$data = get_transient( $key );
	if ( ! $data ) {
		return;
	}
	delete_transient( $key );
	$texts = array(
		'saved'   => __( 'Setările au fost salvate.', 'techstore' ),
		'token'   => __( 'Token nou generat. Copiați-l acum: nu se mai poate afișa.', 'techstore' ),
		'revoked' => __( 'Tokenul a fost șters: nicio aplicație nu mai are acces.', 'techstore' ),
	);
	printf( '<div class="notice notice-success is-dismissible"><p>%s</p></div>', esc_html( $texts[ $data['msg'] ] ?? '' ) );
}

/**
 * Pagina.
 */
function techstore_inventory_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$settings = techstore_inventory_settings();
	$token    = '';
	$tkey     = 'techstore_inv_token_' . get_current_user_id();
	$stored   = get_transient( $tkey );
	if ( $stored ) {
		$token = (string) $stored;
		delete_transient( $tkey ); // se arată o singură dată.
	}
	$vars = techstore_inventory_variables( $token );
	?>
	<div class="wrap ts-admin">
		<h1 class="ts-admin__title"><?php esc_html_e( 'Conexiune inventar', 'techstore' ); ?> <span class="ts-admin__ver">v<?php echo esc_html( TECHSTORE_VERSION ); ?></span></h1>
		<?php techstore_inventory_notice(); ?>
		<p class="ts-admin__intro"><?php esc_html_e( 'Aici găsiți tot ce trebuie ca să legați magazinul de inventarul principal: adresele API-ului, tokenul, câmpurile pe care le puteți citi și actualiza, și exemple gata de copiat. Din inventarul principal puteți citi produsele și puteți actualiza stocul, prețurile și costurile direct în WordPress.', 'techstore' ); ?></p>

		<div class="ts-admin__card">
			<h2><?php esc_html_e( '1. Acces', 'techstore' ); ?></h2>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="techstore_inventory_save">
				<?php wp_nonce_field( 'techstore_inventory_save' ); ?>
				<table class="form-table" role="presentation"><tbody>
					<tr>
						<th scope="row"><?php esc_html_e( 'API de inventar', 'techstore' ); ?></th>
						<td>
							<label><input type="checkbox" name="enabled" value="1" <?php checked( ! empty( $settings['enabled'] ) ); ?>> <?php esc_html_e( 'Pornit', 'techstore' ); ?></label>
							<p class="description"><?php esc_html_e( 'Oprit implicit. Cât timp e oprit sau fără token, adresele API răspund „interzis”.', 'techstore' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="ts-inv-ips"><?php esc_html_e( 'Adrese IP permise (opțional)', 'techstore' ); ?></label></th>
						<td>
							<textarea id="ts-inv-ips" name="ips" rows="2" class="large-text code" placeholder="203.0.113.10, 198.51.100.7"><?php echo esc_textarea( $settings['ips'] ); ?></textarea>
							<p class="description"><?php esc_html_e( 'Dacă inventarul principal are IP fix, scrieți-l aici (separate prin virgulă). Gol = orice IP cu token valid. După 20 de încercări greșite, un IP e blocat 10 minute.', 'techstore' ); ?></p>
							<p class="description"><?php
							/* translators: %s: adresa IP */
							printf( esc_html__( 'IP-ul dumneavoastră de acum: %s', 'techstore' ), '<code>' . esc_html( techstore_inventory_client_ip() ) . '</code>' ); ?></p>
						</td>
					</tr>
				</tbody></table>
				<p class="submit"><button class="button button-primary" type="submit"><?php esc_html_e( 'Salvează', 'techstore' ); ?></button></p>
			</form>

			<h3><?php esc_html_e( 'Token', 'techstore' ); ?></h3>
			<?php if ( $token ) : ?>
				<div class="notice notice-warning inline"><p><strong><?php esc_html_e( 'Copiați tokenul acum, nu se mai arată:', 'techstore' ); ?></strong></p>
				<p><input type="text" readonly class="large-text code ts-copy" value="<?php echo esc_attr( $token ); ?>" onclick="this.select()"></p></div>
			<?php elseif ( $settings['hash'] ) : ?>
				<p><?php
				/* translators: 1: sfârșitul tokenului, 2: data */
				printf( esc_html__( 'Token activ, care se termină în „%1$s”, creat la %2$s.', 'techstore' ), '<code>' . esc_html( $settings['hint'] ) . '</code>', esc_html( wp_date( 'd.m.Y H:i', (int) $settings['created'] ) ) );
				echo ' ';
				echo $settings['last_used'] ? esc_html( sprintf( /* translators: %s: data */ __( 'Ultima folosire: %s.', 'techstore' ), wp_date( 'd.m.Y H:i', (int) $settings['last_used'] ) ) ) : esc_html__( 'Nefolosit încă.', 'techstore' );
				?></p>
			<?php else : ?>
				<p><?php esc_html_e( 'Nu există token. Generați unul ca să puteți conecta inventarul principal.', 'techstore' ); ?></p>
			<?php endif; ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ts-admin__actions">
				<input type="hidden" name="action" value="techstore_inventory_token">
				<?php wp_nonce_field( 'techstore_inventory_token' ); ?>
				<button class="button button-primary" name="ts_do" value="generate" type="submit" <?php echo $settings['hash'] ? 'data-confirm="' . esc_attr__( 'Generați un token nou? Cel vechi încetează să mai funcționeze și trebuie înlocuit în inventarul principal.', 'techstore' ) . '" onclick="return confirm(this.dataset.confirm)"' : ''; ?>><?php echo $settings['hash'] ? esc_html__( 'Generează un token nou (îl înlocuiește pe cel vechi)', 'techstore' ) : esc_html__( 'Generează token', 'techstore' ); ?></button>
				<?php if ( $settings['hash'] ) : ?>
					<button class="button" name="ts_do" value="revoke" type="submit" onclick="return confirm('<?php echo esc_js( __( 'Ștergeți tokenul? Nicio aplicație nu va mai avea acces.', 'techstore' ) ); ?>')"><?php esc_html_e( 'Șterge tokenul', 'techstore' ); ?></button>
				<?php endif; ?>
			</form>
			<p class="description"><?php esc_html_e( 'Tratați tokenul ca pe o parolă: oricine îl are poate modifica stocul și prețurile. Nu îl puneți în cod public sau în mesaje. În baza de date se păstrează doar o amprentă a lui.', 'techstore' ); ?></p>
		</div>

		<div class="ts-admin__card">
			<h2><?php esc_html_e( '2. Variabilele de conexiune', 'techstore' ); ?></h2>
			<table class="widefat striped ts-vars"><thead><tr><th><?php esc_html_e( 'Variabilă', 'techstore' ); ?></th><th><?php esc_html_e( 'Valoare', 'techstore' ); ?></th><th><?php esc_html_e( 'Ce este', 'techstore' ); ?></th></tr></thead><tbody>
			<?php foreach ( $vars as $name => $def ) : ?>
				<tr><td><code><?php echo esc_html( $name ); ?></code></td><td><input type="text" readonly class="large-text code ts-copy" value="<?php echo esc_attr( $def[0] ); ?>" onclick="this.select()"></td><td><?php echo esc_html( $def[1] ); ?></td></tr>
			<?php endforeach; ?>
			</tbody></table>

			<h3><?php esc_html_e( 'Bloc gata de copiat (fișier .env)', 'techstore' ); ?></h3>
			<?php
			$env = '';
			foreach ( $vars as $name => $def ) {
				if ( 0 === strpos( $name, 'FPS_STOCK' ) || 'FPS_WEBHOOKS_URL' === $name || 'FPS_KEYS_URL' === $name ) {
					continue;
				}
				$env .= $name . '=' . $def[0] . "\n";
			}
			?>
			<textarea readonly rows="<?php echo (int) substr_count( $env, "\n" ) + 1; ?>" class="large-text code ts-copy" onclick="this.select()"><?php echo esc_textarea( $env ); ?></textarea>
			<p class="description"><?php esc_html_e( 'Dacă tokenul e mascat (••••), generați unul nou ca să-l puteți copia întreg.', 'techstore' ); ?></p>
		</div>

		<div class="ts-admin__card">
			<h2><?php esc_html_e( '3. Exemple', 'techstore' ); ?></h2>
			<p><strong><?php esc_html_e( 'Test de conexiune (curl):', 'techstore' ); ?></strong></p>
			<textarea readonly rows="2" class="large-text code ts-copy" onclick="this.select()">curl -H "Authorization: Bearer $FPS_API_TOKEN" "<?php echo esc_textarea( rest_url( 'techstore/v1/ping' ) ); ?>"</textarea>
			<p><strong><?php esc_html_e( 'Citește produsele:', 'techstore' ); ?></strong></p>
			<textarea readonly rows="2" class="large-text code ts-copy" onclick="this.select()">curl -H "Authorization: Bearer $FPS_API_TOKEN" "<?php echo esc_textarea( rest_url( 'techstore/v1/inventory' ) ); ?>?per_page=100&amp;page=1"</textarea>
			<p><strong><?php esc_html_e( 'Actualizează stoc și preț după SKU:', 'techstore' ); ?></strong></p>
			<textarea readonly rows="6" class="large-text code ts-copy" onclick="this.select()">curl -X POST -H "Authorization: Bearer $FPS_API_TOKEN" -H "Content-Type: application/json" \
  -d '{"items":[{"sku":"SKU-PRODUS-1","stock_quantity":5,"regular_price":99.9},{"sku":"SKU-PRODUS-2","stock_quantity":0}]}' \
  "<?php echo esc_textarea( rest_url( 'techstore/v1/inventory' ) ); ?>"</textarea>
			<p><strong><?php esc_html_e( 'Python:', 'techstore' ); ?></strong></p>
			<textarea readonly rows="9" class="large-text code ts-copy" onclick="this.select()">import os, requests
H = {"Authorization": "Bearer " + os.environ["FPS_API_TOKEN"]}
BASE = os.environ["FPS_API_BASE"]
products = requests.get(BASE + "/inventory", headers=H, params={"per_page": 100}).json()
r = requests.post(BASE + "/inventory", headers=H,
                  json={"items": [{"sku": products[0]["sku"], "stock_quantity": 7}]})
print(r.json())</textarea>
			<p class="description"><?php esc_html_e( 'Răspunsul la POST arată pentru fiecare element: updated, unchanged, not_found sau error (cu motivul). Un element greșit nu oprește restul.', 'techstore' ); ?></p>
		</div>

		<div class="ts-admin__card">
			<h2><?php esc_html_e( '4. Câmpurile', 'techstore' ); ?></h2>
			<table class="widefat striped"><thead><tr><th><?php esc_html_e( 'Câmp', 'techstore' ); ?></th><th><?php esc_html_e( 'Ce conține', 'techstore' ); ?></th></tr></thead><tbody>
			<?php foreach ( techstore_inventory_fields_doc() as $field => $doc ) : ?>
				<tr><td><code><?php echo esc_html( $field ); ?></code></td><td><?php echo esc_html( $doc ); ?></td></tr>
			<?php endforeach; ?>
			</tbody></table>
			<p class="description"><?php esc_html_e( 'La POST puneți în fiecare element măcar un câmp de identificare (sku, ean sau id) și câmpurile de actualizat. Câmpurile lipsă nu se ating.', 'techstore' ); ?></p>
		</div>

		<div class="ts-admin__card">
			<h2><?php esc_html_e( '5. Export manual', 'techstore' ); ?></h2>
			<p><?php esc_html_e( 'Dacă preferați fișiere: exportați tot inventarul (aceleași câmpuri ca API-ul) ca CSV, deschis direct în Excel.', 'techstore' ); ?></p>
			<p><a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=techstore_inventory_export' ), 'techstore_inventory_export' ) ); ?>"><?php esc_html_e( 'Descarcă inventarul (CSV)', 'techstore' ); ?></a></p>
		</div>
	</div>
	<?php
}

/**
 * Mesaj pentru pagina Conexiune.
 *
 * @param string $msg Cod.
 */
function techstore_inventory_back( $msg ) {
	set_transient( 'techstore_inv_msg_' . get_current_user_id(), array( 'msg' => $msg ), 120 );
	wp_safe_redirect( admin_url( 'admin.php?page=techstore-inventory' ) );
	exit;
}

add_action( 'admin_post_techstore_inventory_save', 'techstore_inventory_handle_save' );
/**
 * Salvează comutatorul și lista de IP.
 */
function techstore_inventory_handle_save() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Nu aveți dreptul să faceți asta.', 'techstore' ) );
	}
	check_admin_referer( 'techstore_inventory_save' );
	$settings            = techstore_inventory_settings();
	$settings['enabled'] = ! empty( $_POST['enabled'] );
	$ips                 = isset( $_POST['ips'] ) ? sanitize_textarea_field( wp_unslash( $_POST['ips'] ) ) : '';
	$settings['ips']     = implode( ', ', array_filter( array_map( 'trim', preg_split( '/[\s,;]+/', $ips ) ), static function ( $ip ) {
		return false !== filter_var( $ip, FILTER_VALIDATE_IP );
	} ) );
	update_option( TECHSTORE_INVENTORY_OPTION, $settings, false );
	techstore_inventory_back( 'saved' );
}

add_action( 'admin_post_techstore_inventory_token', 'techstore_inventory_handle_token' );
/**
 * Generează sau șterge tokenul.
 */
function techstore_inventory_handle_token() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Nu aveți dreptul să faceți asta.', 'techstore' ) );
	}
	check_admin_referer( 'techstore_inventory_token' );
	$do = isset( $_POST['ts_do'] ) ? sanitize_key( wp_unslash( $_POST['ts_do'] ) ) : '';
	if ( 'revoke' === $do ) {
		$settings            = techstore_inventory_settings();
		$settings['hash']    = '';
		$settings['hint']    = '';
		$settings['enabled'] = false;
		update_option( TECHSTORE_INVENTORY_OPTION, $settings, false );
		techstore_inventory_back( 'revoked' );
	}
	$token = techstore_inventory_token_generate();
	set_transient( 'techstore_inv_token_' . get_current_user_id(), $token, 120 );
	techstore_inventory_back( 'token' );
}

add_action( 'admin_post_techstore_inventory_export', 'techstore_inventory_handle_export' );
/**
 * Exportul CSV al inventarului.
 */
function techstore_inventory_handle_export() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Nu aveți dreptul să faceți asta.', 'techstore' ) );
	}
	check_admin_referer( 'techstore_inventory_export' );
	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="inventar-' . gmdate( 'Y-m-d' ) . '.csv"' );
	$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	fwrite( $out, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- BOM pentru Excel.
	$columns = array( 'id', 'sku', 'ean', 'name', 'status', 'stock_source', 'stock_quantity', 'stock_status', 'regular_price', 'sale_price', 'cost_net', 'stamp_net', 'packaging', 'transport', 'market_ref', 'supplier', 'supplier_row', 'cost_with_vat', 'margin', 'url' );
	fputcsv( $out, $columns, ';' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	$page = 1;
	do {
		$result = wc_get_products( array( 'limit' => 100, 'page' => $page, 'paginate' => true, 'orderby' => 'ID', 'order' => 'ASC', 'status' => array( 'publish', 'draft', 'private' ), 'type' => array( 'simple', 'external' ) ) );
		foreach ( $result->products as $product ) {
			$item = techstore_inventory_item( $product );
			$line = array();
			foreach ( $columns as $col ) {
				$value = $item[ $col ] ?? '';
				if ( null === $value ) {
					$value = '';
				} elseif ( is_float( $value ) ) {
					$value = str_replace( '.', ',', (string) $value );
				} elseif ( is_string( $value ) && preg_match( '/^[=+\-@]/', $value ) ) {
					$value = "'" . $value; // evită formulele în Excel.
				}
				$line[] = $value;
			}
			fputcsv( $out, $line, ';' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
		++$page;
	} while ( $page <= $result->max_num_pages );
	fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	exit;
}
