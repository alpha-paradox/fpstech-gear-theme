<?php
/**
 * Footer cu informații: contact, categorii, pagini legale, protecția consumatorului.
 *
 * Apare deasupra footer-ului Blocksy (bara cu copyright). Linkurile din coloana
 * „Informații” vin din meniul cu locația „Tech Store – footer informații”
 * (Aspect → Meniuri), creat automat de Configurarea inițială.
 *
 * @package techstore
 */

defined( 'ABSPATH' ) || exit;

add_action( 'after_setup_theme', 'techstore_register_footer_menu', 30 );
/**
 * Locația de meniu pentru linkurile legale.
 */
function techstore_register_footer_menu() {
	register_nav_menus(
		array(
			'techstore_footer' => __( 'Tech Store – footer informații', 'techstore' ),
		)
	);
}

/**
 * Slug-urile paginilor legale, în ordinea din footer.
 *
 * @return string[]
 */
function techstore_footer_legal_slugs() {
	return array( 'termeni-si-conditii', 'politica-de-confidentialitate', 'politica-gdpr', 'politica-de-cookies', 'politica-de-retur', 'retragere-din-contract', 'politica-de-anulare', 'livrare-si-plata', 'garantie', 'despre-noi', 'contact' );
}

add_filter(
	'body_class',
	function ( $classes ) {
		// Rândul de copyright Blocksy dublează copyright-ul din footer-ul temei.
		if ( techstore_module_on( 'footer_info' ) && techstore_opt( 'hide_blocksy_copyright' ) ) {
			$classes[] = 'ts-hide-blocksy-copyright';
		}
		return $classes;
	}
);

add_action( 'blocksy:footer:before', 'techstore_render_footer_info' );
add_action(
	'wp_footer',
	function () {
		// Rezervă: dacă versiunea Blocksy nu are hook-ul de mai sus, afișăm footer-ul aici.
		if ( ! did_action( 'blocksy:footer:before' ) ) {
			techstore_render_footer_info();
		}
	},
	1
);

/**
 * Randează footer-ul cu informații.
 */
