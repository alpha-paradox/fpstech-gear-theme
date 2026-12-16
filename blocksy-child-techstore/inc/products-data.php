<?php
/**
 * Produse: citirea listelor (Excel .xlsx sau CSV), normalizarea rândurilor, atributele,
 * decizia de stoc/stare și textele SEO. Funcțiile de aici nu scriu nimic în baza de date:
 * scrierea (importul propriu-zis) este în inc/admin/products.php.
 *
 * Formatul așteptat este cel din foaia „Produse” a fișierului FPSTech_Gear_Calculator_Preturi.xlsx
 * (antetul se caută automat), dar se acceptă și antete în engleză sau un CSV simplu.
 *
 * @package techstore
 */

defined( 'ABSPATH' ) || exit;

/* -------------------------------------------------------------------------
 * Fișiere: .xlsx fără extensii PHP speciale (doar zlib), CSV
 * ---------------------------------------------------------------------- */

/**
 * Conținutul unui fișier ZIP ca nume => octeți (doar ce ne trebuie dintr-un .xlsx).
 * Citește directorul central și dezarhivează cu gzinflate: nu depinde de ZipArchive.
 *
 * @param string $bytes Conținutul fișierului.
 * @return array<string, string>|null Null dacă nu e un ZIP valid.
 */
function techstore_zip_read( $bytes ) {
	$len = strlen( $bytes );
	$pos = strrpos( $bytes, "PK\x05\x06" );
	if ( $len < 22 || false === $pos ) {
		return null;
	}
	$eocd = unpack( 'vdisk/vcd_disk/ventries/vtotal/Vcd_size/Vcd_offset', substr( $bytes, $pos + 4, 16 ) );
	$files = array();
	$ptr   = (int) $eocd['cd_offset'];
	$total = (int) $eocd['total'];
	if ( $total > 2000 ) {
		return null;
	}
	for ( $i = 0; $i < $total; $i++ ) {
		if ( "PK\x01\x02" !== substr( $bytes, $ptr, 4 ) ) {
			return null;
		}
		$h = unpack( 'vver/vneed/vflags/vmethod/vtime/vdate/Vcrc/Vcsize/Vsize/vnlen/velen/vclen/vdisk/viattr/Veattr/Voffset', substr( $bytes, $ptr + 4, 42 ) );
		$name = substr( $bytes, $ptr + 46, $h['nlen'] );
		$ptr += 46 + $h['nlen'] + $h['elen'] + $h['clen'];
		if ( '/' === substr( $name, -1 ) || $h['size'] > 30 * 1024 * 1024 ) {
			continue;
		}
		$lh    = unpack( 'vnlen/velen', substr( $bytes, $h['offset'] + 26, 4 ) );
		$start = $h['offset'] + 30 + $lh['nlen'] + $lh['elen'];
		$raw   = substr( $bytes, $start, $h['csize'] );
		if ( 0 === $h['method'] ) {
			$files[ $name ] = $raw;
		} elseif ( 8 === $h['method'] && function_exists( 'gzinflate' ) ) {
			$data = gzinflate( $raw );
			if ( false === $data ) {
				return null;
			}
			$files[ $name ] = $data;
		}
	}
	return $files;
}

/**
 * Litera coloanei (A, B, … AA) => index de la 0.
 *
 * @param string $letters Litere.
 * @return int
 */
function techstore_xlsx_col_index( $letters ) {
	$n = 0;
	foreach ( str_split( strtoupper( $letters ) ) as $ch ) {
		$n = $n * 26 + ( ord( $ch ) - 64 );
	}
	return $n - 1;
}

/**
 * Citește o foaie dintr-un .xlsx ca listă de rânduri (fiecare rând: listă de celule, text).
 *
 * @param string $bytes Conținutul .xlsx.
 * @param string $sheet Numele foii dorite (altfel prima).
 * @param bool   $strict Dacă e adevărat și foaia nu există, întoarce null (în loc de prima foaie).
 * @return array<int, array<int, string>>|null
 */
