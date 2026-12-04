<?php
/**
 * API de inventar: leagă magazinul de inventarul principal (sau de orice alt sistem).
 *
 *   GET  /wp-json/techstore/v1/ping
 *   GET  /wp-json/techstore/v1/inventory?page=1&per_page=100&modified_after=2026-12-01T00:00:00&sku=ABC
 *   POST /wp-json/techstore/v1/inventory   {"items":[{"sku":"ABC","stock_quantity":5,"regular_price":49.9}]}
 *
 * Autentificare: antetul  Authorization: Bearer <token>  sau  X-FPS-Token: <token>.
 * Tokenul se generează în Tech Store → Conexiune inventar; în baza de date se păstrează doar
 * amprenta lui (HMAC-SHA256), așa că nu se poate citi înapoi, doar înlocui. API-ul e oprit implicit.
 * Mesajele de eroare sunt în engleză, pentru programe, nu pentru vizitatori.
 *
 * @package techstore
 */

defined( 'ABSPATH' ) || exit;

const TECHSTORE_INVENTORY_OPTION = 'techstore_inventory_api';

/**
 * Setările API-ului.
 *
 * @return array{enabled:bool, hash:string, hint:string, created:int, last_used:int, ips:string}
 */
function techstore_inventory_settings() {
	$saved = get_option( TECHSTORE_INVENTORY_OPTION, array() );
	$saved = is_array( $saved ) ? $saved : array();
	return array_merge( array( 'enabled' => false, 'hash' => '', 'hint' => '', 'created' => 0, 'last_used' => 0, 'ips' => '' ), $saved );
}

/**
 * Amprenta unui token.
 *
 * @param string $token Tokenul.
 * @return string
 */
function techstore_inventory_hash( $token ) {
	return hash_hmac( 'sha256', (string) $token, wp_salt( 'auth' ) );
}

/**
 * Generează un token nou, salvează doar amprenta lui și îl întoarce (se arată o singură dată).
 *
 * @return string
 */
function techstore_inventory_token_generate() {
	$token    = 'fpsgear_' . bin2hex( random_bytes( 24 ) );
	$settings = techstore_inventory_settings();
	$settings['hash']    = techstore_inventory_hash( $token );
	$settings['hint']    = substr( $token, -4 );
	$settings['created'] = time();
	update_option( TECHSTORE_INVENTORY_OPTION, $settings, false );
	return $token;
}

/**
 * Tokenul din cerere (Bearer sau X-FPS-Token).
 *
 * @param WP_REST_Request $request Cererea.
 * @return string
 */
function techstore_inventory_request_token( $request ) {
	$auth = (string) $request->get_header( 'authorization' );
	if ( preg_match( '/^Bearer\s+(\S+)$/i', trim( $auth ), $m ) ) {
		return $m[1];
	}
	return trim( (string) $request->get_header( 'x_fps_token' ) );
}

/**
 * IP-ul clientului (doar REMOTE_ADDR: antetele de proxy se pot falsifica).
 *
 * @return string
 */
function techstore_inventory_client_ip() {
	return isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
}

/**
 * IP-ul e în lista permisă? (listă goală = orice IP)
 *
 * @param string $ip    IP-ul.
 * @param string $allow Lista, separată prin virgulă, spațiu sau rând nou.
 * @return bool
 */
function techstore_inventory_ip_allowed( $ip, $allow ) {
	$list = array_filter( array_map( 'trim', preg_split( '/[\s,;]+/', (string) $allow ) ) );
	return ! $list || in_array( $ip, $list, true );
}

/**
 * Permisiunea pe rutele de inventar.
 *
 * @param WP_REST_Request $request Cererea.
 * @return true|WP_Error
 */
