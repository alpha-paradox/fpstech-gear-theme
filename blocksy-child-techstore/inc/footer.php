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

			<div class="ts-footer__col">
				<p class="ts-footer__title"><?php esc_html_e( 'Informații', 'techstore' ); ?></p>
				<?php
				if ( has_nav_menu( 'techstore_footer' ) ) {
					wp_nav_menu(
						array(
							'theme_location' => 'techstore_footer',
							'container'      => false,
							'menu_class'     => 'ts-footer__links',
							'depth'          => 1,
							'fallback_cb'    => false,
						)
					);
				} else {
					echo '<ul class="ts-footer__links">';
					foreach ( techstore_footer_legal_slugs() as $slug ) {
						$page = get_page_by_path( $slug );
						if ( $page && 'publish' === $page->post_status ) {
							echo '<li><a href="' . esc_url( get_permalink( $page ) ) . '">' . esc_html( get_the_title( $page ) ) . '</a></li>';
						}
					}
					echo '</ul>';
				}
				?>
			</div>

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
 * Protecția consumatorului și plățile: pictograma ANPC SAL (Ordinul ANPC 449/2022, modificat prin
 * Ordinul 270/2026: 250 × 50 px, link către reclamatiisal.anpc.ro), linkul de retragere din contract
 * și sigla NETOPIA. Imaginile oficiale se încarcă în Media și se setează în Tech Store → NETOPIA și ANPC.
 */
function techstore_footer_badges() {
	$sal_img  = (string) techstore_opt( 'anpc_sal_img' );
	$sal_text = __( 'ANPC – Soluționarea alternativă a litigiilor', 'techstore' );
	?>
	<div class="ts-footer__badges">
		<a class="ts-sal<?php echo $sal_img ? ' ts-sal--img' : ''; ?>" href="https://reclamatiisal.anpc.ro/" target="_blank" rel="noopener nofollow"<?php echo $sal_img ? '' : ' aria-label="' . esc_attr( $sal_text ) . '"'; ?>>
			<?php if ( $sal_img ) : ?>
				<img src="<?php echo esc_url( $sal_img ); ?>" width="250" height="50" alt="<?php echo esc_attr( $sal_text ); ?>" loading="lazy" decoding="async">
			<?php else : ?>
				<strong>ANPC</strong><span><?php esc_html_e( 'Soluționarea alternativă a litigiilor (SAL)', 'techstore' ); ?></span>
			<?php endif; ?>
		</a>
		<p class="ts-footer__minor">
			<a href="https://anpc.ro/ce-este-sal/" target="_blank" rel="noopener nofollow"><?php esc_html_e( 'Ce este SAL?', 'techstore' ); ?></a>
			<?php
			$withdraw = function_exists( 'techstore_withdraw_page_url' ) && techstore_withdraw_on() ? techstore_withdraw_page_url() : '';
			if ( $withdraw ) :
				?>
				· <a href="<?php echo esc_url( $withdraw . '#retragere' ); ?>"><?php esc_html_e( 'Retrageți-vă din contract aici', 'techstore' ); ?></a>
			<?php endif; ?>
		</p>
	</div>
	<?php
	$logo = (string) techstore_opt( 'netopia_logo' );
	if ( $logo ) :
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
