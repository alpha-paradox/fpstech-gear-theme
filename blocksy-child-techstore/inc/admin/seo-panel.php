<?php
/**
 * Tech Store → SEO: setările recomandate pentru Rank Math, cu explicații, copie de siguranță și restaurare.
 *
 * Nimic nu se schimbă singur. La click pe „Aplică”, tema scrie în Rank Math exact valorile din tabel
 * (în opțiunile lui: Titluri și meta, Sitemap, Setări generale, și în meta paginilor). Înainte salvează
 * valorile vechi; „Restaurează” le pune la loc. După aplicare, tot ce s-a scris se editează normal
 * în Rank Math, iar tema nu mai atinge acele valori decât dacă apăsați din nou „Aplică”.
 *
 * Două feluri de reguli:
 *  - „se setează”: valoarea devine cea recomandată (ex. paginile fără schema „Article”);
 *  - „se completează”: se scrie doar dacă acum e gol (ex. descrierea paginii Contact), ca să nu
 *    se calce în picioare ce ați scris deja.
 *
 * @package techstore
 */

defined( 'ABSPATH' ) || exit;

const TECHSTORE_SEO_BACKUP = 'techstore_seo_backup';

/* -------------------------------------------------------------------------
 * Date: opțiunile și meta Rank Math
 * ---------------------------------------------------------------------- */

/**
 * Numele opțiunii Rank Math pentru un grup.
 *
 * @param string $store general | titles | sitemap.
 * @return string
 */
function techstore_seo_store_option( $store ) {
	$map = array(
		'general' => 'rank-math-options-general',
		'titles'  => 'rank-math-options-titles',
		'sitemap' => 'rank-math-options-sitemap',
	);
	return $map[ $store ] ?? '';
}

/**
 * Opțiunile Rank Math dintr-un grup (matrice goală dacă nu există).
 *
 * @param string $store Grupul.
 * @return array
 */
function techstore_seo_store_get( $store ) {
	$value = get_option( techstore_seo_store_option( $store ), array() );
	return is_array( $value ) ? $value : array();
}

/**
 * Rank Math are opțiunile create (asistentul/instalarea a rulat)?
 *
 * @return bool
 */
function techstore_seo_rank_math_ready() {
	if ( ! techstore_seo_rank_math_active() ) {
		return false;
	}
	foreach ( array( 'general', 'titles', 'sitemap' ) as $store ) {
		if ( ! is_array( get_option( techstore_seo_store_option( $store ), null ) ) ) {
			return false;
		}
	}
	return true;
}

/**
 * Numărul de telefon în format internațional (+40…), pentru schema.
 *
 * @param string $phone Telefon așa cum e scris în setări.
 * @return string Gol dacă nu arată a număr.
 */
function techstore_seo_phone_e164( $phone ) {
	$digits = preg_replace( '/[^\d+]/', '', (string) $phone );
	if ( ! is_string( $digits ) || '' === $digits ) {
		return '';
	}
	if ( 0 === strpos( $digits, '+' ) ) {
		return preg_match( '/^\+\d{8,15}$/', $digits ) ? $digits : '';
	}
	if ( 0 === strpos( $digits, '0040' ) ) {
		$digits = '+40' . substr( $digits, 4 );
	} elseif ( 0 === strpos( $digits, '40' ) && strlen( $digits ) >= 11 ) {
		$digits = '+' . $digits;
	} elseif ( 0 === strpos( $digits, '0' ) ) {
		$digits = '+40' . substr( $digits, 1 );
	} else {
		return '';
	}
	return preg_match( '/^\+\d{8,15}$/', $digits ) ? $digits : '';
}

/**
 * Pagina (ID) pentru o cheie din techstore_seo_page_texts().
 *
 * @param string $key front | shop | slug.
 * @return int
 */
function techstore_seo_page_id( $key ) {
	if ( 'front' === $key ) {
		return 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_on_front' ) : 0;
	}
	if ( 'shop' === $key ) {
		$id = function_exists( 'wc_get_page_id' ) ? (int) wc_get_page_id( 'shop' ) : 0;
		return $id > 0 ? $id : 0;
	}
	return function_exists( 'techstore_find_page' ) ? (int) techstore_find_page( $key ) : 0;
}

/* -------------------------------------------------------------------------
 * Lista setărilor recomandate
 * ---------------------------------------------------------------------- */

/**
 * Toate setările recomandate.
 *
 * Fiecare element: id, group, label, why, store (general|titles|sitemap|meta), key, value,
 * mode (set|fill), [post] pentru meta, [empty] valorile socotite „gol” la mode=fill.
 *
 * @return array<int, array<string, mixed>>
 */
