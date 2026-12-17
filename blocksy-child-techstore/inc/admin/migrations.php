<?php
/**
 * Actualizări de conținut la schimbarea versiunii temei.
 *
 * Pagina principală e salvată în baza de date (a fost creată din pattern-uri), deci
 * fișierele temei nu o schimbă singure. La prima vizită în administrare după actualizare,
 * versiunea 2.5.0 aduce pagina existentă la forma nouă:
 *
 *  - bannerul „Asamblare & service” devine „Asamblare PC” (doar dacă nu a fost editat);
 *  - sub banner se adaugă secțiunea „FPS Brands”.
 *
 * Restul paginii rămâne neatins. Înainte de scriere se verifică, pe conținutul real,
 * că parsarea și rescrierea blocurilor nu pierd nimic (altfel nu se scrie nimic).
 * WordPress păstrează automat o revizie a paginii, de unde se poate reveni.
 *
 * @package techstore
 */

defined( 'ABSPATH' ) || exit;

const TECHSTORE_MIGRATION_VERSION = '3.10.2';

add_action( 'admin_init', 'techstore_maybe_migrate', 20 );
/**
 * Rulează pașii de actualizare încă neefectuați, o singură dată, pentru administratori.
 *
 *  - 2.5.0: pagina principală (banner „Asamblare PC” + FPS Brands);
 *  - 2.6.1: pagina Contact citește datele din setări (în loc de text fix);
 *  - 3.2.0: cerințele NETOPIA: paginile „Retragere din contract” și „Politica de anulare a comenzii”,
 *    textele legale actualizate (doar paginile încă generate de temă) și linkurile noi în meniul din footer;
 *  - 3.3.0: pagina „Politica GDPR”, linkurile către ea din Termeni și Confidențialitate, linkul ANPC reparat;
 *  - 3.4.0: linkurile ANPC din paginile legale (anpc.ro/ce-este-sal/ nu mai există: acum anpc.ro/sal/);
 *  - 3.4.1: retur, retragere și anulare afișează emailul pentru retururi (setarea withdraw_email);
 *  - 3.7.0: filtre noi în magazin (atribute lipsă, categorie, doar în stoc) și „Plată cu cardul sau ramburs”
 *    (fără „în rate”) în setări, pagina principală și paginile legale;
 *  - 3.8.0: „Recomandate acum” de pe prima pagină folosește [techstore_featured] (mereu 4 produse, cele mai populare);
 *  - 3.10.0: al patrulea reper în prima secțiune, „Livrare în toată țara prin curier”.
 *  - 3.10.2: „Recomandate acum” se mută imediat sub prima secțiune (hero) a paginii principale.
 */
function techstore_maybe_migrate() {
	if ( ! current_user_can( 'manage_options' ) || wp_doing_ajax() ) {
		return;
	}
	$done = (string) get_option( 'techstore_migrated', '0' );
	if ( version_compare( $done, TECHSTORE_MIGRATION_VERSION, '>=' ) ) {
		return;
	}
	update_option( 'techstore_migrated', TECHSTORE_MIGRATION_VERSION, false ); // Înainte: nu se repetă dacă ceva eșuează.

	$notices = array();
	if ( version_compare( $done, '2.5.0', '<' ) ) {
		$notices[] = techstore_migrate_home_sections();
	}
	if ( version_compare( $done, '2.6.1', '<' ) ) {
		$result = techstore_migrate_contact_page();
		if ( $result ) {
			$notices[] = $result;
		}
	}
	// Pe o instalare nouă („0”) paginile legale le creează Configurarea inițială, nu migrarea.
	if ( '0' !== $done && version_compare( $done, '3.2.0', '<' ) ) {
		$notices[] = techstore_migrate_netopia_pages();
	}
	if ( '0' !== $done && version_compare( $done, '3.3.0', '<' ) ) {
		$notices[] = techstore_migrate_gdpr_page();
	}
	if ( '0' !== $done && version_compare( $done, '3.4.0', '>=' ) && version_compare( $done, '3.4.1', '<' ) && function_exists( 'techstore_setup_legal' ) ) {
		techstore_setup_legal(); // Paginile de retur, retragere și anulare: emailul pentru retururi.
	}
	if ( '0' !== $done && version_compare( $done, '3.4.0', '<' ) && function_exists( 'techstore_setup_legal' ) ) {
		techstore_setup_legal(); // Regenerează doar paginile legale încă generate de temă.
		$notices[] = array(
			'type'    => 'success',
			'message' => __( 'Versiunea 3.4.0: footer-ul are acum coloanele „Informații” (Contact, Despre noi, Garanție, Livrare și plată) și „Legal”, pictograma oficială ANPC SAL cu link către reclamatiisal.anpc.ro și sigla NETOPIA; linkurile ANPC din paginile legale au fost actualizate.', 'techstore' ),
		);
	}
	if ( '0' !== $done && version_compare( $done, '3.7.0', '<' ) ) {
		$notices[] = techstore_migrate_filters_and_payment();
	}
	if ( '0' !== $done && version_compare( $done, '3.8.0', '<' ) ) {
		$notices[] = techstore_migrate_featured_shortcode();
	}
	if ( '0' !== $done && version_compare( $done, '3.10.0', '<' ) ) {
		$notices[] = techstore_migrate_hero_points();
	}
	if ( '0' !== $done && version_compare( $done, '3.10.2', '<' ) ) {
		$notices[] = techstore_migrate_featured_first();
	}
	if ( $notices ) {
		update_option( 'techstore_migration_notice', $notices, false );
	}
}