function techstore_xlsx_read_sheet( $bytes, $sheet = 'Produse', $strict = false ) {
	$files = techstore_zip_read( $bytes );
	if ( ! $files || empty( $files['xl/workbook.xml'] ) || ! function_exists( 'simplexml_load_string' ) ) {
		return null;
	}
	$flags = LIBXML_NONET | ( defined( 'LIBXML_NOWARNING' ) ? LIBXML_NOWARNING : 0 );
	$load  = static function ( $xml ) use ( $flags ) {
		$xml = preg_replace( '/^ï»¿/', '', $xml );
		// Unele programe scriu spațiul de nume principal cu prefix (<x:workbook …>): îl scoatem.
		if ( preg_match( '/xmlns:(\w+)="http:\/\/schemas\.openxmlformats\.org\/(?:spreadsheetml\/2006\/main|package\/2006\/relationships)"/', $xml, $px ) ) {
			$xml = str_replace( array( '<' . $px[1] . ':', '</' . $px[1] . ':', 'xmlns:' . $px[1] . '=' ), array( '<', '</', 'xmlns=' ), $xml );
		}
		$prev = function_exists( 'libxml_use_internal_errors' ) ? libxml_use_internal_errors( true ) : null;
		$obj  = simplexml_load_string( $xml, 'SimpleXMLElement', $flags );
		if ( null !== $prev ) {
			libxml_use_internal_errors( $prev );
		}
		return $obj;
	};

	$shared = array();
	if ( isset( $files['xl/sharedStrings.xml'] ) && ( $sx = $load( $files['xl/sharedStrings.xml'] ) ) ) {
		foreach ( $sx->si as $si ) {
			$text = '';
			if ( isset( $si->t ) ) {
				$text = (string) $si->t;
			} else {
				foreach ( $si->r as $run ) {
					$text .= (string) $run->t;
				}
			}
			$shared[] = $text;
		}
	}

	$wb = $load( $files['xl/workbook.xml'] );
	if ( ! $wb ) {
		return null;
	}
	$rels = array();
	if ( isset( $files['xl/_rels/workbook.xml.rels'] ) && ( $rx = $load( $files['xl/_rels/workbook.xml.rels'] ) ) ) {
		foreach ( $rx->Relationship as $rel ) {
			$rels[ (string) $rel['Id'] ] = (string) $rel['Target'];
		}
	}
	$target = '';
	$first  = '';
	foreach ( $wb->sheets->sheet as $sh ) {
		$attrs = $sh->attributes( 'r', true );
		$rid   = $attrs ? (string) $attrs['id'] : '';
		$path  = isset( $rels[ $rid ] ) ? ltrim( $rels[ $rid ], '/' ) : '';
		$path  = $path && 0 !== strpos( $path, 'xl/' ) ? 'xl/' . $path : $path;
		$first = $first ? $first : $path;
		if ( (string) $sh['name'] === $sheet ) {
			$target = $path;
		}
	}
	$target = $target ? $target : ( $strict ? '' : $first );
	if ( ! $target || empty( $files[ $target ] ) || ! ( $ws = $load( $files[ $target ] ) ) ) {
		return null;
	}

	$rows = array();
	foreach ( $ws->sheetData->row as $row ) {
		$cells = array();
		$max   = -1;
		foreach ( $row->c as $c ) {
			if ( ! preg_match( '/^([A-Z]+)\d+$/', (string) $c['r'], $m ) ) {
				continue;
			}
			$idx  = techstore_xlsx_col_index( $m[1] );
			$type = (string) $c['t'];
			if ( 's' === $type ) {
				$val = $shared[ (int) $c->v ] ?? '';
			} elseif ( 'inlineStr' === $type ) {
				$val = (string) $c->is->t;
			} else {
				$val = isset( $c->v ) ? (string) $c->v : '';
			}
			$cells[ $idx ] = $val;
			$max           = max( $max, $idx );
		}
		$line = array();
		for ( $i = 0; $i <= $max; $i++ ) {
			$line[] = $cells[ $i ] ?? '';
		}
		$rows[ (int) $row['r'] ] = $line;
	}
	ksort( $rows );
	return array_values( $rows );
}

/**
 * CSV (virgulă sau punct și virgulă, cu sau fără BOM) ca listă de rânduri.
 *
 * @param string $text Conținut.
 * @return array<int, array<int, string>>
 */
function techstore_csv_read_rows( $text ) {
	$text = preg_replace( '/^\xEF\xBB\xBF/', '', (string) $text );
	$text = str_replace( array( "\r\n", "\r" ), "\n", $text );
	$first = strtok( $text, "\n" );
	$delim = substr_count( (string) $first, ';' ) > substr_count( (string) $first, ',' ) ? ';' : ',';
	$rows  = array();
	foreach ( explode( "\n", $text ) as $line ) {
		if ( '' === trim( $line ) ) {
			continue;
		}
		$rows[] = array_map( 'trim', str_getcsv( $line, $delim ) );
	}
	return $rows;
}

/**
 * Anteturile recunoscute (în română, ca în Excel, și în engleză) => cheia internă.
 *
 * @return array<string, string>
 */
