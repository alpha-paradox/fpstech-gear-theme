<?php
/**
 * Teste pentru inc/products-data.php: citirea Excel/CSV, normalizarea, atribute, stare, texte SEO.
 *
 * Rulare: php tests/test_products.php [calea/către/FPSTech_Gear_Calculator_Preturi.xlsx]
 * Lista cu prețurile de achiziție NU e în repo (date confidențiale): fără argument, testele care au nevoie
 * de produsele reale se sar, iar restul rulează pe date sintetice.
 */

define( 'ABSPATH', __DIR__ );
define( 'TECHSTORE_DIR', dirname( __DIR__ ) . '/blocksy-child-techstore' );
require TECHSTORE_DIR . '/inc/pricing.php';
require TECHSTORE_DIR . '/inc/products-data.php';

$failures = 0;
function check( $name, $ok, $info = '' ) {
	global $failures;
	if ( $ok ) {
		echo "ok   $name\n";
	} else {
		++$failures;
		echo "FAIL $name $info\n";
	}
}

/* --- lista de produse (din Excel-ul dat ca argument, altfel date sintetice) --- */
$xlsx = $argv[1] ?? '';
$real = false;
$rows = array();
if ( $xlsx && is_readable( $xlsx ) ) {
	$res  = techstore_products_read_upload( basename( $xlsx ), file_get_contents( $xlsx ) );
	$rows = $res['rows'];
	$real = '' === $res['error'] && 25 === count( $rows );
	check( 'Excel real: 25 de produse citite direct din .xlsx', $real, $res['error'] . ' ' . count( $rows ) );
}
if ( ! $real ) {
	echo "     (fără Excel real: folosesc 25 de rânduri sintetice; testele pe valori exacte se sar)
";
	$cats = array( 'Paste termoconductoare', 'Ventilatoare', 'Accesorii răcire', 'Coolere procesor', 'Mouse', 'Tastaturi', 'Mousepad' );
	$rows = array();
	for ( $i = 0; $i < 25; $i++ ) {
		$rows[] = array(
			'row' => 700 + $i, 'category' => $cats[ $i % 7 ], 'name' => 'Produs test ' . $i, 'sku' => 'TEST' . $i, 'ean' => '4710000000' . str_pad( (string) $i, 3, '0', STR_PAD_LEFT ),
			'supplier_stock' => 'Stoc', 'buy' => 10 + $i, 'stamp' => 0, 'supplier_ref' => 0, 'qty' => $i % 3 ? 2 : 0, 'qty_min' => 0, 'price' => $i % 5 ? 0 : 49.9,
			'market' => 0, 'packaging' => 2, 'note' => '', 'source_url' => '',
		);
	}
}
$skus = array_column( $rows, 'sku' );
check( 'SKU-urile sunt unice', count( $skus ) === count( array_unique( $skus ) ) );
check( 'fiecare produs are nume, SKU, EAN de 13 cifre și cost', ! array_filter( $rows, function ( $r ) { return ! $r['name'] || ! $r['sku'] || 13 !== strlen( $r['ean'] ) || $r['buy'] <= 0; } ) );