/**
 * 3.7.0 – filtrele din magazin și textul despre plată.
 *
 *  - lista „Atribute folosite ca filtre”, dacă e încă cea veche (nemodificată de client), primește și
 *    culoarea, iluminarea, controlul turației, tipul de switch, cantitatea și dimensiunea;
 *  - „Filtru de disponibilitate” se pornește dacă era oprit (fără el lipsea „Disponibilitate” din filtre);
 *  - „Text plată” vechi („… ramburs sau în rate”) devine „Plată cu cardul sau ramburs”;
 *  - același text din pagina principală; paginile legale generate de temă se regenerează (fără rândul „în rate”).
 *
 * @return array{type:string, message:string}
 */
function techstore_migrate_filters_and_payment() {
	$old_text  = 'Plată cu cardul, ramburs sau în rate';
	$new_text  = 'Plată cu cardul sau ramburs';
	$old_attrs = 'producator,socket,chipset,tip-memorie,capacitate,frecventa,memorie-video,nuclee,putere,certificare,format,diagonala,rata-refresh,interfata';
	$defaults  = techstore_settings_defaults();
	$saved     = get_option( TECHSTORE_OPTION, null );
	if ( is_array( $saved ) ) {
		$changed = false;
		if ( isset( $saved['filter_attributes'] ) && $old_attrs === trim( (string) $saved['filter_attributes'] ) ) {
			$saved['filter_attributes'] = $defaults['filter_attributes'];
			$changed                    = true;
		}
		if ( isset( $saved['payment_text'] ) && $old_text === trim( (string) $saved['payment_text'] ) ) {
			$saved['payment_text'] = $new_text;
			$changed               = true;
		}
		if ( array_key_exists( 'filter_stock', $saved ) && empty( $saved['filter_stock'] ) ) {
			$saved['filter_stock'] = true;
			$changed               = true;
		}
		if ( $changed ) {
			update_option( TECHSTORE_OPTION, $saved, false );
			techstore_settings( true );
		}
	}

	$front = (int) get_option( 'page_on_front' );
	$post  = $front ? get_post( $front ) : null;
	if ( $post && false !== strpos( (string) $post->post_content, $old_text ) ) {
		wp_update_post( wp_slash( array( 'ID' => $front, 'post_content' => str_replace( $old_text, $new_text, (string) $post->post_content ) ) ) );
	}
	if ( function_exists( 'techstore_setup_legal' ) ) {
		techstore_setup_legal();
	}

	return array(
		'type'    => 'success',
		'message' => __( 'Versiunea 3.7.0: filtrele din magazin includ acum categoria, disponibilitatea (inclusiv „Doar produse în stoc”) și atributele culoare, iluminare, control turație, tip switch, cantitate, dimensiune; textul despre plată este „Plată cu cardul sau ramburs”.', 'techstore' ),
	);
}

/**
 * 3.8.0 – „Recomandate acum” de pe prima pagină.
 *
 * Înlocuiește [products … visibility="featured" …] din pagina principală cu [techstore_featured],
 * care arată mereu același număr de produse (cele mai populare, cu poză, în stoc) și poate fi
 * controlat din Tech Store → Produse.
 *
 * @return array{type:string,message:string}
 */