function techstore_inventory_permission( $request ) {
	$settings = techstore_inventory_settings();
	if ( empty( $settings['enabled'] ) || '' === $settings['hash'] ) {
		return new WP_Error( 'inventory_disabled', 'The inventory API is disabled.', array( 'status' => 403 ) );
	}
	$ip   = techstore_inventory_client_ip();
	$bank = 'techstore_inv_fail_' . md5( $ip );
	if ( (int) get_transient( $bank ) >= 20 ) {
		return new WP_Error( 'inventory_locked', 'Too many failed attempts. Try again in 10 minutes.', array( 'status' => 429 ) );
	}
	if ( ! techstore_inventory_ip_allowed( $ip, $settings['ips'] ) ) {
		return new WP_Error( 'inventory_ip', 'This IP address is not allowed.', array( 'status' => 403 ) );
	}
	$token = techstore_inventory_request_token( $request );
	if ( '' === $token || ! hash_equals( $settings['hash'], techstore_inventory_hash( $token ) ) ) {
		set_transient( $bank, (int) get_transient( $bank ) + 1, 10 * MINUTE_IN_SECONDS );
		return new WP_Error( 'inventory_auth', 'Missing or invalid token.', array( 'status' => 401 ) );
	}
	delete_transient( $bank );
	if ( time() - (int) $settings['last_used'] > 60 ) {
		$settings['last_used'] = time();
		update_option( TECHSTORE_INVENTORY_OPTION, $settings, false );
	}
	return true;
}

/**
 * Un produs, în formatul API-ului.
 *
 * @param WC_Product $product Produsul.
 * @return array<string, mixed>
 */
function techstore_inventory_item( $product ) {
	$meta = static function ( $key ) use ( $product ) {
		$value = $product->get_meta( $key );
		return is_numeric( $value ) ? (float) $value : ( '' === $value ? null : (string) $value );
	};
	$price = (float) $product->get_price();
	$info  = function_exists( 'techstore_product_margin_info' ) ? techstore_product_margin_info( $product ) : null;
	return array(
		'id'             => (int) $product->get_id(),
		'sku'            => (string) $product->get_sku(),
		'ean'            => (string) $product->get_meta( '_ts_ean' ),
		'name'           => $product->get_name(),
		'status'         => $product->get_status(),
		'stock_source'   => 'own' === $product->get_meta( '_ts_stock_source' ) ? 'own' : 'supplier',
		'manage_stock'   => (bool) $product->managing_stock(),
		'stock_quantity' => $product->managing_stock() ? (int) $product->get_stock_quantity() : null,
		'stock_status'   => $product->get_stock_status(),
		'regular_price'  => '' === $product->get_regular_price() ? null : (float) $product->get_regular_price(),
		'sale_price'     => '' === $product->get_sale_price() ? null : (float) $product->get_sale_price(),
		'price'          => $price > 0 ? $price : null,
		'cost_net'       => $meta( '_ts_cost_net' ),
		'stamp_net'      => $meta( '_ts_stamp_net' ),
		'packaging'      => $meta( '_ts_packaging' ),
		'transport'      => $meta( '_ts_transport' ),
		'market_ref'     => $meta( '_ts_market_ref' ),
		'supplier'       => (string) $product->get_meta( '_ts_supplier' ),
		'supplier_row'   => (string) $product->get_meta( '_ts_supplier_row' ),
		'cost_with_vat'  => $info ? $info['cost'] : null,
		'margin'         => $info ? round( $info['margin'], 4 ) : null,
		'modified'       => $product->get_date_modified() ? $product->get_date_modified()->date( 'c' ) : null,
		'url'            => get_permalink( $product->get_id() ),
	);
}

/**
 * Curăță și validează modificările cerute pentru un produs. Funcție pură (fără scriere).
 *
 * @param array $item Elementul din cerere.
 * @return array{changes:array<string,mixed>, errors:string[]}
 */
