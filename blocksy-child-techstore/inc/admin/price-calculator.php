<?php
/**
 * Tech Store → Calculator preț: prețul de vânzare pentru orice produs, din costurile lui.
 * Aceeași formulă ca în Excel (foaia „Calculator preț”); vezi inc/pricing.php.
 * Rezultatul se vede pe loc (assets/js/price-calc.js) și se poate salva într-un produs.
 *
 * @package techstore
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', 'techstore_calculator_menu', 11 );
/**
 * Meniul.
 */
function techstore_calculator_menu() {
	add_submenu_page( 'techstore', __( 'Calculator preț', 'techstore' ), __( 'Calculator preț', 'techstore' ), 'manage_options', 'techstore-calculator', 'techstore_calculator_page' );
}

add_action( 'admin_enqueue_scripts', 'techstore_calculator_assets' );
/**
 * JS-ul calculatorului, doar pe pagina lui.
 *
 * @param string $hook Pagina.
 */
function techstore_calculator_assets( $hook ) {
	if ( false === strpos( (string) $hook, 'techstore-calculator' ) ) {
		return;
	}
	wp_enqueue_script( 'techstore-price-calc', TECHSTORE_URI . '/assets/js/price-calc.js', array(), TECHSTORE_VERSION, true );
	wp_add_inline_script(
		'techstore-price-calc',
		'window.tsCalcMessages = ' . wp_json_encode(
			array(
				'no_buy'          => __( 'Introduceți prețul de achiziție fără TVA.', 'techstore' ),
				'rates_too_high'  => __( 'Comisionul și rezerva însumează 100% sau mai mult: nu se poate calcula.', 'techstore' ),
				'margin_too_high' => __( 'Comision + rezervă + marjă însumează 100% sau mai mult: scădeți marja.', 'techstore' ),
				'no_ref'          => __( 'Fără reper de comparat', 'techstore' ),
				'above'           => __( 'Peste reperul din piață: verificați dacă merită sau scădeți marja', 'techstore' ),
				'at_or_below'     => __( 'La sau sub reperul din piață', 'techstore' ),
			)
		) . ';',
		'before'
	);
}

/**
 * Produsul ales (din ?product=ID), dacă există.
 *
 * @return WC_Product|null
 */
