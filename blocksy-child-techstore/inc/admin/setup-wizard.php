<?php
/**
 * Tech Store → Configurare inițială.
 *
 * Un singur click creează ce lipsește după activarea temei:
 * pagina principală (cu secțiunile temei), pagina de contact, paginile WooCommerce,
 * categoriile și atributele de componente PC, meniul principal, setările pentru România
 * și, opțional, produse demo ca să vedeți designul înainte de importul real.
 *
 * Totul e idempotent: rulat de mai multe ori, nu dublează nimic.
 *
 * @package techstore
 */

defined( 'ABSPATH' ) || exit;

/* -------------------------------------------------------------------------
 * Date
 * ---------------------------------------------------------------------- */

/**
 * Categoriile create. Slug-urile corespund link-urilor din pattern-ul de categorii.
 *
 * @return array<string, array{0:string,1:string}> slug => [nume, slug părinte]
 */
function techstore_setup_categories() {
	return array(
		'componente-pc' => array( 'Componente PC', '' ),
		'procesoare'    => array( 'Procesoare', 'componente-pc' ),
		'placi-video'   => array( 'Plăci video', 'componente-pc' ),
		'placi-de-baza' => array( 'Plăci de bază', 'componente-pc' ),
		'memorii-ram'   => array( 'Memorii RAM', 'componente-pc' ),
		'ssd-stocare'   => array( 'SSD & stocare', 'componente-pc' ),
		'surse'         => array( 'Surse', 'componente-pc' ),
		'carcase'       => array( 'Carcase', 'componente-pc' ),
		'racire'        => array( 'Răcire', 'componente-pc' ),
		'monitoare'     => array( 'Monitoare', '' ),
		'periferice'    => array( 'Periferice', '' ),
	);
}

/**
 * Atributele globale (filtre și specificații pe card).
 *
 * @return array<string, string> slug => nume
 */
function techstore_setup_attributes() {
	return array(
		'producator'     => 'Producător',
		'socket'         => 'Socket',
		'chipset'        => 'Chipset',
		'nuclee'         => 'Nuclee',
		'memorie-video'  => 'Memorie video',
		'tip-memorie'    => 'Tip memorie',
		'capacitate'     => 'Capacitate',
		'frecventa'      => 'Frecvență',
		'putere'         => 'Putere',
		'certificare'    => 'Certificare',
		'format'         => 'Format',
		'diagonala'      => 'Diagonală',
		'rata-refresh'   => 'Rată refresh',
		'interfata'      => 'Interfață',
	);
}

/**
 * Produse demo: [nume, preț întreg, preț redus, categorie, sursă stoc, atribute].
 *
 * @return array<int, array>
 */
function techstore_setup_demo_products() {
	return array(
		array( 'Procesor AMD Ryzen 7 9800X3D, 4.7GHz, 96MB cache, AM5, Box', '2899.99', '2649.99', 'procesoare', 'own', array( 'producator' => 'AMD', 'socket' => 'AM5', 'nuclee' => '8 nuclee', 'tip-memorie' => 'DDR5', 'putere' => '120W' ) ),
		array( 'Placă video GeForce RTX 5070 Ti 16GB GDDR7', '4699.00', '4399.00', 'placi-video', 'supplier', array( 'producator' => 'NVIDIA', 'memorie-video' => '16GB GDDR7', 'interfata' => 'PCIe 5.0', 'putere' => '300W' ) ),
		array( 'Kit memorie DDR5 32GB (2x16GB) 6000MHz CL30', '649.99', '569.99', 'memorii-ram', 'own', array( 'tip-memorie' => 'DDR5', 'capacitate' => '32GB', 'frecventa' => '6000MHz' ) ),
		array( 'SSD NVMe M.2 2TB PCIe 4.0, 7450 MB/s', '899.00', '', 'ssd-stocare', 'supplier', array( 'capacitate' => '2TB', 'interfata' => 'NVMe PCIe 4.0' ) ),
		array( 'Placă de bază B650 ATX, AM5, DDR5, Wi-Fi 6E', '1149.00', '', 'placi-de-baza', 'own', array( 'socket' => 'AM5', 'chipset' => 'B650', 'tip-memorie' => 'DDR5', 'format' => 'ATX' ) ),
		array( 'Sursă 850W 80+ Gold, full modulară, ATX 3.1', '629.00', '579.00', 'surse', 'supplier', array( 'putere' => '850W', 'certificare' => '80+ Gold', 'format' => 'ATX 3.1' ) ),
		array( 'Carcasă Mid Tower ATX, sticlă securizată, 4 ventilatoare ARGB', '459.00', '', 'carcase', 'own', array( 'format' => 'ATX' ) ),
		array( 'Monitor gaming 27" QHD IPS 180Hz, 1ms', '1299.00', '1149.00', 'monitoare', 'supplier', array( 'diagonala' => '27"', 'rata-refresh' => '180Hz' ) ),
	);
}

