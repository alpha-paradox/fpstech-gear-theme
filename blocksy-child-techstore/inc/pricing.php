<?php
/**
 * Calculatorul de preț: aceeași formulă ca în foaia „Calculator preț” din Excel.
 *
 * Funcțiile de aici nu afișează nimic și nu scriu nimic: primesc numere, întorc numere.
 * Le folosesc pagina „Calculator preț”, pagina „Produse” și API-ul de inventar.
 *
 * Formula (toate sumele în lei, per bucată):
 *   cost marfă cu TVA = (achiziție × (1 − discount) + timbru) × (1 + TVA)
 *   prag fără pierdere = (cost + ambalaj + transport) ÷ (1 − comision − rezervă)
 *   preț pentru marjă  = (cost + ambalaj + transport) ÷ (1 − comision − rezervă − marjă)
 *   preț final         = prețul pentru marjă, rotunjit în sus la un preț terminat în ,90
 *   contribuție        = preț × (1 − comision − rezervă) − cost − ambalaj − transport
 *   marjă              = contribuție ÷ preț (nu este adaos comercial și nu este profit net)
 *
 * @package techstore
 */

defined( 'ABSPATH' ) || exit;

/**
 * ROUNDUP(x; 2) din Excel: rotunjire în sus la 2 zecimale, fără erori de virgulă mobilă.
 *
 * @param float $value Valoarea.
 * @return float
 */
function techstore_roundup2( $value ) {
	return ceil( round( (float) $value * 100, 6 ) ) / 100;
}

/**
 * Valorile implicite ale calculatorului (din Tech Store → Prețuri și furnizor).
 *
 * @return array<string, float|string>
 */
function techstore_price_defaults() {
	$num = static function ( $key, $fallback ) {
		$value = function_exists( 'techstore_opt' ) ? techstore_opt( $key ) : null;
		return is_numeric( $value ) ? (float) $value : (float) $fallback;
	};
	$ending = function_exists( 'techstore_opt' ) ? techstore_opt( 'price_ending' ) : '90';

	return array(
		'vat'        => $num( 'price_vat_pct', 21 ) / 100,
		'commission' => $num( 'price_commission_pct', 2 ) / 100,
		'reserve'    => $num( 'price_reserve_pct', 2 ) / 100,
		'margin'     => $num( 'price_margin_pct', 20 ) / 100,
		'packaging'  => $num( 'price_packaging', 3 ),
		'markup'     => $num( 'price_markup', 1.5 ),
		'ending'     => 'none' === $ending ? 'none' : '90',
	);
}

/**
 * Calculează prețul unui produs.
 *
 * Intrări (toate opționale, lipsa = valoarea implicită): buy, stamp, packaging, transport, vat,
 * discount, commission, reserve, margin, market (preț concurență), mode (margin | markup),
 * markup (ex. 1.5 = cost × 1,5), ending (90 | none).
 * Procentele se dau ca fracții (0.21 = 21%).
 *
 * @param array $in Intrări.
 * @return array<string, mixed>
 */
function techstore_price_calc( $in ) {
	$d   = techstore_price_defaults();
	$get = static function ( $key, $fallback ) use ( $in ) {
		return isset( $in[ $key ] ) && '' !== $in[ $key ] && is_numeric( $in[ $key ] ) ? (float) $in[ $key ] : (float) $fallback;
	};

	$buy        = max( 0, $get( 'buy', 0 ) );
	$stamp      = max( 0, $get( 'stamp', 0 ) );
	$packaging  = max( 0, $get( 'packaging', $d['packaging'] ) );
	$transport  = max( 0, $get( 'transport', 0 ) );
	$vat        = max( 0, $get( 'vat', $d['vat'] ) );
	$discount   = min( 1, max( 0, $get( 'discount', 0 ) ) );
	$commission = max( 0, $get( 'commission', $d['commission'] ) );
	$reserve    = max( 0, $get( 'reserve', $d['reserve'] ) );
	$margin     = max( 0, $get( 'margin', $d['margin'] ) );
	$markup     = max( 0, $get( 'markup', $d['markup'] ) );
	$market     = max( 0, $get( 'market', 0 ) );
	$mode       = ( isset( $in['mode'] ) && 'markup' === $in['mode'] ) ? 'markup' : 'margin';
	$ending     = isset( $in['ending'] ) ? ( 'none' === $in['ending'] ? 'none' : '90' ) : $d['ending'];

	$variable = $commission + $reserve;
	$cost     = round( ( $buy * ( 1 - $discount ) + $stamp ) * ( 1 + $vat ), 2 );
	$base     = $cost + $packaging + $transport;

	$out = array(
		'ok'            => false,
		'cost'          => $cost,
		'breakeven'     => null,
		'price_margin'  => null,
		'price'         => null,
		'contribution'  => null,
		'margin'        => null,
		'stamp_in_price' => round( $stamp * ( 1 + $vat ), 2 ),
		'at_market'     => null,
		'verdict'       => 'none',
		'mode'          => $mode,
		'error'         => '',
	);

	if ( $buy <= 0 ) {
		$out['error'] = 'no_buy';
		return $out;
	}
	if ( 1 - $variable <= 0 ) {
		$out['error'] = 'rates_too_high';
		return $out;
	}
	$out['breakeven'] = techstore_roundup2( $base / ( 1 - $variable ) );

	if ( 'markup' === $mode ) {
		$raw = $cost * $markup;
	} else {
		if ( 1 - $variable - $margin <= 0 ) {
			$out['error'] = 'margin_too_high';
			return $out;
		}
		$raw = techstore_roundup2( $base / ( 1 - $variable - $margin ) );
	}
	$out['price_margin'] = round( $raw, 2 );
	$price               = 'none' === $ending ? round( $raw, 2 ) : round( ceil( round( max( 0, $raw - 0.9 ), 6 ) ) + 0.9, 2 );

	$out['price']        = $price;
	$out['contribution'] = round( $price * ( 1 - $variable ) - $base, 2 );
	$out['margin']       = $price > 0 ? $out['contribution'] / $price : null;
	$out['ok']           = true;

	if ( $market > 0 ) {
		$out['at_market'] = round( $market * ( 1 - $variable ) - $base, 2 );
		$out['verdict']   = $price <= $market ? 'at_or_below' : 'above';
	}
	return $out;
}