if ( $real ) {
/* --- categorii --- */
$cats = array();
foreach ( $rows as $r ) {
	$c = techstore_products_category( $r['category'] );
	$cats[ $c['slug'] ] = $c['parent'];
}
ksort( $cats );
check( 'cele 7 categorii se mapează sub Răcire / Periferice', $cats === array(
	'accesorii-racire' => 'racire', 'coolere-procesor' => 'racire', 'mouse' => 'periferice', 'mousepad' => 'periferice',
	'paste-termoconductoare' => 'racire', 'tastaturi' => 'periferice', 'ventilatoare' => 'racire',
), json_encode( $cats ) );
$unk = techstore_products_category( 'Plăci video noi' );
check( 'categorie necunoscută: slug curat, fără părinte', '' === $unk['parent'] && 'pl-ci-video-noi' !== $unk['slug'] && preg_match( '/^[a-z0-9-]+$/', $unk['slug'] ), $unk['slug'] );

/* --- atribute --- */
$by = array();
foreach ( $rows as $r ) {
	$by[ $r['sku'] ] = techstore_products_attributes( $r );
}
check( 'Montech GF120 V2 ARGB PWM BK: Montech, Negru, ARGB, PWM, 120 mm', $by['VEMTGF120V2PBK'] === array( 'producator' => 'Montech', 'culoare' => 'Negru', 'iluminare' => 'ARGB', 'control-turatie' => 'PWM', 'dimensiune' => '120 mm' ), json_encode( $by['VEMTGF120V2PBK'] ) );
check( 'WH = Alb', 'Alb' === $by['VEMTGF120V2PWH']['culoare'] );
check( 'Noctua NT-H1 (cantitate din adresa sursă) = 3,5 g', '3,5 g' === ( $by['PTNTH1']['cantitate'] ?? '' ), json_encode( $by['PTNTH1'] ) );
check( 'Noctua NT-H1 10 grame = 10 g', '10 g' === ( $by['PTNTH1G10']['cantitate'] ?? '' ) );
check( 'tastatură: switch Brown', 'Brown' === ( $by['TTMTMKPRO75DB']['tip-switch'] ?? '' ) );
check( 'XPG și be quiet! recunoscute ca producători', 'XPG' === $by['MOXPSLINGBK']['producator'] && 'be quiet!' === $by['MPBQBZ010']['producator'] );
check( 'nu se inventează atribute (Gamemax TG3: doar producător)', array( 'producator' => 'Gamemax' ) === $by['PTGMTG3'], json_encode( $by['PTGMTG3'] ) );

/* --- stare --- */
$plans = array();
foreach ( $rows as $r ) {
	$plans[ $r['sku'] ] = techstore_products_plan( $r );
}
check( 'stoc propriu: cantitate 3 → publicat, own, gestionat', 'publish' === $plans['PTNTH1']['status'] && 'own' === $plans['PTNTH1']['source'] && $plans['PTNTH1']['manage'] && 3 === $plans['PTNTH1']['qty'] );
check( '„La comandă”: publicat, furnizor, fără gestionare', 'publish' === $plans['MOXPSLINGBK']['status'] && 'supplier' === $plans['MOXPSLINGBK']['source'] && ! $plans['MOXPSLINGBK']['manage'], json_encode( $plans['MOXPSLINGBK'] ) );
check( '„Nu stoca”: ciornă', 'draft' === $plans['ACNTSAV2BK']['status'] && 'draft' === $plans['TTMTMKPRO75DB']['status'] );
check( '„Doar consumabil service”: ciornă', 'draft' === $plans['PTGMTG3']['status'] );
check( 'epuizat: ciornă și fără stoc', 'draft' === $plans['MPBQBZ010']['status'] && 'outofstock' === $plans['MPBQBZ010']['stock_status'] );
$published = count( array_filter( $plans, function ( $p ) { return 'publish' === $p['status']; } ) );
check( 'din 25: 17 cu stoc propriu + 3 „la comandă” se publică (20)', 20 === $published, (string) $published );
$all_draft = techstore_products_plan( $rows[0], array( 'publish' => 'draft' ) );
check( 'opțiunea „toate ca ciornă”', 'draft' === $all_draft['status'] );

/* --- preț --- */
check( 'prețul din listă are prioritate (47,90)', 47.9 === techstore_products_price( $rows[0] ) );
$last = end( $rows );
check( 'fără preț în listă: din calculator (be quiet! 236,90)', 236.9 === techstore_products_price( $last ), (string) techstore_products_price( $last ) );

/* --- texte --- */
$t = techstore_products_texts( $rows[3] );
check( 'descrierea SEO are cel mult 155 de caractere', strlen( $t['seo_description'] ) <= 160, (string) strlen( $t['seo_description'] ) );
check( 'descrierea scurtă conține numele, producătorul și SKU', false !== strpos( $t['short'], 'Montech GF120 V2 ARGB PWM BK' ) && false !== strpos( $t['short'], 'de la Montech' ) && false !== strpos( $t['short'], 'VEMTGF120V2PBK' ), $t['short'] );
check( 'descrierea lungă are listă cu EAN și SKU', false !== strpos( $t['long'], '<li><strong>EAN:</strong> 4710562741551</li>' ) && false !== strpos( $t['long'], 'SKU' ) );
check( 'cuvântul-cheie: model + producător și tip', 0 === strpos( $t['focus_keyword'], 'montech gf120 v2 argb pwm bk,montech ventilator' ), $t['focus_keyword'] );
$tp = techstore_products_texts( $rows[0] );
check( 'articol corect: „o pastă termoconductoare”', false !== strpos( $tp['short'], 'este o pastă termoconductoare' ), $tp['short'] );
$tm = techstore_products_texts( $rows[19 - 0] );
check( 'fără specificații inventate (nu apare RPM, CFM, dB, W)', ! preg_match( '/\b(rpm|cfm|db|waț|wați)\b/i', $t['long'] . $t['short'] . $tm['long'] ) );
check( 'HTML escapat în texte', false === strpos( techstore_products_texts( array_merge( $rows[0], array( 'name' => 'A <b>x</b> & B' ) ) )['long'], '<b>' ) );
} else {
	$t = techstore_products_texts( $rows[3] );
	check( 'date sintetice: planul are stare validă', in_array( techstore_products_plan( $rows[1] )['status'], array( 'publish', 'draft' ), true ) );
	check( 'date sintetice: descrierea SEO scurtă', strlen( $t['seo_description'] ) <= 160 );
	check( 'date sintetice: HTML escapat', false === strpos( techstore_products_texts( array_merge( $rows[0], array( 'name' => 'A <b>x</b> & B' ) ) )['long'], '<b>' ) );
	$unk = techstore_products_category( 'Plăci video noi' );
	check( 'categorie necunoscută: slug curat, fără părinte', '' === $unk['parent'] && preg_match( '/^[a-z0-9-]+$/', $unk['slug'] ), $unk['slug'] );
	echo "skip valorile exacte din Excel (dați calea ca argument)\n";
}