/* -------------------------------------------------------------------------
 * Pagina din admin
 * ---------------------------------------------------------------------- */

add_action( 'admin_menu', 'techstore_setup_menu', 20 );
/**
 * Tech Store → Configurare inițială.
 */
function techstore_setup_menu() {
	add_submenu_page(
		'techstore',
		__( 'Configurare inițială', 'techstore' ),
		__( 'Configurare inițială', 'techstore' ),
		'manage_options',
		'techstore-setup',
		'techstore_setup_render'
	);
}

add_action( 'admin_notices', 'techstore_setup_notice' );
/**
 * Amintire până la rularea configurării.
 */
function techstore_setup_notice() {
	if ( get_option( 'techstore_setup_done' ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	if ( 'techstore-setup' === $page ) {
		return;
	}
	printf(
		'<div class="notice notice-info"><p><strong>%s</strong> %s <a class="button button-primary" href="%s">%s</a></p></div>',
		esc_html__( 'Tech Store:', 'techstore' ),
		esc_html__( 'creați pagina principală, categoriile și meniul dintr-un singur click.', 'techstore' ),
		esc_url( admin_url( 'admin.php?page=techstore-setup' ) ),
		esc_html__( 'Configurează magazinul', 'techstore' )
	);
}

/**
 * Afișează pagina de configurare.
 */
function techstore_setup_render() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$woo       = class_exists( 'WooCommerce' );
	$report    = get_transient( 'techstore_setup_report' );
	$demo_left = $woo ? count( techstore_demo_product_ids() ) : 0;
	delete_transient( 'techstore_setup_report' );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Tech Store – configurare inițială', 'techstore' ); ?></h1>

		<?php if ( $report ) : ?>
			<div class="notice notice-success"><p><strong><?php esc_html_e( 'Gata. Ce s-a făcut:', 'techstore' ); ?></strong></p>
				<ul style="list-style:disc;padding-left:20px">
					<?php foreach ( (array) $report as $line ) : ?>
						<li><?php echo esc_html( $line ); ?></li>
					<?php endforeach; ?>
				</ul>
				<p><a class="button button-primary" href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank"><?php esc_html_e( 'Vezi site-ul', 'techstore' ); ?></a></p>
			</div>
		<?php endif; ?>

		<?php if ( ! $woo ) : ?>
			<div class="notice notice-warning"><p><?php esc_html_e( 'WooCommerce nu este activ. Activați-l întâi pentru categorii, atribute, pagini de magazin și produse demo.', 'techstore' ); ?></p></div>
		<?php endif; ?>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="max-width:760px;background:#fff;border:1px solid #dcdcde;padding:8px 24px 20px;margin-top:16px">
			<input type="hidden" name="action" value="techstore_setup">
			<?php wp_nonce_field( 'techstore_setup' ); ?>
			<p><?php esc_html_e( 'Bifați ce doriți. Ce există deja nu se dublează și nu se suprascrie.', 'techstore' ); ?></p>
			<table class="form-table" role="presentation"><tbody>
				<?php
				$options = array(
					'home'       => array( __( 'Pagina principală', 'techstore' ), __( 'Creează „Acasă” cu toate secțiunile temei și o setează ca pagină principală.', 'techstore' ), true ),
					'contact'    => array( __( 'Pagina Contact', 'techstore' ), __( 'Cu telefonul și emailul din Customizer → Tech Store.', 'techstore' ), true ),
					'woo_pages'  => array( __( 'Pagini WooCommerce', 'techstore' ), __( 'Magazin, Coș, Finalizare comandă, Contul meu (dacă lipsesc).', 'techstore' ), true ),
					'catalog'    => array( __( 'Categorii și atribute', 'techstore' ), __( '11 categorii de componente și 14 atribute (socket, chipset, DDR, putere etc.).', 'techstore' ), true ),
					'menu'       => array( __( 'Meniu principal', 'techstore' ), __( 'Categoriile + Contact, setat în header (desktop și mobil).', 'techstore' ), true ),
					'legal'      => array( __( 'Pagini legale + footer', 'techstore' ), __( 'Termeni, Confidențialitate, Cookies, Retur, Livrare și plată, Garanție, Despre noi: publicate cu text de început și puse în footer. Paginile editate manual nu se suprascriu. Completați întâi datele din Tech Store → Firmă.', 'techstore' ), true ),
					'configurator' => array( __( 'Configurator PC', 'techstore' ), __( 'Pagina „Configurator PC”; butonul „Cere o configurație” de pe pagina principală duce la ea.', 'techstore' ), true ),
					'romania'    => array( __( 'Setări România', 'techstore' ), __( 'Monedă lei (RON), țara România, format preț 1.299,00 lei, link-uri curate.', 'techstore' ), true ),
					'demo'       => array( __( 'Produse demo', 'techstore' ), __( '8 produse fără poze, ca să vedeți designul. Se șterg cu un click de mai jos.', 'techstore' ), true ),
				);
				foreach ( $options as $key => $opt ) :
					$disabled = ! $woo && in_array( $key, array( 'woo_pages', 'catalog', 'demo', 'romania', 'configurator' ), true );
					?>
					<tr>
						<th scope="row"><?php echo esc_html( $opt[0] ); ?></th>
						<td><label><input type="checkbox" name="ts_do[]" value="<?php echo esc_attr( $key ); ?>" <?php checked( $opt[2] && ! $disabled ); ?> <?php disabled( $disabled ); ?>> <?php echo esc_html( $opt[1] ); ?></label></td>
					</tr>
				<?php endforeach; ?>
			</tbody></table>
			<?php submit_button( __( 'Configurează magazinul', 'techstore' ) ); ?>
		</form>

		<?php if ( $demo_left ) : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="max-width:760px;margin-top:16px">
				<input type="hidden" name="action" value="techstore_remove_demo">
				<?php wp_nonce_field( 'techstore_remove_demo' ); ?>
				<?php
				/* translators: %d: număr produse */
				submit_button( sprintf( __( 'Șterge cele %d produse demo', 'techstore' ), $demo_left ), 'delete', 'submit', false );
				?>
			</form>
		<?php endif; ?>
	</div>
	<?php
}

/* -------------------------------------------------------------------------
 * Acțiuni
 * ---------------------------------------------------------------------- */

add_action( 'admin_post_techstore_setup', 'techstore_setup_run' );
/**
 * Rulează pașii bifați.
 */
function techstore_setup_run() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Nu aveți permisiunea necesară.', 'techstore' ) );
	}
	check_admin_referer( 'techstore_setup' );

	$do     = array_map( 'sanitize_key', (array) ( $_POST['ts_do'] ?? array() ) );
	$woo    = class_exists( 'WooCommerce' );
	$report = array();

	if ( $woo && in_array( 'romania', $do, true ) ) {
		$report[] = techstore_setup_romania();
	}
	if ( $woo && in_array( 'woo_pages', $do, true ) && class_exists( 'WC_Install' ) ) {
		WC_Install::create_pages();
		$report[] = __( 'Paginile WooCommerce există (Magazin, Coș, Finalizare comandă, Contul meu).', 'techstore' );
	}
	if ( $woo && ( in_array( 'catalog', $do, true ) || in_array( 'demo', $do, true ) ) ) {
		$report[] = techstore_setup_catalog();
	}

	$contact_id = 0;
	if ( in_array( 'contact', $do, true ) || in_array( 'home', $do, true ) ) {
		$contact_id = techstore_setup_contact_page();
		if ( in_array( 'contact', $do, true ) ) {
			$report[] = __( 'Pagina Contact este publicată.', 'techstore' );
		}
	}
	if ( $woo && in_array( 'demo', $do, true ) ) {
		$report[] = techstore_setup_demo();
	}
	if ( in_array( 'home', $do, true ) ) {
		$report[] = techstore_setup_home( $contact_id );
	}
	if ( in_array( 'configurator', $do, true ) ) {
		$report[] = techstore_setup_configurator();
	}
	if ( in_array( 'legal', $do, true ) ) {
		$report[] = techstore_setup_legal();
	}
	if ( in_array( 'menu', $do, true ) ) {
		$report[] = techstore_setup_menu_build( $contact_id );
	}

	flush_rewrite_rules();
	update_option( 'techstore_setup_done', time() );
	set_transient( 'techstore_setup_report', array_filter( $report ), 300 );

	wp_safe_redirect( admin_url( 'admin.php?page=techstore-setup' ) );
	exit;
}