function techstore_products_header_map() {
	return array(
		'rand oferta' => 'row', 'row' => 'row',
		'categorie' => 'category', 'category' => 'category',
		'produs' => 'name', 'nume' => 'name', 'name' => 'name',
		'sku' => 'sku', 'cod' => 'sku',
		'ean' => 'ean', 'gtin' => 'ean',
		'stoc tqc' => 'supplier_stock', 'stoc furnizor' => 'supplier_stock', 'supplier stock' => 'supplier_stock',
		'distributie fara tva' => 'buy', 'achizitie fara tva' => 'buy', 'cost fara tva' => 'buy', 'buy' => 'buy', 'cost' => 'buy',
		'timbru fara tva' => 'stamp', 'timbru verde' => 'stamp', 'stamp' => 'stamp',
		'reper tqc cu tva' => 'supplier_ref', 'supplier ref' => 'supplier_ref',
		'cantitate extins' => 'qty', 'cantitate' => 'qty', 'stoc' => 'qty', 'qty' => 'qty', 'quantity' => 'qty',
		'cantitate minim' => 'qty_min',
		'pret tinta client' => 'price', 'pret' => 'price', 'pret vanzare' => 'price', 'price' => 'price',
		'reper piata observat' => 'market', 'reper piata' => 'market', 'market' => 'market',
		'ambalaj/unitate' => 'packaging', 'ambalaj' => 'packaging', 'packaging' => 'packaging',
		'decizie / sursa' => 'decision', 'decizie' => 'decision', 'note' => 'decision', 'nota' => 'decision',
	);
}

/**
 * Text fără diacritice, cu litere mici (pentru potrivirea anteturilor).
 *
 * @param string $text Text.
 * @return string
 */
function techstore_products_fold( $text ) {
	$text = strtr(
		(string) $text,
		array( 'ă' => 'a', 'â' => 'a', 'î' => 'i', 'ș' => 's', 'ş' => 's', 'ț' => 't', 'ţ' => 't', 'Ă' => 'a', 'Â' => 'a', 'Î' => 'i', 'Ș' => 's', 'Ş' => 's', 'Ț' => 't', 'Ţ' => 't' )
	);
	return strtolower( trim( preg_replace( '/\s+/', ' ', $text ) ) );
}

/**
 * Număr din text: „29,03”, „1.299,90”, „47.9 lei”.
 *
 * @param mixed $raw Valoare.
 * @return float|null
 */
function techstore_products_number( $raw ) {
	if ( is_int( $raw ) || is_float( $raw ) ) {
		return (float) $raw;
	}
	$text = trim( preg_replace( '/[^\d,.\-]/', '', (string) $raw ) );
	if ( '' === $text || '-' === $text ) {
		return null;
	}
	if ( false !== strpos( $text, ',' ) && false !== strpos( $text, '.' ) ) {
		// Ultimul separator e cel zecimal.
		$text = strrpos( $text, ',' ) > strrpos( $text, '.' ) ? str_replace( array( '.', ',' ), array( '', '.' ), $text ) : str_replace( ',', '', $text );
	} else {
		$text = str_replace( ',', '.', $text );
	}
	return is_numeric( $text ) ? (float) $text : null;
}

/**
 * Transformă un tabel (rânduri de celule, cu antet) în rânduri de produse normalizate.
 *
 * @param array<int, array<int, string>> $table Tabelul.
 * @return array{rows: array<int, array<string, mixed>>, error: string}
 */
function techstore_products_from_table( $table ) {
	$map    = techstore_products_header_map();
	$header = null;
	$cols   = array();
	foreach ( $table as $i => $line ) {
		$found = array();
		foreach ( $line as $col => $cell ) {
			$key = $map[ techstore_products_fold( $cell ) ] ?? '';
			if ( $key && ! in_array( $key, $found, true ) ) {
				$found[ $col ] = $key;
			}
		}
		if ( in_array( 'sku', $found, true ) && in_array( 'name', $found, true ) ) {
			$header = $i;
			$cols   = $found;
			break;
		}
	}
	if ( null === $header ) {
		return array( 'rows' => array(), 'error' => 'no_header' );
	}

	$numeric = array( 'buy', 'stamp', 'supplier_ref', 'qty', 'qty_min', 'price', 'market', 'packaging', 'row' );
	$rows    = array();
	foreach ( array_slice( $table, $header + 1 ) as $line ) {
		$item = array(
			'row' => null, 'category' => '', 'name' => '', 'sku' => '', 'ean' => '', 'supplier_stock' => '',
			'buy' => null, 'stamp' => 0.0, 'supplier_ref' => null, 'qty' => 0, 'qty_min' => 0, 'price' => null,
			'market' => null, 'packaging' => null, 'note' => '', 'source_url' => '',
		);
		foreach ( $cols as $col => $key ) {
			$cell = isset( $line[ $col ] ) ? trim( (string) $line[ $col ] ) : '';
			if ( '' === $cell ) {
				continue;
			}
			if ( in_array( $key, $numeric, true ) ) {
				$num = techstore_products_number( $cell );
				if ( null !== $num ) {
					$item[ $key ] = in_array( $key, array( 'qty', 'qty_min', 'row' ), true ) ? (int) round( $num ) : $num;
				}
			} elseif ( 'decision' === $key ) {
				$note = $cell;
				$url  = '';
				if ( false !== strpos( $cell, ' | ' ) ) {
					list( $note, $url ) = array_map( 'trim', explode( ' | ', $cell, 2 ) + array( '', '' ) );
					if ( 0 !== strpos( $url, 'http' ) ) {
						$url = '';
					}
				}
				$item['note']       = $note;
				$item['source_url'] = techstore_url_clean( $url );
			} else {
				$item[ $key ] = $cell;
			}
		}
		$item['sku']  = preg_replace( '/[^A-Za-z0-9._\-]/', '', (string) $item['sku'] );
		$item['ean']  = preg_replace( '/\D/', '', (string) $item['ean'] );
		$item['name'] = trim( preg_replace( '/\s+/', ' ', (string) $item['name'] ) );
		if ( '' === $item['sku'] || '' === $item['name'] ) {
			continue;
		}
		$item['stamp'] = (float) ( $item['stamp'] ?? 0 );
		$rows[]        = $item;
	}
	return array( 'rows' => $rows, 'error' => $rows ? '' : 'no_rows' );
}