function techstore_seo_items() {
	$settings = function_exists( 'techstore_settings' ) ? techstore_settings() : array();
	$items    = array();

	$add = function ( $item ) use ( &$items ) {
		$items[] = $item + array( 'mode' => 'set', 'empty' => array( '', null, array() ) );
	};

	/* ---- Module Rank Math ---- */
	$wanted_modules = array(
		'sitemap'      => array( 'Harta site-ului (Sitemap XML)', 'Fișierul pe care îl citește Google ca să afle toate paginile și produsele. Fără el, Google descoperă site-ul mult mai lent.' ),
		'rich-snippet' => array( 'Date structurate (schema)', 'Spune Google ce e un produs, ce preț are și dacă e în stoc; din asta vin stelele și prețul din rezultate.' ),
		'local-seo'    => array( 'Local SEO (datele firmei)', 'Fără el, tipul afacerii, telefonul, emailul și logo-ul de mai jos nu ajung în datele pe care le citește Google.' ),
		'404-monitor'  => array( 'Monitor 404 (linkuri rupte)', 'Vă arată ce adrese caută lumea și nu mai există, ca să le redirecționați. Un link rupt pierde vizitatori și poziții în Google.' ),
		'redirections' => array( 'Redirecționări', 'Când schimbați adresa unui produs sau a unei pagini, vechea adresă trimite automat la cea nouă, fără să pierdeți poziția din Google.' ),
	);
	if ( class_exists( 'WooCommerce' ) ) {
		$wanted_modules['woocommerce'] = array( 'Integrarea WooCommerce', 'Descrierea scurtă, prețul, stocul și codul produsului ajung corect în titlurile și datele structurate.' );
	}
	foreach ( $wanted_modules as $slug => $def ) {
		$add( array(
			'id' => 'mod_' . $slug, 'group' => 'modules', 'store' => 'module', 'key' => $slug, 'value' => 'on',
			'label' => $def[0], 'why' => $def[1],
		) );
	}

	/* ---- Schema și identitate ---- */
	$add( array(
		'id' => 'kg_type', 'group' => 'identity', 'store' => 'titles', 'key' => 'knowledgegraph_type', 'value' => 'company',
		'label' => 'Site-ul reprezintă o firmă (nu o persoană)',
		'why'   => 'Google înțelege că FpsTech Gear e un magazin/organizație, nu un blog personal. Din asta pornește caseta cu informații despre firmă din rezultate.',
	) );
	$add( array(
		'id' => 'biz_type', 'group' => 'identity', 'store' => 'titles', 'key' => 'local_business_type', 'value' => 'ComputerStore',
		'mode' => 'fill', 'empty' => array( '', null, 'Organization' ),
		'label' => 'Tipul afacerii: magazin de calculatoare',
		'why'   => 'Schema.org are un tip special „ComputerStore”. E mai exact decât „Organization” și ajută Google să vă asocieze cu căutări de magazine de IT.',
	) );
	$add( array(
		'id' => 'org_desc', 'group' => 'identity', 'store' => 'titles', 'key' => 'organization_description',
		'value' => (string) ( $settings['footer_about'] ?? '' ), 'mode' => 'fill',
		'label' => 'Descrierea firmei (din „Text scurt în footer”)',
		'why'   => 'Apare în datele structurate ale organizației. Se ia din Tech Store → Contact și header → Text scurt în footer; o schimbați în Rank Math → Titluri și meta → Local SEO.',
	) );
	$email = (string) ( $settings['email'] ?? '' );
	if ( '' !== $email ) {
		$add( array(
			'id' => 'org_email', 'group' => 'identity', 'store' => 'titles', 'key' => 'email', 'value' => $email, 'mode' => 'fill',
			'label' => 'Email de contact',
			'why'   => 'Luat din Tech Store → Contact și header. Apare în schema organizației.',
		) );
	}
	$phone = techstore_seo_phone_e164( (string) ( $settings['phone'] ?? '' ) );
	if ( '' !== $phone ) {
		$add( array(
			'id' => 'org_phone', 'group' => 'identity', 'store' => 'titles', 'key' => 'phone_numbers',
			'value' => array( array( 'type' => 'customer support', 'number' => $phone ) ), 'mode' => 'fill',
			'label' => 'Telefon de contact (' . $phone . ')',
			'why'   => 'Luat din Tech Store → Contact și header și scris în format internațional. Apare ca punct de contact în schema organizației.',
		) );
	}
	$logo_id  = (int) get_theme_mod( 'custom_logo' );
	$logo_url = $logo_id ? (string) wp_get_attachment_image_url( $logo_id, 'full' ) : '';
	if ( '' !== $logo_url ) {
		$add( array(
			'id' => 'org_logo', 'group' => 'identity', 'store' => 'titles', 'key' => 'knowledgegraph_logo', 'value' => $logo_url, 'mode' => 'fill',
			'label' => 'Logo-ul firmei',
			'why'   => 'Logo-ul din Aspect → Personalizare → Identitatea site-ului. Google îl poate folosi lângă numele firmei în rezultate.',
		) );
		$add( array(
			'id' => 'org_logo_id', 'group' => 'identity', 'store' => 'titles', 'key' => 'knowledgegraph_logo_id', 'value' => (string) $logo_id, 'mode' => 'fill',
			'label' => 'Logo-ul firmei (ID în biblioteca media)',
			'why'   => 'Perechea tehnică a rândului de mai sus (dimensiunile se citesc din ea).',
		) );
		$add( array(
			'id' => 'og_image', 'group' => 'social', 'store' => 'titles', 'key' => 'open_graph_image', 'value' => $logo_url, 'mode' => 'fill',
			'label' => 'Imaginea implicită la distribuire (Facebook, WhatsApp)',
			'why'   => 'Folosită când o pagină nu are imagine proprie. Mai târziu o puteți înlocui cu o imagine 1200×630 în Rank Math → Titluri și meta → Setări globale.',
		) );
		$add( array(
			'id' => 'og_image_id', 'group' => 'social', 'store' => 'titles', 'key' => 'open_graph_image_id', 'value' => (string) $logo_id, 'mode' => 'fill',
			'label' => 'Imaginea implicită la distribuire (ID)',
			'why'   => 'Perechea tehnică a rândului de mai sus.',
		) );
	}
	$add( array(
		'id' => 'page_schema', 'group' => 'schema', 'store' => 'titles', 'key' => 'pt_page_default_rich_snippet', 'value' => 'off',
		'label' => 'Paginile nu mai sunt marcate ca „Article”',
		'why'   => 'Acum pagina principală, Contact etc. sunt declarate către Google ca articole de blog. Greșit pentru un magazin. Rămân marcate ca pagini web simple; produsele își păstrează schema „Product”.',
	) );
	$add( array(
		'id' => 'author_archives', 'group' => 'schema', 'store' => 'titles', 'key' => 'disable_author_archives', 'value' => 'on',
		'label' => 'Fără pagini de autor',
		'why'   => 'Paginile de autor expun numele de utilizator (risc de securitate) și nu aduc nimic unui magazin.',
	) );

	/* ---- Sitemap ---- */
	$add( array(
		'id' => 'sm_authors', 'group' => 'sitemap', 'store' => 'sitemap', 'key' => 'authors_sitemap', 'value' => 'off',
		'label' => 'Autorii nu apar în sitemap',
		'why'   => 'Același motiv ca mai sus: nu publicăm nume de utilizator și nu are rost ca Google să le indexeze.',
	) );
	$add( array(
		'id' => 'sm_cat', 'group' => 'sitemap', 'store' => 'sitemap', 'key' => 'tax_product_cat_sitemap', 'value' => 'on',
		'label' => 'Categoriile de produse apar în sitemap',
		'why'   => 'Paginile de categorie („Plăci video”, „Procesoare”) sunt cele care aduc căutări generale; Google trebuie să le găsească.',
	) );
	$add( array(
		'id' => 'sm_tags', 'group' => 'sitemap', 'store' => 'sitemap', 'key' => 'tax_product_tag_sitemap', 'value' => 'off',
		'label' => 'Etichetele de produse nu apar în sitemap',
		'why'   => 'Etichetele dublează categoriile și diluează indexarea.',
	) );

	/* ---- Setări generale ---- */
	$add( array(
		'id' => 'breadcrumbs', 'group' => 'general', 'store' => 'general', 'key' => 'breadcrumbs', 'value' => 'on',
		'label' => 'Date structurate pentru „Acasă › Categorie › Produs”',
		'why'   => 'Google poate arăta traseul paginii în rezultate, în loc de adresa lungă. Nu schimbă nimic vizibil în pagină (breadcrumb-urile din Blocksy rămân ca acum).',
	) );
	$add( array(
		'id' => 'bc_home', 'group' => 'general', 'store' => 'general', 'key' => 'breadcrumbs_home_label', 'value' => 'Acasă',
		'label' => 'Primul pas din traseu se numește „Acasă”',
		'why'   => 'Implicit Rank Math scrie „Home”. Pe /en/ și /hu/ tema îl traduce singură (Home / Főoldal).',
	) );
	$add( array(
		'id' => 'img_alt', 'group' => 'general', 'store' => 'general', 'key' => 'add_img_alt', 'value' => 'on',
		'label' => 'Text alternativ automat pentru imagini',
		'why'   => 'Imaginile fără „alt” primesc automat numele paginii. Ajută căutarea de imagini și accesibilitatea. Un alt scris de dumneavoastră are prioritate.',
	) );
	$add( array(
		'id' => 'img_alt_fmt', 'group' => 'general', 'store' => 'general', 'key' => 'img_alt_format', 'value' => '%title% %count(alt)%',
		'label' => 'Formatul textului alternativ: titlul paginii + număr',
		'why'   => 'Numărul face ca imaginile aceleiași pagini să nu aibă exact același text.',
	) );

	/* ---- Pagina principală când afișează articole ---- */
	$texts = techstore_seo_page_texts();
	if ( 'page' !== get_option( 'show_on_front' ) ) {
		$add( array(
			'id' => 'home_title', 'group' => 'pages', 'store' => 'titles', 'key' => 'homepage_title', 'value' => $texts['front']['title'],
			'label' => 'Titlul paginii principale',
			'why'   => 'Prima linie albastră din Google. Format: numele magazinului, apoi ce vindeți.',
		) );
		$add( array(
			'id' => 'home_desc', 'group' => 'pages', 'store' => 'titles', 'key' => 'homepage_description', 'value' => $texts['front']['desc'],
			'mode' => 'fill',
			'label' => 'Descrierea paginii principale',
			'why'   => 'Textul de sub titlu în Google.',
		) );
	}

	/* ---- Pagini: titlu, descriere, cuvânt-cheie (se completează doar ce e gol) ---- */
	$page_names = array(
		'front'                         => 'Pagina principală',
		'shop'                          => 'Magazin',
		'contact'                       => 'Contact',
		'configurator-pc'               => 'Configurator PC',
		'despre-noi'                    => 'Despre noi',
		'termeni-si-conditii'           => 'Termeni și condiții',
		'politica-de-confidentialitate' => 'Politica de confidențialitate',
		'politica-de-retur'             => 'Politica de retur',
		'livrare-si-plata'              => 'Livrare și plată',
		'garantie'                      => 'Garanție',
		'politica-de-cookies'           => 'Politica de cookies',
	);
	foreach ( $texts as $key => $text ) {
		$post_id = techstore_seo_page_id( $key );
		if ( ! $post_id ) {
			continue;
		}
		$name = $page_names[ $key ] ?? $key;
		$meta = array(
			'rank_math_title'         => array( 'front' === $key ? '' : $text['title'], 'titlul din Google' ), // Titlurile paginilor le pune tema singură (techstore_seo_auto_title).
			'rank_math_description'   => array( $text['desc'], 'descrierea din Google' ),
			'rank_math_focus_keyword' => array( $text['keyword'], 'cuvântul-cheie principal' ),
		);
		foreach ( $meta as $meta_key => $def ) {
			if ( '' === (string) $def[0] ) {
				continue;
			}
			$add( array(
				'id'    => 'page_' . $key . '_' . $meta_key, 'group' => 'pages', 'store' => 'meta', 'post' => $post_id, 'key' => $meta_key,
				'value' => $def[0], 'mode' => 'fill',
				'label' => $name . ': ' . $def[1],
				'why'   => 'Se scrie doar dacă pagina n-are deja una. O editați în pagină → caseta Rank Math, sau în Rank Math → Titluri și meta.',
			) );
		}
	}

	return $items;
}