add_action( 'admin_post_techstore_remove_demo', 'techstore_remove_demo_run' );
/**
 * Șterge produsele demo.
 */
function techstore_remove_demo_run() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Nu aveți permisiunea necesară.', 'techstore' ) );
	}
	check_admin_referer( 'techstore_remove_demo' );

	$count = 0;
	foreach ( techstore_demo_product_ids() as $id ) {
		$product = wc_get_product( $id );
		if ( $product ) {
			$product->delete( true );
			++$count;
		}
	}
	/* translators: %d: număr produse */
	set_transient( 'techstore_setup_report', array( sprintf( __( 'Au fost șterse %d produse demo.', 'techstore' ), $count ) ), 300 );
	wp_safe_redirect( admin_url( 'admin.php?page=techstore-setup' ) );
	exit;
}

/* -------------------------------------------------------------------------
 * Pașii
 * ---------------------------------------------------------------------- */

/**
 * Monedă, țară, format preț, permalink-uri.
 *
 * @return string
 */
function techstore_setup_romania() {
	techstore_apply_romania_currency();
	update_option( 'woocommerce_default_country', 'RO' );
	update_option( 'woocommerce_allowed_countries', 'specific' );
	update_option( 'woocommerce_specific_allowed_countries', array( 'RO' ) );
	update_option( 'woocommerce_ship_to_countries', '' );

	if ( '' === (string) get_option( 'permalink_structure' ) ) {
		update_option( 'permalink_structure', '/%postname%/' );
	}
	return __( 'Setări România: lei (RON), vânzare în România, preț 1.299,00 lei, link-uri curate.', 'techstore' );
}