/**
 * Adresă http(s) curată (fără WordPress la îndemână în teste).
 *
 * @param string $url Adresa.
 * @return string
 */
function techstore_url_clean( $url ) {
	if ( function_exists( 'esc_url_raw' ) ) {
		return esc_url_raw( $url );
	}
	return preg_match( '#^https?://[^\s<>"]+$#', (string) $url ) ? (string) $url : '';
}

/**
 * Citește un fișier încărcat (.xlsx sau .csv).
 *
 * @param string $name  Numele original.
 * @param string $bytes Conținutul.
 * @return array{rows: array<int, array<string, mixed>>, error: string}
 */
function techstore_products_read_upload( $name, $bytes ) {
	$ext = strtolower( pathinfo( (string) $name, PATHINFO_EXTENSION ) );
	if ( 'xlsx' === $ext ) {
		$table = techstore_xlsx_read_sheet( $bytes, 'Produse' );
		if ( null === $table ) {
			return array( 'rows' => array(), 'error' => 'bad_xlsx' );
		}
	} elseif ( in_array( $ext, array( 'csv', 'txt' ), true ) ) {
		$table = techstore_csv_read_rows( $bytes );
	} else {
		return array( 'rows' => array(), 'error' => 'bad_type' );
	}
	return techstore_products_from_table( $table );
}

/* -------------------------------------------------------------------------
 * Categorii, atribute, stare
 * ---------------------------------------------------------------------- */

/**
 * Categoria din listă => categoria din magazin.
 *
 * @param string $name Numele din listă.
 * @return array{slug:string, name:string, parent:string, parent_name:string, parent_slug_of_parent:string, type:string}
 */
function techstore_products_category( $name ) {
	$key = techstore_products_fold( $name );
	$map = array(
		'paste termoconductoare'  => array( 'paste-termoconductoare', 'Paste termoconductoare', 'racire', 'pastă termoconductoare' ),
		'ventilatoare'            => array( 'ventilatoare', 'Ventilatoare', 'racire', 'ventilator PC' ),
		'accesorii cpu cooler'    => array( 'accesorii-racire', 'Accesorii răcire', 'racire', 'accesoriu pentru răcirea PC-ului' ),
		'coolere pentru procesor' => array( 'coolere-procesor', 'Coolere pentru procesor', 'racire', 'cooler pentru procesor' ),
		'mouse'                   => array( 'mouse', 'Mouse', 'periferice', 'mouse' ),
		'tastaturi'               => array( 'tastaturi', 'Tastaturi', 'periferice', 'tastatură mecanică' ),
		'mousepad'                => array( 'mousepad', 'Mousepad', 'periferice', 'mousepad' ),
	);
	$parents = array(
		'racire'     => array( 'Răcire', 'componente-pc' ),
		'periferice' => array( 'Periferice', '' ),
	);
	if ( isset( $map[ $key ] ) ) {
		$m = $map[ $key ];
		return array( 'slug' => $m[0], 'name' => $m[1], 'parent' => $m[2], 'parent_name' => $parents[ $m[2] ][0], 'parent_slug_of_parent' => $parents[ $m[2] ][1], 'type' => $m[3] );
	}
	$slug = preg_replace( '/[^a-z0-9]+/', '-', $key );
	$slug = trim( $slug, '-' );
	return array( 'slug' => $slug ? $slug : 'produse-noi', 'name' => $name ? trim( $name ) : 'Produse noi', 'parent' => '', 'parent_name' => '', 'parent_slug_of_parent' => '', 'type' => 'produs' );
}

/**
 * Producătorul: primul cuvânt al numelui (cu excepțiile cunoscute).
 *
 * @param string $name Numele produsului.
 * @return string
 */
