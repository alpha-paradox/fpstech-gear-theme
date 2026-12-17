<?php
/**
 * Lista tuturor setărilor temei: tab, tip, etichetă, valoare implicită.
 *
 * Din această listă se construiesc automat panoul de setări, valorile implicite,
 * validarea, resetarea (totală sau pe tab) și exportul/importul.
 *
 * Câmpurile cu cheia „woo” sunt sincronizate cu opțiunea WooCommerce indicată:
 * sursa adevărului rămâne WooCommerce, panoul doar o afișează și o modifică.
 *
 * @package techstore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Taburile panoului.
 *
 * @return array<string, array{title:string, intro:string}>
 */
function techstore_settings_tabs() {
	return array(
		'general'  => array(
			'title' => __( 'Contact și header', 'techstore' ),
			'intro' => __( 'Datele de contact afișate în bara de sus, pe pagina de contact și în butonul WhatsApp.', 'techstore' ),
		),
		'company'  => array(
			'title' => __( 'Firmă', 'techstore' ),
			'intro' => __( 'Datele firmei apar automat în footer și în paginile legale (Termeni, Confidențialitate, Retur etc.). Le completați o singură dată aici.', 'techstore' ),
		),
		'design'   => array(
			'title' => __( 'Design', 'techstore' ),
			'intro' => __( 'Schema de culori, culoarea de accent și formele. Culorile pentru hover și contrast se calculează automat.', 'techstore' ),
		),
		'shop'     => array(
			'title' => __( 'Magazin', 'techstore' ),
			'intro' => __( 'Ce se afișează pe cardurile de produs, pe pagina de produs și în coș.', 'techstore' ),
		),
		'brands'   => array(
			'title' => __( 'FPS Brands', 'techstore' ),
			'intro' => __( 'Secțiunea „FPS Brands” de pe pagina principală: 4 carduri cu linkuri către celelalte site-uri și proiecte, plus panoul de service. Un card fără titlu nu se afișează; un card fără link apare cu „În curând”.', 'techstore' ),
		),
		'languages' => array(
			'title' => __( 'Limbi', 'techstore' ),
			'intro' => __( 'Română (implicită), engleză și maghiară, cu comutator în bara de sus. Româna rămâne pe adresele de acum; engleza și maghiara au prefix în adresă (/en/, /hu/). Textele temei sunt traduse complet; textele scrise de dumneavoastră în pagini și în setări se traduc în „Traduceri proprii”.', 'techstore' ),
		),
		'seo'      => array(
			'title' => __( 'SEO', 'techstore' ),
			'intro' => __( 'SEO se face în Rank Math; tema doar îl completează. Aici aplicați setările recomandate în Rank Math (cu copie de siguranță) și vedeți ce a făcut tema pentru Google. Tot ce se aplică rămâne editabil în Rank Math.', 'techstore' ),
		),
		'pricing'  => array(
			'title' => __( 'Prețuri și furnizor', 'techstore' ),
			'intro' => __( 'Valorile implicite ale calculatorului de preț (TVA la achiziție, comision, rezerve, marjă dorită, ambalaj) și datele furnizorului. Se aplică în Tech Store → Calculator preț, în Tech Store → Produse și la importul de produse. Fiecare produs își poate păstra costurile lui.', 'techstore' ),
		),
		'compliance' => array(
			'title' => __( 'NETOPIA și ANPC', 'techstore' ),
			'intro' => __( 'Ce cere NETOPIA la verificarea site-ului: sigla NETOPIA, pictograma ANPC pentru soluționarea alternativă a litigiilor (SAL), formularul online de retragere din contract (art. 11¹ din OUG 34/2014) și paginile legale. Ghidul complet: NETOPIA-GHID.md din folderul temei. Plata cu cardul o face pluginul oficial NETOPIA Payments, nu tema.', 'techstore' ),
		),
		'security' => array(
			'title' => __( 'Securitate', 'techstore' ),
			'intro' => __( 'Întăriri de securitate pentru partea publică a site-ului: antete de securitate, închiderea unor căi folosite de atacatori și limitarea încercărilor de autentificare. Sunt pornite implicit. Ce ține de server (SSL, backup, firewall) nu se poate face din temă: vezi raportul de securitate.', 'techstore' ),
		),
		'currency' => array(
			'title' => __( 'Monedă și prețuri', 'techstore' ),
			'intro' => __( 'Moneda magazinului și formatul prețului. Primele câmpuri sunt aceleași cu cele din WooCommerce → Setări → General și se sincronizează.', 'techstore' ),
		),
		'modules'  => array(
			'title' => __( 'Module și depanare', 'techstore' ),
			'intro' => __( 'Dacă ceva nu arată bine, dezactivați pe rând modulele de mai jos ca să găsiți cauza. „Mod sigur” oprește tot ce adaugă tema copil.', 'techstore' ),
		),
	);
}

/**
 * Câmpurile.
 *
 * @return array<string, array<string, mixed>>
 */
