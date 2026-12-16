<?php
/**
 * Filtre automate pentru magazin și categorii (fără widget-uri).
 *
 * Folosesc parametrii nativi WooCommerce:
 *   filter_{atribut}=val1,val2 & query_type_{atribut}=or   (atribute, OR în cadrul aceluiași atribut)
 *   min_price / max_price                                   (preț)
 * plus doi parametri ai temei:
 *   ts_stock=own|supplier                                   (sursa stocului, meta _ts_stock_source)
 *   ts_sale=1                                               (doar produse la reducere)
 *   ts_instock=1                                            (doar produse în stoc, fără cele epuizate)
 *
 * Numărul de produse pentru fiecare valoare e calculat cu același motor ca
 * widget-ul WooCommerce „Filter by attribute”, deci ține cont de filtrele deja alese.
 *
 * @package techstore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Filtrele sunt active pe pagina curentă?
 *
 * @return bool
 */
function techstore_filters_active_here() {
	return techstore_module_on( 'auto_filters' ) && ( is_shop() || is_product_taxonomy() ) && ! is_search();
}

/**
 * Atributele folosite ca filtre, în ordinea din setări.
 *
 * @return array<int, array{taxonomy:string, slug:string, label:string}>
 */
function techstore_filter_attributes() {
	$all = array();
	foreach ( wc_get_attribute_taxonomies() as $attr ) {
		$all[ $attr->attribute_name ] = array(
			'taxonomy' => wc_attribute_taxonomy_name( $attr->attribute_name ),
			'slug'     => $attr->attribute_name,
			'label'    => techstore_t( $attr->attribute_label ),
		);
	}

	$wanted = array_filter( array_map( 'sanitize_title', array_map( 'trim', explode( ',', (string) techstore_opt( 'filter_attributes' ) ) ) ) );
	if ( ! $wanted ) {
		return array_values( $all );
	}
	$list = array();
	foreach ( $wanted as $slug ) {
		if ( isset( $all[ $slug ] ) && taxonomy_exists( $all[ $slug ]['taxonomy'] ) ) {
			$list[] = $all[ $slug ];
		}
	}
	return $list;
}

/**
 * URL-ul curent al listei de produse, fără paginare.
 *
 * @return string
 */
function techstore_filters_base_url() {
	$uri = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$url = home_url( $uri );
	$url = preg_replace( '#/page/\d+/?#', '/', $url );
	return remove_query_arg( array( 'paged', 'product-page' ), $url );
}

/**
 * Numărul de produse pentru fiecare valoare a unui atribut, în contextul filtrelor curente.
 *
 * @param int[]  $term_ids Termeni.
 * @param string $taxonomy Taxonomie.
 * @return array<int, int>|null Null dacă motorul WooCommerce nu e disponibil.
 */
function techstore_filter_counts( $term_ids, $taxonomy ) {
	if ( ! $term_ids || ! function_exists( 'wc_get_container' ) ) {
		return null;
	}
	try {
		$filterer = wc_get_container()->get( \Automattic\WooCommerce\Internal\ProductAttributesLookup\Filterer::class );
		return array_map( 'intval', (array) $filterer->get_filtered_term_product_counts( $term_ids, $taxonomy, 'or' ) );
	} catch ( \Throwable $e ) {
		return null;
	}
}

/**
 * Prețul minim și maxim din categoria curentă (pentru indicațiile din câmpuri).
 *
 * @return array{0:float,1:float}|null
 */
function techstore_filter_price_range() {
	global $wpdb;
	$where = '';
	if ( is_product_taxonomy() ) {
		$term = get_queried_object();
		if ( $term instanceof WP_Term ) {
			$ids   = array_merge( array( (int) $term->term_taxonomy_id ), array_map( 'intval', get_terms( array( 'taxonomy' => $term->taxonomy, 'child_of' => $term->term_id, 'fields' => 'tt_ids', 'hide_empty' => false ) ) ) );
			$where = ' AND lookup.product_id IN (SELECT object_id FROM ' . $wpdb->term_relationships . ' WHERE term_taxonomy_id IN (' . implode( ',', array_map( 'intval', $ids ) ) . '))';
		}
	}
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared -- ID-uri întregi, fără date de la utilizator.
	$row = $wpdb->get_row( "SELECT MIN(lookup.min_price) AS lo, MAX(lookup.max_price) AS hi FROM {$wpdb->wc_product_meta_lookup} lookup INNER JOIN {$wpdb->posts} p ON p.ID = lookup.product_id WHERE p.post_status = 'publish' AND p.post_type = 'product'{$where}" );
	if ( ! $row || null === $row->hi ) {
		return null;
	}
	return array( floor( (float) $row->lo ), ceil( (float) $row->hi ) );
}