/**
 * Găsește sau creează un termen.
 *
 * @param string $name     Nume.
 * @param string $slug     Slug.
 * @param string $taxonomy Taxonomie.
 * @param int    $parent   Părinte.
 * @return int ID termen sau 0.
 */
function techstore_ensure_term( $name, $slug, $taxonomy, $parent = 0 ) {
	$term = get_term_by( 'slug', $slug, $taxonomy );
	if ( $term ) {
		return (int) $term->term_id;
	}
	$result = wp_insert_term( $name, $taxonomy, array( 'slug' => $slug, 'parent' => $parent ) );
	if ( is_wp_error( $result ) ) {
		$existing = $result->get_error_data( 'term_exists' );
		return $existing ? (int) $existing : 0;
	}
	return (int) $result['term_id'];
}

/**
 * Găsește sau creează un atribut global și îi înregistrează taxonomia în cererea curentă.
 *
 * @param string $slug Slug fără „pa_”.
 * @param string $name Nume.
 * @return int ID atribut sau 0.
 */
function techstore_ensure_attribute( $slug, $name ) {
	$id = (int) wc_attribute_taxonomy_id_by_name( $slug );
	if ( ! $id ) {
		$created = wc_create_attribute(
			array(
				'name'         => $name,
				'slug'         => $slug,
				'type'         => 'select',
				'order_by'     => 'menu_order',
				'has_archives' => false,
			)
		);
		if ( is_wp_error( $created ) ) {
			return 0;
		}
		$id = (int) $created;
	}

	// Taxonomia unui atribut nou se înregistrează abia la următoarea încărcare; o facem acum.
	$taxonomy = wc_attribute_taxonomy_name( $slug );
	if ( ! taxonomy_exists( $taxonomy ) ) {
		register_taxonomy(
			$taxonomy,
			array( 'product' ),
			array(
				'hierarchical' => false,
				'show_ui'      => false,
				'query_var'    => true,
				'rewrite'      => false,
			)
		);
	}
	return $id;
}

/**
 * Categorii și atribute.
 *
 * @return string
 */
function techstore_setup_catalog() {
	$ids = array();
	foreach ( techstore_setup_categories() as $slug => $cat ) {
		$parent       = $cat[1] ? ( $ids[ $cat[1] ] ?? 0 ) : 0;
		$ids[ $slug ] = techstore_ensure_term( $cat[0], $slug, 'product_cat', $parent );
	}
	foreach ( techstore_setup_attributes() as $slug => $name ) {
		techstore_ensure_attribute( $slug, $name );
	}
	return __( 'Categoriile (Componente PC cu 8 subcategorii, Monitoare, Periferice) și cele 14 atribute există.', 'techstore' );
}