/**
 * Valoarea curentă a unui element.
 *
 * @param array $item Elementul.
 * @return mixed
 */
function techstore_seo_item_current( $item ) {
	if ( 'meta' === $item['store'] ) {
		return get_post_meta( (int) $item['post'], $item['key'], true );
	}
	if ( 'module' === $item['store'] ) {
		return in_array( $item['key'], (array) get_option( 'rank_math_modules', array() ), true ) ? 'on' : 'off';
	}
	$opts = techstore_seo_store_get( $item['store'] );
	return array_key_exists( $item['key'], $opts ) ? $opts[ $item['key'] ] : null;
}

/**
 * Starea unui element: ok (nu trebuie făcut nimic) sau todo (se va schimba la „Aplică”).
 *
 * @param array $item    Elementul.
 * @param mixed $current Valoarea curentă.
 * @return string
 */
function techstore_seo_item_status( $item, $current ) {
	if ( 'fill' === $item['mode'] ) {
		$is_empty = in_array( $current, $item['empty'], true ) || ( is_string( $current ) && '' === trim( $current ) );
		return $is_empty ? 'todo' : 'ok';
	}
	return wp_json_encode( $current ) === wp_json_encode( $item['value'] ) ? 'ok' : 'todo';
}

/**
 * Valoare pentru afișare în tabel.
 *
 * @param mixed $value Valoarea.
 * @return string
 */