function techstore_inventory_clean_item( $item ) {
	$changes = array();
	$errors  = array();
	$number  = static function ( $value ) {
		if ( is_int( $value ) || is_float( $value ) ) {
			return (float) $value;
		}
		return is_string( $value ) && is_numeric( str_replace( ',', '.', trim( $value ) ) ) ? (float) str_replace( ',', '.', trim( $value ) ) : null;
	};

	if ( array_key_exists( 'stock_quantity', $item ) ) {
		if ( null === $item['stock_quantity'] ) {
			$changes['stock_quantity'] = null;
		} else {
			$n = $number( $item['stock_quantity'] );
			if ( null === $n || $n < 0 || $n > 1000000 || floor( $n ) !== $n ) {
				$errors[] = 'stock_quantity must be a whole number between 0 and 1000000, or null';
			} else {
				$changes['stock_quantity'] = (int) $n;
			}
		}
	}
	if ( array_key_exists( 'stock_status', $item ) ) {
		if ( in_array( $item['stock_status'], array( 'instock', 'outofstock', 'onbackorder' ), true ) ) {
			$changes['stock_status'] = $item['stock_status'];
		} else {
			$errors[] = 'stock_status must be instock, outofstock or onbackorder';
		}
	}
	if ( array_key_exists( 'stock_source', $item ) ) {
		if ( in_array( $item['stock_source'], array( 'own', 'supplier' ), true ) ) {
			$changes['stock_source'] = $item['stock_source'];
		} else {
			$errors[] = 'stock_source must be own or supplier';
		}
	}
	if ( array_key_exists( 'status', $item ) ) {
		if ( in_array( $item['status'], array( 'publish', 'draft' ), true ) ) {
			$changes['status'] = $item['status'];
		} else {
			$errors[] = 'status must be publish or draft';
		}
	}
	foreach ( array( 'regular_price', 'sale_price' ) as $key ) {
		if ( array_key_exists( $key, $item ) ) {
			if ( null === $item[ $key ] || '' === $item[ $key ] ) {
				if ( 'sale_price' === $key ) {
					$changes[ $key ] = '';
				} else {
					$errors[] = 'regular_price cannot be empty';
				}
				continue;
			}
			$n = $number( $item[ $key ] );
			if ( null === $n || $n < 0 || $n > 10000000 ) {
				$errors[] = $key . ' must be a number between 0 and 10000000';
			} else {
				$changes[ $key ] = (string) round( $n, 2 );
			}
		}
	}
	foreach ( array( 'cost_net', 'stamp_net', 'packaging', 'transport', 'market_ref' ) as $key ) {
		if ( array_key_exists( $key, $item ) ) {
			if ( null === $item[ $key ] || '' === $item[ $key ] ) {
				$changes[ $key ] = '';
				continue;
			}
			$n = $number( $item[ $key ] );
			if ( null === $n || $n < 0 || $n > 10000000 ) {
				$errors[] = $key . ' must be a number between 0 and 10000000';
			} else {
				$changes[ $key ] = (string) round( $n, 4 );
			}
		}
	}
	return array( 'changes' => $changes, 'errors' => $errors );
}

/**
 * Găsește produsul după id, SKU sau EAN.
 *
 * @param array $item Elementul din cerere.
 * @return WC_Product|null
 */