/**
 * Găsește o pagină după slug, inclusiv ciorne.
 *
 * @param string $slug Slug.
 * @return int
 */
function techstore_find_page( $slug ) {
	$pages = get_posts(
		array(
			'post_type'      => 'page',
			'name'           => $slug,
			'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
			'posts_per_page' => 1,
			'fields'         => 'ids',
		)
	);
	return $pages ? (int) $pages[0] : 0;
}

/**
 * Creează o pagină dacă nu există.
 *
 * @param string $title   Titlu.
 * @param string $slug    Slug.
 * @param string $content Conținut.
 * @param string $status  Status.
 * @return array{0:int,1:bool} [ID, a fost creată acum]
 */
function techstore_ensure_page( $title, $slug, $content, $status = 'publish' ) {
	$id = techstore_find_page( $slug );
	if ( $id ) {
		return array( $id, false );
	}
	$id = wp_insert_post(
		wp_slash(
			array(
				'post_type'    => 'page',
				'post_title'   => $title,
				'post_name'    => $slug,
				'post_status'  => $status,
				'post_content' => $content,
			)
		)
	);
	return array( is_wp_error( $id ) ? 0 : (int) $id, true );
}

/**
 * Pagina Contact.
 *
 * @return int
 */
function techstore_setup_contact_page() {
	// Datele (telefon, email, WhatsApp, program, adresă) se citesc din setări la fiecare afișare,
	// prin shortcode, deci pagina nu rămâne învechită când se completează setările mai târziu.
	list( $id ) = techstore_ensure_page( 'Contact', 'contact', techstore_contact_page_content() );
	return $id;
}

/**
 * Conținutul unui pattern al temei, citit din fișier.
 *
 * @param string $slug Numele fișierului fără extensie.
 * @return string
 */
function techstore_pattern_content( $slug ) {
	$file = TECHSTORE_DIR . '/patterns/' . $slug . '.php';
	if ( ! file_exists( $file ) ) {
		return '';
	}
	ob_start();
	include $file;
	return trim( (string) ob_get_clean() );
}

/**
 * Pagina principală cu secțiunile temei și link-urile reale ale site-ului.
 *
 * @param int $contact_id ID pagină contact.
 * @return string
 */
function techstore_setup_home( $contact_id ) {
	$existing = techstore_find_page( 'acasa' );
	if ( $existing ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $existing );
		return __( 'Pagina „Acasă” exista deja; este setată ca pagină principală (conținutul nu a fost modificat).', 'techstore' );
	}

	$sections = array( 'hero', 'trust-strip', 'categories', 'featured-products', 'service-banner', 'fps-brands', 'faq' );
	$content  = implode( "\n\n", array_filter( array_map( 'techstore_pattern_content', $sections ) ) );

	// Link-urile din pattern-uri devin link-urile reale ale acestui site.
	$replace = array();
	if ( function_exists( 'wc_get_page_permalink' ) ) {
		$replace['href="/magazin/"'] = 'href="' . esc_url( wc_get_page_permalink( 'shop' ) ) . '"';
	}
	if ( $contact_id ) {
		$replace['href="/contact/"'] = 'href="' . esc_url( get_permalink( $contact_id ) ) . '"';
	}
	if ( taxonomy_exists( 'product_cat' ) ) {
		foreach ( array_keys( techstore_setup_categories() ) as $slug ) {
			$link = get_term_link( $slug, 'product_cat' );
			if ( ! is_wp_error( $link ) ) {
				$replace[ 'href="/categorie-produs/' . $slug . '/"' ] = 'href="' . esc_url( $link ) . '"';
			}
		}
	}
	$content = strtr( $content, $replace );

	list( $id ) = techstore_ensure_page( 'Acasă', 'acasa', $content );
	if ( ! $id ) {
		return __( 'Pagina principală nu a putut fi creată.', 'techstore' );
	}
	update_post_meta( $id, '_wp_page_template', 'template-landing.php' );
	update_option( 'show_on_front', 'page' );
	update_option( 'page_on_front', $id );

	return __( 'Pagina „Acasă” a fost creată cu toate secțiunile și setată ca pagină principală.', 'techstore' );
}