/**
 * Categoriile pentru filtrul „Categorie”: pe magazin toate (cu subcategoriile indentate), pe o
 * categorie cu subcategorii acestea, pe o categorie fără subcategorii cele „surori”.
 *
 * @return array<int, array{label:string, url:string, on:bool, count:?int, follow:bool}>
 */
function techstore_filter_category_options() {
	if ( ! taxonomy_exists( 'product_cat' ) ) {
		return array();
	}
	$args    = array(
		'taxonomy'   => 'product_cat',
		'hide_empty' => true,
		'orderby'    => 'name',
		'exclude'    => array_filter( array( (int) get_option( 'default_product_cat' ) ) ),
	);
	$current = is_product_category() ? get_queried_object() : null;
	$rows    = array(); // Perechi [termen, adâncime].

	if ( $current instanceof WP_Term ) {
		$terms = get_terms( array_merge( $args, array( 'parent' => $current->term_id ) ) );
		if ( is_wp_error( $terms ) || ! $terms ) {
			$terms = get_terms( array_merge( $args, array( 'parent' => (int) $current->parent ) ) );
		}
		foreach ( is_wp_error( $terms ) ? array() : $terms as $term ) {
			$rows[] = array( $term, 0 );
		}
	} else {
		$top = get_terms( array_merge( $args, array( 'parent' => 0 ) ) );
		foreach ( is_wp_error( $top ) ? array() : $top as $term ) {
			$rows[] = array( $term, 0 );
			$kids   = get_terms( array_merge( $args, array( 'parent' => $term->term_id ) ) );
			foreach ( is_wp_error( $kids ) ? array() : $kids as $kid ) {
				$rows[] = array( $kid, 1 );
			}
		}
	}

	$options = array();
	foreach ( array_slice( $rows, 0, 40 ) as $row ) {
		list( $term, $depth ) = $row;
		$link = get_term_link( $term );
		if ( is_wp_error( $link ) ) {
			continue;
		}
		$count     = get_term_meta( $term->term_id, 'product_count_product_cat', true );
		$options[] = array(
			'label'  => ( $depth ? '– ' : '' ) . techstore_t( $term->name ),
			'url'    => (string) $link,
			'on'     => $current instanceof WP_Term && (int) $current->term_id === (int) $term->term_id,
			'count'  => '' === $count || null === $count ? (int) $term->count : (int) $count,
			'follow' => true,
		);
	}
	return $options;
}

/* -------------------------------------------------------------------------
 * Interogarea: disponibilitate și reduceri
 * ---------------------------------------------------------------------- */

add_action( 'woocommerce_product_query', 'techstore_filters_query' );
/**
 * Aplică ts_stock și ts_sale pe lista de produse.
 *
 * @param WP_Query $query Interogarea principală a produselor.
 */
