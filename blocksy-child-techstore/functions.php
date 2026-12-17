<?php
/**
 * Tech Store – temă copil pentru Blocksy.
 *
 * Panoul de setări: meniul „Tech Store” din admin.
 *
 * Tema se ocupă de aspect și afișare, plus (din 3.0.0) gestiunea produselor: costuri, calculator de
 * preț, import din Excel/CSV și API-ul prin care inventarul principal citește și actualizează stocul.
 * Feed-urile automate ale furnizorilor rămân în pluginuri separate.
 *
 * @package techstore
 */

defined( 'ABSPATH' ) || exit;

define( 'TECHSTORE_VERSION', '3.10.2' );
define( 'TECHSTORE_DIR', get_stylesheet_directory() );
define( 'TECHSTORE_URI', get_stylesheet_directory_uri() );

// Setări (încărcate primele: tot restul depinde de ele).
require_once TECHSTORE_DIR . '/inc/settings-schema.php';
require_once TECHSTORE_DIR . '/inc/settings.php';

// Front-end.
require_once TECHSTORE_DIR . '/inc/helpers.php';
require_once TECHSTORE_DIR . '/inc/i18n.php';         // Limbile (RO/EN/HU): adrese, locale, comutator. Rulează înaintea restului.
require_once TECHSTORE_DIR . '/inc/i18n-content.php'; // Traducerea conținutului.
require_once TECHSTORE_DIR . '/inc/security.php';     // Securitate: antete, XML-RPC, utilizatori, autentificare.
require_once TECHSTORE_DIR . '/inc/seo.php';          // SEO: completează Rank Math (traduceri, descrieri, filtre noindex, robots.txt).
require_once TECHSTORE_DIR . '/inc/design.php';
require_once TECHSTORE_DIR . '/inc/setup.php';
require_once TECHSTORE_DIR . '/inc/header.php';
require_once TECHSTORE_DIR . '/inc/patterns.php';
require_once TECHSTORE_DIR . '/inc/hero-pc.php';      // Prima secțiune a paginii principale: calculator + lumini LED.
require_once TECHSTORE_DIR . '/inc/local-font.php';    // Fontul Inter de pe site, fără Google Fonts.
require_once TECHSTORE_DIR . '/inc/performance.php';   // Viteză: font neblocant, fără cererea pentru coș când coșul e gol.
require_once TECHSTORE_DIR . '/inc/currency.php'; // Filtrele se aplică doar când WooCommerce le apelează.
require_once TECHSTORE_DIR . '/inc/localization.php';
require_once TECHSTORE_DIR . '/inc/legal-content.php';
require_once TECHSTORE_DIR . '/inc/footer.php';
require_once TECHSTORE_DIR . '/inc/withdrawal.php';   // Retragerea online din contract (art. 11¹ OUG 34/2014).
require_once TECHSTORE_DIR . '/inc/brands.php';
require_once TECHSTORE_DIR . '/inc/contact.php';
require_once TECHSTORE_DIR . '/inc/contact-form.php'; // Formularul de contact (trimite pe email).
require_once TECHSTORE_DIR . '/inc/pricing.php';        // Formula prețului (aceeași ca în Excel): funcții pure.
require_once TECHSTORE_DIR . '/inc/inventory-api.php';  // API de inventar (oprit implicit, cu token).

if ( class_exists( 'WooCommerce' ) ) {
	require_once TECHSTORE_DIR . '/inc/woocommerce.php';
	require_once TECHSTORE_DIR . '/inc/configurator.php';
	require_once TECHSTORE_DIR . '/inc/filters.php';
	require_once TECHSTORE_DIR . '/inc/featured.php';       // „Recomandate acum” pe prima pagină: cele mai populare, la alegerea clientului.
	require_once TECHSTORE_DIR . '/inc/checkout-terms.php'; // Căsuța de termeni la finalizarea comenzii.
}

// Admin.
if ( is_admin() ) {
	require_once TECHSTORE_DIR . '/inc/admin/system-status.php';
	require_once TECHSTORE_DIR . '/inc/admin/settings-page.php';
	require_once TECHSTORE_DIR . '/inc/admin/setup-wizard.php';
	require_once TECHSTORE_DIR . '/inc/admin/migrations.php';
	require_once TECHSTORE_DIR . '/inc/admin/seo-panel.php';
	require_once TECHSTORE_DIR . '/inc/products-data.php';
	require_once TECHSTORE_DIR . '/inc/admin/products.php';
	require_once TECHSTORE_DIR . '/inc/admin/products-texts.php';
	require_once TECHSTORE_DIR . '/inc/admin/price-calculator.php';
	require_once TECHSTORE_DIR . '/inc/admin/inventory-connection.php';
	if ( class_exists( 'WooCommerce' ) ) {
		require_once TECHSTORE_DIR . '/inc/admin/product-stock.php';
	}
}