function techstore_products_brand( $name ) {
	if ( preg_match( '/^be quiet!/i', $name ) ) {
		return 'be quiet!';
	}
	$first = strtok( trim( $name ), ' ' );
	$known = array( 'xpg' => 'XPG', 'amd' => 'AMD', 'msi' => 'MSI', 'asus' => 'ASUS', 'adata' => 'ADATA' );
	return $known[ strtolower( (string) $first ) ] ?? (string) $first;
}

/**
 * Atributele produsului (slug => valoare), deduse doar din ce scrie în nume/listă.
 *
 * @param array $row Rând normalizat.
 * @return array<string, string>
 */
function techstore_products_attributes( $row ) {
	$name = (string) $row['name'];
	$cat  = techstore_products_category( (string) $row['category'] );
	$out  = array( 'producator' => techstore_products_brand( $name ) );

	if ( preg_match( '/\b(black|bk|negru)\b|chromax\.black/i', $name ) ) {
		$out['culoare'] = 'Negru';
	} elseif ( preg_match( '/\b(white|wh|alb)\b/i', $name ) ) {
		$out['culoare'] = 'Alb';
	}
	if ( preg_match( '/\bARGB\b/i', $name ) ) {
		$out['iluminare'] = 'ARGB';
	}
	if ( preg_match( '/\bPWM\b/i', $name ) ) {
		$out['control-turatie'] = 'PWM';
	}
	if ( 'ventilatoare' === $cat['slug'] && preg_match( '/(?<!\d)(120|140)(?!\d)/', $name, $m ) ) {
		$out['dimensiune'] = $m[1] . ' mm';
	}
	if ( 'paste-termoconductoare' === $cat['slug'] ) {
		$grams = '';
		if ( preg_match( '/(\d+(?:[.,]\d+)?)\s*(?:g|gr|grame)\b/i', $name, $m ) ) {
			$grams = $m[1];
		} elseif ( preg_match( '#-(\d+)(?:-(\d+))?g-#i', (string) $row['source_url'], $m ) ) {
			$grams = $m[1] . ( ! empty( $m[2] ) ? '.' . $m[2] : '' );
		}
		if ( '' !== $grams ) {
			$out['cantitate'] = str_replace( '.', ',', $grams ) . ' g';
		}
	}
	if ( 'tastaturi' === $cat['slug'] && preg_match( '/\b(brown|red|blue|black|yellow)\s+switch/i', $name, $m ) ) {
		$out['tip-switch'] = ucfirst( strtolower( $m[1] ) );
	}
	return $out;
}

/**
 * Numele afișate ale atributelor create de import.
 *
 * @return array<string, string>
 */
function techstore_products_attribute_labels() {
	return array(
		'producator'      => 'Producător',
		'culoare'         => 'Culoare',
		'iluminare'       => 'Iluminare',
		'control-turatie' => 'Control turație',
		'dimensiune'      => 'Dimensiune',
		'cantitate'       => 'Cantitate',
		'tip-switch'      => 'Tip switch',
	);
}

/**
 * Starea produsului în magazin, deci ce se face cu el la import.
 *
 * Reguli (se pot schimba apoi produs cu produs):
 *   - stoc „Epuizat” la furnizor            → ciornă, fără stoc
 *   - cantitate de cumpărat > 0             → publicat, stoc propriu cu cantitatea respectivă
 *   - cantitate 0, notă „La comandă …”      → publicat, stoc la furnizor (livrare după comandă)
 *   - cantitate 0, notă „Nu stoca …”        → ciornă (nu se vinde acum), stoc la furnizor
 *   - fără preț și fără cost                → ciornă
 *
 * @param array $row  Rând normalizat.
 * @param array $opts publish: recommended | draft.
 * @return array{status:string, source:string, manage:bool, qty:int, stock_status:string, reason:string}
 */
function techstore_products_plan( $row, $opts = array() ) {
	$qty    = max( 0, (int) $row['qty'] );
	$note   = techstore_products_fold( (string) $row['note'] );
	$supply = techstore_products_fold( (string) $row['supplier_stock'] );
	$plan   = array( 'status' => 'publish', 'source' => 'supplier', 'manage' => false, 'qty' => 0, 'stock_status' => 'instock', 'reason' => '' );

	if ( false !== strpos( $supply, 'epuizat' ) || 0 === strpos( $note, 'nu lista' ) ) {
		$plan = array_merge( $plan, array( 'status' => 'draft', 'stock_status' => 'outofstock', 'reason' => 'epuizat la furnizor' ) );
	} elseif ( $qty > 0 ) {
		$plan = array_merge( $plan, array( 'source' => 'own', 'manage' => true, 'qty' => $qty, 'reason' => 'stoc propriu' ) );
	} elseif ( 0 === strpos( $note, 'nu stoca' ) || 0 === strpos( $note, 'doar consumabil' ) ) {
		$plan = array_merge( $plan, array( 'status' => 'draft', 'reason' => 'nu se stochează acum (notă din listă)' ) );
	} else {
		$plan['reason'] = 'la comandă, de la furnizor';
	}

	$price = techstore_products_price( $row );
	if ( null === $price ) {
		$plan['status'] = 'draft';
		$plan['reason'] = trim( $plan['reason'] . '; fără preț' );
	}
	if ( isset( $opts['publish'] ) && 'draft' === $opts['publish'] ) {
		$plan['status'] = 'draft';
	}
	return $plan;
}