function techstore_inventory_find( $item ) {
	$id = 0;
	if ( ! empty( $item['id'] ) ) {
		$id = absint( $item['id'] );
	} elseif ( ! empty( $item['sku'] ) ) {
		$id = (int) wc_get_product_id_by_sku( sanitize_text_field( (string) $item['sku'] ) );
	} elseif ( ! empty( $item['ean'] ) ) {
		$found = get_posts(
			array(
				'post_type'      => 'product',
				'post_status'    => 'any',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_key'       => '_ts_ean', // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'     => preg_replace( '/\D/', '', (string) $item['ean'] ), // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		$id = $found ? (int) $found[0] : 0;
	}
	$product = $id ? wc_get_product( $id ) : null;
	return ( $product && in_array( $product->get_type(), array( 'simple', 'external' ), true ) ) ? $product : null;
}

/**
 * Aplică modificările pe produs.
 *
 * @param WC_Product $product Produsul.
 * @param array      $changes Modificări validate.
 */
function techstore_inventory_apply( $product, $changes ) {
	if ( array_key_exists( 'stock_quantity', $changes ) ) {
		if ( null === $changes['stock_quantity'] ) {
			$product->set_manage_stock( false );
		} else {
			$product->set_manage_stock( true );
			$product->set_stock_quantity( $changes['stock_quantity'] );
			$product->set_stock_status( $changes['stock_quantity'] > 0 ? 'instock' : 'outofstock' );
		}
	}
	if ( isset( $changes['stock_status'] ) && ( ! array_key_exists( 'stock_quantity', $changes ) || null === $changes['stock_quantity'] ) ) {
		$product->set_manage_stock( false );
		$product->set_stock_status( $changes['stock_status'] );
	}
	if ( isset( $changes['stock_source'] ) ) {
		$product->update_meta_data( '_ts_stock_source', $changes['stock_source'] );
	}
	if ( isset( $changes['status'] ) ) {
		$product->set_status( $changes['status'] );
	}
	if ( array_key_exists( 'regular_price', $changes ) ) {
		$product->set_regular_price( $changes['regular_price'] );
	}
	if ( array_key_exists( 'sale_price', $changes ) ) {
		$product->set_sale_price( $changes['sale_price'] );
	}
	$meta_keys = array( 'cost_net' => '_ts_cost_net', 'stamp_net' => '_ts_stamp_net', 'packaging' => '_ts_packaging', 'transport' => '_ts_transport', 'market_ref' => '_ts_market_ref' );
	foreach ( $meta_keys as $field => $meta ) {
		if ( array_key_exists( $field, $changes ) ) {
			'' === $changes[ $field ] ? $product->delete_meta_data( $meta ) : $product->update_meta_data( $meta, $changes[ $field ] );
		}
	}
	$product->save();
}

add_action( 'rest_api_init', 'techstore_inventory_routes' );
/**
 * Rutele API-ului.
 */
function techstore_inventory_routes() {
	register_rest_route(
		'techstore/v1',
		'/ping',
		array(
			'methods'             => 'GET',
			'permission_callback' => 'techstore_inventory_permission',
			'callback'            => static function () {
				$counts = function_exists( 'wp_count_posts' ) ? wp_count_posts( 'product' ) : null;
				return rest_ensure_response(
					array(
						'ok'          => true,
						'site'        => home_url(),
						'theme'       => defined( 'TECHSTORE_VERSION' ) ? TECHSTORE_VERSION : '',
						'woocommerce' => defined( 'WC_VERSION' ) ? WC_VERSION : null,
						'currency'    => function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : null,
						'products'    => $counts ? (int) $counts->publish : null,
						'time'        => gmdate( 'c' ),
					)
				);
			},
		)
	);

	register_rest_route(
		'techstore/v1',
		'/inventory',
		array(
			array(
				'methods'             => 'GET',
				'permission_callback' => 'techstore_inventory_permission',
				'callback'            => 'techstore_inventory_get',
				'args'                => array(
					'page'           => array( 'sanitize_callback' => 'absint' ),
					'per_page'       => array( 'sanitize_callback' => 'absint' ),
					'modified_after' => array( 'sanitize_callback' => 'sanitize_text_field' ),
					'sku'            => array( 'sanitize_callback' => 'sanitize_text_field' ),
				),
			),
			array(
				'methods'             => 'POST',
				'permission_callback' => 'techstore_inventory_permission',
				'callback'            => 'techstore_inventory_post',
			),
		)
	);
}

/**
 * GET /inventory.
 *
 * @param WP_REST_Request $request Cererea.
 * @return WP_REST_Response|WP_Error
 */
function techstore_inventory_get( $request ) {
	if ( ! function_exists( 'wc_get_products' ) ) {
		return new WP_Error( 'woocommerce_missing', 'WooCommerce is not active.', array( 'status' => 503 ) );
	}
	$per  = min( 200, max( 1, (int) $request->get_param( 'per_page' ) ?: 100 ) );
	$page = max( 1, (int) $request->get_param( 'page' ) );
	$args = array(
		'limit'    => $per,
		'page'     => $page,
		'paginate' => true,
		'orderby'  => 'ID',
		'order'    => 'ASC',
		'status'   => array( 'publish', 'draft', 'private' ),
		'type'     => array( 'simple', 'external' ),
	);
	$sku = (string) $request->get_param( 'sku' );
	if ( '' !== $sku ) {
		$args['sku'] = $sku;
	}
	$after = (string) $request->get_param( 'modified_after' );
	if ( '' !== $after && false !== strtotime( $after ) ) {
		$args['date_modified'] = '>' . strtotime( $after );
	}
	$result = wc_get_products( $args );
	$out    = rest_ensure_response( array_map( 'techstore_inventory_item', $result->products ) );
	$out->header( 'X-WP-Total', (int) $result->total );
	$out->header( 'X-WP-TotalPages', (int) $result->max_num_pages );
	return $out;
}

/**
 * POST /inventory.
 *
 * @param WP_REST_Request $request Cererea.
 * @return WP_REST_Response|WP_Error
 */
function techstore_inventory_post( $request ) {
	if ( ! function_exists( 'wc_get_product' ) ) {
		return new WP_Error( 'woocommerce_missing', 'WooCommerce is not active.', array( 'status' => 503 ) );
	}
	$body  = $request->get_json_params();
	$items = is_array( $body ) && isset( $body['items'] ) && is_array( $body['items'] ) ? $body['items'] : null;
	if ( null === $items || ! $items ) {
		return new WP_Error( 'inventory_bad_body', 'Send JSON like {"items":[{"sku":"ABC","stock_quantity":5}]}.', array( 'status' => 400 ) );
	}
	if ( count( $items ) > 200 ) {
		return new WP_Error( 'inventory_too_many', 'At most 200 items per request.', array( 'status' => 413 ) );
	}
	$results = array();
	$updated = 0;
	foreach ( $items as $i => $item ) {
		$key = is_array( $item ) ? ( $item['sku'] ?? $item['ean'] ?? $item['id'] ?? '' ) : '';
		if ( ! is_array( $item ) || '' === (string) $key ) {
			$results[] = array( 'index' => $i, 'key' => '', 'status' => 'error', 'message' => 'Each item needs id, sku or ean.' );
			continue;
		}
		$product = techstore_inventory_find( $item );
		if ( ! $product ) {
			$results[] = array( 'index' => $i, 'key' => (string) $key, 'status' => 'not_found', 'message' => 'No simple product with this id, sku or ean.' );
			continue;
		}
		$clean = techstore_inventory_clean_item( $item );
		if ( $clean['errors'] ) {
			$results[] = array( 'index' => $i, 'key' => (string) $key, 'status' => 'error', 'message' => implode( '; ', $clean['errors'] ) );
			continue;
		}
		if ( ! $clean['changes'] ) {
			$results[] = array( 'index' => $i, 'key' => (string) $key, 'id' => $product->get_id(), 'status' => 'unchanged', 'message' => 'Nothing to update.' );
			continue;
		}
		try {
			techstore_inventory_apply( $product, $clean['changes'] );
			++$updated;
			$results[] = array( 'index' => $i, 'key' => (string) $key, 'id' => $product->get_id(), 'status' => 'updated', 'changed' => array_keys( $clean['changes'] ) );
		} catch ( Exception $e ) {
			$results[] = array( 'index' => $i, 'key' => (string) $key, 'status' => 'error', 'message' => $e->getMessage() );
		}
	}
	return rest_ensure_response( array( 'updated' => $updated, 'results' => $results ) );
}