function techstore_seo_display( $value ) {
	if ( null === $value || '' === $value || array() === $value ) {
		return '—';
	}
	if ( is_array( $value ) ) {
		$value = wp_json_encode( $value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
	}
	$value = (string) $value;
	return mb_strlen( $value ) > 90 ? mb_substr( $value, 0, 88 ) . '…' : $value;
}

/* -------------------------------------------------------------------------
 * Aplicare și restaurare
 * ---------------------------------------------------------------------- */

/**
 * Aplică setările recomandate care diferă de cele curente.
 *
 * @return array{ok:bool, changed:int, error:string}
 */
function techstore_seo_apply() {
	if ( ! techstore_seo_rank_math_ready() ) {
		return array( 'ok' => false, 'changed' => 0, 'error' => 'rank_math' );
	}

	$backup = get_option( TECHSTORE_SEO_BACKUP );
	if ( ! is_array( $backup ) || empty( $backup['time'] ) ) {
		$backup = array( 'time' => time(), 'options' => array(), 'meta' => array() );
	}
	$stores  = array();
	$modules = array();
	$changed = 0;

	foreach ( techstore_seo_items() as $item ) {
		$current = techstore_seo_item_current( $item );
		if ( 'ok' === techstore_seo_item_status( $item, $current ) ) {
			continue;
		}
		++$changed;

		if ( 'module' === $item['store'] ) {
			$modules[] = $item['key'];
			continue;
		}

		if ( 'meta' === $item['store'] ) {
			$tag = $item['post'] . ':' . $item['key'];
			if ( ! isset( $backup['meta'][ $tag ] ) ) {
				$backup['meta'][ $tag ] = array(
					'post'  => (int) $item['post'],
					'key'   => $item['key'],
					'had'   => metadata_exists( 'post', (int) $item['post'], $item['key'] ),
					'value' => $current,
				);
			}
			update_post_meta( (int) $item['post'], $item['key'], $item['value'] );
			continue;
		}

		if ( ! isset( $stores[ $item['store'] ] ) ) {
			$stores[ $item['store'] ] = techstore_seo_store_get( $item['store'] );
		}
		if ( ! isset( $backup['options'][ $item['store'] ][ $item['key'] ] ) ) {
			$backup['options'][ $item['store'] ][ $item['key'] ] = array(
				'had'   => array_key_exists( $item['key'], $stores[ $item['store'] ] ),
				'value' => $current,
			);
		}
		$stores[ $item['store'] ][ $item['key'] ] = $item['value'];
	}

	if ( $modules ) {
		if ( ! isset( $backup['modules'] ) ) {
			$backup['modules'] = array( 'before' => array_values( (array) get_option( 'rank_math_modules', array() ) ) );
		}
		techstore_seo_enable_modules( $modules );
	}

	if ( $changed ) {
		update_option( TECHSTORE_SEO_BACKUP, $backup, false );
		foreach ( $stores as $store => $opts ) {
			update_option( techstore_seo_store_option( $store ), $opts );
		}
		techstore_seo_refresh_rank_math();
	}
	return array( 'ok' => true, 'changed' => $changed, 'error' => '' );
}

/**
 * Pune la loc valorile de dinainte de „Aplică”.
 *
 * @return bool Fals dacă nu există copie.
 */
function techstore_seo_restore() {
	$backup = get_option( TECHSTORE_SEO_BACKUP );
	if ( ! is_array( $backup ) || empty( $backup['time'] ) ) {
		return false;
	}
	foreach ( (array) ( $backup['options'] ?? array() ) as $store => $keys ) {
		$opts = techstore_seo_store_get( $store );
		foreach ( (array) $keys as $key => $old ) {
			if ( ! empty( $old['had'] ) ) {
				$opts[ $key ] = $old['value'];
			} else {
				unset( $opts[ $key ] );
			}
		}
		update_option( techstore_seo_store_option( $store ), $opts );
	}
	foreach ( (array) ( $backup['meta'] ?? array() ) as $old ) {
		if ( ! empty( $old['had'] ) ) {
			update_post_meta( (int) $old['post'], $old['key'], $old['value'] );
		} else {
			delete_post_meta( (int) $old['post'], $old['key'] );
		}
	}
	if ( isset( $backup['modules']['before'] ) && is_array( $backup['modules']['before'] ) ) {
		// Se pun la loc doar modulele pornite de temă; tabelele create rămân (nu strică nimic).
		update_option( 'rank_math_modules', $backup['modules']['before'] );
		delete_option( 'rewrite_rules' );
	}
	delete_option( TECHSTORE_SEO_BACKUP );
	techstore_seo_refresh_rank_math();
	return true;
}

/**
 * Pornește module Rank Math prin API-ul lui (creează și tabelele de care au nevoie).
 *
 * @param string[] $slugs Modulele.
 */
function techstore_seo_enable_modules( $slugs ) {
	if ( ! class_exists( '\RankMath\Helper' ) || ! method_exists( '\RankMath\Helper', 'update_modules' ) ) {
		return;
	}
	$update = array();
	foreach ( $slugs as $slug ) {
		$update[ $slug ] = 'on';
	}
	\RankMath\Helper::update_modules( $update );
	foreach ( $slugs as $slug ) {
		do_action( 'rank_math/module_changed', $slug, 'on' );
	}
	if ( in_array( 'sitemap', $slugs, true ) ) {
		delete_option( 'rewrite_rules' ); // Adresele sitemap-ului se regenerează.
	}
}

/**
 * Cere lui Rank Math să recitească setările și golește cache-ul paginilor.
 */
function techstore_seo_refresh_rank_math() {
	if ( function_exists( 'rank_math' ) ) {
		$rm = rank_math();
		if ( is_object( $rm ) && isset( $rm->settings ) && is_object( $rm->settings ) && method_exists( $rm->settings, 'reset' ) ) {
			$rm->settings->reset();
		}
	}
	do_action( 'litespeed_purge_all' ); // LiteSpeed Cache, dacă e activ.
}

/* -------------------------------------------------------------------------
 * Verificări (nu schimbă nimic)
 * ---------------------------------------------------------------------- */

/**
 * Verificările SEO afișate în panou.
 *
 * @return array<int, array{status:string, label:string, detail:string, url?:string, url_label?:string}>
 */
function techstore_seo_checks() {
	global $wpdb;
	$checks = array();
	$add    = function ( $status, $label, $detail, $url = '', $url_label = '' ) use ( &$checks ) {
		$checks[] = array( 'status' => $status, 'label' => $label, 'detail' => $detail, 'url' => $url, 'url_label' => $url_label );
	};

	if ( techstore_seo_rank_math_active() ) {
		$add( 'ok', 'Rank Math e activ', 'Versiunea ' . ( defined( 'RANK_MATH_VERSION' ) ? RANK_MATH_VERSION : '' ) . '. El produce titlurile, descrierile, sitemap-ul și schema; tema le completează.' );
		if ( ! techstore_seo_rank_math_ready() ) {
			$add( 'error', 'Rank Math nu e configurat complet', 'Rulați asistentul de configurare din Rank Math → Panou, apoi reveniți aici.', admin_url( 'admin.php?page=rank-math-wizard' ), 'Asistent' );
		}
	} else {
		$add( 'error', 'Rank Math nu e activ', 'Fără Rank Math nu există titluri SEO, sitemap și schema. Activați-l din Pluginuri.', admin_url( 'plugins.php' ), 'Pluginuri' );
	}

	if ( '1' === (string) get_option( 'blog_public', '1' ) ) {
		$add( 'ok', 'Site-ul e vizibil în motoarele de căutare', 'Setări → Citire → „Descurajează motoarele de căutare” e debifat.' );
	} else {
		$add( 'error', 'Site-ul cere motoarelor de căutare să NU-l indexeze', 'Setări → Citire → debifați „Descurajează motoarele de căutare să indexeze acest site”.', admin_url( 'options-reading.php' ), 'Citire' );
	}

	if ( 0 === strpos( (string) home_url(), 'https://' ) ) {
		$add( 'ok', 'Site-ul rulează pe HTTPS', 'Adresa începe cu https://.' );
	} else {
		$add( 'error', 'Site-ul nu rulează pe HTTPS', 'Google favorizează HTTPS, iar browserele marchează site-urile fără el ca nesigure. Setări → Generale: ambele adrese cu https://.', admin_url( 'options-general.php' ), 'Setări' );
	}

	if ( function_exists( 'techstore_demo_product_ids' ) ) {
		$demo = count( techstore_demo_product_ids() );
		if ( $demo ) {
			$add( 'warn', $demo . ' produse demonstrative sunt publicate', 'Apar în sitemap și în Google cu descrierea „Produs demonstrativ…”. Ștergeți-le din Tech Store → Configurare inițială înainte să trimiteți sitemap-ul la Google.', admin_url( 'admin.php?page=techstore-setup' ), 'Configurare' );
		} else {
			$add( 'ok', 'Nu există produse demonstrative', 'Doar produsele reale ajung în sitemap.' );
		}
	}

	if ( isset( $wpdb ) && is_object( $wpdb ) ) {
		$empty = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'product' AND post_status = 'publish' AND post_content = '' AND post_excerpt = ''" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		if ( $empty ) {
			$add( 'warn', $empty . ' produse nu au nicio descriere', 'Pagina lor ajunge la Google doar cu un text generat. Un produs cu 2–3 propoziții proprii și specificații se clasează mult mai bine decât unul cu descrierea furnizorului. (Se completează la editarea produsului.)', admin_url( 'edit.php?post_type=product' ), 'Produse' );
		} else {
			$add( 'ok', 'Toate produsele au descriere', 'Descrierea scurtă sau lungă e completată.' );
		}
	}

	if ( '' === (string) get_option( 'permalink_structure', '' ) ) {
		$add( 'warn', 'Adresele sunt de tip ?p=123', 'Setări → Permalink → „Nume articol”. Adresele cu cuvinte (/product/placa-video-x/) se clasează mai bine și arată mai de încredere.', admin_url( 'options-permalink.php' ), 'Permalink' );
	}

	$add( 'ok', 'Harta site-ului (sitemap)', home_url( '/sitemap_index.xml' ) );
	return $checks;
}