/**
 * Câmpurile de cost ale unui produs WooCommerce, ca intrări pentru calculator.
 *
 * @param WC_Product $product Produsul.
 * @return array<string, float|string>
 */
function techstore_product_price_inputs( $product ) {
	$num = static function ( $key ) use ( $product ) {
		$value = $product->get_meta( $key );
		return is_numeric( $value ) ? (float) $value : '';
	};
	return array(
		'buy'       => $num( '_ts_cost_net' ),
		'stamp'     => $num( '_ts_stamp_net' ),
		'packaging' => $num( '_ts_packaging' ),
		'transport' => $num( '_ts_transport' ),
		'market'    => $num( '_ts_market_ref' ),
	);
}

/**
 * Contribuția și marja unui produs la prețul lui actual de vânzare.
 *
 * @param float $price Prețul de vânzare (lei).
 * @param array $in    Intrările (ca la techstore_price_calc).
 * @return array{cost:float, contribution:float|null, margin:float|null}
 */
function techstore_price_margin_at( $price, $in ) {
	$calc = techstore_price_calc( array_merge( $in, array( 'mode' => 'margin' ) ) );
	$d    = techstore_price_defaults();
	$var  = ( isset( $in['commission'] ) && is_numeric( $in['commission'] ) ? (float) $in['commission'] : $d['commission'] )
		+ ( isset( $in['reserve'] ) && is_numeric( $in['reserve'] ) ? (float) $in['reserve'] : $d['reserve'] );
	$base = $calc['cost']
		+ ( isset( $in['packaging'] ) && is_numeric( $in['packaging'] ) ? (float) $in['packaging'] : $d['packaging'] )
		+ ( isset( $in['transport'] ) && is_numeric( $in['transport'] ) ? (float) $in['transport'] : 0 );
	if ( $price <= 0 || $calc['cost'] <= 0 ) {
		return array( 'cost' => $calc['cost'], 'contribution' => null, 'margin' => null );
	}
	$contribution = round( $price * ( 1 - $var ) - $base, 2 );
	return array( 'cost' => $calc['cost'], 'contribution' => $contribution, 'margin' => $contribution / $price );
}

/**
 * Cost, contribuție și marjă la prețul curent.
 *
 * @param WC_Product $product Produsul.
 * @return array{cost:float, contribution:float, margin:float, level:string, price:float}|null
 */
function techstore_product_margin_info( $product ) {
	$inputs = techstore_product_price_inputs( $product );
	$price  = (float) $product->get_price();
	if ( '' === $inputs['buy'] || $inputs['buy'] <= 0 || $price <= 0 ) {
		return null;
	}
	$m = techstore_price_margin_at( $price, array_filter( $inputs, 'is_numeric' ) );
	if ( null === $m['margin'] ) {
		return null;
	}
	$target = techstore_price_defaults()['margin'];
	$level  = $m['margin'] < 0 ? 'bad' : ( $m['margin'] < $target - 0.02 ? 'low' : 'ok' );
	return array( 'cost' => $m['cost'], 'contribution' => $m['contribution'], 'margin' => $m['margin'], 'level' => $level, 'price' => $price );
}