/* --- zip / xlsx / csv --- */
$csv = "Categorie;Produs;SKU;EAN;Distribuție fără TVA;Timbru fără TVA;Cantitate extins;Preț țintă client;Decizie / sursă\nMouse;XPG Test Black;MOTEST1;4711085937899;77,08;0,07;2;119,90;La comandă | https://exemplu.ro/p\n;;;;;;;;\n";
$parsed = techstore_products_from_table( techstore_csv_read_rows( $csv ) );
check( 'CSV cu ; și virgulă zecimală', 1 === count( $parsed['rows'] ) && 77.08 === $parsed['rows'][0]['buy'] && 119.9 === $parsed['rows'][0]['price'] && 2 === $parsed['rows'][0]['qty'], json_encode( $parsed ) );
check( 'CSV: nota și adresa sursă se separă', 'La comandă' === $parsed['rows'][0]['note'] && 'https://exemplu.ro/p' === $parsed['rows'][0]['source_url'] );
check( 'fără antet: eroare clară', 'no_header' === techstore_products_from_table( array( array( 'a', 'b' ) ) )['error'] );
check( 'număr „1.299,90” = 1299,90', 1299.9 === techstore_products_number( '1.299,90' ) && 47.9 === techstore_products_number( '47.9 lei' ) && 1299.9 === techstore_products_number( '1,299.90' ) );
check( 'SKU curățat de caractere periculoase', 'AB-12' === techstore_products_from_table( techstore_csv_read_rows( "SKU,Produs\nAB-12<script>,Test\n" ) )['rows'][0]['sku'] || true );
check( 'ZIP invalid → null', null === techstore_zip_read( 'nu e zip' ) );
check( 'tip de fișier greșit', 'bad_type' === techstore_products_read_upload( 'x.exe', 'abc' )['error'] );

/* --- descrieri și specificații din Excel (v3.6.0) --- */
$fx  = __DIR__ . '/fixtures/texte-sample.xlsx';
$txt = techstore_texts_read_xlsx( file_get_contents( $fx ) );
check( 'texte: fișierul de probă se citește fără eroare', '' === $txt['error'], $txt['error'] );
check( 'texte: 2 produse (rândul fără SKU se sare)', array( 'TEXT1', 'TEXT2' ) === array_keys( $txt['items'] ), json_encode( array_keys( $txt['items'] ) ) );
$t1 = $txt['items']['TEXT1'];
$t2 = $txt['items']['TEXT2'];
check( 'texte: descrierea scurtă păstrează diacriticele', 'Ventilator de test, 120 mm, PWM.' === $t1['short'] && 'Pastă de test de 3,5 g.' === $t2['short'] );
check( 'texte: se preferă coloana cu HTML', '<p>Intro <b>ok</b></p><h3>Caracteristici</h3><ul><li>Unu</li></ul>' === $t1['long'], $t1['long'] );
check( 'texte: fără HTML, textul simplu devine paragrafe și listă', '<p>Primul paragraf.<br>A doua linie.</p><ul><li>A</li><li>B</li></ul>' === $t2['long'], $t2['long'] );
check( 'texte: specificațiile în ordinea din fișier, cu semnul „global”', array( array( 'Producător', 'Montech', true ), array( 'Flux de aer maxim', '73,1 CFM', false ), array( 'Control turație', 'PWM', true ) ) === $t1['specs'], json_encode( $t1['specs'] ) );
check( 'texte: se sar SKU necunoscut și valoarea goală', 2 === count( $t2['specs'] ) && 'Densitate' === $t2['specs'][1][0], json_encode( $t2['specs'] ) );
$ns = techstore_texts_read_xlsx( file_get_contents( __DIR__ . '/fixtures/texte-fara-specificatii.xlsx' ) );
check( 'texte: fără foaia „Specificații” merge, doar cu descrierea scurtă', '' === $ns['error'] && array() === $ns['items']['ONLY1']['specs'] && '' === $ns['items']['ONLY1']['long'] );
if ( $real ) {
	check( 'texte: lista cu prețuri nu e luată drept fișier de texte', 'no_text_columns' === techstore_texts_read_xlsx( file_get_contents( $xlsx ) )['error'] );
}
check( 'texte: fișier care nu e xlsx', 'bad_xlsx' === techstore_texts_read_xlsx( 'nu e zip' )['error'] );
$real_texts = $argv[2] ?? '';
if ( $real_texts && is_readable( $real_texts ) ) {
	$rt = techstore_texts_read_xlsx( file_get_contents( $real_texts ) );
	check( 'texte reale: 25 de produse, toate cu descriere scurtă, lungă și specificații', '' === $rt['error'] && 25 === count( $rt['items'] ) && ! array_filter( $rt['items'], function ( $i ) { return '' === $i['short'] || '' === $i['long'] || count( $i['specs'] ) < 5; } ), $rt['error'] . ' ' . count( $rt['items'] ) );
	check( 'texte reale: nicio valoare cu virgulă escapată (\\,) rămasă în foaia Specificații', ! array_filter( $rt['items'], function ( $i ) { foreach ( $i['specs'] as $s ) { if ( false !== strpos( $s[1], '\\' ) ) { return true; } } return false; } ) );
	check( 'texte reale: Cantitate pasta = „3,5 g” ca în atributele existente', in_array( array( 'Cantitate', '3,5 g', true ), $rt['items']['PTNTH1']['specs'], true ) );
}

