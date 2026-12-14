<?php
/**
 * Pagina Contact: citește datele din Tech Store → Setări, în loc de text fix.
 *
 * Configurarea inițială crea pagina o singură dată, cu telefonul și emailul scrise în ea
 * (sau cu un text „Completați telefonul…” dacă erau goale în acel moment), deci nu se mai
 * actualiza când se completau setările. Acum pagina conține shortcode-ul [techstore_contact],
 * care citește mereu valorile curente: telefon, WhatsApp, email, program și adresă.
 *
 * @package techstore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Conținutul (blocuri) al paginii Contact: introducerea și shortcode-ul.
 * Folosit de Configurarea inițială și de actualizarea paginilor existente.
 *
 * @return string
 */
function techstore_contact_page_content() {
	$content  = "<!-- wp:paragraph -->\n<p>Ai nevoie de ajutor să alegi componentele sau vrei o ofertă pentru o configurație completă? Scrie-ne și îți răspundem în aceeași zi lucrătoare.</p>\n<!-- /wp:paragraph -->\n\n";
	$content .= "<!-- wp:shortcode -->\n[techstore_contact]\n<!-- /wp:shortcode -->";
	return $content;
}

/**
 * Datele de contact completate în setări, gata de afișat.
 *
 * @return array<int, array{icon:string,label:string,value:string,url:string,cta:string,external:bool}>
 */
function techstore_contact_items() {
	$items = array();

	$phone = trim( (string) techstore_opt( 'phone' ) );
	if ( '' !== $phone && techstore_tel_url( $phone ) ) {
		$items[] = array(
			'icon'     => 'phone',
			'label'    => __( 'Telefon', 'techstore' ),
			'value'    => $phone,
			'url'      => techstore_tel_url( $phone ),
			'cta'      => __( 'Sună acum', 'techstore' ),
			'external' => false,
		);
	}

	$whatsapp_number = trim( (string) techstore_opt( 'whatsapp' ) );
	$whatsapp_url    = techstore_opt( 'whatsapp_enabled' ) ? techstore_whatsapp_url() : '';
	if ( '' !== $whatsapp_number && $whatsapp_url ) {
		$items[] = array(
			'icon'     => 'chat',
			'label'    => __( 'WhatsApp', 'techstore' ),
			'value'    => $whatsapp_number,
			'url'      => $whatsapp_url,
			'cta'      => __( 'Scrie-ne pe WhatsApp', 'techstore' ),
			'external' => true,
		);
	}

	$email = trim( (string) techstore_opt( 'email' ) );
	if ( '' !== $email && is_email( $email ) ) {
		$items[] = array(
			'icon'     => 'mail',
			'label'    => __( 'Email', 'techstore' ),
			'value'    => $email,
			'url'      => 'mailto:' . $email,
			'cta'      => __( 'Trimite un email', 'techstore' ),
			'external' => false,
		);
	}

	$hours = trim( (string) techstore_opt( 'company_hours' ) );
	if ( '' !== $hours ) {
		$items[] = array( 'icon' => 'clock', 'label' => __( 'Program', 'techstore' ), 'value' => $hours, 'url' => '', 'cta' => '', 'external' => false );
	}

	$address = trim( (string) techstore_opt( 'company_address' ) );
	if ( '' !== $address ) {
		$items[] = array( 'icon' => 'pin', 'label' => __( 'Adresă', 'techstore' ), 'value' => $address, 'url' => '', 'cta' => '', 'external' => false );
	}

	return apply_filters( 'techstore_contact_items', $items );
}

/**
 * Markup-ul cardurilor de contact.
 *
 * @return string
 */
function techstore_contact_html() {
	$items = techstore_contact_items();

	if ( ! $items ) {
		// Vizitatorii nu văd nimic stricat; administratorul primește indicația.
		if ( current_user_can( 'manage_options' ) ) {
			return '<p class="ts-contact__empty">' . esc_html__( 'Completați telefonul și emailul în Tech Store → Setări → Contact și header; apar aici automat. (Mesajul îl vedeți doar dumneavoastră, ca administrator.)', 'techstore' ) . '</p>' . apply_filters( 'techstore_contact_after_cards', '' );
		}
		return (string) apply_filters( 'techstore_contact_after_cards', '' );
	}

	ob_start();
	?>
	<div class="ts-contact">
		<?php
		foreach ( $items as $item ) :
			$tag   = $item['url'] ? 'a' : 'div';
			$attrs = '';
			if ( $item['url'] ) {
				$attrs = ' href="' . esc_url( $item['url'], array( 'http', 'https', 'mailto', 'tel' ) ) . '"' . ( $item['external'] ? ' target="_blank" rel="noopener"' : '' );
			}
			?>
			<<?php echo $tag; // phpcs:ignore WordPress.Security.EscapeOutput -- valoare fixă: a sau div. ?> class="ts-contact__card"<?php echo $attrs; // phpcs:ignore WordPress.Security.EscapeOutput -- construit și escapat mai sus. ?>>
				<span class="ts-contact__icon"><?php echo techstore_icon( $item['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
				<span class="ts-contact__label"><?php echo esc_html( $item['label'] ); ?></span>
				<span class="ts-contact__value"><?php echo esc_html( $item['value'] ); ?></span>
				<?php if ( $item['cta'] ) : ?>
					<span class="ts-contact__cta"><?php echo esc_html( $item['cta'] ); ?><?php echo techstore_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
				<?php endif; ?>
			</<?php echo $tag; // phpcs:ignore WordPress.Security.EscapeOutput ?>>
		<?php endforeach; ?>
	</div>
	<?php
	// Formularul de contact (inc/contact-form.php) se adaugă aici, sub carduri.
	return (string) ob_get_clean() . apply_filters( 'techstore_contact_after_cards', '' );
}

add_shortcode( 'techstore_contact', 'techstore_contact_html' );

add_filter( 'the_content', 'techstore_contact_replace_old_text', 20 );
/**
 * Pagina Contact veche (text fix) afișează datele din setări chiar înainte de a fi actualizată
 * din administrare: lista cu „Completați telefonul și emailul…” sau cu telefonul/emailul scrise
 * fix este înlocuită, la afișare, cu cardurile de contact. Pagina din baza de date nu se modifică.
 *
 * @param string $content Conținutul paginii.
 * @return string
 */
function techstore_contact_replace_old_text( $content ) {
	if ( ! is_page() || ! in_the_loop() || techstore_opt( 'safe_mode' ) || false !== strpos( $content, 'ts-contact' ) ) {
		return $content;
	}
	$pattern = '#<ul[^>]*>\s*<li>\s*(?:Completați telefonul și emailul[^<]*|<strong>(?:Telefon|Email):</strong>.*?)</li>(?:\s*<li>.*?</li>)*\s*</ul>#su';
	if ( false === strpos( $content, 'Ai nevoie de ajutor să alegi componentele' ) || ! preg_match( $pattern, $content ) ) {
		return $content;
	}
	return (string) preg_replace( $pattern, techstore_contact_html(), $content, 1 );
}