function techstore_filters_query( $query ) {
	if ( ! techstore_module_on( 'auto_filters' ) ) {
		return;
	}
	$stock = isset( $_GET['ts_stock'] ) ? sanitize_key( wp_unslash( $_GET['ts_stock'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	if ( in_array( $stock, array( 'own', 'supplier' ), true ) ) {
		$meta = (array) $query->get( 'meta_query' );
		if ( 'own' === $stock ) {
			// „Automat” (fără sursă setată) se afișează ca „În stoc”, deci intră la „În stoc”, nu la furnizor.
			$meta[] = array(
				'relation' => 'OR',
				array( 'key' => '_ts_stock_source', 'value' => 'own' ),
				array( 'key' => '_ts_stock_source', 'compare' => 'NOT EXISTS' ),
				array( 'key' => '_ts_stock_source', 'value' => '' ),
			);
		} else {
			$meta[] = array( 'key' => '_ts_stock_source', 'value' => 'supplier' );
		}
		$query->set( 'meta_query', $meta );
	}
	if ( ! empty( $_GET['ts_instock'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		$meta   = array_filter( (array) $query->get( 'meta_query' ) );
		$meta[] = array( 'key' => '_stock_status', 'value' => 'instock' );
		$query->set( 'meta_query', $meta );
	}
	if ( ! empty( $_GET['ts_sale'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		$ids     = array_map( 'intval', wc_get_product_ids_on_sale() );
		$current = (array) $query->get( 'post__in' );
		$ids     = $current ? array_values( array_intersect( $current, $ids ) ) : $ids;
		$query->set( 'post__in', $ids ? $ids : array( 0 ) );
	}
}

/* -------------------------------------------------------------------------
 * Afișarea
 * ---------------------------------------------------------------------- */

add_action( 'woocommerce_before_shop_loop', 'techstore_render_filters', 5 );
add_action( 'woocommerce_no_products_found', 'techstore_render_filters', 5 );

add_filter(
	'body_class',
	function ( $classes ) {
		if ( function_exists( 'is_shop' ) && techstore_filters_active_here() ) {
			$classes[] = 'ts-has-filters';
			if ( techstore_opt( 'hide_blocksy_filter' ) ) {
				$classes[] = 'ts-hide-blocksy-filter';
			}
		}
		return $classes;
	}
);

/**
 * Bara de filtre.
 */
function techstore_render_filters() {
	static $done = false;
	if ( $done || ! techstore_filters_active_here() ) {
		return;
	}
	$done = true;

	$base         = techstore_filters_base_url();
	$chosen       = class_exists( 'WC_Query' ) ? WC_Query::get_layered_nav_chosen_attributes() : array();
	$attr_groups  = array(); // Atributele (producător, socket…).
	$other_groups = array(); // Disponibilitate, reduceri: la vedere înaintea atributelor.
	$chips        = array();
	$n_total      = 0;
	$found        = isset( $GLOBALS['wp_query'] ) ? (int) $GLOBALS['wp_query']->found_posts : 0;

	// Atribute.
	foreach ( techstore_filter_attributes() as $attr ) {
		$terms = get_terms( array( 'taxonomy' => $attr['taxonomy'], 'hide_empty' => true ) );
		if ( is_wp_error( $terms ) || ! $terms ) {
			continue;
		}
		$selected = $chosen[ $attr['taxonomy'] ]['terms'] ?? array();
		$counts   = techstore_filter_counts( wp_list_pluck( $terms, 'term_id' ), $attr['taxonomy'] );
		$options  = array();

		foreach ( $terms as $term ) {
			$is_on = in_array( $term->slug, $selected, true );
			$count = null === $counts ? null : (int) ( $counts[ $term->term_id ] ?? 0 );
			if ( ! $is_on && 0 === $count ) {
				continue;
			}
			$next = $is_on ? array_values( array_diff( $selected, array( $term->slug ) ) ) : array_merge( $selected, array( $term->slug ) );
			$url  = $next
				? add_query_arg( array( 'filter_' . $attr['slug'] => implode( ',', $next ), 'query_type_' . $attr['slug'] => 'or' ), $base )
				: remove_query_arg( array( 'filter_' . $attr['slug'], 'query_type_' . $attr['slug'] ), $base );

			$options[] = array( 'label' => $term->name, 'url' => $url, 'on' => $is_on, 'count' => $count );
			if ( $is_on ) {
				$chips[] = array( 'label' => $attr['label'] . ': ' . $term->name, 'url' => $url );
			}
		}
		if ( ! $options ) {
			continue;
		}

		// Un filtru care nu restrânge nimic (o singură valoare, prezentă la toate produsele) doar ocupă loc.
		if (
			! $selected && 1 === count( $options ) && null !== $options[0]['count']
			&& $found > 0 && $options[0]['count'] >= $found
		) {
			continue;
		}

		$attr_groups[] = array( 'label' => $attr['label'], 'options' => $options, 'active' => count( $selected ) );
		$n_total      += count( $selected );
	}

	// Disponibilitate.
	if ( techstore_opt( 'filter_stock' ) ) {
		$stock   = isset( $_GET['ts_stock'] ) ? sanitize_key( wp_unslash( $_GET['ts_stock'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$labels  = array(
			'own'      => (string) techstore_opt( 'own_stock_label' ) . ' (' . __( 'livrare rapidă', 'techstore' ) . ')',
			'supplier' => (string) techstore_opt( 'supplier_label' ),
		);
		$options = array();
		foreach ( $labels as $value => $label ) {
			$is_on     = $stock === $value;
			$url       = $is_on ? remove_query_arg( 'ts_stock', $base ) : add_query_arg( 'ts_stock', $value, $base );
			$options[] = array( 'label' => $label, 'url' => $url, 'on' => $is_on, 'count' => null, 'radio' => true );
			if ( $is_on ) {
				$chips[] = array( 'label' => $label, 'url' => $url );
				++$n_total;
			}
		}
		$in_on     = ! empty( $_GET['ts_instock'] ); // phpcs:ignore WordPress.Security.NonceVerification
		$in_url    = $in_on ? remove_query_arg( 'ts_instock', $base ) : add_query_arg( 'ts_instock', '1', $base );
		$options[] = array( 'label' => __( 'Doar produse în stoc', 'techstore' ), 'url' => $in_url, 'on' => $in_on, 'count' => null );
		if ( $in_on ) {
			$chips[] = array( 'label' => __( 'Doar produse în stoc', 'techstore' ), 'url' => $in_url );
			++$n_total;
		}
		$other_groups[] = array( 'label' => __( 'Disponibilitate', 'techstore' ), 'options' => $options, 'active' => ( $stock ? 1 : 0 ) + ( $in_on ? 1 : 0 ) );
	}

	// Reduceri.
	if ( techstore_opt( 'filter_sale' ) && wc_get_product_ids_on_sale() ) {
		$is_on    = ! empty( $_GET['ts_sale'] ); // phpcs:ignore WordPress.Security.NonceVerification
		$url      = $is_on ? remove_query_arg( 'ts_sale', $base ) : add_query_arg( 'ts_sale', '1', $base );
		$other_groups[] = array( 'label' => __( 'Reduceri', 'techstore' ), 'options' => array( array( 'label' => __( 'Doar produse la reducere', 'techstore' ), 'url' => $url, 'on' => $is_on, 'count' => null ) ), 'active' => $is_on ? 1 : 0 );
		if ( $is_on ) {
			$chips[] = array( 'label' => __( 'La reducere', 'techstore' ), 'url' => $url );
			++$n_total;
		}
	}

	// Preț.
	$price_html = '';
	if ( techstore_opt( 'filter_price' ) ) {
		$min   = isset( $_GET['min_price'] ) ? wc_clean( wp_unslash( $_GET['min_price'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$max   = isset( $_GET['max_price'] ) ? wc_clean( wp_unslash( $_GET['max_price'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$range = techstore_filter_price_range();
		if ( $range || $min || $max ) {
			$hidden = '';
			foreach ( $_GET as $key => $value ) { // phpcs:ignore WordPress.Security.NonceVerification
				if ( in_array( $key, array( 'min_price', 'max_price', 'paged' ), true ) || is_array( $value ) ) {
					continue;
				}
				$hidden .= '<input type="hidden" name="' . esc_attr( sanitize_key( $key ) ) . '" value="' . esc_attr( wc_clean( wp_unslash( $value ) ) ) . '">';
			}
			$action     = strtok( $base, '?' );
			$price_html = '<form class="ts-fprice" method="get" action="' . esc_url( $action ) . '">' . $hidden
				. '<label><span>' . esc_html__( 'De la', 'techstore' ) . '</span><input type="number" inputmode="numeric" min="0" step="1" name="min_price" value="' . esc_attr( $min ) . '" placeholder="' . esc_attr( $range ? (string) $range[0] : '0' ) . '"></label>'
				. '<label><span>' . esc_html__( 'Până la', 'techstore' ) . '</span><input type="number" inputmode="numeric" min="0" step="1" name="max_price" value="' . esc_attr( $max ) . '" placeholder="' . esc_attr( $range ? (string) $range[1] : '' ) . '"></label>'
				. '<button type="submit" class="ts-fprice__go">' . esc_html__( 'Aplică', 'techstore' ) . '</button></form>';
			if ( '' !== $min || '' !== $max ) {
				$label   = __( 'Preț', 'techstore' ) . ': ' . ( '' !== $min ? wp_strip_all_tags( wc_price( (float) $min ) ) : '0' ) . ' – ' . ( '' !== $max ? wp_strip_all_tags( wc_price( (float) $max ) ) : '∞' );
				$chips[] = array( 'label' => $label, 'url' => remove_query_arg( array( 'min_price', 'max_price' ), $base ) );
				++$n_total;
			}
		}
	}

	// Categoria: mai întâi, ca să se poată trece ușor de la o categorie la alta.
	$category_options = techstore_opt( 'filter_category' ) ? techstore_filter_category_options() : array();
	if ( count( $category_options ) > 1 ) {
		array_unshift( $other_groups, array( 'label' => __( 'Categorie', 'techstore' ), 'options' => $category_options, 'active' => 0 ) );
	}

	// Ordinea: categorie, disponibilitate, reduceri, apoi atributele din setări.
	$groups = array_merge( $other_groups, $attr_groups );

	if ( ! $groups && ! $price_html ) {
		return;
	}

	$clear_keys = array( 'min_price', 'max_price', 'ts_stock', 'ts_sale', 'ts_instock' );
	foreach ( techstore_filter_attributes() as $attr ) {
		$clear_keys[] = 'filter_' . $attr['slug'];
		$clear_keys[] = 'query_type_' . $attr['slug'];
	}
	$clear_url = remove_query_arg( $clear_keys, $base );
	?>
	<div class="ts-filters" data-ts-filters>
		<button type="button" class="ts-filters__open" data-ts-filters-open aria-expanded="false">
			<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M7 12h10M10 18h4"/></svg>
			<?php esc_html_e( 'Filtre', 'techstore' ); ?>
			<?php if ( $n_total ) : ?><span class="ts-filters__badge"><?php echo (int) $n_total; ?></span><?php endif; ?>
		</button>

		<div class="ts-filters__panel" data-ts-filters-panel>
			<div class="ts-filters__head">
				<span><?php esc_html_e( 'Filtre', 'techstore' ); ?></span>
				<button type="button" class="ts-filters__close" data-ts-filters-close aria-label="<?php esc_attr_e( 'Închide filtrele', 'techstore' ); ?>">×</button>
			</div>
			<div class="ts-filters__groups">
				<?php if ( $price_html ) : ?>
					<details class="ts-fgroup<?php echo ( isset( $_GET['min_price'] ) || isset( $_GET['max_price'] ) ) ? ' is-active' : ''; // phpcs:ignore WordPress.Security.NonceVerification ?>">
						<summary><?php esc_html_e( 'Preț', 'techstore' ); ?></summary>
						<div class="ts-fgroup__panel"><?php echo $price_html; // phpcs:ignore WordPress.Security.EscapeOutput -- construit și escapat mai sus. ?></div>
					</details>
				<?php endif; ?>
				<?php foreach ( $groups as $group ) : ?>
					<details class="ts-fgroup<?php echo $group['active'] ? ' is-active' : ''; ?>">
						<summary>
							<?php echo esc_html( $group['label'] ); ?>
							<?php if ( $group['active'] ) : ?><span class="ts-fgroup__n"><?php echo (int) $group['active']; ?></span><?php endif; ?>
						</summary>
						<div class="ts-fgroup__panel">
							<ul class="ts-fopts">
								<?php foreach ( $group['options'] as $opt ) : ?>
									<li>
										<a class="ts-fopt<?php echo $opt['on'] ? ' is-on' : ''; ?><?php echo ! empty( $opt['radio'] ) ? ' is-radio' : ''; ?>" href="<?php echo esc_url( $opt['url'] ); ?>"<?php echo empty( $opt['follow'] ) ? ' rel="nofollow"' : ''; ?>>
											<span class="ts-fopt__box" aria-hidden="true"></span>
											<span class="ts-fopt__label"><?php echo esc_html( $opt['label'] ); ?></span>
											<?php if ( null !== $opt['count'] ) : ?><span class="ts-fopt__count"><?php echo (int) $opt['count']; ?></span><?php endif; ?>
										</a>
									</li>
								<?php endforeach; ?>
							</ul>
						</div>
					</details>
				<?php endforeach; ?>
			</div>
			<div class="ts-filters__foot">
				<?php if ( $n_total ) : ?>
					<a class="ts-filters__clear" href="<?php echo esc_url( $clear_url ); ?>"><?php esc_html_e( 'Șterge filtrele', 'techstore' ); ?></a>
				<?php endif; ?>
				<button type="button" class="ts-filters__apply" data-ts-filters-close><?php esc_html_e( 'Vezi produsele', 'techstore' ); ?></button>
			</div>
		</div>
		<div class="ts-filters__backdrop" data-ts-filters-close></div>

		<?php if ( $chips ) : ?>
			<div class="ts-filters__chips">
				<?php foreach ( $chips as $chip ) : ?>
					<a class="ts-chip" href="<?php echo esc_url( $chip['url'] ); ?>" rel="nofollow"><?php echo esc_html( $chip['label'] ); ?><span aria-hidden="true">×</span></a>
				<?php endforeach; ?>
				<a class="ts-chip ts-chip--clear" href="<?php echo esc_url( $clear_url ); ?>" rel="nofollow"><?php esc_html_e( 'Șterge tot', 'techstore' ); ?></a>
			</div>
		<?php endif; ?>
	</div>
	<?php
}