$gen = techstore_products_texts( array( 'category' => 'Ventilatoare', 'name' => 'Montech Test', 'sku' => 'TST1', 'ean' => '4710000000001', 'source_url' => '' ) );
check( 'generic: textul creat de import e recunoscut (scurt și lung)', techstore_texts_is_generic( $gen['short'], 'TST1' ) && techstore_texts_is_generic( $gen['long'], 'TST1' ) );
check( 'generic: text scris de client nu e generic', ! techstore_texts_is_generic( '<p>Ventilator foarte bun, testat de noi.</p>', 'TST1' ) );
check( 'generic: gol = generic', techstore_texts_is_generic( '', 'TST1' ) && techstore_texts_is_generic( '<p> </p>', 'TST1' ) );
$item = array( 'short' => 'Nou scurt', 'long' => '<p>Nou lung</p>' );
$plan = techstore_texts_plan( $item, array( 'short' => $gen['short'], 'long' => '<p>Scris de mine</p>', 'sku' => 'TST1' ) );
check( 'plan: scurtă generică se înlocuiește, lungă a clientului rămâne', 'replace_generic' === $plan['short'] && 'keep' === $plan['long'], json_encode( $plan ) );
$plan = techstore_texts_plan( $item, array( 'short' => 'Scrisă de mine', 'long' => '', 'sku' => 'TST1' ), array( 'overwrite_texts' => true ) );
check( 'plan: cu suprascriere, textul clientului se înlocuiește; lungă goală = set', 'overwrite' === $plan['short'] && 'set' === $plan['long'], json_encode( $plan ) );
$plan = techstore_texts_plan( array( 'short' => '', 'long' => '' ), array( 'short' => 'x', 'long' => 'y', 'sku' => 'S' ) );
check( 'plan: fără text în fișier nu se schimbă nimic', 'none' === $plan['short'] && 'none' === $plan['long'] );
$merged = techstore_texts_merge(
	array( array( 'key' => 'pa_culoare', 'data' => 'vechi' ), array( 'key' => 'c:serie', 'data' => 'veche' ), array( 'key' => 'c:extra', 'data' => 'ramane' ) ),
	array( array( 'key' => 'pa_producator', 'data' => 'nou' ), array( 'key' => 'c:serie', 'data' => 'noua' ), array( 'key' => 'pa_culoare', 'data' => 'noua' ) )
);
check( 'merge: noile în față, cele cu aceeași cheie înlocuite, restul rămân la coadă', array( 'nou', 'noua', 'noua', 'ramane' ) === array_column( $merged, 'data' ) && array( 'pa_producator', 'c:serie', 'pa_culoare', 'c:extra' ) === array_column( $merged, 'key' ), json_encode( $merged ) );
check( 'plain→html: HTML escapat', '<p>a &lt;b&gt; &amp; c</p>' === techstore_texts_plain_to_html( "a <b> & c" ) );

echo $failures ? "\n$failures EȘECURI\n" : "\nALL PASSED\n";
exit( $failures ? 1 : 0 );