function techstore_settings_fields() {
	$currencies = array(
		'RON' => __( 'Leu românesc (RON)', 'techstore' ),
		'EUR' => __( 'Euro (EUR)', 'techstore' ),
		'USD' => __( 'Dolar american (USD)', 'techstore' ),
		'GBP' => __( 'Liră sterlină (GBP)', 'techstore' ),
		'HUF' => __( 'Forint maghiar (HUF)', 'techstore' ),
		'MDL' => __( 'Leu moldovenesc (MDL)', 'techstore' ),
	);

	$icons = array(
		'globe'   => __( 'Glob (site)', 'techstore' ),
		'gamepad' => __( 'Consolă / gaming', 'techstore' ),
		'laptop'  => __( 'Laptop', 'techstore' ),
		'monitor' => __( 'Monitor', 'techstore' ),
		'cpu'     => __( 'Procesor', 'techstore' ),
		'wrench'  => __( 'Service', 'techstore' ),
		'users'   => __( 'Comunitate', 'techstore' ),
		'chat'    => __( 'Suport', 'techstore' ),
		'bolt'    => __( 'Fulger', 'techstore' ),
		'shield'  => __( 'Garanție', 'techstore' ),
		'phone'   => __( 'Telefon', 'techstore' ),
		'mail'    => __( 'Email', 'techstore' ),
		'arrow'   => __( 'Săgeată', 'techstore' ),
	);

	$fields = array(
		/* ---- Contact și header ---- */
		'utility_bar'          => array( 'tab' => 'general', 'type' => 'checkbox', 'default' => true, 'label' => __( 'Bara de sus', 'techstore' ), 'desc' => __( 'Bară subțire deasupra headerului, cu mesaj, telefon și email.', 'techstore' ) ),
		'utility_text'         => array( 'tab' => 'general', 'type' => 'text', 'default' => 'Livrare în toată țara prin curier', 'label' => __( 'Mesaj în bara de sus', 'techstore' ) ),
		'phone'                => array( 'tab' => 'general', 'type' => 'text', 'default' => '', 'label' => __( 'Telefon', 'techstore' ), 'placeholder' => '07xx xxx xxx' ),
		'email'                => array( 'tab' => 'general', 'type' => 'email', 'default' => '', 'label' => __( 'Email', 'techstore' ), 'placeholder' => 'contact@domeniu.ro' ),
		'whatsapp_enabled'     => array( 'tab' => 'general', 'type' => 'checkbox', 'default' => true, 'label' => __( 'Buton WhatsApp', 'techstore' ), 'desc' => __( 'Buton flotant în colțul din dreapta jos. Pe pagina de produs trimite și numele produsului.', 'techstore' ) ),
		'whatsapp'             => array( 'tab' => 'general', 'type' => 'text', 'default' => '', 'label' => __( 'Număr WhatsApp', 'techstore' ), 'placeholder' => '07xx xxx xxx', 'desc' => __( 'Fără număr, butonul nu apare.', 'techstore' ) ),
		'whatsapp_message'     => array( 'tab' => 'general', 'type' => 'text', 'default' => 'Bună ziua! Am o întrebare despre un produs.', 'label' => __( 'Mesaj WhatsApp precompletat', 'techstore' ) ),
		'extra_button_enabled' => array( 'tab' => 'general', 'type' => 'checkbox', 'default' => true, 'label' => __( 'Buton configurabil deasupra WhatsApp', 'techstore' ), 'desc' => __( 'Al doilea buton plutitor, în dreapta jos, deasupra butonului WhatsApp. Se completează textul, linkul și iconița mai jos. Fără text sau fără link, butonul nu apare.', 'techstore' ) ),
		'extra_button_label'   => array( 'tab' => 'general', 'type' => 'text', 'default' => 'Configurator PC', 'label' => __( 'Buton – text', 'techstore' ), 'desc' => __( 'Pe telefon apare doar iconița.', 'techstore' ) ),
		'extra_button_url'     => array( 'tab' => 'general', 'type' => 'text', 'default' => '/configurator-pc/', 'label' => __( 'Buton – link', 'techstore' ), 'placeholder' => 'https://exemplu.ro', 'desc' => __( 'Link din acest site (/contact/), adresă completă (https://…), tel:0732123456 sau mailto:adresa@exemplu.ro. Linkurile către alte site-uri se deschid în tab nou.', 'techstore' ) ),
		'extra_button_icon'    => array( 'tab' => 'general', 'type' => 'select', 'default' => 'cpu', 'label' => __( 'Buton – iconiță', 'techstore' ), 'options' => $icons ),

		'footer_info'          => array( 'tab' => 'general', 'type' => 'checkbox', 'default' => true, 'label' => __( 'Footer cu informații', 'techstore' ), 'desc' => __( 'Coloane cu contact, categorii, pagini legale și protecția consumatorului (ANPC), deasupra footer-ului Blocksy.', 'techstore' ) ),
		'footer_about'         => array( 'tab' => 'general', 'type' => 'text', 'default' => 'Componente PC, periferice și sisteme gaming, cu verificare de compatibilitate și consultanță tehnică.', 'label' => __( 'Text scurt în footer', 'techstore' ) ),
		'hide_blocksy_copyright' => array( 'tab' => 'general', 'type' => 'checkbox', 'default' => true, 'label' => __( 'Ascunde rândul de copyright Blocksy', 'techstore' ), 'desc' => __( 'Footer-ul cu informații are deja propriul rând de copyright (cu datele firmei). Evită afișarea lui de două ori. Funcționează doar cât timp footer-ul cu informații e activ.', 'techstore' ) ),

		'contact_form'         => array( 'tab' => 'general', 'type' => 'checkbox', 'default' => true, 'label' => __( 'Formular de contact', 'techstore' ), 'desc' => __( 'Pe pagina Contact, sub carduri (sau oriunde, cu [techstore_formular_contact]). Mesajul pleacă pe email cu toate datele clientului; „Răspunde” din email ajunge direct la client. O copie rămâne 12 luni în Tech Store → Mesaje contact, ca să nu se piardă dacă emailul nu ajunge.', 'techstore' ) ),
		'contact_form_email'   => array( 'tab' => 'general', 'type' => 'email', 'default' => '', 'label' => __( 'Emailul care primește mesajele', 'techstore' ), 'desc' => __( 'Gol = emailul de mai sus.', 'techstore' ) ),

		/* ---- Firmă ---- */
		'company_name'         => array( 'tab' => 'company', 'type' => 'text', 'default' => '', 'label' => __( 'Denumire firmă', 'techstore' ), 'placeholder' => 'Exemplu SRL' ),
		'company_cui'          => array( 'tab' => 'company', 'type' => 'text', 'default' => '', 'label' => __( 'CUI / CIF', 'techstore' ), 'placeholder' => 'RO12345678' ),
		'company_reg'          => array( 'tab' => 'company', 'type' => 'text', 'default' => '', 'label' => __( 'Nr. Registrul Comerțului', 'techstore' ), 'placeholder' => 'J12/1234/2024' ),
		'company_address'      => array( 'tab' => 'company', 'type' => 'text', 'default' => '', 'label' => __( 'Sediul social', 'techstore' ), 'placeholder' => 'Str. Exemplu nr. 1, Cluj-Napoca, jud. Cluj' ),
		'company_return_addr'  => array( 'tab' => 'company', 'type' => 'text', 'default' => '', 'label' => __( 'Adresă pentru retururi', 'techstore' ), 'desc' => __( 'Gol = sediul social.', 'techstore' ) ),
		'company_hours'        => array( 'tab' => 'company', 'type' => 'text', 'default' => 'Luni – Vineri, 09:00 – 18:00', 'label' => __( 'Program', 'techstore' ) ),

		/* ---- Design ---- */
		'scheme'               => array( 'tab' => 'design', 'type' => 'select', 'default' => 'dark', 'label' => __( 'Schemă de culori', 'techstore' ), 'options' => array( 'dark' => __( 'Întunecată', 'techstore' ), 'light' => __( 'Deschisă', 'techstore' ) ), 'desc' => __( 'Bara de sus și footer-ul rămân închise în ambele scheme.', 'techstore' ) ),
		'accent'               => array( 'tab' => 'design', 'type' => 'color', 'default' => '#1682ff', 'label' => __( 'Culoare de accent', 'techstore' ), 'desc' => __( 'Butoane, link-uri, iconițe. Dacă e prea deschisă pentru text alb, butoanele o închid automat.', 'techstore' ) ),
		'sale_color'           => array( 'tab' => 'design', 'type' => 'color', 'default' => '#e5384b', 'label' => __( 'Culoare badge reducere', 'techstore' ) ),
		'image_well'           => array( 'tab' => 'design', 'type' => 'color', 'default' => '#f3f6fa', 'label' => __( 'Fundal imagini produs', 'techstore' ), 'desc' => __( 'Zona din spatele pozelor. Deschisă, pentru pozele pe fundal alb de la furnizori.', 'techstore' ) ),
		'radius'               => array( 'tab' => 'design', 'type' => 'select', 'default' => '20', 'label' => __( 'Colțuri', 'techstore' ), 'options' => array( '0' => __( 'Drepte', 'techstore' ), '8' => __( 'Puțin rotunjite', 'techstore' ), '14' => __( 'Rotunjite', 'techstore' ), '20' => __( 'Foarte rotunjite', 'techstore' ) ) ),
		'container_width'      => array( 'tab' => 'design', 'type' => 'number', 'default' => 1290, 'min' => 960, 'max' => 1920, 'label' => __( 'Lățime conținut (px)', 'techstore' ) ),
		'glow'                 => array( 'tab' => 'design', 'type' => 'checkbox', 'default' => true, 'label' => __( 'Lumină în fundal', 'techstore' ), 'desc' => __( 'Gradient discret în partea de sus a paginii.', 'techstore' ) ),
		'hero_pc'              => array( 'tab' => 'design', 'type' => 'checkbox', 'default' => true, 'label' => __( 'Calculator cu lumini LED în prima secțiune', 'techstore' ), 'desc' => __( 'Prima secțiune a paginii principale primește fundal închis cu lumini LED și poza unui calculator în dreapta (pe telefon, deasupra textului). Textul și butoanele rămân cele din pagină. Debifat: secțiunea arată ca înainte.', 'techstore' ) ),
		'hero_pc_image'        => array( 'tab' => 'design', 'type' => 'text', 'default' => '', 'label' => __( 'Poza calculatorului (adresa imaginii)', 'techstore' ), 'placeholder' => 'https://fpstech-gear.ro/wp-content/uploads/…/calculator.webp', 'desc' => __( 'Gol = poza din temă. Folosiți o imagine PNG sau WebP cu fundal transparent (doar calculatorul), de preferat 1000 px lățime și sub 200 KB.', 'techstore' ) ),
		'hero_pc_alt'          => array( 'tab' => 'design', 'type' => 'text', 'default' => 'Calculator gaming asamblat, cu iluminare albastră', 'label' => __( 'Poza calculatorului – descriere (text alternativ)', 'techstore' ), 'desc' => __( 'Ce vede Google și ce citesc cititoarele de ecran în locul pozei.', 'techstore' ) ),
		'hero_pc_motion'       => array( 'tab' => 'design', 'type' => 'checkbox', 'default' => true, 'label' => __( 'Luminile se mișcă', 'techstore' ), 'desc' => __( 'Benzile LED, strălucirea și platforma de sub calculator au animații lente. Debifat: rămân aprinse, fără mișcare. Vizitatorii care au cerut „mai puțină mișcare” în telefon sau calculator le văd mereu fără mișcare.', 'techstore' ) ),
		'shop_banner_led'      => array( 'tab' => 'design', 'type' => 'checkbox', 'default' => true, 'label' => __( 'Banda de sus din Magazin cu lumini LED', 'techstore' ), 'desc' => __( 'Titlul „Magazin” și al categoriilor de produse pe fundal albastru închis cu lumini, ca prima secțiune de pe pagina principală. Luminile se mișcă doar dacă e bifat „Luminile se mișcă”.', 'techstore' ) ),
		'google_font'          => array( 'tab' => 'design', 'type' => 'checkbox', 'default' => true, 'label' => __( 'Fontul Inter de la Google Fonts', 'techstore' ), 'desc' => __( 'Dezactivați dacă încărcați fontul local din Blocksy (recomandat pentru GDPR).', 'techstore' ) ),
		'font_local'           => array( 'tab' => 'design', 'type' => 'checkbox', 'default' => true, 'label' => __( 'Fontul Inter de pe site (fără Google)', 'techstore' ), 'desc' => __( 'Fontul se încarcă din fișierele temei, nu de la Google: nicio adresă IP a vizitatorilor nu pleacă spre Google (GDPR) și textul nu se mai mută la încărcare. Funcționează doar dacă „Fontul Inter” de mai sus e bifat. Debifat: fontul vine de la Google Fonts, ca înainte.', 'techstore' ) ),

		/* ---- Magazin ---- */
		'stock_badges'         => array( 'tab' => 'shop', 'type' => 'checkbox', 'default' => true, 'label' => __( 'Badge-uri de stoc', 'techstore' ), 'desc' => __( '„În stoc” (verde) / „Stoc furnizor” (albastru) / „La comandă” / „Epuizat”, cu termen de livrare.', 'techstore' ) ),
		'own_stock_label'      => array( 'tab' => 'shop', 'type' => 'text', 'default' => 'În stoc', 'label' => __( 'Etichetă stoc propriu', 'techstore' ) ),
		'own_stock_delivery'   => array( 'tab' => 'shop', 'type' => 'text', 'default' => 'Livrare în 24–48h', 'label' => __( 'Termen stoc propriu', 'techstore' ) ),
		'supplier_label'       => array( 'tab' => 'shop', 'type' => 'text', 'default' => 'Stoc furnizor', 'label' => __( 'Etichetă stoc furnizor', 'techstore' ) ),
		'supplier_delivery'    => array( 'tab' => 'shop', 'type' => 'text', 'default' => 'Livrare în 2–5 zile lucrătoare', 'label' => __( 'Termen stoc furnizor', 'techstore' ) ),
		'card_specs'           => array( 'tab' => 'shop', 'type' => 'checkbox', 'default' => true, 'label' => __( 'Specificații pe card', 'techstore' ), 'desc' => __( 'Etichete scurte sub titlu (ex. AM5 · DDR5 · 8 nuclee), din atributele produsului.', 'techstore' ) ),
		'card_specs_count'     => array( 'tab' => 'shop', 'type' => 'number', 'default' => 3, 'min' => 1, 'max' => 6, 'label' => __( 'Câte specificații pe card', 'techstore' ) ),
		'sale_percent'         => array( 'tab' => 'shop', 'type' => 'checkbox', 'default' => true, 'label' => __( 'Reducere în procente', 'techstore' ), 'desc' => __( '„-12%” în loc de „Reducere!”.', 'techstore' ) ),
		'specs_tab_first'      => array( 'tab' => 'shop', 'type' => 'checkbox', 'default' => true, 'label' => __( 'Tabul „Specificații tehnice” primul', 'techstore' ) ),
		'trust_box'            => array( 'tab' => 'shop', 'type' => 'checkbox', 'default' => true, 'label' => __( 'Caseta de încredere pe pagina de produs', 'techstore' ) ),
		'warranty_text'        => array( 'tab' => 'shop', 'type' => 'text', 'default' => 'Garanție 24 luni pentru persoane fizice', 'label' => __( 'Text garanție', 'techstore' ) ),
		'return_text'          => array( 'tab' => 'shop', 'type' => 'text', 'default' => 'Retur gratuit în 14 zile', 'label' => __( 'Text retur', 'techstore' ) ),
		'payment_text'         => array( 'tab' => 'shop', 'type' => 'text', 'default' => 'Plată cu cardul sau ramburs', 'label' => __( 'Text plată', 'techstore' ) ),
		'support_text'         => array( 'tab' => 'shop', 'type' => 'text', 'default' => 'Consultanță tehnică înainte de comandă', 'label' => __( 'Text suport', 'techstore' ) ),
		'sticky_atc'           => array( 'tab' => 'shop', 'type' => 'checkbox', 'default' => true, 'label' => __( 'Bară „Adaugă în coș” fixă pe mobil', 'techstore' ) ),
		'free_shipping_bar'    => array( 'tab' => 'shop', 'type' => 'checkbox', 'default' => true, 'label' => __( 'Progres spre livrarea gratuită', 'techstore' ), 'desc' => __( 'În coș și în mini-coș. Pragul real de livrare gratuită se setează în WooCommerce → Livrare.', 'techstore' ) ),
		'auto_filters'         => array( 'tab' => 'shop', 'type' => 'checkbox', 'default' => true, 'label' => __( 'Filtre automate', 'techstore' ), 'desc' => __( 'Un singur buton „Filtre” deasupra produselor, pe magazin și pe categorii; toate filtrele (preț, disponibilitate, reduceri, atribute) se deschid într-un panou lateral. Construite automat din atributele produselor, fără widget-uri. Filtrele fără efect (o singură valoare, la toate produsele) nu se afișează.', 'techstore' ) ),
		'filter_attributes'    => array( 'tab' => 'shop', 'type' => 'text', 'default' => 'producator,socket,chipset,tip-memorie,capacitate,frecventa,memorie-video,nuclee,putere,certificare,format,diagonala,rata-refresh,interfata,culoare,iluminare,control-turatie,tip-switch,cantitate,dimensiune', 'label' => __( 'Atribute folosite ca filtre', 'techstore' ), 'desc' => __( 'Slug-urile atributelor (Produse → Atribute), separate prin virgulă, în ordinea afișării. Gol = toate atributele.', 'techstore' ) ),
		'filter_price'         => array( 'tab' => 'shop', 'type' => 'checkbox', 'default' => true, 'label' => __( 'Filtru de preț', 'techstore' ) ),
		'filter_stock'         => array( 'tab' => 'shop', 'type' => 'checkbox', 'default' => true, 'label' => __( 'Filtru de disponibilitate', 'techstore' ), 'desc' => __( '„În stoc (livrare rapidă)” / „Stoc furnizor”.', 'techstore' ) ),
		'home_featured_mode'   => array( 'tab' => 'shop', 'type' => 'select', 'default' => 'manual', 'label' => __( 'Recomandate pe prima pagină', 'techstore' ), 'options' => array( 'manual' => __( 'Cele marcate de mine, completate cu cele mai populare', 'techstore' ), 'auto' => __( 'Doar automat: cele mai populare', 'techstore' ) ), 'desc' => __( 'Secțiunea „Recomandate acum” arată mereu același număr de produse, în stoc, întâi cele cu poză. „Cele marcate de mine”: bifați coloana „Pe prima pagină” în Tech Store → Produse (sau steluța din WooCommerce → Produse); dacă marcați mai puține decât se afișează, restul se completează automat cu cele mai vândute. „Doar automat” ignoră marcajele. Lista se actualizează singură când se salvează un produs sau intră o comandă.', 'techstore' ) ),
		'home_featured_count'  => array( 'tab' => 'shop', 'type' => 'number', 'default' => 4, 'min' => 2, 'max' => 12, 'label' => __( 'Câte produse recomandate', 'techstore' ) ),
		'filter_category'      => array( 'tab' => 'shop', 'type' => 'checkbox', 'default' => true, 'label' => __( 'Filtru de categorie', 'techstore' ), 'desc' => __( 'Pe magazin: lista categoriilor, cu număr de produse. Pe o categorie: subcategoriile ei (sau categoriile din același grup).', 'techstore' ) ),
		'filter_sale'          => array( 'tab' => 'shop', 'type' => 'checkbox', 'default' => true, 'label' => __( 'Filtru „Doar reduceri”', 'techstore' ) ),
		'hide_blocksy_filter'  => array( 'tab' => 'shop', 'type' => 'checkbox', 'default' => true, 'label' => __( 'Ascunde butonul „Filter” al Blocksy', 'techstore' ), 'desc' => __( 'Butonul Blocksy deschide un panou care afișează doar widget-uri. Cu filtrele automate active, nu mai e nevoie de el.', 'techstore' ) ),
		'placeholder_img'      => array( 'tab' => 'shop', 'type' => 'checkbox', 'default' => true, 'label' => __( 'Imagine de rezervă pentru produse fără poză', 'techstore' ), 'desc' => __( 'Înlocuiește pătratul gri implicit cu o imagine curată, cu pictogramă de componentă și textul „Imagine în curând”. Dispare singură când produsul primește poză.', 'techstore' ) ),
		'ro_fallback'          => array( 'tab' => 'shop', 'type' => 'checkbox', 'default' => true, 'label' => __( 'Traduceri de rezervă (română și maghiară)', 'techstore' ), 'desc' => __( 'Traduce textele WooCommerce, Blocksy și WordPress rămase în engleză („Add to cart”, „Default sorting”, formularul de plată, autentificarea, recenziile) în română și în maghiară, dacă pachetele de limbă ale pluginurilor nu sunt instalate. Soluția completă: Tech Store → Instrumente → „Instalează limbile”. Cu pachetele instalate, opțiunea nu mai face nimic.', 'techstore' ) ),
		'shop_title'           => array( 'tab' => 'shop', 'type' => 'text', 'default' => 'Magazin', 'label' => __( 'Titlul paginii de magazin', 'techstore' ), 'desc' => __( 'Înlocuiește „Shop” doar dacă pagina încă are titlul implicit. Un titlu schimbat manual în pagină rămâne neatins.', 'techstore' ) ),
		'assembly_product_id'  => array( 'tab' => 'shop', 'type' => 'number', 'default' => 0, 'min' => 0, 'max' => 99999999, 'label' => __( 'Produs „Asamblare PC” (ID)', 'techstore' ), 'desc' => __( 'Opțional. ID-ul unui produs de tip serviciu; în configurator apare bifa „Adaugă asamblare”. 0 = fără.', 'techstore' ) ),
		'free_shipping_min'    => array( 'tab' => 'shop', 'type' => 'number', 'default' => 500, 'min' => 0, 'max' => 100000, 'label' => __( 'Prag livrare gratuită', 'techstore' ), 'desc' => __( 'În moneda magazinului. 0 = bara nu apare.', 'techstore' ) ),

		/* ---- Monedă și prețuri ---- */
		'currency'             => array( 'tab' => 'currency', 'type' => 'select', 'default' => 'RON', 'woo' => 'woocommerce_currency', 'label' => __( 'Moneda magazinului', 'techstore' ), 'options' => $currencies ),
		'currency_symbol'      => array( 'tab' => 'currency', 'type' => 'text', 'default' => 'lei', 'label' => __( 'Simbol afișat', 'techstore' ), 'desc' => __( 'Ex.: lei, RON, €, $. Gol = simbolul standard WooCommerce.', 'techstore' ) ),
		'currency_pos'         => array( 'tab' => 'currency', 'type' => 'select', 'default' => 'right_space', 'woo' => 'woocommerce_currency_pos', 'label' => __( 'Poziția simbolului', 'techstore' ), 'options' => array( 'right_space' => '1.299,00 lei', 'right' => '1.299,00lei', 'left_space' => 'lei 1.299,00', 'left' => 'lei1.299,00' ) ),
		'thousand_sep'         => array( 'tab' => 'currency', 'type' => 'text', 'default' => '.', 'woo' => 'woocommerce_price_thousand_sep', 'label' => __( 'Separator mii', 'techstore' ), 'size' => 'small' ),
		'decimal_sep'          => array( 'tab' => 'currency', 'type' => 'text', 'default' => ',', 'woo' => 'woocommerce_price_decimal_sep', 'label' => __( 'Separator zecimale', 'techstore' ), 'size' => 'small' ),
		'decimals'             => array( 'tab' => 'currency', 'type' => 'number', 'default' => 2, 'min' => 0, 'max' => 4, 'woo' => 'woocommerce_price_num_decimals', 'label' => __( 'Zecimale', 'techstore' ) ),
		'trim_zeros'           => array( 'tab' => 'currency', 'type' => 'checkbox', 'default' => false, 'label' => __( 'Ascunde „,00”', 'techstore' ), 'desc' => __( '1.299 lei în loc de 1.299,00 lei, doar la prețurile întregi.', 'techstore' ) ),
		'price_suffix'         => array( 'tab' => 'currency', 'type' => 'text', 'default' => '', 'label' => __( 'Text după preț', 'techstore' ), 'placeholder' => 'TVA inclus', 'desc' => __( 'Apare mic, după preț, pe carduri și pe pagina de produs. Gol = nimic.', 'techstore' ) ),
		'alt_currency_enabled' => array( 'tab' => 'currency', 'type' => 'checkbox', 'default' => false, 'label' => __( 'Preț aproximativ în a doua monedă', 'techstore' ), 'desc' => __( 'Ex.: „≈ 529 €” sub preț. Doar informativ, plata se face în moneda magazinului.', 'techstore' ) ),
		'alt_currency'         => array( 'tab' => 'currency', 'type' => 'select', 'default' => 'EUR', 'label' => __( 'A doua monedă', 'techstore' ), 'options' => array( 'EUR' => 'EUR', 'USD' => 'USD', 'GBP' => 'GBP', 'HUF' => 'HUF', 'MDL' => 'MDL' ) ),
		'alt_symbol'           => array( 'tab' => 'currency', 'type' => 'text', 'default' => '€', 'label' => __( 'Simbolul celei de-a doua monede', 'techstore' ), 'size' => 'small' ),
		'alt_rate_source'      => array( 'tab' => 'currency', 'type' => 'select', 'default' => 'bnr', 'label' => __( 'Curs de schimb', 'techstore' ), 'options' => array( 'bnr' => __( 'Automat, cursul BNR (actualizat zilnic)', 'techstore' ), 'manual' => __( 'Manual', 'techstore' ) ), 'desc' => __( 'Cursul BNR funcționează doar când moneda magazinului este RON.', 'techstore' ) ),
		'alt_rate_manual'      => array( 'tab' => 'currency', 'type' => 'decimal', 'default' => '5.00', 'label' => __( 'Curs manual', 'techstore' ), 'desc' => __( 'Câte unități din moneda magazinului face 1 unitate din a doua monedă (ex. 1 EUR = 5,00 lei).', 'techstore' ) ),
		'alt_decimals'         => array( 'tab' => 'currency', 'type' => 'number', 'default' => 0, 'min' => 0, 'max' => 2, 'label' => __( 'Zecimale a doua monedă', 'techstore' ) ),
		'alt_on_cards'         => array( 'tab' => 'currency', 'type' => 'checkbox', 'default' => false, 'label' => __( 'Arată a doua monedă și pe carduri', 'techstore' ), 'desc' => __( 'Implicit apare doar pe pagina de produs.', 'techstore' ) ),

		/* ---- Module și depanare ---- */
		'safe_mode'            => array( 'tab' => 'modules', 'type' => 'checkbox', 'default' => false, 'label' => __( 'Mod sigur', 'techstore' ), 'desc' => __( 'Oprește toate stilurile și funcțiile temei copil: site-ul arată ca Blocksy simplu. Dacă problema dispare, cauza e în temă; reporniți modulele pe rând.', 'techstore' ), 'danger' => true ),
		'load_css'             => array( 'tab' => 'modules', 'type' => 'checkbox', 'default' => true, 'label' => __( 'Stilurile generale ale temei', 'techstore' ), 'desc' => __( 'Fundal, butoane, bara de sus, WhatsApp, secțiunile paginii principale.', 'techstore' ) ),
		'palette_override'     => array( 'tab' => 'modules', 'type' => 'checkbox', 'default' => true, 'label' => __( 'Aplică culorile temei peste Blocksy', 'techstore' ), 'desc' => __( 'Dezactivați dacă vreți să controlați culorile doar din Customizer → Colors (Blocksy).', 'techstore' ) ),
		'style_header_footer'  => array( 'tab' => 'modules', 'type' => 'checkbox', 'default' => true, 'label' => __( 'Stilizează headerul și footerul Blocksy', 'techstore' ), 'desc' => __( 'Dezactivați dacă headerul sau footerul arată ciudat și preferați setările din Header/Footer Builder.', 'techstore' ) ),
		'load_woo_css'         => array( 'tab' => 'modules', 'type' => 'checkbox', 'default' => true, 'label' => __( 'Stilurile WooCommerce ale temei', 'techstore' ), 'desc' => __( 'Carduri, pagina de produs, coș, checkout.', 'techstore' ) ),
		'load_js'              => array( 'tab' => 'modules', 'type' => 'checkbox', 'default' => true, 'label' => __( 'Scriptul temei', 'techstore' ), 'desc' => __( 'Necesar pentru bara fixă „Adaugă în coș” pe mobil.', 'techstore' ) ),
		'admin_debug'          => array( 'tab' => 'modules', 'type' => 'checkbox', 'default' => false, 'label' => __( 'Panou de depanare pe site (doar administratori)', 'techstore' ), 'desc' => __( 'O casetă mică în colțul din stânga jos: șablonul folosit, ID-ul paginii, modulele active.', 'techstore' ) ),
		'perf_font_async'      => array( 'tab' => 'modules', 'type' => 'checkbox', 'default' => true, 'label' => __( 'Viteză: fontul nu blochează afișarea', 'techstore' ), 'desc' => __( 'Fontul Inter de la Google se încarcă în paralel cu pagina; textul apare imediat cu fontul sistemului și se schimbă când fontul e gata.', 'techstore' ) ),
		'perf_cart_fragments'  => array( 'tab' => 'modules', 'type' => 'checkbox', 'default' => true, 'label' => __( 'Viteză: fără cererea pentru coș când coșul e gol', 'techstore' ), 'desc' => __( 'WooCommerce cere la fiecare pagină conținutul coșului (cerere care nu trece prin cache, aproximativ 1 secundă pe server). Cu bifa, cererea se face doar când vizitatorul are produse în coș și pe paginile Coș și Finalizare comandă.', 'techstore' ) ),
	);

	/* ---- FPS Brands ---- */
	$fields['brands_enabled'] = array( 'tab' => 'brands', 'type' => 'checkbox', 'default' => true, 'label' => __( 'Secțiunea FPS Brands', 'techstore' ), 'desc' => __( 'Se afișează acolo unde e pusă în pagină (shortcode [techstore_brands], pattern-ul „FPS Brands”).', 'techstore' ) );
	$fields['brands_eyebrow'] = array( 'tab' => 'brands', 'type' => 'text', 'default' => 'FPS Brands', 'label' => __( 'Etichetă deasupra titlului', 'techstore' ) );
	$fields['brands_title']   = array( 'tab' => 'brands', 'type' => 'text', 'default' => 'Un singur nume, mai multe servicii.', 'label' => __( 'Titlul secțiunii', 'techstore' ) );
	$fields['brands_lead']    = array( 'tab' => 'brands', 'type' => 'text', 'default' => 'FPS înseamnă mai mult decât un magazin. Alege proiectul sau serviciul de care ai nevoie.', 'label' => __( 'Text sub titlu', 'techstore' ) );

	$brand_defaults = array(
		1 => array( 'globe', 'FPS Brand 1' ),
		2 => array( 'gamepad', 'FPS Brand 2' ),
		3 => array( 'users', 'FPS Brand 3' ),
		4 => array( 'bolt', 'FPS Brand 4' ),
	);
	foreach ( $brand_defaults as $n => $def ) {
		/* translators: %d: numărul cardului */
		$prefix = sprintf( __( 'Card %d', 'techstore' ), $n ) . ' – ';
		$fields[ "brand{$n}_title" ] = array( 'tab' => 'brands', 'type' => 'text', 'default' => $def[1], 'label' => $prefix . __( 'titlu', 'techstore' ), 'desc' => 1 === $n ? __( 'Gol = cardul nu se afișează.', 'techstore' ) : '' );
		$fields[ "brand{$n}_text" ]  = array( 'tab' => 'brands', 'type' => 'text', 'default' => 'Un alt proiect din familia FPS. Detalii în curând.', 'label' => $prefix . __( 'descriere', 'techstore' ) );
		$fields[ "brand{$n}_url" ]   = array( 'tab' => 'brands', 'type' => 'text', 'default' => '', 'label' => $prefix . __( 'link', 'techstore' ), 'placeholder' => 'https://exemplu.ro', 'desc' => 1 === $n ? __( 'Adresă completă (https://…) sau link din acest site (/contact/). Gol = cardul arată „În curând”. Linkurile către alte site-uri se deschid în tab nou.', 'techstore' ) : '' );
		$fields[ "brand{$n}_cta" ]   = array( 'tab' => 'brands', 'type' => 'text', 'default' => 'Vizitează site-ul', 'label' => $prefix . __( 'text buton', 'techstore' ) );
		$fields[ "brand{$n}_icon" ]  = array( 'tab' => 'brands', 'type' => 'select', 'default' => $def[0], 'label' => $prefix . __( 'iconiță', 'techstore' ), 'options' => $icons );
	}

	$fields['service_title'] = array( 'tab' => 'brands', 'type' => 'text', 'default' => 'Service hardware și software', 'label' => __( 'Service – titlu', 'techstore' ), 'desc' => __( 'Panoul de sub carduri. Gol = panoul nu se afișează.', 'techstore' ) );
	$fields['service_text']  = array( 'tab' => 'brands', 'type' => 'text', 'default' => 'FPS oferă servicii de service atât hardware, cât și software pentru console și laptopuri: diagnoză, reparații, curățare, înlocuire de componente, instalări și optimizări.', 'label' => __( 'Service – descriere', 'techstore' ) );
	$fields['service_chips'] = array( 'tab' => 'brands', 'type' => 'text', 'default' => 'Hardware, Software, Console, Laptopuri', 'label' => __( 'Service – etichete', 'techstore' ), 'desc' => __( 'Separate prin virgulă. Gol = fără etichete.', 'techstore' ) );
	$fields['service_cta']   = array( 'tab' => 'brands', 'type' => 'text', 'default' => 'Cere service', 'label' => __( 'Service – text buton', 'techstore' ) );
	$fields['service_url']   = array( 'tab' => 'brands', 'type' => 'text', 'default' => '/contact/', 'label' => __( 'Service – link buton', 'techstore' ) );

	/* ---- Limbi ---- */
	$fields['lang_enabled']   = array( 'tab' => 'languages', 'type' => 'checkbox', 'default' => true, 'label' => __( 'Limbi multiple', 'techstore' ), 'desc' => __( 'Pornește adresele /en/ și /hu/, schimbarea limbii și comutatorul. Oprit = site doar în română, ca înainte. Oprire de urgență: define( \'TECHSTORE_DISABLE_I18N\', true ); în wp-config.php.', 'techstore' ) );
	$fields['lang_en']        = array( 'tab' => 'languages', 'type' => 'checkbox', 'default' => true, 'label' => __( 'Engleză (English)', 'techstore' ) );
	$fields['lang_hu']        = array( 'tab' => 'languages', 'type' => 'checkbox', 'default' => true, 'label' => __( 'Maghiară (Magyar)', 'techstore' ) );
	$fields['lang_switcher']  = array( 'tab' => 'languages', 'type' => 'checkbox', 'default' => true, 'label' => __( 'Comutator în bara de sus', 'techstore' ), 'desc' => __( 'Butoanele RO · EN · HU din bara de sus. Îl puteți pune oriunde cu shortcode-ul [techstore_lang_switcher].', 'techstore' ) );
	$fields['lang_custom_en'] = array( 'tab' => 'languages', 'type' => 'textarea', 'default' => '', 'label' => __( 'Traduceri proprii – engleză', 'techstore' ), 'desc' => __( 'Câte o pereche pe rând: text românesc => traducere. Folosește-le pentru textele scrise de dumneavoastră (pagini, titluri, valori din setări, numele categoriilor). Textul românesc trebuie să fie identic cu cel din pagină. Rândurile care încep cu # sunt comentarii.', 'techstore' ) );
	$fields['lang_custom_hu'] = array( 'tab' => 'languages', 'type' => 'textarea', 'default' => '', 'label' => __( 'Traduceri proprii – maghiară', 'techstore' ), 'desc' => __( 'Același format: text românesc => traducere în maghiară.', 'techstore' ) );

	/* ---- SEO ---- */
	$fields['seo_translate']  = array( 'tab' => 'seo', 'type' => 'checkbox', 'default' => true, 'label' => __( 'Titlu, descriere și schema în limba paginii', 'techstore' ), 'desc' => __( 'Pe /en/ și /hu/, titlul din fila browserului, descrierea din Google și datele structurate (schema) generate de Rank Math se afișează în limba paginii. Fără asta ar rămâne în română. Traducerea vine din catalogul temei și din „Traduceri proprii”.', 'techstore' ) );
	$fields['seo_fallback']   = array( 'tab' => 'seo', 'type' => 'checkbox', 'default' => true, 'label' => __( 'Descriere automată când lipsește', 'techstore' ), 'desc' => __( 'Dacă o categorie, pagina de magazin sau un produs nu are nicio descriere în Rank Math, tema generează una (ex. „Plăci video la FpsTech Gear: specificații, prețuri…”). O descriere scrisă de dumneavoastră în Rank Math are prioritate întotdeauna.', 'techstore' ) );
	$fields['seo_auto_meta']  = array( 'tab' => 'seo', 'type' => 'checkbox', 'default' => true, 'label' => __( 'Titluri, descrieri și brand recomandate', 'techstore' ), 'desc' => __( 'Tema pune titlul și descrierea în română pentru pagina principală, Magazin, Coș, Contul meu, pagina 404, categorii și paginile principale (în loc de „Shop”, „Cart”, „Archives”), și adaugă brandul (atributul „Producător”) în datele structurate ale produsului. Un titlu sau o descriere scrisă de dumneavoastră în Rank Math are prioritate.', 'techstore' ) );
	$fields['seo_faceted']    = array( 'tab' => 'seo', 'type' => 'checkbox', 'default' => true, 'label' => __( 'Fără indexare pentru filtre și sortare', 'techstore' ), 'desc' => __( 'Adresele cu ?orderby=, ?min_price=, ?filter_…, ?ts_stock= etc. primesc „noindex, follow”: Google nu le mai arată în rezultate, dar urmărește produsele din ele. Evită mii de variante ale aceleiași liste.', 'techstore' ) );
	$fields['seo_robots_txt'] = array( 'tab' => 'seo', 'type' => 'checkbox', 'default' => true, 'label' => __( 'Blochează filtrele și căutarea în robots.txt', 'techstore' ), 'desc' => __( 'Adaugă în robots.txt reguli care opresc Google să parcurgă variantele de sortare/filtrare și rezultatele căutării interne. Nu are efect dacă pe server există un fișier robots.txt real (atunci îl editați acolo sau în Rank Math → Setări generale → Edit robots.txt).', 'techstore' ) );

	$fields['seo_lang_index']  = array( 'tab' => 'seo', 'type' => 'checkbox', 'default' => true, 'label' => __( 'Paginile în engleză și maghiară se pot indexa', 'techstore' ), 'desc' => __( 'Dacă o pagină din /en/ sau /hu/ ar ieși „noindex” fără ca pagina în română să fie noindex (adică nu din vina ei), tema o face indexabilă și Google își primește canonical-ul. Paginile care trebuie să rămână ascunse (coș, finalizare comandă, contul meu, filtre, pagini noindex setate de dumneavoastră în Rank Math) nu se ating.', 'techstore' ) );
	$fields['seo_hreflang']    = array( 'tab' => 'seo', 'type' => 'checkbox', 'default' => true, 'label' => __( 'Asigură etichetele hreflang', 'techstore' ), 'desc' => __( 'hreflang spune Google că /, /en/ și /hu/ sunt aceeași pagină în trei limbi. Dacă etichetele nu au fost scrise în antetul paginii, tema le adaugă la sfârșitul antetului.', 'techstore' ) );
	$fields['seo_debug']       = array( 'tab' => 'seo', 'type' => 'checkbox', 'default' => false, 'label' => __( 'Diagnostic SEO în codul paginii', 'techstore' ), 'desc' => __( 'Scrie în antetul paginilor un comentariu HTML (<!-- techstore-seo … -->) cu limba, directivele robots înainte și după tema, hreflang. Util ca să aflăm de ce o pagină iese „noindex”. Se vede cu „Vizualizare cod sursă”. Opriți-l după ce ați terminat.', 'techstore' ) );

	/* ---- Prețuri și furnizor ---- */
	$fields['price_vat_pct']        = array( 'tab' => 'pricing', 'type' => 'decimal', 'default' => '21', 'label' => __( 'TVA la achiziție (%)', 'techstore' ), 'desc' => __( 'Cât TVA plătiți furnizorului. Dacă nu sunteți plătitor de TVA, TVA-ul achitat este cost și intră în preț.', 'techstore' ) );
	$fields['price_commission_pct'] = array( 'tab' => 'pricing', 'type' => 'decimal', 'default' => '2', 'label' => __( 'Comision procesare plată (%)', 'techstore' ), 'desc' => __( 'Estimare, aplicată prețului final.', 'techstore' ) );
	$fields['price_reserve_pct']    = array( 'tab' => 'pricing', 'type' => 'decimal', 'default' => '2', 'label' => __( 'Rezervă retururi și garanții (%)', 'techstore' ), 'desc' => __( 'Estimare, aplicată prețului final. Nu este o taxă.', 'techstore' ) );
	$fields['price_margin_pct']     = array( 'tab' => 'pricing', 'type' => 'decimal', 'default' => '20', 'label' => __( 'Marjă de contribuție dorită (%)', 'techstore' ), 'desc' => __( 'Ce procent din prețul de vânzare să rămână după marfă, ambalaj, transport, comision și rezervă. Nu este adaos comercial și nu este profit net.', 'techstore' ) );
	$fields['price_packaging']      = array( 'tab' => 'pricing', 'type' => 'decimal', 'default' => '3', 'label' => __( 'Ambalaj implicit pe bucată (lei)', 'techstore' ) );
	$fields['price_markup']         = array( 'tab' => 'pricing', 'type' => 'decimal', 'default' => '1.5', 'label' => __( 'Multiplicator pentru modul „adaos” (ex. 1,5 = +50%)', 'techstore' ), 'desc' => __( 'Alternativă simplă la marjă: prețul = costul cu TVA × multiplicator. Se alege din calculator.', 'techstore' ) );
	$fields['price_ending']         = array( 'tab' => 'pricing', 'type' => 'select', 'default' => '90', 'label' => __( 'Rotunjirea prețului final', 'techstore' ), 'options' => array(
		'90'   => __( 'În sus, la un preț terminat în ,90', 'techstore' ),
		'none' => __( 'Fără rotunjire (prețul exact calculat)', 'techstore' ),
	) );
	$fields['supplier_name']        = array( 'tab' => 'pricing', 'type' => 'text', 'default' => 'TQC', 'label' => __( 'Furnizor implicit', 'techstore' ), 'desc' => __( 'Se scrie pe produsele importate (câmpul „Furnizor”).', 'techstore' ) );

	/* ---- NETOPIA și ANPC ---- */
	$fields['anpc_sal_img']     = array( 'tab' => 'compliance', 'type' => 'text', 'default' => '', 'label' => __( 'Pictograma ANPC SAL (adresa imaginii)', 'techstore' ), 'placeholder' => 'https://fpstech-gear.ro/wp-content/uploads/…/anpc-sal.png', 'desc' => __( 'Gol = pictograma oficială ANPC SAL, inclusă în temă (descărcată de pe anpc.ro/sal), cu link către https://reclamatiisal.anpc.ro. Completați doar dacă ANPC publică o pictogramă nouă: încărcați-o în Media și lipiți aici adresa fișierului.', 'techstore' ) );
	$fields['netopia_badge']    = array( 'tab' => 'compliance', 'type' => 'text', 'default' => '', 'label' => __( 'Insigna NETOPIA (codul din contul NETOPIA)', 'techstore' ), 'placeholder' => '<iframe src="https://mny.ro/npId.html?…&secret=…"></iframe>', 'desc' => __( 'Sigla oficială NETOPIA, legată de contul dumneavoastră. Lipiți aici codul <iframe> primit de la NETOPIA (sau doar adresa ori numărul secret). Tema păstrează doar numărul secret și varianta (verticală/orizontală) și potrivește singură culoarea cu footer-ul, ca sigla să iasă albă. Are prioritate față de „Sigla NETOPIA” de mai jos.', 'techstore' ) );
	$fields['netopia_logo']     = array( 'tab' => 'compliance', 'type' => 'text', 'default' => '', 'label' => __( 'Sigla NETOPIA (adresa imaginii)', 'techstore' ), 'placeholder' => 'https://fpstech-gear.ro/wp-content/uploads/…/netopia.svg', 'desc' => __( 'Din contul NETOPIA, secțiunea „Identitate vizuală”: descărcați sigla, încărcați-o în Media și lipiți aici adresa fișierului. Apare în footer, la „Plăți securizate”. Gol = sigla mică din pluginul NETOPIA Payments, dacă e activ (altfel nimic).', 'techstore' ) );
	$fields['netopia_link']     = array( 'tab' => 'compliance', 'type' => 'text', 'default' => 'https://netopia-payments.com/', 'label' => __( 'Link pe sigla NETOPIA', 'techstore' ) );
	$fields['card_processor']   = array( 'tab' => 'compliance', 'type' => 'text', 'default' => 'NETOPIA Payments', 'label' => __( 'Procesatorul plăților cu cardul', 'techstore' ), 'desc' => __( 'Numele apare în Termeni și condiții, Livrare și plată și Politica de confidențialitate. Gol = „procesatorul de plăți”.', 'techstore' ) );
	$fields['withdraw_enabled'] = array( 'tab' => 'compliance', 'type' => 'checkbox', 'default' => true, 'label' => __( 'Formular online de retragere din contract', 'techstore' ), 'desc' => __( 'Obligatoriu din 19 iunie 2026 (art. 11¹ din OUG 34/2014): butonul „Retrageți-vă din contract aici” și confirmarea „Confirmați retragerea”, pe pagina Retragere din contract ([techstore_retragere]). Clientul primește imediat pe email o confirmare cu conținutul declarației, data și ora; declarațiile se păstrează în WooCommerce → Retrageri din contract și apar ca notă în comandă.', 'techstore' ) );
	$fields['withdraw_email']   = array( 'tab' => 'compliance', 'type' => 'email', 'default' => '', 'label' => __( 'Email pentru retururi (declarații de retragere)', 'techstore' ), 'desc' => __( 'Primește declarațiile din formularul de retragere și apare în Politica de retur, Retragere din contract, Politica de anulare și în Termeni (secțiunea despre retragere). Gol = emailul de contact din „Contact și header”.', 'techstore' ) );

	/* ---- Securitate ---- */
	$fields['sec_headers']     = array( 'tab' => 'security', 'type' => 'checkbox', 'default' => true, 'label' => __( 'Antete de securitate', 'techstore' ), 'desc' => __( 'X-Content-Type-Options, X-Frame-Options (împotriva încadrării site-ului în alte pagini), Referrer-Policy și Permissions-Policy (camera, microfon, locație oprite).', 'techstore' ) );
	$fields['sec_hsts']        = array( 'tab' => 'security', 'type' => 'checkbox', 'default' => true, 'label' => __( 'HTTPS obligatoriu (HSTS)', 'techstore' ), 'desc' => __( 'Cere browserelor să folosească doar HTTPS pentru acest domeniu, 1 an. Se trimite doar pe conexiuni HTTPS. Opriți-l dacă site-ul ar trebui vreodată servit fără HTTPS.', 'techstore' ) );
	$fields['sec_xmlrpc']      = array( 'tab' => 'security', 'type' => 'checkbox', 'default' => true, 'label' => __( 'Oprește XML-RPC', 'techstore' ), 'desc' => __( 'xmlrpc.php e o țintă frecventă pentru atacuri de ghicit parole. WooCommerce nu îl folosește. Opriți-l doar dacă folosiți o aplicație veche de blog (nu e cazul magazinului).', 'techstore' ) );
	$fields['sec_users']       = array( 'tab' => 'security', 'type' => 'checkbox', 'default' => true, 'label' => __( 'Ascunde lista de utilizatori', 'techstore' ), 'desc' => __( 'Blochează aflarea numelor de utilizator din /wp-json/wp/v2/users, ?author=1 și harta site-ului. Fără nume de utilizator, ghicirea parolelor e mai grea.', 'techstore' ) );
	$fields['sec_login_msg']   = array( 'tab' => 'security', 'type' => 'checkbox', 'default' => true, 'label' => __( 'Mesaj de autentificare generic', 'techstore' ), 'desc' => __( 'La o autentificare greșită nu se mai spune dacă numele de utilizator există sau doar parola e greșită.', 'techstore' ) );
	$fields['sec_file_edit']   = array( 'tab' => 'security', 'type' => 'checkbox', 'default' => true, 'label' => __( 'Fără editor de fișiere în administrare', 'techstore' ), 'desc' => __( 'Scoate Aspect → Editor de fișiere temă și Pluginuri → Editor: dacă cineva intră în cont, nu poate modifica codul de aici. Temele și pluginurile se instalează în continuare normal (încărcare zip).', 'techstore' ) );
	$fields['sec_version']     = array( 'tab' => 'security', 'type' => 'checkbox', 'default' => true, 'label' => __( 'Ascunde versiunea WordPress', 'techstore' ), 'desc' => __( 'Scoate eticheta „generator” (WordPress x.y) din pagini și din fluxuri.', 'techstore' ) );
	$fields['sec_login_limit'] = array( 'tab' => 'security', 'type' => 'checkbox', 'default' => true, 'label' => __( 'Limitează încercările de autentificare', 'techstore' ), 'desc' => __( 'După prea multe încercări greșite, același nume de la aceeași adresă IP e blocat temporar.', 'techstore' ) );
	$fields['sec_login_max']   = array( 'tab' => 'security', 'type' => 'number', 'default' => 8, 'min' => 3, 'max' => 50, 'label' => __( 'Încercări greșite permise', 'techstore' ) );
	$fields['sec_login_min']   = array( 'tab' => 'security', 'type' => 'number', 'default' => 15, 'min' => 1, 'max' => 1440, 'label' => __( 'Durata blocării (minute)', 'techstore' ) );

	return $fields;
}
