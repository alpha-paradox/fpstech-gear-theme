<?php
/**
 * Bara de sus (contact) și butonul flotant WhatsApp.
 *
 * Headerul principal (logo, meniu, căutare, coș, cont) se construiește din
 * Blocksy → Customizer → Header Builder; aici adăugăm doar ce nu are Blocksy.
 * Setările sunt în Tech Store → Contact și header.
 *
 * @package techstore
 */

defined( 'ABSPATH' ) || exit;

add_action( 'wp_body_open', 'techstore_utility_bar', 5 );
/**
 * Bara subțire de deasupra headerului: mesaj + telefon + email.
 */
function techstore_utility_bar() {
	if ( ! techstore_module_on( 'utility_bar' ) ) {
		return;
	}
	$text  = (string) techstore_opt( 'utility_text' );
	$phone = (string) techstore_opt( 'phone' );
	$email = (string) techstore_opt( 'email' );
	$has_switch = techstore_opt( 'lang_switcher' ) && techstore_i18n_active();
	?>
	<div class="ts-utility<?php echo ( $phone || $email || $has_switch ) ? '' : ' ts-utility--no-links'; ?>" role="region" aria-label="<?php esc_attr_e( 'Informații de contact', 'techstore' ); ?>">
		<div class="ts-utility__inner">
			<?php if ( $text ) : ?>
				<p class="ts-utility__status"><i aria-hidden="true"></i><?php echo esc_html( $text ); ?></p>
			<?php endif; ?>
			<div class="ts-utility__links">
				<?php if ( $phone ) : ?>
					<a href="<?php echo esc_url( techstore_tel_url( $phone ) ); ?>"><?php echo techstore_icon( 'phone' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php echo esc_html( $phone ); ?></span></a>
				<?php endif; ?>
				<?php if ( $email ) : ?>
					<a href="<?php echo esc_url( 'mailto:' . $email ); ?>"><?php echo techstore_icon( 'mail' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php echo esc_html( $email ); ?></span></a>
				<?php endif; ?>
				<?php if ( $has_switch ) : ?>
					<?php echo techstore_language_switcher_html(); // phpcs:ignore WordPress.Security.EscapeOutput -- construit și escapat în funcție. ?>
				<?php endif; ?>
			</div>
		</div>
	</div>
	<?php
}

/**
 * Butonul suplimentar de deasupra butonului WhatsApp (configurat din setări), sau null.
 *
 * @return array{label:string,url:string,icon:string,external:bool}|null
 */
function techstore_extra_button() {
	if ( ! techstore_module_on( 'extra_button_enabled' ) ) {
		return null;
	}
	$label = trim( (string) techstore_opt( 'extra_button_label' ) );
	$url   = techstore_brand_url( (string) techstore_opt( 'extra_button_url' ) );
	if ( '' === $label || '' === $url ) {
		return null;
	}
	return array(
		'label'    => $label,
		'url'      => $url,
		'icon'     => (string) techstore_opt( 'extra_button_icon' ),
		'external' => techstore_brand_is_external( $url ),
	);
}

add_filter(
	'body_class',
	function ( $classes ) {
		// Clasele lasă loc butoanelor plutitoare celorlalte elemente (buton „înapoi sus”, footer).
		$count = ( techstore_module_on( 'whatsapp_enabled' ) && techstore_whatsapp_url() ? 1 : 0 ) + ( techstore_extra_button() ? 1 : 0 );
		if ( techstore_module_on( 'whatsapp_enabled' ) && techstore_whatsapp_url() ) {
			$classes[] = 'ts-has-whatsapp';
		}
		if ( $count ) {
			$classes[] = 'ts-has-fab';
		}
		if ( $count > 1 ) {
			$classes[] = 'ts-has-fab2';
		}
		return $classes;
	}
);

add_action( 'wp_footer', 'techstore_floating_buttons', 20 );
/**
 * Butoanele plutitoare din dreapta jos: butonul configurabil deasupra, WhatsApp dedesubt.
 * Pe pagina de produs mesajul WhatsApp include numele produsului.
 */
function techstore_floating_buttons() {
	$extra = techstore_extra_button();

	$whatsapp_url = '';
	if ( techstore_module_on( 'whatsapp_enabled' ) ) {
		$message = '';
		if ( function_exists( 'is_product' ) && is_product() ) {
			/* translators: %s: numele produsului */
			$message = sprintf( __( 'Bună ziua! Am o întrebare despre produsul: %s', 'techstore' ), get_the_title() ) . ' ' . get_permalink();
		}
		$whatsapp_url = techstore_whatsapp_url( $message );
	}

	if ( ! $extra && ! $whatsapp_url ) {
		return;
	}
	?>
	<div class="ts-fabs">
		<?php if ( $extra ) : ?>
			<a class="ts-fab ts-fab--extra" href="<?php echo esc_url( $extra['url'], array( 'http', 'https', 'mailto', 'tel' ) ); ?>"<?php echo $extra['external'] ? ' target="_blank" rel="noopener"' : ''; ?> aria-label="<?php echo esc_attr( $extra['label'] ); ?>">
				<?php echo techstore_icon( $extra['icon'] ? $extra['icon'] : 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<span><?php echo esc_html( $extra['label'] ); ?></span>
			</a>
		<?php endif; ?>
		<?php if ( $whatsapp_url ) : ?>
			<a class="ts-fab ts-whatsapp" href="<?php echo esc_url( $whatsapp_url ); ?>" target="_blank" rel="noopener" aria-label="<?php esc_attr_e( 'Scrie-ne pe WhatsApp', 'techstore' ); ?>">
				<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true" focusable="false"><path fill="currentColor" d="M12 2a10 10 0 00-8.6 15.1L2 22l5-1.3A10 10 0 1012 2zm0 18.2a8.2 8.2 0 01-4.2-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1112 20.2zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8s-.4-.1-.6.1-.7.8-.8 1-.3.2-.5.1a6.7 6.7 0 01-3.3-2.9c-.3-.4.3-.4.7-1.3a.5.5 0 000-.5l-.8-1.9c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 00-.7.3 3 3 0 00-.9 2.2 5.1 5.1 0 001.1 2.7 11.6 11.6 0 004.4 3.9c1.6.7 2.3.8 3.1.6a2.7 2.7 0 001.8-1.2 2.2 2.2 0 00.1-1.3c0-.1-.2-.2-.5-.3z"/></svg>
				<span><?php esc_html_e( 'WhatsApp', 'techstore' ); ?></span>
			</a>
		<?php endif; ?>
	</div>
	<?php
}