function techstore_calculator_product() {
	$id = isset( $_GET['product'] ) ? absint( $_GET['product'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
	return ( $id && function_exists( 'wc_get_product' ) ) ? wc_get_product( $id ) : null;
}

/**
 * O linie a formularului.
 *
 * @param string $name  Numele câmpului.
 * @param string $label Eticheta.
 * @param mixed  $value Valoarea.
 * @param string $hint  Explicația.
 * @param string $unit  Unitatea.
 */
function techstore_calculator_row( $name, $label, $value, $hint = '', $unit = 'lei' ) {
	?>
	<tr>
		<th scope="row"><label for="ts-in-<?php echo esc_attr( $name ); ?>"><?php echo esc_html( $label ); ?></label></th>
		<td>
			<input type="text" inputmode="decimal" id="ts-in-<?php echo esc_attr( $name ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( '' === $value ? '' : str_replace( '.', ',', (string) $value ) ); ?>" class="small-text"> <?php echo esc_html( $unit ); ?>
			<?php if ( $hint ) : ?><p class="description"><?php echo esc_html( $hint ); ?></p><?php endif; ?>
		</td>
	</tr>
	<?php
}

/**
 * Pagina calculatorului.
 */
function techstore_calculator_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$d       = techstore_price_defaults();
	$product = techstore_calculator_product();
	$in      = $product ? techstore_product_price_inputs( $product ) : array( 'buy' => '', 'stamp' => '', 'packaging' => '', 'transport' => '', 'market' => '' );
	if ( $product && '' === $in['packaging'] ) {
		$in['packaging'] = $d['packaging'];
	}
	if ( ! $product ) {
		$in['packaging'] = $d['packaging'];
	}
	$pct = static function ( $fraction ) {
		return rtrim( rtrim( number_format( $fraction * 100, 2, '.', '' ), '0' ), '.' );
	};
	$products = function_exists( 'wc_get_products' ) ? wc_get_products( array( 'limit' => 500, 'orderby' => 'title', 'order' => 'ASC', 'status' => array( 'publish', 'draft', 'private' ), 'return' => 'objects' ) ) : array();
	?>
	<div class="wrap ts-admin">
		<h1 class="ts-admin__title"><?php esc_html_e( 'Calculator preț', 'techstore' ); ?> <span class="ts-admin__ver">v<?php echo esc_html( TECHSTORE_VERSION ); ?></span></h1>
		<?php techstore_calculator_notice(); ?>
		<p class="ts-admin__intro"><?php esc_html_e( 'Introduceți ce plătiți pentru produs și vedeți prețul la care trebuie să-l vindeți ca să rămână marja dorită. Procentele implicite se schimbă în Tech Store → Prețuri și furnizor. Calculatorul nu schimbă nimic pe site până nu apăsați „Salvează în produs”.', 'techstore' ); ?></p>

		<?php if ( $products ) : ?>
		<form method="get" class="ts-calc__pick">
			<input type="hidden" name="page" value="techstore-calculator">
			<label for="ts-calc-product"><strong><?php esc_html_e( 'Preia costurile unui produs:', 'techstore' ); ?></strong></label>
			<select id="ts-calc-product" name="product" onchange="this.form.submit()">
				<option value=""><?php esc_html_e( '— alege un produs (sau calculează liber) —', 'techstore' ); ?></option>
				<?php foreach ( $products as $p ) : ?>
					<option value="<?php echo (int) $p->get_id(); ?>" <?php selected( $product && $product->get_id() === $p->get_id() ); ?>><?php echo esc_html( $p->get_name() . ( $p->get_sku() ? ' (' . $p->get_sku() . ')' : '' ) ); ?></option>
				<?php endforeach; ?>
			</select>
		</form>
		<?php endif; ?>

		<form id="ts-calc" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ts-calc">
			<input type="hidden" name="action" value="techstore_calculator_apply">
			<input type="hidden" name="product_id" value="<?php echo $product ? (int) $product->get_id() : 0; ?>">
			<?php wp_nonce_field( 'techstore_calculator_apply' ); ?>

			<div class="ts-calc__cols">
				<div class="ts-admin__card ts-calc__inputs">
					<h2><?php esc_html_e( 'Date de intrare', 'techstore' ); ?></h2>
					<?php if ( $product ) : ?>
						<p><strong><?php echo esc_html( $product->get_name() ); ?></strong> · <?php echo esc_html( sprintf( /* translators: %s: preț */ __( 'preț actual: %s lei', 'techstore' ), number_format_i18n( (float) $product->get_price(), 2 ) ) ); ?></p>
					<?php endif; ?>
					<table class="form-table" role="presentation"><tbody>
						<?php
						techstore_calculator_row( 'buy', __( 'Achiziție produs fără TVA', 'techstore' ), $in['buy'], __( 'Prețul din oferta furnizorului, înainte de TVA.', 'techstore' ) );
						techstore_calculator_row( 'stamp', __( 'Timbru verde fără TVA', 'techstore' ), $in['stamp'], __( '0 dacă nu se aplică. Dacă furnizorul îl include deja în preț, scădeți-l din achiziție și scrieți-l aici.', 'techstore' ) );
						techstore_calculator_row( 'packaging', __( 'Ambalaj / buc.', 'techstore' ), $in['packaging'], __( 'Cost estimat al ambalajului pe produs.', 'techstore' ) );
						techstore_calculator_row( 'transport', __( 'Transport furnizor / buc.', 'techstore' ), $in['transport'], __( 'Costul real, cu TVA, repartizat pe produs; 0 dacă transportul e gratuit.', 'techstore' ) );
						techstore_calculator_row( 'discount', __( 'Discount suplimentar furnizor', 'techstore' ), '', __( 'Doar dacă e confirmat. Se aplică produsului, nu timbrului.', 'techstore' ), '%' );
						techstore_calculator_row( 'vat', __( 'TVA la achiziție', 'techstore' ), $pct( $d['vat'] ), __( 'Pentru un PFA neplătitor de TVA, TVA-ul plătit furnizorului este cost.', 'techstore' ), '%' );
						techstore_calculator_row( 'commission', __( 'Comision procesare plată', 'techstore' ), $pct( $d['commission'] ), '', '%' );
						techstore_calculator_row( 'reserve', __( 'Rezervă retururi / garanții', 'techstore' ), $pct( $d['reserve'] ), '', '%' );
						techstore_calculator_row( 'market', __( 'Preț concurență (opțional)', 'techstore' ), $in['market'], __( 'Preț comparabil pentru același produs, fără transport.', 'techstore' ) );
						?>
						<tr>
							<th scope="row"><?php esc_html_e( 'Cum calculez prețul', 'techstore' ); ?></th>
							<td>
								<label><input type="radio" name="mode" value="margin" checked> <?php esc_html_e( 'După marja dorită', 'techstore' ); ?></label><br>
								<label><input type="radio" name="mode" value="markup"> <?php esc_html_e( 'După adaos (cost × multiplicator)', 'techstore' ); ?></label>
							</td>
						</tr>
						<tr id="ts-row-margin"><th scope="row"><label for="ts-in-margin"><?php esc_html_e( 'Marjă dorită', 'techstore' ); ?></label></th><td><input type="text" inputmode="decimal" id="ts-in-margin" name="margin" value="<?php echo esc_attr( $pct( $d['margin'] ) ); ?>" class="small-text"> %<p class="description"><?php esc_html_e( 'Cât din preț rămâne după toate costurile de mai sus. Nu este adaos comercial.', 'techstore' ); ?></p></td></tr>
						<tr id="ts-row-markup" hidden><th scope="row"><label for="ts-in-markup"><?php esc_html_e( 'Multiplicator', 'techstore' ); ?></label></th><td><input type="text" inputmode="decimal" id="ts-in-markup" name="markup" value="<?php echo esc_attr( str_replace( '.', ',', (string) $d['markup'] ) ); ?>" class="small-text"> ×<p class="description"><?php esc_html_e( '1,5 înseamnă cost cu TVA + 50%.', 'techstore' ); ?></p></td></tr>
						<tr>
							<th scope="row"><label for="ts-in-ending"><?php esc_html_e( 'Rotunjire', 'techstore' ); ?></label></th>
							<td>
								<select id="ts-in-ending" name="ending">
									<option value="90" <?php selected( $d['ending'], '90' ); ?>><?php esc_html_e( 'În sus, la un preț terminat în ,90', 'techstore' ); ?></option>
									<option value="none" <?php selected( $d['ending'], 'none' ); ?>><?php esc_html_e( 'Fără rotunjire', 'techstore' ); ?></option>
								</select>
							</td>
						</tr>
					</tbody></table>
				</div>

				<div class="ts-admin__card ts-calc__results">
					<h2><?php esc_html_e( 'Rezultat pe bucată', 'techstore' ); ?></h2>
					<p id="ts-calc-error" class="notice notice-error" hidden></p>
					<table class="widefat ts-calc__table"><tbody>
						<tr><th><?php esc_html_e( 'Cost marfă cu TVA', 'techstore' ); ?><small><?php esc_html_e( 'achiziție după discount + timbru, cu TVA', 'techstore' ); ?></small></th><td><span id="ts-r-cost" class="ts-calc__value">–</span> lei</td></tr>
						<tr><th><?php esc_html_e( 'Prag fără pierdere', 'techstore' ); ?><small><?php esc_html_e( 'prețul minim care acoperă toate costurile', 'techstore' ); ?></small></th><td><span id="ts-r-breakeven" class="ts-calc__value">–</span> lei</td></tr>
						<tr><th><?php esc_html_e( 'Preț calculat', 'techstore' ); ?><small><?php esc_html_e( 'înainte de rotunjire', 'techstore' ); ?></small></th><td><span id="ts-r-pricemargin" class="ts-calc__value">–</span> lei</td></tr>
						<tr class="ts-calc__final"><th><?php esc_html_e( 'PREȚ FINAL RECOMANDAT', 'techstore' ); ?></th><td><span id="ts-r-price" class="ts-calc__value">–</span> lei</td></tr>
						<tr><th><?php esc_html_e( 'Contribuție estimată', 'techstore' ); ?><small><?php esc_html_e( 'ce rămâne după marfă, ambalaj, transport, comision și rezervă', 'techstore' ); ?></small></th><td><span id="ts-r-contribution" class="ts-calc__value">–</span> lei</td></tr>
						<tr><th><?php esc_html_e( 'Marjă rezultată', 'techstore' ); ?><small><?php esc_html_e( 'contribuție ÷ preț; nu este adaos și nu este profit net', 'techstore' ); ?></small></th><td><span id="ts-r-margin" class="ts-calc__value">–</span></td></tr>
						<tr><th><?php esc_html_e( 'Din preț: timbru verde', 'techstore' ); ?><small><?php esc_html_e( 'suma pentru reciclare, inclusă în preț (nu se adaugă încă o dată)', 'techstore' ); ?></small></th><td><span id="ts-r-stamp" class="ts-calc__value">–</span> lei</td></tr>
						<tr><th><?php esc_html_e( 'Contribuție la prețul de reper', 'techstore' ); ?><small><?php esc_html_e( 'cât ar rămâne dacă ați vinde la prețul concurenței', 'techstore' ); ?></small></th><td><span id="ts-r-atmarket" class="ts-calc__value">–</span> lei</td></tr>
						<tr><th><?php esc_html_e( 'Evaluare concurență', 'techstore' ); ?></th><td><span id="ts-r-verdict" class="ts-calc__value">–</span></td></tr>
					</tbody></table>

					<?php if ( $product ) : ?>
						<p class="submit">
							<button type="submit" id="ts-calc-apply" class="button button-primary button-large"><?php esc_html_e( 'Salvează în produs (preț + costuri)', 'techstore' ); ?></button>
						</p>
						<p class="description"><?php esc_html_e( 'Se salvează prețul de vânzare calculat și costurile de mai sus (achiziția se salvează după discount). Prețul redus al produsului nu se atinge.', 'techstore' ); ?></p>
					<?php else : ?>
						<p class="description"><?php esc_html_e( 'Alegeți un produs mai sus ca să puteți salva rezultatul în el.', 'techstore' ); ?></p>
					<?php endif; ?>
				</div>
			</div>
		</form>
	</div>
	<?php
}

/**
 * Mesajul după salvare.
 */
function techstore_calculator_notice() {
	if ( empty( $_GET['ts_saved'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return;
	}
	printf( '<div class="notice notice-success is-dismissible"><p>%s</p></div>', esc_html__( 'Prețul și costurile au fost salvate în produs.', 'techstore' ) );
}

add_action( 'admin_post_techstore_calculator_apply', 'techstore_calculator_apply' );
/**
 * Salvează în produs prețul calculat (recalculat pe server din aceleași date) și costurile.
 */
function techstore_calculator_apply() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Nu aveți dreptul să faceți asta.', 'techstore' ) );
	}
	check_admin_referer( 'techstore_calculator_apply' );
	$product = isset( $_POST['product_id'] ) ? wc_get_product( absint( $_POST['product_id'] ) ) : null;
	if ( ! $product ) {
		wp_safe_redirect( admin_url( 'admin.php?page=techstore-calculator' ) );
		exit;
	}
	$num = static function ( $key, $scale = 1 ) {
		$raw = isset( $_POST[ $key ] ) ? techstore_products_number( wp_unslash( $_POST[ $key ] ) ) : null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		return null === $raw ? '' : $raw / $scale;
	};
	$in = array(
		'buy'        => $num( 'buy' ),
		'stamp'      => $num( 'stamp' ),
		'packaging'  => $num( 'packaging' ),
		'transport'  => $num( 'transport' ),
		'discount'   => $num( 'discount', 100 ),
		'vat'        => $num( 'vat', 100 ),
		'commission' => $num( 'commission', 100 ),
		'reserve'    => $num( 'reserve', 100 ),
		'margin'     => $num( 'margin', 100 ),
		'markup'     => $num( 'markup' ),
		'market'     => $num( 'market' ),
		'mode'       => isset( $_POST['mode'] ) && 'markup' === $_POST['mode'] ? 'markup' : 'margin',
		'ending'     => isset( $_POST['ending'] ) && 'none' === $_POST['ending'] ? 'none' : '90',
	);
	$calc = techstore_price_calc( $in );
	if ( ! $calc['ok'] ) {
		wp_safe_redirect( add_query_arg( array( 'page' => 'techstore-calculator', 'product' => $product->get_id() ), admin_url( 'admin.php' ) ) );
		exit;
	}

	$product->set_regular_price( (string) $calc['price'] );
	$discount = '' === $in['discount'] ? 0 : (float) $in['discount'];
	$saved    = array(
		'_ts_cost_net'   => round( (float) $in['buy'] * ( 1 - $discount ), 4 ),
		'_ts_stamp_net'  => $in['stamp'],
		'_ts_packaging'  => $in['packaging'],
		'_ts_transport'  => $in['transport'],
		'_ts_market_ref' => $in['market'],
	);
	foreach ( $saved as $key => $value ) {
		$clean = techstore_product_cost_clean( $key, $value );
		'' === $clean ? $product->delete_meta_data( $key ) : $product->update_meta_data( $key, $clean );
	}
	$product->save();
	wp_safe_redirect( add_query_arg( array( 'page' => 'techstore-calculator', 'product' => $product->get_id(), 'ts_saved' => 1 ), admin_url( 'admin.php' ) ) );
	exit;
}