/**
 * Prețul de vânzare: cel din listă („Preț țintă client”), altfel cel din calculator.
 *
 * @param array $row Rând normalizat.
 * @return float|null
 */
function techstore_products_price( $row ) {
	if ( ! empty( $row['price'] ) && $row['price'] > 0 ) {
		return round( (float) $row['price'], 2 );
	}
	if ( ! empty( $row['buy'] ) && function_exists( 'techstore_price_calc' ) ) {
		$calc = techstore_price_calc(
			array(
				'buy'       => $row['buy'],
				'stamp'     => $row['stamp'],
				'packaging' => $row['packaging'],
			)
		);
		return $calc['ok'] ? (float) $calc['price'] : null;
	}
	return null;
}

/* -------------------------------------------------------------------------
 * Texte: descriere scurtă și lungă, SEO
 * ---------------------------------------------------------------------- */

/**
 * Taie un text la maximum $max caractere, la ultimul spațiu.
 *
 * @param string $text Text.
 * @param int    $max  Lungime maximă.
 * @return string
 */
function techstore_products_trim( $text, $max = 155 ) {
	$text = trim( preg_replace( '/\s+/', ' ', (string) $text ) );
	if ( strlen( $text ) <= $max ) {
		return $text;
	}
	$cut = substr( $text, 0, $max );
	$pos = strrpos( $cut, ' ' );
	$cut = false !== $pos ? substr( $cut, 0, $pos ) : $cut;
	// Nu lăsăm o tăietură în mijlocul unui caracter UTF-8.
	$cut = preg_replace( '/[\x80-\xBF]*$/', '', $cut );
	return rtrim( $cut, " ,;:-–" ) . '…';
}

/**
 * Textele unui produs. Folosesc doar ce se știe din listă (nume, categorie, atribute din nume,
 * SKU, EAN); fără specificații inventate. Descrierea proprie rămâne de scris de dumneavoastră.
 *
 * @param array  $row   Rând normalizat.
 * @param string $site  Numele magazinului.
 * @return array{short:string, long:string, seo_description:string, focus_keyword:string}
 */
function techstore_products_texts( $row, $site = 'FpsTech Gear' ) {
	$cat   = techstore_products_category( (string) $row['category'] );
	$attrs = techstore_products_attributes( $row );
	$brand = $attrs['producator'];
	$name  = (string) $row['name'];
	$type  = $cat['type'];

	$labels = techstore_products_attribute_labels();
	$bits   = array();
	foreach ( array( 'dimensiune', 'culoare', 'iluminare', 'control-turatie', 'cantitate', 'tip-switch' ) as $slug ) {
		if ( isset( $attrs[ $slug ] ) ) {
			$bits[] = strtolower( $labels[ $slug ] ) . ' ' . $attrs[ $slug ];
		}
	}

	$article = preg_match( '/^(pastă|tastatur)/u', $type ) ? 'o' : 'un';
	$short   = $name . ' este ' . $article . ' ' . $type . ' de la ' . $brand . '.';
	if ( $bits ) {
		$short .= ' Caracteristici din denumire: ' . implode( ', ', $bits ) . '.';
	}
	$short .= ' Cod produs ' . $row['sku'] . '.';

	$items = array();
	foreach ( $attrs as $slug => $value ) {
		$items[] = '<li><strong>' . techstore_html_text( $labels[ $slug ] ) . ':</strong> ' . techstore_html_text( $value ) . '</li>';
	}
	$items[] = '<li><strong>Cod produs (SKU):</strong> ' . techstore_html_text( $row['sku'] ) . '</li>';
	if ( ! empty( $row['ean'] ) ) {
		$items[] = '<li><strong>EAN:</strong> ' . techstore_html_text( $row['ean'] ) . '</li>';
	}
	$long = '<p>' . techstore_html_text( $name ) . ' – ' . techstore_html_text( $type ) . ' de la ' . techstore_html_text( $brand ) . ', disponibil la ' . techstore_html_text( $site ) . '. '
		. 'Datele de mai jos sunt cele identificate pentru acest model; specificațiile complete sunt cele publicate de producător.</p>'
		. '<ul>' . implode( '', $items ) . '</ul>'
		. '<p>Nu știți dacă piesa se potrivește cu restul configurației? Folosiți Configuratorul PC sau scrieți-ne și vă recomandăm varianta potrivită înainte de comandă.</p>';

	$desc = 'Cumpără ' . $name . ' – ' . $type . ' de la ' . $brand . '. Preț și stoc actualizate pe ' . $site . '.';
	$kw   = strtolower( $name ) . ',' . strtolower( $brand . ' ' . $type );

	return array(
		'short'           => $short,
		'long'            => $long,
		'seo_description' => techstore_products_trim( $desc, 155 ),
		'focus_keyword'   => $kw,
	);
}