function techstore_migrate_featured_shortcode() {
	$front = (int) get_option( 'page_on_front' );
	$post  = $front ? get_post( $front ) : null;
	if ( $post ) {
		$new = preg_replace( '/\[products\b[^\]]*visibility="featured"[^\]]*\]/', '[techstore_featured columns="4"]', (string) $post->post_content, -1, $count );
		if ( $count && null !== $new ) {
			wp_update_post( wp_slash( array( 'ID' => $front, 'post_content' => $new ) ) );
		}
	}
	return array(
		'type'    => 'success',
		'message' => __( 'Versiunea 3.8.0: „Recomandate acum” de pe prima pagină arată mereu 4 produse, alese dintre cele mai populare (în stoc, întâi cele cu poză). Le puteți alege dumneavoastră din coloana „Pe prima pagină” din Tech Store → Produse.', 'techstore' ),
	);
}

/**
 * 3.10.0 – al patrulea reper în prima secțiune a paginii principale.
 *
 * Sub butoane erau trei repere (al treilea, „Plată cu cardul sau ramburs”, rămânea singur pe rând).
 * Se adaugă „Livrare în toată țara prin curier” (tradus EN/HU prin catalog, ca restul paginii).
 * Dacă reperul există deja sau lista a fost ștearsă, pagina rămâne neatinsă.
 *
 * @return array{type:string,message:string}
 */
function techstore_migrate_hero_points() {
	$front = (int) get_option( 'page_on_front' );
	$post  = $front ? get_post( $front ) : null;
	if ( $post && function_exists( 'techstore_hero_points_add' ) ) {
		$old = (string) $post->post_content;
		$new = techstore_hero_points_add( $old, 'Livrare în toată țara prin curier' );
		if ( $new !== $old ) {
			wp_update_post( wp_slash( array( 'ID' => $front, 'post_content' => $new ) ) );
		}
	}
	return array(
		'type'    => 'success',
		'message' => __( 'Versiunea 3.10.0: prima secțiune are un reper nou, „Livrare în toată țara prin curier”; banda de sus din Magazin și din categorii are fundal albastru închis cu lumini; site-ul încarcă mai puține scripturi și animațiile se opresc când nu sunt pe ecran.', 'techstore' ),
	);
}

/**
 * 3.10.2 – „Recomandate acum” devine prima secțiune de sub hero.
 *
 * Doar dacă pagina principală mai are secțiunile în ordinea veche; o ordine aleasă de client
 * (de exemplu secțiunea mutată deja în editor) nu se atinge.
 *
 * @return array{type:string,message:string}
 */
function techstore_migrate_featured_first() {
	$front = (int) get_option( 'page_on_front' );
	$post  = $front ? get_post( $front ) : null;
	if ( $post && function_exists( 'techstore_featured_move_after_hero' ) && false !== strpos( (string) $post->post_content, 'techstore_featured' ) ) {
		list( $blocks, $changed ) = techstore_featured_move_after_hero( parse_blocks( (string) $post->post_content ) );
		if ( $changed ) {
			wp_update_post( wp_slash( array( 'ID' => $front, 'post_content' => serialize_blocks( $blocks ) ) ) );
		}
	}
	return array(
		'type'    => 'success',
		'message' => __( 'Versiunea 3.10.2: „Recomandate acum” este acum prima secțiune de sub hero, iar fontul Inter se încarcă de pe site, nu de la Google.', 'techstore' ),
	);
}

add_action( 'admin_notices', 'techstore_migration_notice' );
/**
 * Rezultatul actualizărilor, afișat o singură dată.
 */