/**
 * Paginile legale: create sau actualizate (doar dacă nu au fost editate manual), publicate,
 * legate de WooCommerce/WordPress și puse în meniul de footer.
 *
 * @return string
 */
function techstore_setup_legal() {
	$created = 0;
	$updated = 0;
	$kept    = 0;
	$ids     = array();

	foreach ( techstore_legal_pages() as $slug => $page ) {
		$content = techstore_legal_to_blocks( $page[1] );
		$id      = techstore_find_page( $slug );

		if ( ! $id ) {
			list( $id ) = techstore_ensure_page( $page[0], $slug, $content, 'publish' );
			$created   += $id ? 1 : 0;
		} else {
			$post    = get_post( $id );
			$current = $post ? (string) $post->post_content : '';
			// Actualizăm doar paginile generate de temă și needitate (ciornele vechi sau textul nostru).
			$untouched = false !== strpos( $current, TECHSTORE_LEGAL_MARKER ) || false !== strpos( $current, 'De completat înainte de publicare' ) || '' === trim( $current );
			if ( $untouched ) {
				wp_update_post( wp_slash( array( 'ID' => $id, 'post_content' => $content, 'post_status' => 'publish' ) ) );
				++$updated;
			} else {
				++$kept;
			}
		}
		if ( $id ) {
			$ids[ $slug ] = (int) $id;
		}
	}

	// Pagina de termeni la checkout și pagina de confidențialitate din WordPress.
	if ( ! empty( $ids['termeni-si-conditii'] ) ) {
		update_option( 'woocommerce_terms_page_id', $ids['termeni-si-conditii'] );
	}
	if ( ! empty( $ids['politica-de-confidentialitate'] ) ) {
		update_option( 'wp_page_for_privacy_policy', $ids['politica-de-confidentialitate'] );
	}

	$menu_note = techstore_setup_footer_menu();

	/* translators: 1: create, 2: actualizate, 3: păstrate */
	return sprintf( __( 'Pagini legale: %1$d create, %2$d actualizate, %3$d păstrate neschimbate (fuseseră editate manual). Termenii sunt setați la checkout. %4$s', 'techstore' ), $created, $updated, $kept, $menu_note );
}

/**
 * Meniul „Footer – Informații” cu paginile legale, pus în locația temei și în cea de footer a Blocksy.
 *
 * @return string
 */
function techstore_setup_footer_menu() {
	$name = 'Footer – Informații';
	$menu = wp_get_nav_menu_object( $name );

	if ( ! $menu ) {
		$menu_id = (int) wp_create_nav_menu( $name );
		foreach ( techstore_footer_legal_slugs() as $slug ) {
			$page_id = techstore_find_page( $slug );
			if ( $page_id && 'publish' === get_post_status( $page_id ) ) {
				wp_update_nav_menu_item(
					$menu_id,
					0,
					array(
						'menu-item-type'      => 'post_type',
						'menu-item-object'    => 'page',
						'menu-item-object-id' => $page_id,
						'menu-item-status'    => 'publish',
					)
				);
			}
		}
		$note = __( 'Meniul „Footer – Informații” a fost creat.', 'techstore' );
	} else {
		$menu_id = (int) $menu->term_id;
		$note    = __( 'Meniul „Footer – Informații” exista deja.', 'techstore' );
	}

	$locations = get_theme_mod( 'nav_menu_locations', array() );
	$locations['techstore_footer'] = $menu_id;
	if ( in_array( 'footer', array_keys( get_registered_nav_menus() ), true ) && empty( $locations['footer'] ) ) {
		$locations['footer'] = $menu_id;
	}
	set_theme_mod( 'nav_menu_locations', $locations );

	return $note;
}

/**
 * Meniul principal, setat în locațiile de header ale Blocksy.
 *
 * @param int $contact_id ID pagină contact.
 * @return string
 */