/**
 * Escapare HTML minimă (funcționează și în teste fără WordPress).
 *
 * @param string $text Text.
 * @return string
 */
function techstore_html_text( $text ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
}

/* -------------------------------------------------------------------------
 * Descrieri și specificații dintr-un Excel (foile „Produse” și „Specificații”)
 * ---------------------------------------------------------------------- */

/**
 * Text simplu (paragrafe, liste cu „•”) => HTML minimal.
 *
 * @param string $text Text.
 * @return string
 */
function techstore_texts_plain_to_html( $text ) {
	$out = array();
	foreach ( preg_split( '/\n\s*\n/', str_replace( array( "\r\n", "\r" ), "\n", trim( (string) $text ) ) ) as $block ) {
		$lines = array_values( array_filter( array_map( 'trim', explode( "\n", $block ) ), 'strlen' ) );
		if ( ! $lines ) {
			continue;
		}
		$bullets = array_filter( $lines, function ( $l ) { return 1 === preg_match( '/^(?:•|-)\s+/u', $l ); } );
		if ( count( $bullets ) === count( $lines ) ) {
			$out[] = '<ul>' . implode( '', array_map( function ( $l ) { return '<li>' . techstore_html_text( preg_replace( '/^(?:•|-)\s+/u', '', $l ) ) . '</li>'; }, $lines ) ) . '</ul>';
		} else {
			$out[] = '<p>' . implode( '<br>', array_map( 'techstore_html_text', $lines ) ) . '</p>';
		}
	}
	return implode( '', $out );
}

/**
 * Citește un .xlsx cu texte: foaia „Produse” (SKU, Descriere scurtă, Descriere lungă) și, opțional,
 * foaia „Specificații” (SKU, Specificație, Valoare, Tip). Nu scrie nimic.
 *
 * @param string $bytes Conținutul .xlsx.
 * @return array{items: array<string, array{short:string, long:string, specs:array<int, array{0:string,1:string,2:bool}>}>, error: string}
 */
function techstore_texts_read_xlsx( $bytes ) {
	$prod = techstore_xlsx_read_sheet( $bytes, 'Produse', true );
	if ( null === $prod ) {
		return array( 'items' => array(), 'error' => 'bad_xlsx' );
	}
	$cols = array();
	$head = null;
	foreach ( $prod as $i => $line ) {
		$found = array();
		foreach ( $line as $col => $cell ) {
			$f = techstore_products_fold( $cell );
			if ( 'sku' === $f ) {
				$found['sku'] = $col;
			} elseif ( 'descriere scurta' === $f ) {
				$found['short'] = $col;
			} elseif ( 0 === strpos( $f, 'descriere lunga' ) ) {
				$key = false !== strpos( $f, 'html' ) ? 'long_html' : 'long_text';
				if ( ! isset( $found[ $key ] ) ) {
					$found[ $key ] = $col;
				}
			}
		}
		if ( isset( $found['sku'] ) ) {
			$head = $i;
			$cols = $found;
			break;
		}
	}
	if ( null === $head ) {
		return array( 'items' => array(), 'error' => 'no_header' );
	}
	if ( ! isset( $cols['short'] ) && ! isset( $cols['long_html'] ) && ! isset( $cols['long_text'] ) ) {
		return array( 'items' => array(), 'error' => 'no_text_columns' );
	}

	$cell = static function ( $line, $key ) use ( $cols ) {
		return isset( $cols[ $key ], $line[ $cols[ $key ] ] ) ? trim( (string) $line[ $cols[ $key ] ] ) : '';
	};
	$items = array();
	foreach ( array_slice( $prod, $head + 1 ) as $line ) {
		$sku = preg_replace( '/[^A-Za-z0-9._\-]/', '', $cell( $line, 'sku' ) );
		if ( '' === $sku ) {
			continue;
		}
		$long = $cell( $line, 'long_html' );
		if ( '' === $long ) {
			$long = techstore_texts_plain_to_html( $cell( $line, 'long_text' ) );
		}
		$items[ $sku ] = array( 'short' => $cell( $line, 'short' ), 'long' => $long, 'specs' => array() );
	}

	$spec = techstore_xlsx_read_sheet( $bytes, 'Specificații', true );
	if ( is_array( $spec ) ) {
		$sc   = array();
		$shead = null;
		foreach ( $spec as $i => $line ) {
			$found = array();
			foreach ( $line as $col => $c ) {
				$f = techstore_products_fold( $c );
				if ( in_array( $f, array( 'sku', 'specificatie', 'valoare', 'tip' ), true ) ) {
					$found[ $f ] = $col;
				}
			}
			if ( isset( $found['sku'], $found['specificatie'], $found['valoare'] ) ) {
				$shead = $i;
				$sc    = $found;
				break;
			}
		}
		if ( null !== $shead ) {
			foreach ( array_slice( $spec, $shead + 1 ) as $line ) {
				$sku   = preg_replace( '/[^A-Za-z0-9._\-]/', '', isset( $line[ $sc['sku'] ] ) ? (string) $line[ $sc['sku'] ] : '' );
				$label = trim( preg_replace( '/\s+/', ' ', isset( $line[ $sc['specificatie'] ] ) ? (string) $line[ $sc['specificatie'] ] : '' ) );
				$value = trim( preg_replace( '/\s+/', ' ', isset( $line[ $sc['valoare'] ] ) ? (string) $line[ $sc['valoare'] ] : '' ) );
				if ( '' === $sku || '' === $label || '' === $value || ! isset( $items[ $sku ] ) || count( $items[ $sku ]['specs'] ) >= 40 ) {
					continue;
				}
				$type = isset( $sc['tip'], $line[ $sc['tip'] ] ) ? techstore_products_fold( (string) $line[ $sc['tip'] ] ) : '';
				$items[ $sku ]['specs'][] = array( substr( $label, 0, 80 ), substr( $value, 0, 500 ), false !== strpos( $type, 'global' ) || false !== strpos( $type, 'filtru' ) );
			}
		}
	}

	return array( 'items' => $items, 'error' => $items ? '' : 'no_rows' );
}