function techstore_migration_notice() {
	$notices = get_option( 'techstore_migration_notice' );
	if ( ! is_array( $notices ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	delete_option( 'techstore_migration_notice' );
	if ( isset( $notices['message'] ) ) { // Formatul din 2.5.0: o singură notificare.
		$notices = array( $notices );
	}
	foreach ( $notices as $notice ) {
		if ( empty( $notice['message'] ) ) {
			continue;
		}
		printf(
			'<div class="notice notice-%1$s is-dismissible"><p><strong>%2$s</strong> %3$s</p></div>',
			esc_attr( 'success' === ( $notice['type'] ?? '' ) ? 'success' : 'warning' ),
			esc_html__( 'Tech Store:', 'techstore' ),
			esc_html( $notice['message'] )
		);
	}
}

/**
 * Banner de asamblare needitat (are încă eticheta „Asamblare & service”)?
 *
 * @param array $block Blocul.
 * @return bool
 */
function techstore_block_is_stock_banner( $block ) {
	$html = serialize_block( $block );
	return false !== strpos( $html, 'Asamblare &amp; service' ) || false !== strpos( $html, 'Asamblare & service' );
}

/**
 * Blocul de top are clasa dată?
 *
 * @param array  $block Blocul.
 * @param string $class Clasa.
 * @return bool
 */
function techstore_block_has_class( $block, $class ) {
	$names = isset( $block['attrs']['className'] ) ? preg_split( '/\s+/', (string) $block['attrs']['className'] ) : array();
	return in_array( $class, $names, true );
}

/**
 * Aduce conținutul paginii principale la forma nouă.
 *
 * @param string $content        Conținutul actual.
 * @param string $banner_markup  Markup-ul noului banner de asamblare.
 * @param string $brands_markup  Markup-ul secțiunii FPS Brands.
 * @return array{status:string,content:string} Status: ok | exists | no_banner | unsafe.
 */
function techstore_home_apply_sections( $content, $banner_markup, $brands_markup ) {
	if ( false !== strpos( $content, 'techstore_brands' ) ) {
		return array( 'status' => 'exists', 'content' => $content );
	}

	$blocks = parse_blocks( $content );

	// Rescrierea nu trebuie să schimbe conținutul existent.
	$round = serialize_blocks( $blocks );
	if ( abs( strlen( $round ) - strlen( $content ) ) > max( 40, strlen( $content ) * 0.03 ) ) {
		return array( 'status' => 'unsafe', 'content' => $content );
	}

	$out   = array();
	$found = false;
	foreach ( $blocks as $block ) {
		if ( ! $found && 'core/group' === $block['blockName'] && techstore_block_has_class( $block, 'ts-banner' ) ) {
			$found = true;
			if ( techstore_block_is_stock_banner( $block ) ) {
				$out = array_merge( $out, parse_blocks( $banner_markup ) );
			} else {
				$out[] = $block;
			}
			$out[] = array( 'blockName' => null, 'attrs' => array(), 'innerBlocks' => array(), 'innerHTML' => "\n\n", 'innerContent' => array( "\n\n" ) );
			$out   = array_merge( $out, parse_blocks( $brands_markup ) );
			continue;
		}
		$out[] = $block;
	}

	if ( ! $found ) {
		return array( 'status' => 'no_banner', 'content' => $content );
	}
	return array( 'status' => 'ok', 'content' => serialize_blocks( $out ) );
}

/**
 * Actualizează pagina principală setată în WordPress.
 *
 * @return array{type:string,message:string}
 */
function techstore_migrate_home_sections() {
	$fallback = __( 'Adăugați secțiunea manual: editați pagina principală → „+” → Patterns → Tech Store → „FPS Brands”.', 'techstore' );

	$front_id = (int) get_option( 'page_on_front' );
	$post     = $front_id ? get_post( $front_id ) : null;
	if ( ! $post ) {
		return array( 'type' => 'warning', 'message' => __( 'Nu există o pagină principală setată, deci secțiunea FPS Brands nu a fost adăugată.', 'techstore' ) . ' ' . $fallback );
	}

	$contact = function_exists( 'techstore_find_page' ) ? techstore_find_page( 'contact' ) : 0;
	$banner  = techstore_pattern_content( 'service-banner' );
	$brands  = techstore_pattern_content( 'fps-brands' );
	if ( $contact ) {
		$banner = str_replace( 'href="/contact/"', 'href="' . esc_url( get_permalink( $contact ) ) . '"', $banner );
	}

	$result = techstore_home_apply_sections( (string) $post->post_content, $banner, $brands );

	switch ( $result['status'] ) {
		case 'ok':
			$updated = wp_update_post( wp_slash( array( 'ID' => $post->ID, 'post_content' => $result['content'] ) ), true );
			if ( is_wp_error( $updated ) ) {
				return array( 'type' => 'warning', 'message' => __( 'Pagina principală nu a putut fi actualizată.', 'techstore' ) . ' ' . $fallback );
			}
			return array( 'type' => 'success', 'message' => __( 'Pagina principală a fost actualizată: bannerul „Asamblare PC” (fără „service”, centrat) și noua secțiune „FPS Brands” sub el. Conținutul se editează din Tech Store → Setări → FPS Brands. Versiunea veche a paginii rămâne în Revizii.', 'techstore' ) );
		case 'exists':
			return array( 'type' => 'success', 'message' => __( 'Secțiunea FPS Brands există deja pe pagina principală.', 'techstore' ) );
		case 'no_banner':
			return array( 'type' => 'warning', 'message' => __( 'Nu am găsit bannerul de asamblare pe pagina principală, deci nu am modificat-o.', 'techstore' ) . ' ' . $fallback );
		default:
			return array( 'type' => 'warning', 'message' => __( 'Structura paginii principale nu poate fi rescrisă sigur automat, deci nu am modificat-o.', 'techstore' ) . ' ' . $fallback );
	}
}

/* -------------------------------------------------------------------------
 * 2.6.1: pagina Contact
 * ---------------------------------------------------------------------- */

/**
 * Pagina Contact creată de Configurarea inițială și needitată (paragraful standard
 * și o listă cu textul de completat sau cu telefonul/emailul scrise fix)?
 *
 * @param string $content Conținutul paginii.
 * @return bool
 */
function techstore_contact_is_stock( $content ) {
	if ( false === strpos( $content, 'Ai nevoie de ajutor să alegi componentele' ) ) {
		return false;
	}
	$has_list_text = false !== strpos( $content, 'Completați telefonul și emailul' )
		|| false !== strpos( $content, '<strong>Telefon:</strong>' )
		|| false !== strpos( $content, '<strong>Email:</strong>' );
	if ( ! $has_list_text ) {
		return false;
	}
	// Doar paragraful și lista: orice alt bloc înseamnă că pagina a fost lucrată manual.
	$real = array_filter(
		parse_blocks( $content ),
		function ( $block ) {
			return null !== $block['blockName'];
		}
	);
	return count( $real ) <= 2;
}

/**
 * Aduce conținutul paginii Contact la forma nouă (shortcode în loc de text fix).
 *
 * @param string $content     Conținutul actual.
 * @param string $new_content Conținutul nou.
 * @return array{status:string,content:string} Status: ok | exists | custom.
 */
function techstore_contact_apply( $content, $new_content ) {
	if ( false !== strpos( $content, 'techstore_contact' ) ) {
		return array( 'status' => 'exists', 'content' => $content );
	}
	if ( ! techstore_contact_is_stock( $content ) ) {
		return array( 'status' => 'custom', 'content' => $content );
	}
	return array( 'status' => 'ok', 'content' => $new_content );
}

/**
 * Actualizează pagina Contact existentă.
 *
 * @return array{type:string,message:string}|null Null dacă nu există pagina sau nu e nimic de spus.
 */
function techstore_migrate_contact_page() {
	$id   = function_exists( 'techstore_find_page' ) ? (int) techstore_find_page( 'contact' ) : 0;
	$post = $id ? get_post( $id ) : null;
	if ( ! $post ) {
		return null;
	}

	$result = techstore_contact_apply( (string) $post->post_content, techstore_contact_page_content() );

	switch ( $result['status'] ) {
		case 'ok':
			$updated = wp_update_post( wp_slash( array( 'ID' => $post->ID, 'post_content' => $result['content'] ) ), true );
			if ( is_wp_error( $updated ) ) {
				return array( 'type' => 'warning', 'message' => __( 'Pagina Contact nu a putut fi actualizată. Adăugați în ea shortcode-ul [techstore_contact].', 'techstore' ) );
			}
			return array( 'type' => 'success', 'message' => __( 'Pagina Contact citește acum telefonul, emailul, WhatsApp-ul, programul și adresa din Tech Store → Setări, deci se actualizează singură când le schimbați. Versiunea veche rămâne în Revizii.', 'techstore' ) );
		case 'custom':
			return array( 'type' => 'warning', 'message' => __( 'Pagina Contact a fost editată manual, deci nu am modificat-o. Ca să afișeze datele din setări, adăugați în ea shortcode-ul [techstore_contact].', 'techstore' ) );
		default:
			return null;
	}
}

/**
 * 3.2.0 – pagini legale pentru NETOPIA: creează paginile noi, actualizează paginile legale care
 * încă au marcajul temei (cele editate manual nu se ating; WordPress păstrează revizia anterioară)
 * și adaugă paginile noi în meniul din footer, după „Politica de retur”.
 *
 * @return array{type:string, message:string}
 */
function techstore_migrate_netopia_pages() {
	if ( ! function_exists( 'techstore_setup_legal' ) ) {
		return array( 'type' => 'warning', 'message' => __( 'Versiunea 3.2.0: paginile legale noi nu au putut fi create automat. Rulați Tech Store → Configurare inițială → Pagini legale.', 'techstore' ) );
	}
	$summary = techstore_setup_legal();
	$added   = techstore_footer_menu_add_pages( array( 'retragere-din-contract', 'politica-de-anulare' ), 'politica-de-retur' );

	return array(
		'type'    => 'success',
		'message' => __( 'Versiunea 3.2.0 (NETOPIA): au fost adăugate paginile „Retragere din contract” (formularul online de retragere) și „Politica de anulare a comenzii”, iar Termenii, Retur, Livrare și plată și Confidențialitate au primit secțiunile cerute (doar dacă nu fuseseră editate manual; versiunea anterioară e în Revizii).', 'techstore' )
			. ' ' . $summary
			/* translators: %d: numărul de linkuri */
			. ' ' . sprintf( __( 'Linkuri noi în meniul din footer: %d.', 'techstore' ), $added )
			. ' ' . __( 'Mai departe: Tech Store → NETOPIA și ANPC (siglele) și NETOPIA-GHID.md.', 'techstore' ),
	);
}

/**
 * Adaugă pagini în meniul din locația „techstore_footer”, dacă nu sunt deja acolo.
 *
 * @param string[] $slugs Pagini de adăugat.
 * @param string   $after Slug-ul paginii după care se pun (dacă există în meniu).
 * @return int Câte linkuri s-au adăugat.
 */
function techstore_footer_menu_add_pages( $slugs, $after = '' ) {
	$locations = get_nav_menu_locations();
	$menu_id   = isset( $locations['techstore_footer'] ) ? (int) $locations['techstore_footer'] : 0;
	if ( ! $menu_id || ! wp_get_nav_menu_object( $menu_id ) ) {
		return 0;
	}
	$items    = (array) wp_get_nav_menu_items( $menu_id, array( 'post_status' => 'any' ) );
	$in_menu  = array();
	$position = 0;
	$after_id = $after ? techstore_find_page( $after ) : 0;
	foreach ( $items as $item ) {
		if ( 'post_type' === $item->type ) {
			$in_menu[] = (int) $item->object_id;
		}
		if ( $after_id && (int) $item->object_id === $after_id ) {
			$position = (int) $item->menu_order;
		}
	}

	// Facem loc după pagina de referință.
	if ( $position ) {
		foreach ( $items as $item ) {
			if ( (int) $item->menu_order > $position ) {
				wp_update_post( array( 'ID' => $item->ID, 'menu_order' => (int) $item->menu_order + count( $slugs ) ) );
			}
		}
	}

	$added = 0;
	foreach ( $slugs as $i => $slug ) {
		$page_id = techstore_find_page( $slug );
		if ( ! $page_id || 'publish' !== get_post_status( $page_id ) || in_array( $page_id, $in_menu, true ) ) {
			continue;
		}
		$args = array(
			'menu-item-type'      => 'post_type',
			'menu-item-object'    => 'page',
			'menu-item-object-id' => $page_id,
			'menu-item-status'    => 'publish',
		);
		if ( $position ) {
			$args['menu-item-position'] = $position + 1 + $i;
		}
		if ( ! is_wp_error( wp_update_nav_menu_item( $menu_id, 0, $args ) ) ) {
			++$added;
		}
	}
	return $added;
}

/**
 * 3.3.0 – pagina „Politica GDPR”: creată, legată din Termeni și Confidențialitate (paginile încă
 * generate de temă se regenerează; revizia veche rămâne) și pusă în meniul din footer după
 * „Politica de confidențialitate”.
 *
 * @return array{type:string, message:string}
 */
function techstore_migrate_gdpr_page() {
	if ( ! function_exists( 'techstore_setup_legal' ) ) {
		return array( 'type' => 'warning', 'message' => __( 'Versiunea 3.3.0: pagina „Politica GDPR” nu a putut fi creată automat. Rulați Tech Store → Configurare inițială → Pagini legale.', 'techstore' ) );
	}
	$summary = techstore_setup_legal();
	$added   = techstore_footer_menu_add_pages( array( 'politica-gdpr' ), 'politica-de-confidentialitate' );
	return array(
		'type'    => 'success',
		'message' => __( 'Versiunea 3.3.0: a fost adăugată pagina „Politica GDPR”, iar nota „Text de început…” nu mai apare pe site (nici în termenii de la finalizarea comenzii). Pagina Contact are acum formular, iar la finalizarea comenzii căsuța de termeni are text clar și mesaj de eroare vizibil.', 'techstore' )
			. ' ' . $summary
			/* translators: %d: numărul de linkuri */
			. ' ' . sprintf( __( 'Linkuri noi în meniul din footer: %d.', 'techstore' ), $added ),
	);
}