function techstore_setup_menu_build( $contact_id ) {
	$name = 'Meniu principal';
	$menu = wp_get_nav_menu_object( $name );

	if ( $menu ) {
		$menu_id = (int) $menu->term_id;
		$note    = __( 'Meniul principal exista deja (nu a fost modificat).', 'techstore' );
	} else {
		$menu_id = (int) wp_create_nav_menu( $name );
		$note    = __( 'Meniul principal a fost creat: categoriile și Contact.', 'techstore' );

		if ( taxonomy_exists( 'product_cat' ) ) {
			$parents = array();
			foreach ( techstore_setup_categories() as $slug => $cat ) {
				$term = get_term_by( 'slug', $slug, 'product_cat' );
				if ( ! $term ) {
					continue;
				}
				$item             = wp_update_nav_menu_item(
					$menu_id,
					0,
					array(
						'menu-item-type'      => 'taxonomy',
						'menu-item-object'    => 'product_cat',
						'menu-item-object-id' => $term->term_id,
						'menu-item-parent-id' => $cat[1] ? ( $parents[ $cat[1] ] ?? 0 ) : 0,
						'menu-item-status'    => 'publish',
					)
				);
				$parents[ $slug ] = is_wp_error( $item ) ? 0 : (int) $item;
			}
		}
		if ( $contact_id ) {
			wp_update_nav_menu_item(
				$menu_id,
				0,
				array(
					'menu-item-type'      => 'post_type',
					'menu-item-object'    => 'page',
					'menu-item-object-id' => $contact_id,
					'menu-item-status'    => 'publish',
				)
			);
		}
	}

	// Locațiile Blocksy: menu_1 (header), menu_mobile (off-canvas). Le setăm doar dacă sunt libere.
	$locations  = get_theme_mod( 'nav_menu_locations', array() );
	$registered = array_keys( get_registered_nav_menus() );
	foreach ( array( 'menu_1', 'menu_mobile', 'primary' ) as $location ) {
		if ( in_array( $location, $registered, true ) && empty( $locations[ $location ] ) ) {
			$locations[ $location ] = $menu_id;
		}
	}
	set_theme_mod( 'nav_menu_locations', $locations );

	return $note;
}

/**
 * Produsele demo.
 *
 * @return string
 */
function techstore_setup_demo() {
	if ( techstore_demo_product_ids() ) {
		return __( 'Produsele demo existau deja.', 'techstore' );
	}

	$attributes = techstore_setup_attributes();
	$count      = 0;

	foreach ( techstore_setup_demo_products() as $data ) {
		list( $name, $regular, $sale, $cat_slug, $source, $specs ) = $data;

		$product = new WC_Product_Simple();
		$product->set_name( $name );
		$product->set_status( 'publish' );
		$product->set_regular_price( $regular );
		if ( $sale ) {
			$product->set_sale_price( $sale );
		}
		$cat = get_term_by( 'slug', $cat_slug, 'product_cat' );
		if ( $cat ) {
			$product->set_category_ids( array( (int) $cat->term_id ) );
		}
		$product->set_featured( true );
		$product->set_stock_status( 'instock' );
		$product->set_short_description( 'Produs demonstrativ, adăugat de configurarea temei. Îl puteți șterge din Tech Store → Configurare inițială.' );

		$product_attributes = array();
		foreach ( $specs as $attr_slug => $value ) {
			$attr_id = techstore_ensure_attribute( $attr_slug, $attributes[ $attr_slug ] ?? $attr_slug );
			$tax     = wc_attribute_taxonomy_name( $attr_slug );
			$term_id = $attr_id ? techstore_ensure_term( $value, sanitize_title( $value ), $tax ) : 0;
			if ( ! $term_id ) {
				continue;
			}
			$attribute = new WC_Product_Attribute();
			$attribute->set_id( $attr_id );
			$attribute->set_name( $tax );
			$attribute->set_options( array( $term_id ) );
			$attribute->set_visible( true );
			$attribute->set_variation( false );
			$product_attributes[] = $attribute;
		}
		$product->set_attributes( $product_attributes );
		$product->update_meta_data( '_ts_stock_source', $source );
		$product->update_meta_data( '_ts_demo', '1' );

		if ( $product->save() ) {
			++$count;
		}
	}

	/* translators: %d: număr produse */
	return sprintf( __( '%d produse demo adăugate (apar la „Recomandate acum”).', 'techstore' ), $count );
}

/**
 * ID-urile produselor demo.
 *
 * @return int[]
 */
function techstore_demo_product_ids() {
	return array_map(
		'intval',
		get_posts(
			array(
				'post_type'      => 'product',
				'post_status'    => 'any',
				'posts_per_page' => 50,
				'fields'         => 'ids',
				'meta_key'       => '_ts_demo', // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'     => '1', // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		)
	);
}