/**
 * Textul e cel generat de import (sau gol), deci poate fi înlocuit fără grija că se pierde munca cuiva.
 *
 * @param string $text Descrierea curentă.
 * @param string $sku  SKU.
 * @return bool
 */
function techstore_texts_is_generic( $text, $sku ) {
	$plain = trim( preg_replace( '/\s+/', ' ', strip_tags( (string) $text ) ) );
	if ( '' === $plain ) {
		return true;
	}
	return false !== strpos( $plain, 'Datele de mai jos sunt cele identificate pentru acest model' )
		|| false !== strpos( $plain, 'Produs demonstrativ' )
		|| ( '' !== $sku && 1 === preg_match( '/ Cod produs ' . preg_quote( $sku, '/' ) . '\.$/', $plain ) );
}

/**
 * Ce se face cu descrierea scurtă și cu cea lungă ale unui produs existent.
 *
 * Valori: none (nimic în fișier), set (era goală), replace_generic (era textul generat de temă),
 * overwrite (text scris de client, dar s-a cerut suprascrierea), keep (text scris de client, rămâne).
 *
 * @param array $item    Rând din fișier: short, long.
 * @param array $current Descrierile curente: short, long, sku.
 * @param array $opts    overwrite_texts (bool).
 * @return array{short:string, long:string}
 */
function techstore_texts_plan( $item, $current, $opts = array() ) {
	$out = array();
	foreach ( array( 'short', 'long' ) as $field ) {
		if ( '' === trim( (string) ( $item[ $field ] ?? '' ) ) ) {
			$out[ $field ] = 'none';
			continue;
		}
		$cur = (string) ( $current[ $field ] ?? '' );
		if ( '' === trim( strip_tags( $cur ) ) ) {
			$out[ $field ] = 'set';
		} elseif ( techstore_texts_is_generic( $cur, (string) ( $current['sku'] ?? '' ) ) ) {
			$out[ $field ] = 'replace_generic';
		} else {
			$out[ $field ] = ! empty( $opts['overwrite_texts'] ) ? 'overwrite' : 'keep';
		}
	}
	return $out;
}

/**
 * Atributele noi trec în față (în ordinea din fișier); cele vechi, care nu se repetă, rămân după ele.
 *
 * @param array<int, array{key:string, data:mixed}> $existing Atributele curente.
 * @param array<int, array{key:string, data:mixed}> $incoming Atributele din fișier.
 * @return array<int, array{key:string, data:mixed}>
 */
function techstore_texts_merge( $existing, $incoming ) {
	$by = array();
	foreach ( $incoming as $item ) {
		$by[ $item['key'] ] = $item;
	}
	$out = array_values( $by );
	foreach ( $existing as $item ) {
		if ( ! isset( $by[ $item['key'] ] ) ) {
			$out[] = $item;
		}
	}
	return $out;
}
