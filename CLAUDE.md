# Note de lucru – tema FPSGEAR (Blocksy child „Tech Store")

Proiect: tema WordPress/WooCommerce a magazinului fpstech-gear.ro. Cod în `blocksy-child-techstore/`. Utilizatorul preferă răspunsuri și texte de interfață în **română**.

## Reguli de lucru

- Fiecare versiune nouă: crești `Version:` din `style.css` **și** `TECHSTORE_VERSION` din `functions.php` (același număr), adaugi o secțiune în `blocksy-child-techstore/README.md`, apoi `python scripts/make_zip.py` (produce `dist/blocksy-child-techstore_v<versiune>.zip`).
- Verificări înainte de livrare: `php -l` pe fiecare fișier PHP modificat, testele din `tests/` (`python tests/test_i18n_catalog.py`, `php tests/test_i18n.php`, `php tests/test_security.php`, `php tests/test_seo.php`, `php tests/test_pricing.php`, `php tests/test_products.php`), `node --check` și `node tests/test_pricing_js.js` pe JS, acolade echilibrate în CSS. Dacă nu ai PHP local, spune clar că sintaxa PHP nu a fost verificată.
- Un commit + etichetă `vX.Y.Z` per versiune livrată.
- Nu pune în repo parole, chei, exporturi de setări sau date reale ale firmei.

## Arhitectura pe scurt

- `functions.php` încarcă modulele din `inc/`; setările temei (panou „Tech Store") sunt definite în `inc/settings-schema.php` și citite cu `techstore_opt('cheie')`. Un modul se oprește cu `techstore_module_on('cheie')`.
- Front-end: `assets/css/` (tokens, main, woocommerce, configurator, header-footer), `assets/js/` (main.js: filtre + bară fixă produs; configurator.js: Configurator PC).
- Pagina principală și pagina Contact sunt **conținut în baza de date**. Schimbările lor la actualizarea temei se fac cu pași de migrare în `inc/admin/migrations.php` (rulează o singură dată, la prima vizită în administrare), nu prin editarea pattern-urilor.
- Limbi (RO/EN/HU): româna fără prefix în adresă, `/en/` și `/hu/` pentru celelalte (`inc/i18n.php`, `inc/i18n-content.php`). Toate textele din cod sunt scrise în **română**, iar traducerile sunt în `languages/*.po` (cheia = textul românesc; după modificare `python scripts/build_mo.py`). Un text vizibil nou fără traducere în ambele `.po` pică `tests/test_i18n_catalog.py`. Limba se schimbă prin filtrul `locale` (nu `switch_to_locale()`, care refuză limbile neinstalate) și catalogul temei se încarcă explicit. În `inc/i18n.php` nu citi setările cu `techstore_opt()` la încărcare (schema își traduce etichetele prea devreme): folosește `techstore_i18n_flag()`.
- Textele WooCommerce/Blocksy/WordPress netraduse sunt acoperite de `inc/localization.php` + `inc/i18n/fallback.php` (română și maghiară) doar ca rezervă; soluția completă sunt pachetele oficiale (Tech Store → Instrumente → „Instalează limbile”).
- SEO: `inc/seo.php` (completează Rank Math: traduceri titlu/descriere/schema, descrieri de rezervă, noindex pe filtre, robots.txt) și `inc/admin/seo-panel.php` (fila Tech Store → SEO: setări recomandate, aplicare cu backup/restaurare; modulele Rank Math se pornesc doar prin `\RankMath\Helper::update_modules`). Textele SEO din `techstore_seo_page_texts()` sunt în română cu `__()` și trebuie să aibă traducere în ambele `.po`. Ghidul pentru proprietar: `blocksy-child-techstore/SEO-GHID.md`. Teste: `tests/test_seo.php`.
- Produse și prețuri (v3.0.0, tabel v3.1.0): `inc/pricing.php` (formula din Excel, publică, identică în `assets/js/price-calc.js`), `inc/products-data.php` (cititor `.xlsx`/`.csv` fără ZipArchive, planul de import, texte și atribute fără specificații inventate), `inc/admin/products.php`, `inc/admin/price-calculator.php`, `inc/admin/inventory-connection.php`, `inc/inventory-api.php` (REST `techstore/v1`; tokenul se păstrează doar ca HMAC, API oprit implicit). Meta produs: `_ts_cost_net`, `_ts_stamp_net`, `_ts_packaging`, `_ts_transport`, `_ts_market_ref`, `_ts_supplier*`, `_ts_ean`, `_ts_stock_source`. Fișierele admin noi sunt exceptate de catalogul de traduceri (`ADMIN_FILES` în `tests/test_i18n_catalog.py`). Teste: `test_pricing.php`, `test_pricing_js.js`, `test_products.php`. Ghid: `blocksy-child-techstore/PRODUSE-GHID.md`. Nu pune niciun token real în repo.
- NETOPIA (v3.2.0): `inc/withdrawal.php` (retragere online, art. 11¹ OUG 34/2014: shortcode `[techstore_retragere]`, CPT privat `ts_retragere`, emailuri, notă în comandă; fără nonce pentru vizitatori din cauza cache-ului LiteSpeed), footer cu pictograma ANPC SAL și sigla NETOPIA (`techstore_footer_badges()`), fila de setări `compliance`. Paginile legale noi (`retragere-din-contract`, `politica-de-anulare`) există în RO/EN/HU cu aceeași structură (testul catalogului compară titlurile ##, shortcode-urile și numărul de elemente de listă). Ghid: `blocksy-child-techstore/NETOPIA-GHID.md`.
- Securitate: `inc/security.php`, setările `sec_*`; are teste în `tests/test_security.php`. Rămâne activă și în Modul sigur.
- Strict: nu schimba semnificația cheilor din setări existente (utilizatorii au valori salvate). Setările noi se adaugă cu valori implicite sigure.

## Site live (public)

https://fpstech-gear.ro – verifică modificările vizuale acolo după încărcarea temei. LiteSpeed Cache combină și minifică CSS-ul, deci după o actualizare golește cache-ul.
