<?php
/**
 * Secțiunea „FPS Brands”: 4 carduri cu linkuri către celelalte site-uri / proiecte
 * și un panou de service (hardware și software, console și laptopuri).
 *
 * Tot conținutul se editează din Tech Store → Setări → FPS Brands, fără HTML.
 * Secțiunea se inserează în pagină cu shortcode-ul [techstore_brands]
 * (pattern-ul „FPS Brands”) și se poate muta oriunde.
 *
 * @package techstore
 */

defined( 'ABSPATH' ) || exit;

/** Numărul de carduri. */
const TECHSTORE_BRAND_CARDS = 4;

/**
 * Adresa unui card: gol, link relativ („/contact/”) sau adresă completă.
 *
 * @param string $url Valoarea din setări.
 * @return string URL sigur sau șir gol.
 */
function techstore_brand_url( $url ) {
	$url = trim( (string) $url );
	if ( '' === $url ) {
		return '';
	}
	if ( '/' === $url[0] && ( ! isset( $url[1] ) || '/' !== $url[1] ) ) {
		return home_url( $url );
	}
	// Scheme permise: http(s), mailto, tel. Orice altă schemă (javascript:, data: …) se respinge.
	if ( preg_match( '#^([a-z][a-z0-9+.\-]*):#i', $url, $scheme ) ) {
		if ( ! in_array( strtolower( $scheme[1] ), array( 'http', 'https', 'mailto', 'tel' ), true ) ) {
			return '';
		}
	} else {
		$url = 'https://' . $url;
	}
	return esc_url_raw( $url );
}

/**
 * Linkul duce în afara acestui site?
 *
 * @param string $url URL complet.
 * @return bool
 */
function techstore_brand_is_external( $url ) {
	$host = wp_parse_url( $url, PHP_URL_HOST );
	$home = wp_parse_url( home_url(), PHP_URL_HOST );
	return $host && $home && strtolower( (string) $host ) !== strtolower( (string) $home );
}

/**
 * Cardurile configurate (cele fără titlu nu se afișează).
 *
 * @return array<int, array{icon:string,title:string,text:string,url:string,cta:string}>
 */
function techstore_brand_cards() {
	$cards = array();
	for ( $i = 1; $i <= TECHSTORE_BRAND_CARDS; $i++ ) {
		$title = trim( (string) techstore_opt( "brand{$i}_title" ) );
		if ( '' === $title ) {
			continue;
		}
		$cards[] = array(
			'icon'  => (string) techstore_opt( "brand{$i}_icon" ),
			'title' => $title,
			'text'  => trim( (string) techstore_opt( "brand{$i}_text" ) ),
			'url'   => techstore_brand_url( (string) techstore_opt( "brand{$i}_url" ) ),
			'cta'   => trim( (string) techstore_opt( "brand{$i}_cta" ) ),
		);
	}
	return apply_filters( 'techstore_brand_cards', $cards );
}

/**
 * Markup-ul secțiunii.
 *
 * @return string
 */
function techstore_brands_html() {
	if ( ! techstore_module_on( 'brands_enabled' ) ) {
		return '';
	}

	$cards        = techstore_brand_cards();
	$service_url  = techstore_brand_url( (string) techstore_opt( 'service_url' ) );
	$service_head = trim( (string) techstore_opt( 'service_title' ) );
	$chips        = array_filter( array_map( 'trim', explode( ',', (string) techstore_opt( 'service_chips' ) ) ) );

	ob_start();
	?>
	<section class="ts-brands" aria-labelledby="ts-brands-title">
		<p class="ts-eyebrow"><?php echo esc_html( (string) techstore_opt( 'brands_eyebrow' ) ); ?></p>
		<h2 class="ts-section__title" id="ts-brands-title"><?php echo esc_html( (string) techstore_opt( 'brands_title' ) ); ?></h2>
		<?php if ( techstore_opt( 'brands_lead' ) ) : ?>
			<p class="ts-brands__lead"><?php echo esc_html( (string) techstore_opt( 'brands_lead' ) ); ?></p>
		<?php endif; ?>

		<?php if ( $cards ) : ?>
			<div class="ts-brands__grid">
				<?php
				foreach ( $cards as $card ) :
					$tag   = $card['url'] ? 'a' : 'div';
					$attrs = '';
					if ( $card['url'] ) {
						$attrs = ' href="' . esc_url( $card['url'] ) . '"';
						if ( techstore_brand_is_external( $card['url'] ) ) {
							$attrs .= ' target="_blank" rel="noopener"';
						}
					}
					$cta = $card['url'] ? $card['cta'] : __( 'În curând', 'techstore' );
					?>
					<<?php echo $tag; // phpcs:ignore WordPress.Security.EscapeOutput -- valoare fixă: a sau div. ?> class="ts-brand<?php echo $card['url'] ? '' : ' is-soon'; ?>"<?php echo $attrs; // phpcs:ignore WordPress.Security.EscapeOutput -- construit și escapat mai sus. ?>>
						<span class="ts-brand__icon"><?php echo techstore_icon( $card['icon'] ? $card['icon'] : 'globe' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
						<span class="ts-brand__name"><?php echo esc_html( $card['title'] ); ?></span>
						<?php if ( $card['text'] ) : ?>
							<span class="ts-brand__text"><?php echo esc_html( $card['text'] ); ?></span>
						<?php endif; ?>
						<?php if ( $cta ) : ?>
							<span class="ts-brand__cta"><?php echo esc_html( $cta ); ?><?php echo $card['url'] ? techstore_icon( 'arrow' ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
						<?php endif; ?>
					</<?php echo $tag; // phpcs:ignore WordPress.Security.EscapeOutput ?>>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<?php if ( $service_head ) : ?>
			<div class="ts-brands__service">
				<span class="ts-brands__service-icon"><?php echo techstore_icon( 'wrench' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
				<div class="ts-brands__service-body">
					<h3><?php echo esc_html( $service_head ); ?></h3>
					<?php if ( techstore_opt( 'service_text' ) ) : ?>
						<p><?php echo esc_html( (string) techstore_opt( 'service_text' ) ); ?></p>
					<?php endif; ?>
					<?php if ( $chips ) : ?>
						<ul class="ts-brands__chips">
							<?php foreach ( $chips as $chip ) : ?>
								<li><?php echo esc_html( $chip ); ?></li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</div>
				<?php if ( $service_url && techstore_opt( 'service_cta' ) ) : ?>
					<a class="ts-btn ts-btn--primary" href="<?php echo esc_url( $service_url ); ?>"<?php echo techstore_brand_is_external( $service_url ) ? ' target="_blank" rel="noopener"' : ''; ?>><?php echo esc_html( (string) techstore_opt( 'service_cta' ) ); ?></a>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	</section>
	<?php
	return (string) ob_get_clean();
}

add_shortcode( 'techstore_brands', 'techstore_brands_html' );

add_filter( 'the_content', 'techstore_home_service_wording', 20 );
/**
 * Pagina principală veche spunea „Asamblare & service”. Service-ul are acum propria
 * secțiune (FPS Brands), deci eticheta bannerului de asamblare rămâne doar „Asamblare PC”.
 * Funcționează și înainte ca pagina să fie actualizată din editor.
 *
 * @param string $content Conținutul paginii.
 * @return string
 */
function techstore_home_service_wording( $content ) {
	if ( ! is_front_page() || ! in_the_loop() || techstore_opt( 'safe_mode' ) ) {
		return $content;
	}
	return str_replace( array( 'Asamblare &amp; service', 'Asamblare &#038; service', 'Asamblare & service' ), 'Asamblare PC', $content );
}