function techstore_render_footer_info() {
	static $done = false;
	if ( $done || ! techstore_module_on( 'footer_info' ) ) {
		return;
	}
	$done = true;

	$name  = (string) techstore_opt( 'company_name' );
	$phone = (string) techstore_opt( 'phone' );
	$email = (string) techstore_opt( 'email' );
	$about = (string) techstore_opt( 'footer_about' );
	?>
	<section class="ts-footer" aria-label="<?php esc_attr_e( 'Informații magazin', 'techstore' ); ?>">
		<div class="ts-footer__inner">
			<div class="ts-footer__col ts-footer__brand">
				<p class="ts-footer__name"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></p>
				<?php if ( $about ) : ?>
					<p class="ts-footer__about"><?php echo esc_html( $about ); ?></p>
				<?php endif; ?>
				<ul class="ts-footer__contact">
					<?php if ( $phone ) : ?>
						<li><a href="<?php echo esc_url( techstore_tel_url( $phone ) ); ?>"><?php echo techstore_icon( 'phone' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo esc_html( $phone ); ?></a></li>
					<?php endif; ?>
					<?php if ( $email ) : ?>
						<li><a href="<?php echo esc_url( 'mailto:' . $email ); ?>"><?php echo techstore_icon( 'mail' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo esc_html( $email ); ?></a></li>
					<?php endif; ?>
					<?php if ( techstore_opt( 'company_hours' ) ) : ?>
						<li><?php echo techstore_icon( 'clock' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo esc_html( (string) techstore_opt( 'company_hours' ) ); ?></li>
					<?php endif; ?>
				</ul>
			</div>

			<div class="ts-footer__col">
				<p class="ts-footer__title"><?php esc_html_e( 'Magazin', 'techstore' ); ?></p>
				<ul class="ts-footer__links">
					<?php techstore_footer_shop_links(); ?>
				</ul>
			</div>

			<?php
			$groups = techstore_footer_link_groups();
			$titles = array(
				'info'  => __( 'Informații', 'techstore' ),
				'legal' => __( 'Legal', 'techstore' ),
			);
			foreach ( $titles as $group => $title ) :
				if ( empty( $groups[ $group ] ) ) {
					continue;
				}
				?>
				<div class="ts-footer__col ts-footer__col--<?php echo esc_attr( $group ); ?>">
					<p class="ts-footer__title"><?php echo esc_html( $title ); ?></p>
					<ul class="ts-footer__links">
						<?php foreach ( $groups[ $group ] as $link ) : ?>
							<li><a href="<?php echo esc_url( $link['url'] ); ?>"<?php echo $link['external'] ? ' target="_blank" rel="noopener"' : ''; ?>><?php echo esc_html( $link['title'] ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endforeach; ?>

			<div class="ts-footer__col">
				<p class="ts-footer__title"><?php esc_html_e( 'Protecția consumatorului', 'techstore' ); ?></p>
				<?php techstore_footer_badges(); ?>
			</div>
		</div>

		<div class="ts-footer__legal">
			<p>
				&copy; <?php echo esc_html( wp_date( 'Y' ) ); ?> <?php echo esc_html( $name ? $name : get_bloginfo( 'name' ) ); ?>
				<?php if ( techstore_opt( 'company_cui' ) ) : ?>
					· <?php esc_html_e( 'CUI', 'techstore' ); ?> <?php echo esc_html( (string) techstore_opt( 'company_cui' ) ); ?>
				<?php endif; ?>
				<?php if ( techstore_opt( 'company_reg' ) ) : ?>
					· <?php echo esc_html( (string) techstore_opt( 'company_reg' ) ); ?>
				<?php endif; ?>
				<?php if ( techstore_opt( 'company_address' ) ) : ?>
					· <?php echo esc_html( (string) techstore_opt( 'company_address' ) ); ?>
				<?php endif; ?>
			</p>
		</div>
	</section>
	<?php
}

/**
 * Paginile de informații din footer (coloana „Informații”, în această ordine).
 * Restul paginilor din meniul „Footer – Informații” (termeni, politici, retur…) merg în coloana „Legal”.
 *
 * @return string[]
 */
function techstore_footer_info_slugs() {
	return array( 'contact', 'despre-noi', 'garantie', 'livrare-si-plata' );
}

/**
 * Linkurile din footer, împărțite în „Informații” și „Legal”.
 *
 * Sursa e meniul din locația „Tech Store – footer informații” (Aspect → Meniuri), în ordinea lui;
 * paginile din techstore_footer_info_slugs() trec la „Informații” (în ordinea de acolo), linkurile
 * personalizate (nu pagini) tot la „Informații”, iar restul paginilor la „Legal”.
 * Fără meniu: paginile publicate din techstore_footer_legal_slugs().
 *
 * @return array{info: array<int, array{url:string,title:string,external:bool}>, legal: array<int, array{url:string,title:string,external:bool}>}
 */
function techstore_footer_link_groups() {
	$info_slugs = techstore_footer_info_slugs();
	$info       = array();
	$legal      = array();
	$custom     = array();
	$home_host  = wp_parse_url( home_url(), PHP_URL_HOST );

	$add = function ( $slug, $link ) use ( $info_slugs, &$info, &$legal ) {
		$pos = array_search( $slug, $info_slugs, true );
		if ( false !== $pos ) {
			$info[ (int) $pos ] = $link;
		} else {
			$legal[] = $link;
		}
	};

	$locations = get_nav_menu_locations();
	$items     = ! empty( $locations['techstore_footer'] ) ? wp_get_nav_menu_items( (int) $locations['techstore_footer'] ) : false;
	if ( $items ) {
		foreach ( $items as $item ) {
			if ( ! empty( $item->menu_item_parent ) ) {
				continue; // Doar primul nivel.
			}
			$link = array(
				'url'      => (string) $item->url,
				'title'    => (string) apply_filters( 'the_title', $item->title, $item->ID ),
				'external' => '_blank' === $item->target || ( wp_parse_url( (string) $item->url, PHP_URL_HOST ) && wp_parse_url( (string) $item->url, PHP_URL_HOST ) !== $home_host ),
			);
			if ( 'post_type' === $item->type && 'page' === $item->object ) {
				$add( (string) get_post_field( 'post_name', (int) $item->object_id ), $link );
			} else {
				$custom[] = $link;
			}
		}
	} else {
		foreach ( techstore_footer_legal_slugs() as $slug ) {
			$page = get_page_by_path( $slug );
			if ( $page && 'publish' === $page->post_status ) {
				$add( $slug, array( 'url' => (string) get_permalink( $page ), 'title' => get_the_title( $page ), 'external' => false ) );
			}
		}
	}
	ksort( $info );
	return array(
		'info'  => array_merge( array_values( $info ), $custom ),
		'legal' => $legal,
	);
}

/**
 * Protecția consumatorului și plățile: pictograma ANPC SAL (Ordinul ANPC 449/2022, modificat prin
 * Ordinul 270/2026: pictograma oficială, link către reclamatiisal.anpc.ro), linkul de retragere din contract
 * și sigla NETOPIA. Imaginile oficiale se încarcă în Media și se setează în Tech Store → NETOPIA și ANPC.
 */
function techstore_footer_badges() {
	// Pictograma oficială ANPC (descărcată de pe anpc.ro/sal, inclusă în temă); o imagine din Media o poate înlocui.
	$sal_img  = (string) techstore_opt( 'anpc_sal_img' );
	$sal_img  = $sal_img ? $sal_img : TECHSTORE_URI . '/assets/img/anpc-sal.png';
	$sal_text = __( 'ANPC – Soluționarea alternativă a litigiilor', 'techstore' );
	?>
	<div class="ts-footer__badges">
		<a class="ts-sal ts-sal--img" href="https://reclamatiisal.anpc.ro" target="_blank" rel="noopener nofollow">
			<img src="<?php echo esc_url( $sal_img ); ?>" width="201" height="50" alt="<?php echo esc_attr( $sal_text ); ?>" loading="lazy" decoding="async">
		</a>
		<p class="ts-footer__minor">
			<a href="https://anpc.ro/sal/" target="_blank" rel="noopener nofollow"><?php esc_html_e( 'Ce este SAL?', 'techstore' ); ?></a>
			<?php
			$withdraw = function_exists( 'techstore_withdraw_page_url' ) && techstore_withdraw_on() ? techstore_withdraw_page_url() : '';
			if ( $withdraw ) :
				?>
				· <a href="<?php echo esc_url( $withdraw . '#retragere' ); ?>"><?php esc_html_e( 'Retrageți-vă din contract aici', 'techstore' ); ?></a>
			<?php endif; ?>
		</p>
	</div>
	<?php
	$badge = techstore_netopia_badge_src();
	$logo  = (string) techstore_opt( 'netopia_logo' );
	$logo  = $logo ? $logo : techstore_netopia_plugin_logo();
	if ( $badge ) :
		$size = false !== strpos( $badge, 'version=horizontal' ) ? array( 250, 50 ) : array( 100, 80 );
		?>
		<p class="ts-footer__title ts-footer__title--sub"><?php esc_html_e( 'Plăți securizate', 'techstore' ); ?></p>
		<div class="ts-footer__netopia ts-footer__netopia--badge">
			<iframe src="<?php echo esc_url( $badge ); ?>" title="NETOPIA Payments" width="<?php echo (int) $size[0]; ?>" height="<?php echo (int) $size[1]; ?>" loading="lazy" referrerpolicy="strict-origin-when-cross-origin" sandbox="allow-scripts allow-popups allow-popups-to-escape-sandbox"></iframe>
		</div>
		<?php
	elseif ( $logo ) :
		$link = (string) techstore_opt( 'netopia_link' );
		$img  = '<img src="' . esc_url( $logo ) . '" alt="' . esc_attr__( 'Plăți securizate prin NETOPIA Payments', 'techstore' ) . '" loading="lazy" decoding="async">';
		?>
		<p class="ts-footer__title ts-footer__title--sub"><?php esc_html_e( 'Plăți securizate', 'techstore' ); ?></p>
		<div class="ts-footer__netopia">
			<?php
			if ( $link ) {
				echo '<a href="' . esc_url( $link ) . '" target="_blank" rel="noopener nofollow">' . $img . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput -- construit cu esc_url/esc_attr mai sus.
			} else {
				echo $img; // phpcs:ignore WordPress.Security.EscapeOutput
			}
			?>
		</div>
	<?php endif; ?>
	<p class="ts-footer__pay"><?php echo techstore_icon( 'card' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php esc_html_e( 'Card, ramburs, transfer bancar', 'techstore' ); ?></p>
	<?php
}

/**
 * Normalizează insigna NETOPIA introdusă în setări: codul <iframe> de la NETOPIA, adresa lui sau doar
 * numărul secret. Rezultat: „secret=…&version=vertical|horizontal” sau șir gol.
 *
 * @param string $raw Ce a lipit proprietarul.
 * @return string
 */
function techstore_netopia_badge_normalize( $raw ) {
	$raw = html_entity_decode( trim( (string) $raw ), ENT_QUOTES, 'UTF-8' );
	if ( '' === $raw ) {
		return '';
	}
	$secret = '';
	if ( preg_match( '/(?:^|[?&;])secret=([A-Za-z0-9_-]{1,64})/', $raw, $m ) ) {
		$secret = $m[1];
	} elseif ( preg_match( '/^[A-Za-z0-9_-]{1,64}$/', $raw ) ) {
		$secret = $raw;
	}
	if ( '' === $secret ) {
		return '';
	}
	$version = preg_match( '/(?:^|[?&;])version=horizontal/', $raw ) ? 'horizontal' : 'vertical';
	return 'secret=' . $secret . '&version=' . $version;
}

/**
 * Adresa insignei NETOPIA (iframe mny.ro/npId.html) sau șir gol dacă nu e setată.
 * Culoarea trimisă este fundalul footer-ului (mereu închis), deci NETOPIA desenează sigla albă.
 *
 * @return string
 */
function techstore_netopia_badge_src() {
	$value = techstore_netopia_badge_normalize( (string) techstore_opt( 'netopia_badge' ) );
	if ( '' === $value ) {
		return '';
	}
	parse_str( $value, $args );
	return 'https://mny.ro/npId.html?' . http_build_query(
		array(
			'color'   => '#05080d', // = --ts-deep, fundalul footer-ului.
			'version' => $args['version'],
			'secret'  => $args['secret'],
		)
	);
}

/**
 * Sigla NETOPIA livrată de pluginul oficial „NETOPIA Payments” (img/netopiapayments.gif), dacă pluginul
 * e activ. Folosită în footer până când proprietarul pune sigla din contul NETOPIA (Identitate vizuală).
 *
 * @return string Adresa imaginii sau șir gol.
 */
function techstore_netopia_plugin_logo() {
	if ( ! defined( 'WP_PLUGIN_DIR' ) ) {
		return '';
	}
	$folder = 'netopia-payments-payment-gateway';
	$active = false;
	foreach ( (array) get_option( 'active_plugins', array() ) as $plugin ) {
		if ( 0 === strpos( (string) $plugin, $folder . '/' ) ) {
			$active = true;
			break;
		}
	}
	if ( ! $active || ! is_readable( WP_PLUGIN_DIR . '/' . $folder . '/img/netopiapayments.gif' ) ) {
		return '';
	}
	return plugins_url( $folder . '/img/netopiapayments.gif' );
}

/**
 * Linkurile din coloana „Magazin”: toate produsele, configuratorul, categoriile principale.
 */
function techstore_footer_shop_links() {
	if ( function_exists( 'wc_get_page_permalink' ) ) {
		echo '<li><a href="' . esc_url( wc_get_page_permalink( 'shop' ) ) . '">' . esc_html__( 'Toate produsele', 'techstore' ) . '</a></li>';
	}
	$configurator = get_page_by_path( 'configurator-pc' );
	if ( $configurator && 'publish' === $configurator->post_status ) {
		echo '<li><a href="' . esc_url( get_permalink( $configurator ) ) . '">' . esc_html__( 'Configurator PC', 'techstore' ) . '</a></li>';
	}
	if ( ! taxonomy_exists( 'product_cat' ) ) {
		return;
	}
	$terms = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'parent'     => 0,
			'hide_empty' => true,
			'number'     => 6,
			'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
		)
	);
	if ( is_wp_error( $terms ) ) {
		return;
	}
	foreach ( $terms as $term ) {
		echo '<li><a href="' . esc_url( get_term_link( $term ) ) . '">' . esc_html( techstore_t( $term->name ) ) . '</a></li>';
	}
}