/* -------------------------------------------------------------------------
 * Panoul
 * ---------------------------------------------------------------------- */

/**
 * Etichetele grupurilor din tabel.
 *
 * @return array<string, string>
 */
function techstore_seo_group_labels() {
	return array(
		'modules'  => 'Funcții Rank Math care trebuie să fie pornite',
		'identity' => 'Cine sunteți (identitatea firmei pentru Google)',
		'social'   => 'Distribuire pe rețele sociale',
		'schema'   => 'Schema și arhive',
		'sitemap'  => 'Sitemap (harta site-ului)',
		'general'  => 'Setări generale',
		'pages'    => 'Titlul și descrierea paginilor principale',
	);
}

/**
 * Panoul de sus al tabului SEO.
 */
function techstore_seo_render_panel() {
	$items   = techstore_seo_items();
	$ready   = techstore_seo_rank_math_ready();
	$backup  = get_option( TECHSTORE_SEO_BACKUP );
	$todo    = 0;
	$grouped = array();
	foreach ( $items as $item ) {
		$current          = techstore_seo_item_current( $item );
		$item['current']  = $current;
		$item['status']   = techstore_seo_item_status( $item, $current );
		$todo            += 'todo' === $item['status'] ? 1 : 0;
		$grouped[ $item['group'] ][] = $item;
	}
	$checks = techstore_seo_checks();
	?>
	<div class="ts-admin__card">
		<h2><?php esc_html_e( 'Cum funcționează SEO aici', 'techstore' ); ?></h2>
		<p><?php esc_html_e( 'SEO înseamnă ca Google să înțeleagă ce vindeți și să vă arate paginile la căutările potrivite. Pe acest site SEO-ul îl face pluginul Rank Math (titluri, descrieri, harta site-ului, date structurate). Tema nu îl înlocuiește, ci face trei lucruri în plus:', 'techstore' ); ?></p>
		<ol>
			<li><strong><?php esc_html_e( 'Aplică setările recomandate în Rank Math', 'techstore' ); ?></strong> — <?php esc_html_e( 'cu un click, de mai jos, cu copie de siguranță. Apoi le modificați oricând în Rank Math.', 'techstore' ); ?></li>
			<li><strong><?php esc_html_e( 'Traduce SEO-ul în engleză și maghiară', 'techstore' ); ?></strong> — <?php esc_html_e( 'titlul și descrierea din Google pentru /en/ și /hu/ (altfel ar rămâne în română).', 'techstore' ); ?></li>
			<li><strong><?php esc_html_e( 'Curăță ce strică clasamentul', 'techstore' ); ?></strong> — <?php esc_html_e( 'variantele de filtrare/sortare nu mai sunt indexate, iar paginile fără descriere primesc una automată.', 'techstore' ); ?></li>
		</ol>
		<p class="description"><?php esc_html_e( 'Ghidul complet, pe înțelesul tuturor, e în fișierul SEO-GHID.md din folderul temei și în README.', 'techstore' ); ?></p>
	</div>

	<div class="ts-admin__card">
		<h2><?php esc_html_e( 'Verificări', 'techstore' ); ?></h2>
		<table class="widefat striped ts-admin__checks"><tbody>
			<?php foreach ( $checks as $check ) : ?>
				<tr>
					<td class="ts-admin__check-icon"><span class="ts-dot ts-dot--<?php echo esc_attr( $check['status'] ); ?>"></span></td>
					<td><strong><?php echo esc_html( $check['label'] ); ?></strong><br><span class="description"><?php echo esc_html( $check['detail'] ); ?></span></td>
					<td class="ts-admin__check-fix">
						<?php if ( ! empty( $check['url'] ) ) : ?>
							<a class="button button-small" href="<?php echo esc_url( $check['url'] ); ?>"><?php echo esc_html( $check['url_label'] ?: __( 'Rezolvă', 'techstore' ) ); ?></a>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
		</tbody></table>
	</div>

	<div class="ts-admin__card">
		<h2><?php esc_html_e( 'Setările recomandate pentru Rank Math', 'techstore' ); ?></h2>
		<?php if ( ! $ready ) : ?>
			<div class="notice notice-warning inline"><p><?php esc_html_e( 'Rank Math nu e activ sau nu e configurat. Activați-l și rulați asistentul lui, apoi reveniți aici.', 'techstore' ); ?></p></div>
		<?php else : ?>
			<p>
				<?php
				printf(
					/* translators: %d: număr de setări */
					esc_html__( 'Dintre setările de mai jos, %d diferă acum de recomandare. „Se setează” = devine valoarea recomandată; „Se completează” = se scrie doar dacă acum e gol, ca să nu se calce ce ați scris deja.', 'techstore' ),
					(int) $todo
				);
				?>
			</p>
		<?php endif; ?>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ts-admin__actions">
			<?php wp_nonce_field( 'techstore_tool' ); ?>
			<input type="hidden" name="action" value="techstore_tool">
			<input type="hidden" name="return_tab" value="seo">
			<button type="submit" name="tool" value="seo_apply" class="button button-primary button-large" <?php disabled( ! $ready || ! $todo ); ?>><?php esc_html_e( 'Aplică setările recomandate în Rank Math', 'techstore' ); ?></button>
			<?php if ( is_array( $backup ) && ! empty( $backup['time'] ) ) : ?>
				<button type="submit" name="tool" value="seo_restore" class="button button-large" data-confirm="<?php esc_attr_e( 'Puneți la loc valorile Rank Math de dinainte de „Aplică”?', 'techstore' ); ?>">
					<?php
					/* translators: %s: data */
					printf( esc_html__( 'Restaurează valorile de dinainte (%s)', 'techstore' ), esc_html( wp_date( 'j F Y, H:i', (int) $backup['time'] ) ) );
					?>
				</button>
			<?php endif; ?>
		</form>

		<?php foreach ( techstore_seo_group_labels() as $group => $group_label ) : ?>
			<?php
			if ( empty( $grouped[ $group ] ) ) {
				continue;
			}
			?>
			<h3><?php echo esc_html( $group_label ); ?></h3>
			<table class="widefat striped ts-admin__checks"><tbody>
				<?php foreach ( $grouped[ $group ] as $item ) : ?>
					<tr>
						<td class="ts-admin__check-icon"><span class="ts-dot ts-dot--<?php echo 'ok' === $item['status'] ? 'ok' : 'warn'; ?>"></span></td>
						<td>
							<strong><?php echo esc_html( $item['label'] ); ?></strong>
							<span class="ts-pill"><?php echo 'fill' === $item['mode'] ? esc_html__( 'se completează', 'techstore' ) : esc_html__( 'se setează', 'techstore' ); ?></span><br>
							<span class="description"><?php echo esc_html( $item['why'] ); ?></span>
							<?php if ( 'todo' === $item['status'] ) : ?>
								<br><span class="description"><?php esc_html_e( 'Acum:', 'techstore' ); ?> <code><?php echo esc_html( techstore_seo_display( $item['current'] ) ); ?></code> → <code><?php echo esc_html( techstore_seo_display( $item['value'] ) ); ?></code></span>
							<?php else : ?>
								<br><span class="description"><?php esc_html_e( 'Acum:', 'techstore' ); ?> <code><?php echo esc_html( techstore_seo_display( $item['current'] ) ); ?></code></span>
							<?php endif; ?>
						</td>
						<td class="ts-admin__check-fix"><?php echo 'ok' === $item['status'] ? esc_html__( 'Gata', 'techstore' ) : esc_html__( 'De aplicat', 'techstore' ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody></table>
		<?php endforeach; ?>
	</div>

	<div class="ts-admin__card">
		<h2><?php esc_html_e( 'Ce rămâne în sarcina dumneavoastră (nu se poate face din temă)', 'techstore' ); ?></h2>
		<ol>
			<li><strong><?php esc_html_e( 'Google Search Console', 'techstore' ); ?></strong> — <?php esc_html_e( 'adăugați site-ul (search.google.com/search-console), verificați proprietatea și trimiteți sitemap-ul de mai sus. Fără asta, Google află de site mult mai greu. Rank Math → Analytics se poate conecta la el.', 'techstore' ); ?></li>
			<li><strong><?php esc_html_e( 'Descrieri proprii la produse', 'techstore' ); ?></strong> — <?php esc_html_e( 'cel mai mare câștig SEO pentru un magazin. 2–3 propoziții scrise de dumneavoastră + specificații; nu copiați textul furnizorului.', 'techstore' ); ?></li>
			<li><strong><?php esc_html_e( 'Adresa și programul în Rank Math → Titluri și meta → Local SEO', 'techstore' ); ?></strong> — <?php esc_html_e( 'adresa se completează pe câmpuri (stradă, oraș, județ, cod poștal); tema n-o poate descompune corect din textul liber.', 'techstore' ); ?></li>
			<li><strong><?php esc_html_e( 'Profil Google Business', 'techstore' ); ?></strong> — <?php esc_html_e( 'dacă aveți punct de lucru, apare pe hartă și în căutările locale.', 'techstore' ); ?></li>
			<li><strong><?php esc_html_e( 'Linkuri către profilurile sociale', 'techstore' ); ?></strong> — <?php esc_html_e( 'Rank Math → Titluri și meta → Setări globale (Facebook, Instagram, YouTube…).', 'techstore' ); ?></li>
			<li><strong><?php esc_html_e( 'Imagini bune la produse', 'techstore' ); ?></strong> — <?php esc_html_e( 'poze reale, clare, cu nume de fișier descriptiv (rtx-4060-asus.jpg, nu IMG_1234.jpg).', 'techstore' ); ?></li>
		</ol>
	</div>
	<?php
}

/* -------------------------------------------------------------------------
 * Mesaje
 * ---------------------------------------------------------------------- */

add_filter( 'techstore_admin_messages', 'techstore_seo_admin_messages' );
/**
 * Mesajele de după „Aplică” / „Restaurează”.
 *
 * @param array $messages Mesajele existente.
 * @return array
 */
function techstore_seo_admin_messages( $messages ) {
	$messages['seo_ok']        = array( 'success', __( 'Setările SEO au fost aplicate în Rank Math. Goliți cache-ul LiteSpeed și verificați cu „Vizualizare cod sursă” sau cu un instrument SEO. Valorile se pot edita în Rank Math.', 'techstore' ) );
	$messages['seo_none']      = array( 'success', __( 'Nimic de aplicat: Rank Math are deja setările recomandate.', 'techstore' ) );
	$messages['seo_no_rm']     = array( 'error', __( 'Rank Math nu e activ sau nu e configurat. Activați-l, rulați asistentul lui și reîncercați.', 'techstore' ) );
	$messages['seo_restored']  = array( 'success', __( 'Valorile Rank Math de dinainte de „Aplică” au fost restaurate.', 'techstore' ) );
	$messages['seo_no_backup'] = array( 'error', __( 'Nu există nicio copie SEO de restaurat.', 'techstore' ) );
	return $messages;
}
