# Tech Store – temă copil Blocksy (v3.10.2)

Temă copil pentru un magazin WooCommerce de componente PC, cu panou propriu de setări, resetare, backup și instrumente de depanare.

## v3.10.2 – Fontul Inter de pe site (fără Google) și „Recomandate acum” sub prima secțiune

- **Font local**: Inter (fontul variabil, greutăți 100–900, licență SIL OFL) vine acum din `assets/fonts/` – două fișiere `woff2` (latin și latin-ext, unde sunt ă, â, î, ș, ț, ő, ű), 133 KB în total, cu licența `Inter-OFL.txt`. Nicio cerere către `fonts.googleapis.com`/`fonts.gstatic.com`, deci nicio adresă IP de vizitator nu ajunge la Google (GDPR). Modulul: `inc/local-font.php`; setarea nouă **„Fontul Inter de pe site (fără Google)”** (`font_local`, implicit bifată) în Design – debifată, fontul revine la Google Fonts ca înainte.
- **Fără „săritura” textului**: fișierele se încarcă din timp (`preload`), iar un font de rezervă cu dimensiunile lui Inter („Inter Fallback”, `size-adjust`) e pus în `--ts-font`, ca titlul din prima secțiune să nu se mute când apare fontul (în 3.10.1 aceasta dădea CLS 0,23 pe prima pagină).
- **Ordinea paginii principale**: „Recomandate acum” e acum prima secțiune de sub hero, înaintea benzii de încredere și a categoriilor. Migrarea 3.10.2 mută secțiunea în pagina din baza de date (`techstore_featured_move_after_hero()`, pură) doar dacă aceasta mai are ordinea veche; dacă ați mutat-o deja în editor, nu se atinge nimic. Pattern-ul `techstore/homepage` și asistentul de configurare au aceeași ordine.
- Teste noi: `tests/test_local_font.php`; `tests/test_featured.php` extins cu mutarea secțiunii. Randarea nu a putut fi verificată pe un WordPress local, doar pe live după încărcare.

## v3.10.1 – Coșul din header corect și pe paginile din cache

- **Reparat**: după „Adaugă în coș”, paginile servite din cache-ul LiteSpeed arătau în header coșul gol (0,00 lei). În 3.10.0 scriptul WooCommerce „cart-fragments” nu se mai încarcă pentru coșul gol, iar LiteSpeed nu schimbă pagina din cache după adăugarea în coș (verificat pe site: nu pune cookie-ul `_lscache_vary`, contrar celor scrise la 3.10.0). Acum `assets/js/main.js` (`initCartRefresh`) cere coșul o dată și actualizează headerul, doar când vizitatorul are produse în coș (cookie-ul `woocommerce_items_in_cart`) și scriptul WooCommerce lipsește. Fără produse în coș nu se face nicio cerere, ca în 3.10.0.
- Verificat pe site: după adăugarea unui produs, pe prima pagină din cache headerul trecea de la „0,00 lei” la „170,90 lei · 1” (funcția rulată în pagina live). Acolade și paranteze echilibrate în `main.js`. Sintaxa PHP și testele PHP/Python/Node nu au rulat (fără PHP, Python și Node local).
- După încărcarea temei: goliți cache-ul LiteSpeed (Purge All).

## v3.10.0 – Banda din Magazin cu lumini, al patrulea reper, site mai rapid

- **Magazin și categorii**: banda de sus cu titlul („Magazin”, „Componente PC” …) are fundal albastru închis cu lumini, ca prima secțiune: strălucire în spatele titlului, grilă discretă, două benzi LED cu o lumină care aleargă și trecere lină spre partea deschisă. Titlul e alb. Doar CSS pe marcajul Blocksy (clasa `ts-shop-led` pe `<body>`, din `inc/design.php`). Setare nouă în Design: „Banda de sus din Magazin cu lumini LED” (`shop_banner_led`, pornită); luminile stau pe loc dacă „Luminile se mișcă” e debifat.
- **Prima pagină**: al patrulea reper sub butoane, „Livrare în toată țara prin curier” (tradus EN/HU prin catalog). Reperele stau acum câte două pe rând. Pagina e în baza de date, deci reperul îl adaugă **migrarea 3.10.0** (la prima vizită în administrare după actualizare, doar dacă lista există și reperul lipsește). Pattern-ul „Hero magazin” îl are și el.
- **Viteză**:
  - animațiile din prima secțiune folosesc doar `transform` și `opacity` (rulează pe placa video): grila de podea și luminile de pe benzile LED nu mai redesenează pagina la fiecare cadru; fără `filter: blur` pe strălucirile mari;
  - animațiile se opresc când secțiunea nu e pe ecran (`assets/js/main.js`, clasa `ts-fx-paused`);
  - fontul Inter de la Google nu mai blochează afișarea paginii (`perf_font_async`, `inc/performance.php`);
  - scriptul WooCommerce „cart-fragments” (cererea `/?wc-ajax=get_refreshed_fragments`, aproximativ 0,7–1,5 s pe server la fiecare pagină, ocolește cache-ul) se încarcă doar când vizitatorul are produse în coș și pe Coș / Finalizare comandă (`perf_cart_fragments`). Cu produse în coș, LiteSpeed nu mai servește pagina din cache (cookie-ul `_lscache_vary`), deci headerul arată coșul corect.
  - ambele setări de viteză sunt în Tech Store → Module și depanare și se pot opri dacă apare o problemă.
- Teste: `tests/test_hero_pc.php` (reperul nou, fără dublare) și `tests/test_performance.php` (nou). Verificat în browser pe copii ale paginilor live (Magazin și prima pagină) la 1366 px și 375 px: fără derulare orizontală, titlul alb. Acolade CSS echilibrate (360/360). Sintaxa PHP și testele PHP/Python nu au rulat (fără PHP și Python local).
- După încărcarea temei: intrați o dată în administrare (rulează migrarea), apoi goliți cache-ul LiteSpeed.

## v3.9.1 – Buton alb, trecere lină spre partea deschisă a paginii

- **„Configurează-ți PC-ul”** din prima secțiune e alb (text și contur); la trecerea cu mouse-ul se umple cu alb, cu text închis.
- **Trecerea de la închis la deschis**: partea de jos a secțiunii se topește treptat (gradient în 15 trepte, fără dungi vizibile) în culoarea paginii, cu o ceață albastră discretă la mijloc. Înălțimea trecerii se adaptează ecranului (140–240 px). În schema închisă se termină tot în închis. Pe telefon trecerea începe sub text, ca textul să rămână pe fond închis.
- **Banda „Livrare rapidă … Consultanță tehnică”** e mai jos, în zona deschisă de sub trecere (nu mai e lipită de secțiunea închisă).
- Doar CSS (`assets/css/main.css`, secțiunea „Prima secțiune cu calculatorul…”). Verificat în browser pe o copie a paginii principale live la 1366 px și 375 px, fără derulare orizontală. Acolade CSS echilibrate (342/342). Sintaxa PHP și testele PHP/Python nu au rulat (fără PHP și Python local).
- După încărcarea temei: goliți cache-ul LiteSpeed.

## v3.9.0 – Prima secțiune cu calculatorul și lumini LED

- **Prima pagină**: secțiunea de sus („Piese de calculator alese corect. Livrate rapid.”) are acum fundal închis pe toată lățimea, cu lumini LED (strălucire în spatele calculatorului, benzi LED pe care aleargă o lumină, grilă de podea, puncte de lumină) și în dreapta poza unui calculator decupată pe fundal transparent, pe o platformă luminoasă. Pe telefon și tabletă (sub 900 px) calculatorul stă deasupra textului. Secțiunea rămâne închisă și în schema deschisă.
- **Fără schimbări în pagină**: pagina principală din baza de date nu se modifică și nu e nevoie de migrare. La afișare, grupul cu clasa `ts-hero` (pattern-ul „Hero magazin”) primește luminile și poza (`inc/hero-pc.php`, filtrul `render_block`). Textul, butoanele, reperele și traducerile lor rămân cele din pagină.
- **Poza din temă**: `assets/img/hero-pc.webp` (1000 × 1054, 101 KB) și `hero-pc-640.webp` (640 × 675, 55 KB, pentru telefon), cu `srcset`, dimensiuni fixe (fără salturi la încărcare), `fetchpriority="high"` și preîncărcare pe pagina principală.
- **Setări noi** (Tech Store → Design): „Calculator cu lumini LED în prima secțiune” (`hero_pc`, pornit), „Poza calculatorului (adresa imaginii)” (`hero_pc_image`, gol = poza din temă), „Poza calculatorului – descriere” (`hero_pc_alt`, text alternativ, tradus EN/HU) și „Luminile se mișcă” (`hero_pc_motion`, pornit). Vizitatorii care au cerut „mai puțină mișcare” din sistem văd luminile fără animație.
- Test nou: `php tests/test_hero_pc.php` (transformarea grupului, etichetele echilibrate, a doua trecere, clase asemănătoare, eticheta `<img>`). Verificat în browser pe o copie a paginii principale live (stilurile reale ale site-ului, schema deschisă) la 1366 px și 375 px: fără derulare orizontală, pe telefon se încarcă poza de 640 px. Sintaxa PHP și testele PHP/Python nu au rulat (fără PHP și Python local); fișierele `.mo` au fost compilate cu un script echivalent, verificat că produce aceiași octeți ca `scripts/build_mo.py` pe catalogul anterior.
- După încărcarea temei: goliți cache-ul LiteSpeed.

## v3.8.0 – „Recomandate acum” mereu cu 4 produse, alese de dumneavoastră sau după popularitate

- **Prima pagină**: secțiunea „Recomandate acum” arăta doar produsele marcate ★ în WooCommerce (pe live, niciunul → secțiune goală). Acum folosește shortcode-ul `[techstore_featured]` (`inc/featured.php`) și arată mereu același număr de produse (4 implicit).
- **Cum se aleg** (în ordine): produse în stoc; cele marcate de dumneavoastră (doar în modul „Cele marcate de mine, completate cu cele mai populare”); cele cu poză; cele mai vândute (`total_sales`); cele mai noi. Dacă sunt prea puține produse cu poză, se completează cu cele fără, ca să rămână mereu N.
- **Alegerea dumneavoastră**: în Tech Store → Produse există coloanele „Pe prima pagină” (Nu/Da, se salvează cu restul tabelului; același lucru ca steluța ★ din WooCommerce → Produse) și „Vândute” (numărul care decide popularitatea).
- **Setări noi** (Tech Store → Magazin): „Recomandate pe prima pagină” (manual + completare automată / doar automat) și „Câte produse recomandate” (2–12, implicit 4).
- **Actualizare automată**: lista se recalculează când se salvează un produs, se schimbă stocul sau intră o comandă (și se golește pagina principală din LiteSpeed); altfel se păstrează o oră.
- **Migrare 3.8.0**: înlocuiește `[products … visibility="featured" …]` din pagina principală cu `[techstore_featured columns="4"]`.
- Test nou: `tests/test_featured.php` (alegerea produselor). Afișarea nu a putut fi verificată pe un WordPress local.

## v3.7.0 – Mai multe filtre în magazin, „Plată cu cardul sau ramburs”

- **Filtre**: pe live, magazinul și categoriile arătau doar „Preț” și „Producător”. Cauze: lista „Atribute folosite ca filtre” conținea doar atribute pe care produsele nu le au (socket, chipset…), fără „Culoare”, „Iluminare”, „Control turație”, „Tip switch”, „Cantitate”, „Dimensiune” (cele create de import), iar „Filtru de disponibilitate” era oprit în setările salvate. Acum: lista implicită le include; migrarea 3.7.0 o actualizează doar dacă e încă cea veche (nu atinge o listă schimbată de client) și pornește „Filtru de disponibilitate” dacă era oprit.
- **Filtre noi**: „Categorie” (pe magazin: toate categoriile cu număr de produse, subcategoriile indentate; pe o categorie: subcategoriile ei sau categoriile surori; linkurile se pot urma, fără `nofollow`; setarea `filter_category`) și „Doar produse în stoc” în grupul „Disponibilitate” (`ts_instock=1`, condiție pe `_stock_status`, noindex + robots.txt ca la celelalte filtre).
- **Plată**: „Plată cu cardul, ramburs sau în rate” → „Plată cu cardul sau ramburs” (setarea `payment_text` – bara de pe pagina produsului –, pagina principală, pattern-ul hero) și rândul „Plata în rate…” a dispărut din „Livrare și plată” (RO/EN/HU). Migrarea înlocuiește textul în setări doar dacă e cel vechi, în pagina principală și regenerează paginile legale încă generate de temă.
- Teste noi: `tests/test_filters.php` (lista de categorii, „în stoc”). Pagina de filtre nu a putut fi randată pe WordPress local (instalarea locală nu mai are fișierele de bază), deci afișarea a fost verificată doar prin teste și `php -l`.

## v3.6.1 – Insigna oficială NETOPIA în footer

- Câmp nou **Tech Store → NETOPIA și ANPC → „Insigna NETOPIA (codul din contul NETOPIA)”** (`netopia_badge`): se lipește codul `<iframe src="https://mny.ro/npId.html?…&secret=…">` primit de la NETOPIA (sau doar adresa ori numărul secret). Tema păstrează doar secretul și varianta (`techstore_netopia_badge_normalize`, apelată la salvare: altfel `sanitize_text_field` ar șterge codul) și afișează iframe-ul în footer, la „Plăți securizate”, cu prioritate față de imaginea `netopia_logo` și de sigla din plugin.
- Culoarea trimisă către NETOPIA e fundalul footer-ului (`#05080d`), deci sigla iese albă (cu `color=#ffffff` din codul original ar ieși neagră, invizibilă pe footer). Iframe-ul are `color-scheme: light` (altfel, cu schema „dark” a site-ului, browserul pune un fundal alb opac în spatele lui), `sandbox` (scripturi + deschiderea netopia-payments.com în tab nou), `loading="lazy"`.
- Instrumente și status: „Sigla NETOPIA în footer” e OK cu insigna sau cu imaginea.
- Test nou: `php tests/test_netopia_badge.php` (10 verificări). Verificat pe WordPress local: salvarea codului prin formularul din setări și afișarea siglei albe NETOPIA + Mastercard + VISA în footer.

## v3.6.0 – Descrieri și specificații din Excel

- **Card nou în Tech Store → Produse: „Descrieri și specificații din Excel”** (`inc/admin/products-texts.php`). Încărcați un `.xlsx` cu foaia „Produse” (coloanele `SKU`, `Descriere scurtă`, `Descriere lungă`; dacă sunt două coloane de descriere lungă, se folosește cea cu „HTML”, altfel textul simplu devine paragrafe și liste) și, opțional, foaia „Specificații” (`SKU`, `Specificație`, `Valoare`, `Tip`). Previzualizarea arată pe fiecare produs ce se întâmplă, apoi „Aplică exact ce vedeți mai sus” scrie.
- **Nu se ating** prețul, stocul, titlul, categoriile, costurile și SEO. Produsul trebuie să existe deja (după SKU); SKU-urile fără produs se sar.
- **Descrieri protejate**: implicit se înlocuiesc doar descrierile goale sau cele generate de import (`techstore_texts_is_generic()`); ce a scris clientul rămâne. Opțiunea „Suprascriu toate” le înlocuiește pe toate. Textul trece prin `wp_kses_post`.
- **Specificații = atribute, fără pierderi**: spre deosebire de importul WooCommerce, care înlocuiește toate atributele, aici atributele din fișier se **îmbină** cu cele existente (`techstore_texts_merge()`): cele din fișier trec în față, în ordinea lor; cele cu aceeași cheie se înlocuiesc; restul rămân. Un `Tip` care conține „global”/„filtru” înseamnă atribut-filtru (taxonomie `pa_*`; eticheta se potrivește mai întâi cu atributele existente, apoi cu cele ale temei, altfel se creează), altfel e specificație liberă (atribut personalizat, vizibil în „Specificații tehnice”).
- Importul „Adaugă produse noi” refuză acum un fișier fără niciun preț sau cost (altfel un fișier de descrieri ar fi creat ciorne goale) și trimite la cardul nou.
- `techstore_xlsx_read_sheet()` are parametrul `$strict` (foaia lipsă => `null`, nu prima foaie).
- Teste: `tests/test_products.php` (citirea foilor, text simplu → HTML, text generic vs. al clientului, planul, îmbinarea atributelor; rulat și pe Excel-ul real cu 25 de produse, dat ca al doilea argument). Probe în `tests/fixtures/`. Scrierea în WooCommerce (`techstore_texts_apply_one()`) NU a fost rulată pe un WooCommerce real: de aceea începeți cu previzualizarea și cu un produs.

## v3.5.0 – SEO: titluri în română, descrieri noi, brandul produsului în schema, texte recomandate

- **Titluri în română** (verificat pe live la v3.4.1): Magazin ieșea „Shop - …”, Coșul „Cart - …”, Contul meu „My account - …”, pagina 404 „Page Not Found - …”, categoriile „… Archives - …”. Rank Math le ia din numele paginilor din baza de date, care la WooCommerce e în engleză. `techstore_seo_auto_title()` (filtrul `rank_math/frontend/title`, prioritatea 10) pune titlul din `techstore_seo_title_segments()`: pagina principală, Magazin, Coș, Finalizare comandă, Contul meu, 404, paginile principale și legale. Categoriile: „Ventilatoare: prețuri și stoc - …”, cu „pagina N” la paginile următoare. Un titlu scris în Rank Math (pe pagină sau pe categorie) are prioritate. Traduceri EN/HU în catalog.
- **Descrieri noi** (100–160 de caractere) pentru toate paginile din `techstore_seo_page_texts()`. `techstore_seo_auto_description()` (prioritatea 12, și pentru Open Graph și X) pune descrierea nouă când Rank Math n-are una **sau are încă una dintre cele puse de versiunile anterioare** (`techstore_seo_legacy_descriptions()`); o descriere scrisă de client rămâne. Panoul Tech Store → SEO nu mai scrie titlul în meta pentru pagina principală (îl pune tema).
- **Brandul produsului în schema**: `techstore_seo_product_schema()` (`rank_math/json_ld`, prioritatea 90) adaugă `brand` (`Brand`, din atributul „Producător”, taxonomia `pa_producator`) la nodul `Product` și scoate „ - Numele magazinului” din `name` (Rank Math îl punea în numele produsului). Fără atribut nu se inventează brand.
- **Setare nouă**: Tech Store → SEO → „Titluri, descrieri și brand recomandate” (`seo_auto_meta`, pornită).
- **Stare sistem**: verificare nouă „Fișiere vechi WordPress pe server” (`readme.html`, `license.txt`, `wp-config-sample.php`). Fișierele se șterg din hosting; tema nu le poate bloca (le servește direct serverul). Fragmentul pentru `.htaccess` e în ghid.
- **Ghid nou**: `SEO-TEXTE-PAGINI.md` – ce să scrieți pe pagina principală, Magazin, categorii, produse, Despre noi, Contact, Configurator, cu probleme găsite pe live (categorii goale în pagina principală, termene de livrare, produse fără poze).
- Teste: `tests/test_seo.php` (titluri pe contexte, descrieri vechi/noi/ale clientului, schema produsului, lungimi, traduceri). Traducerile EN/HU ale textelor noi sunt scrise de asistent: merită citite o dată de un vorbitor. Rank Math lipsește din mediul de test, deci filtrele au fost verificate cu simulări, nu pe un Rank Math real.

## v3.4.1 – Descrierile pentru Google ale paginilor legale noi, emailul pentru retururi

- **Descrieri SEO**: verificat pe live după v3.4.0: la Politica GDPR, Cookies, Retragere din contract și Politica de anulare, Rank Math genera descrierea (meta description, Facebook, X) din nota „Text de început generat de tema…”, care e ascunsă doar la afișare. Acum descrierea e înlocuită cu textul paginii din `techstore_seo_page_texts()` (texte noi pentru `politica-gdpr`, `retragere-din-contract`, `politica-de-anulare`, traduse EN/HU) sau, dacă nu există, nota e scoasă (`techstore_seo_legal_note_description`, prioritatea 25, și în schema JSON-LD). O descriere scrisă manual în Rank Math nu e atinsă.
- **Emailul pentru retururi**: câmpul nou `[techstore_firma camp="return_email"]` (setarea `withdraw_email`, altfel emailul de contact) apare în Politica de retur, Retragere din contract, Politica de anulare și în Termeni (propoziția despre retragere), în RO/EN/HU. Restul paginilor și formularul de contact folosesc emailul de contact. Migrarea 3.4.1 regenerează paginile legale încă generate de temă.
- Teste noi în `tests/test_seo.php` (nota scoasă din descriere și din schema, descrieri proprii pentru paginile noi). Emailurile pe pagini verificate pe WordPress local; descrierea Rank Math nu a putut fi verificată local (Rank Math lipsește din mediul de test).

## v3.4.0 – Footer: „Informații” și „Legal”, pictograma oficială ANPC SAL, sigla NETOPIA

- **Footer cu 5 coloane**: firmă și contact · Magazin · **Informații** (Contact, Despre noi, Garanție, Livrare și plată, în această ordine) · **Legal** (Termeni, Confidențialitate, GDPR, Cookies, Retur, Retragere din contract, Anulare) · Protecția consumatorului. Linkurile vin în continuare din meniul „Footer – Informații” (Aspect → Meniuri): paginile din `techstore_footer_info_slugs()` și linkurile personalizate merg la „Informații”, restul paginilor la „Legal”. Pe ecrane mai mici: 3, 2, apoi o coloană.
- **Pictograma oficială ANPC SAL** (`assets/img/anpc-sal.png`, descărcată de pe anpc.ro/sal – „PICTOGRAMA SAL ONLINE”, 201 × 50 px, afișată la mărimea ei) cu link către `https://reclamatiisal.anpc.ro`. Setarea `anpc_sal_img` o poate înlocui. Pictograma SOL nu se mai pune: Ordinul ANPC 270/2026 a scos-o, platforma europeană SOL fiind închisă.
- **Linkuri ANPC reparate**: `anpc.ro/ce-este-sal/` răspunde acum 404; „Ce este SAL?” din footer și textele din Termeni (RO/EN/HU) duc la `https://anpc.ro/sal/`. Migrarea 3.4.0 regenerează paginile legale încă generate de temă.
- **Sigla NETOPIA**: dacă nu e setată una în Tech Store → NETOPIA și ANPC, footer-ul folosește sigla din pluginul oficial NETOPIA Payments (`img/netopiapayments.gif`, cât timp pluginul e activ), pe fundal alb.
- Verificat pe WordPress local: migrarea, coloanele (desktop 1366 px și telefon 375 px), pictograma și sigla implicite, linkurile din Termeni.

## v3.3.0 – Nota legală dispare, pagina GDPR, formular de contact, termenii la checkout

- **Nota „Text de început generat de tema…”** nu mai apare nicăieri pe site: pe toate paginile legale, în toate limbile și în fereastra cu termenii de la finalizarea comenzii (`woocommerce_format_content`). Rămâne doar în conținutul salvat, ca reamintire în editor; bifa `legal_note_hide` din v3.2.0 a fost scoasă (nu mai e nevoie de ea).
- **Pagina nouă „Politica GDPR”** (`politica-gdpr`, RO/EN/HU): operatorul, principiile, cele 8 drepturi (art. 7, 15–18, 20–22), cum se exercită (email / formular, termen o lună), securitate și incidente (72 h), destinatari, plângere la ANSPDCP. Legată din Termeni (secț. 12) și din Confidențialitate; în Confidențialitate s-a adăugat și păstrarea mesajelor de contact (12 luni).
- **Formular de contact** (`inc/contact-form.php`): sub cardurile de pe pagina Contact (și `[techstore_formular_contact]`; dacă pagina Contact a fost editată fără `[techstore_contact]`, formularul se adaugă la final). Câmpuri: nume, email, telefon, număr comandă, subiect (listă), mesaj, acord cu Politica de confidențialitate. Mesajul pleacă pe email (`contact_form_email`, gol = emailul de contact), mereu în română, cu toate datele, limba paginii și `Reply-To` = clientul. Copie privată 12 luni în Tech Store → Mesaje contact (`ts_mesaj`), apoi ștergere automată. Câmp-capcană, 5 mesaje/oră/IP, fără nonce pentru vizitatori (cache).
- **Finalizarea comenzii** (`inc/checkout-terms.php`, `assets/js/checkout.js`): textul căsuței devine „Am citit și sunt de acord cu Termenii și condițiile site-ului.” (doar dacă textul din WooCommerce nu a fost personalizat), căsuța nu e niciodată bifată din oficiu; fără bifă, la „Plasează comanda” apare un mesaj alb pe roșu chiar sub căsuță, căsuța se încadrează în roșu și pagina derulează la ea. Toate mesajele de eroare WooCommerce au acum contrast mare (roșu închis pe roz deschis, ~10:1) în ambele scheme.
- Reparat: linkurile automate din paginile legale nu mai includ paranteza de după adresă (linkul ANPC din Termeni ducea la `…/ce-este-sal/)`). Redirecționarea după trimiterea formularelor revine pe pagina formularului (înainte, la formularul de contact, ducea la prima pagină).
- **Migrare 3.3.0**: creează „Politica GDPR”, regenerează paginile legale încă generate de temă și pune GDPR în meniul din footer după „Politica de confidențialitate”.
- Verificat pe WordPress local (fără WooCommerce): migrarea de pe 3.2.0, absența notei pe toate cele 10 pagini legale (RO/EN/HU), formularul de contact (validare, capcană, redirecționare, email interceptat: destinatar, subiect, Reply-To, text în română și de pe /hu/), traducerile EN/HU; căsuța de termeni într-o machetă de checkout cu scriptul și stilurile temei (mesaj, derulare, ștergerea erorii la bifare). Checkout-ul real WooCommerce nu a rulat local.

## v3.2.0 – Cerințele NETOPIA

Ghidul pe înțelesul tuturor, cu lista NETOPIA punct cu punct: **`NETOPIA-GHID.md`** (în acest folder).

- **Retragere online din contract** (`inc/withdrawal.php`, art. 11¹ din OUG 34/2014, obligatoriu din 19 iunie 2026): shortcode `[techstore_retragere]` cu butonul „Retrageți-vă din contract aici” și confirmarea „Confirmați retragerea”. Declarația se păstrează ca articol privat (`ts_retragere`, în WooCommerce → Retrageri din contract), clientul primește pe email confirmarea de primire cu conținutul, data și ora, magazinul primește un email, iar dacă numărul comenzii și emailul se potrivesc apare notă în comandă. Fără nonce pentru vizitatori (pagina e în cache), cu câmp-capcană și limită de 5 declarații/oră pe IP (doar hash). Link în footer, în Politica de retur și în pagina comenzii (Contul meu).
- **Pagini legale**: pagini noi „Retragere din contract” și „Politica de anulare a comenzii”; Termenii au acum vânzătorul și emitentul facturii (secț. 1), „Rolul nostru în vânzare” – comerciant (secț. 2) și „Anularea comenzii” (secț. 5), 14 secțiuni în total; numele procesatorului de plăți (`[techstore_procesator]`, implicit NETOPIA Payments) în Termeni, Livrare și plată și Confidențialitate; SAL trimite la reclamatiisal.anpc.ro. Toate și în engleză și maghiară.
- **Footer**: pictograma ANPC SAL (imaginea oficială 250 × 50, după Ordinul ANPC 270/2026, sau insignă text) cu link către reclamatiisal.anpc.ro, „Ce este SAL?”, linkul de retragere și sigla NETOPIA („Plăți securizate”).
- **Fila nouă Tech Store → NETOPIA și ANPC**: `anpc_sal_img`, `netopia_logo`, `netopia_link`, `card_processor`, `withdraw_enabled`, `withdraw_email`, `legal_note_hide` (ascunde nota „Text de început…”, marcajul rămâne în conținut).
- **Migrare 3.2.0** (o singură dată, la prima vizită în administrare; nu pe instalări noi): creează paginile noi, actualizează paginile legale încă generate de temă (revizia veche rămâne) și pune paginile noi în meniul din footer după „Politica de retur”.
- **Instrumente și status**: verificări NETOPIA (plugin și metodă de plată activă, siglele, paginile legale, nota, HTTPS).
- Verificat pe un WordPress local (fără WooCommerce): migrarea de pe 3.1.2, formularul (validare, capcană, limită, confirmare, EN/HU), arhiva, footer-ul, fila de setări, statusul. Nota din comandă, linkul din Contul meu și verificarea metodei NETOPIA nu au rulat local (WooCommerce lipsă).

## v3.1.2 – „Stare stoc” și „Cantitate stoc” se mișcă împreună

- În tabelul Tech Store → Produse, cele două câmpuri se potrivesc imediat, înainte de salvare: „Stoc epuizat” sau „Precomandă” pun cantitatea pe 0; „În stoc” cu 0 bucăți golește cantitatea (nu se numără); o cantitate mai mare ca 0 trece starea pe „În stoc”; cantitatea 0 trece starea pe „Stoc epuizat” (precomanda rămâne). Înainte, schimbarea unuia dintre ele lăsa celălalt câmp neschimbat și rezultatul se vedea abia după salvare.
- Test nou: `node tests/test_products_js.js` (9 verificări pe logica de sincronizare).

## v3.1.1 – Stocul și prețul se văd imediat pe pagina publică

- **Cache**: schimbările de stoc și de preț făcute din tabelul Tech Store → Produse, din API-ul de inventar, din acțiunile în masă sau din editorul WooCommerce nu goleau cache-ul paginii produsului (LiteSpeed păstrează paginile 7 zile; WooCommerce nu „actualizează articolul” când se schimbă doar stocul sau prețul), deci pagina publică putea rămâne cu „Stoc epuizat” deși editorul arăta „În stoc”. Acum, după fiecare salvare de produs se golește automat cache-ul produsului (`techstore_purge_product_cache`, în `inc/woocommerce.php`: `clean_post_cache`, transient-urile WooCommerce și `litespeed_purge_post`).
- Verificat pe un WordPress local: salvarea stocului din tabel scrie corect starea, cantitatea și „Gestionează stocul” în toate cele 5 scenarii (din epuizat în stoc, cu și fără cantitate, din stoc în epuizat).

## v3.1.0 – Gestiunea de produse, pe tot ecranul

- **Tech Store → Produse**: tabelul are acum toate coloanele: ID, poză, titlu, descriere, descriere scurtă, tip produs, status (publicat / ciornă / în așteptare / privat), achiziție fără TVA, timbru, ambalaj, cost cu TVA, preț vânzare, preț redus, marjă de câștig, „cât se mai poate adăuga” (până la marja dorită și până la reperul din piață), SKU, stare stoc (în stoc / stoc epuizat / precomandă), cantitate, sursa stocului (propriu / furnizor) și reper piață. Titlul, descrierile, statusul, SKU-ul, stocul, prețurile și costurile se editează direct în tabel.
- **Ecran complet**: butonul „Ecran complet” mărește tabelul peste toată pagina (și, unde browserul permite, în ecran complet real); primele patru coloane și antetul rămân la vedere la derulare; Esc ieși. După „Salvează” revii tot în ecran complet.
- **Calcul pe loc**: costul cu TVA, marja și „cât se mai poate adăuga” se recalculează imediat ce schimbi un număr (aceeași formulă ca în Calculator preț, `window.tsPriceCalc`).
- **Salvare sigură**: se trimit și se scriu doar rândurile modificate (marcate galben); descrierile HTML trec prin `wp_kses_post`; un SKU duplicat nu se schimbă și e raportat; dacă PHP taie formularul (`max_input_vars`), nu se scrie nimic și se afișează un mesaj. Starea de stoc se aplică corect cu cantitatea (epuizat → 0 bucăți, precomandă → permite comenzi în lipsă, în stoc fără numărare).
- Produse pe pagină: 25 / 50 / 100; filtru după status.
- Fișiere noi: `assets/js/products-admin.js`; `price-calc.js` expune `window.tsPriceCalc`.

## v3.0.0 – Produse, calculator de preț, conexiune inventar, SEO limbi

Ghidul pe înțelesul tuturor: **`PRODUSE-GHID.md`** (în acest folder).

- **Meniu**: fiecare filă de setări Tech Store are propria intrare în meniul WordPress (Produse, Calculator preț, Conexiune inventar, fiecare filă de setări, Instrumente și status).
- **Produse** (`inc/admin/products.php`, `inc/products-data.php`): importul unei liste de produse din `.xlsx` / `.csv` încărcat (cititor propriu, fără extensia `zip`; lista cu prețurile de achiziție **nu face parte din temă și nu e în repo**), cu previzualizare și import exact al celor previzualizate, categorii, atribute globale (`pa_*`), EAN ca GTIN, descrieri, descriere și cuvânt cheie Rank Math. Reguli: epuizat / „Nu lista” / „Nu stoca” / fără preț → ciornă. Fără „suprascrie”, reimportarea atinge doar costurile și furnizorul. Tabel de gestiune, coloană „Marjă” în lista WooCommerce, câmpuri „Costuri și furnizor” în produs.
- **Calculator de preț** (`inc/pricing.php`, `inc/admin/price-calculator.php`, `assets/js/price-calc.js`): formula din Excel (identică în PHP și JS), mod „marjă” sau „adaos”, rotunjire la ,90, evaluare față de prețul concurenței, salvare în produs.
- **Conexiune inventar** (`inc/inventory-api.php`, `inc/admin/inventory-connection.php`): REST `techstore/v1` (`ping`, `inventory` GET/POST), oprit implicit, token afișat o singură dată și păstrat doar ca HMAC-SHA256, listă de IP opțională, blocare după 20 de eșecuri, max. 200 de produse pe cerere, export CSV, variabile gata de copiat.
- **Fila „Prețuri și furnizor”** (setări noi): `price_vat_pct`, `price_commission_pct`, `price_reserve_pct`, `price_margin_pct`, `price_packaging`, `price_markup`, `price_ending`, `supplier_name`.
- **SEO pe limbi (setările „2.9.1”)**: `seo_lang_index` (paginile `/en/` și `/hu/` nu rămân „noindex” doar din cauza limbii), `seo_hreflang` (hreflang de rezervă), `seo_debug` (comentariu de diagnostic în antet).
- Teste noi: `tests/test_pricing.php` (formula, cele 21 de rânduri din Excel), `tests/test_pricing_js.js`, `tests/test_products.php` (cu argument opțional: calea către Excel; fără el rulează pe date sintetice); `tests/test_seo.php` extins. Verificat pe un WordPress 7.1.5 local cu WooCommerce 11.3.1: import de 25 de produse, pagini admin, REST (token valid/greșit, actualizări, erori).

## v2.9.0 – SEO complet, în Rank Math

Ghidul pe înțelesul tuturor, cu ce face fiecare măsură și ce rămâne în sarcina proprietarului: **`SEO-GHID.md`** (în acest folder).

- **Tech Store → SEO**: tabel cu toate setările recomandate pentru Rank Math (ce face fiecare, de ce, valoarea de acum și cea recomandată), verificări (Rank Math activ, site vizibil, HTTPS, produse demo, produse fără descriere) și butoanele **Aplică** / **Restaurează**. Nimic nu se schimbă până nu apăsați Aplică; valorile vechi se salvează, iar ce se scrie rămâne editabil în Rank Math.
- **Ce se aplică**: modulele Rank Math necesare (Sitemap, Schema, Local SEO, Monitor 404, Redirecționări, WooCommerce) prin API-ul lui; identitatea firmei (company, tip `ComputerStore`, descriere, email, telefon în format +40…, logo); paginile fără schema „Article” (acum principala era declarată articol + persoană); fără pagini de autor; sitemap fără autori/etichete și cu categoriile de produse; traseul „Acasă › Categorie › Produs” în schema; text alternativ automat la imagini; titlu, descriere și cuvânt-cheie pentru pagina principală, Magazin, Contact, Configurator PC, Despre noi și paginile legale (doar unde sunt goale).
- **SEO în limba paginii**: titlul, descrierea, Open Graph și schema generate de Rank Math se traduc în engleză/maghiară (`rank_math/frontend/title`, `…/description`, `rank_math/json_ld`), iar `inLanguage` din schema primește limba paginii. Înainte, pe `/en/` și `/hu/` rămâneau în română.
- **Descriere automată** când lipsește (categorii, magazin, produse fără nicio descriere); o descriere scrisă în Rank Math are mereu prioritate.
- **Filtre și sortare**: adresele cu `?orderby=`, `?filter_…`, `?min_price=`, `?ts_stock=` etc. primesc „noindex, follow”, iar robots.txt oprește parcurgerea lor și a căutării interne.
- Setări noi (Tech Store → SEO): `seo_translate`, `seo_fallback`, `seo_faceted`, `seo_robots_txt`, toate pornite. Oprire completă: `define( 'TECHSTORE_DISABLE_SEO', true );`.
- Teste noi: `tests/test_seo.php` (traduceri, schema, descrieri, filtre, robots.txt, aplicare și restaurare, fără WordPress). Verificat și pe un WordPress 7.1.5 local cu WooCommerce 11.3.1 și Rank Math 1.0.283: aplicarea din panou, restaurarea, titlurile/descrierile/schema pe RO, EN și HU.
- Traduceri: 262 de texte în catalog (17 noi).

## v2.8.0 – română, engleză și maghiară + securitate

### Limbi: comutator RO / EN / HU
- **Adrese separate pe limbă**: româna rămâne pe adresele de acum (fără prefix), engleza e pe `/en/…`, maghiara pe `/hu/…`. Fiecare limbă are propriul link și propriul cache LiteSpeed, iar motoarele de căutare primesc `hreflang` (inclusiv `x-default`).
- **Comutator în bara de sus** (RO · EN · HU, limba curentă marcată), și shortcode-ul `[techstore_lang_switcher]` pentru alte locuri. Duce pe aceeași pagină în limba aleasă.
- **Traducere completă a vitrinei**, în engleză și maghiară: tema (header, footer, filtre, carduri de produs, Contact, FPS Brands, Configurator PC cu toate mesajele de compatibilitate), pagina principală, meniurile, numele categoriilor și al atributelor, titlurile paginilor, valorile din Tech Store → Setări (ex. „Livrare în 24–48h”) și **cele 7 pagini legale** (Termeni, Confidențialitate, Retur, Livrare și plată, Garanție, Cookies, Despre noi), scrise integral în ambele limbi, cu datele firmei completate automat ca în română.
- **WooCommerce, Blocksy și WordPress** (Coș, Finalizare comandă, formulare, contorul de rezultate, metodele de livrare și plată) se traduc din pachetele oficiale de limbă, iar până la instalarea lor din lista de rezervă a temei (~150 de texte, română și maghiară). **Tech Store → Instrumente → „Instalează limbile”** descarcă pachetele oficiale pentru română și maghiară; „Status sistem” arată dacă lipsesc.
- Prețuri pe limbă: `1.299,00 lei` (RO), `1 299,00 lej` (HU), `RON 1,299.00` (EN).
- **Setări noi** în Tech Store → Setări → **Limbi**: pornire/oprire sistem, engleza și maghiara separat, comutatorul din bara de sus și **„Traduceri proprii”**: un text scris de dumneavoastră (ex. descrierea unui produs) se traduce adăugând o linie `text în română => traducere`.
- **Ce nu se traduce singur**: conținutul scris în baza de date, care nu e în catalog (descrieri și titluri de produse, articole, pagini editate manual). Pentru acestea folosiți „Traduceri proprii” sau un plugin de traducere a conținutului. Administrarea (panoul Tech Store) rămâne în română. Emailurile către clienți nu fac parte din această versiune.
- **Română neatinsă**: fără prefix, nicio funcție de limbi nu schimbă nimic. Oprire de urgență: `define( 'TECHSTORE_DISABLE_I18N', true );` în `wp-config.php`.
- Textele sunt în `languages/*.po` (cheia = textul românesc). După o modificare: `python scripts/build_mo.py`. Verificări: `python tests/test_i18n_catalog.py`, `php tests/test_i18n.php`.

### Securitate (Tech Store → Setări → Securitate)
Fiecare măsură se poate opri separat; toate sunt pornite implicit și rămân active și în „Modul sigur”.
- **Antete de securitate**: `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`; **HSTS** (un an, doar pe HTTPS).
- **XML-RPC oprit** (țintă frecventă de atacuri cu parole; metodele Jetpack rămân, pentru conectarea lui), plus scoaterea trimiterilor către el din pagini.
- **Lista de utilizatori ascunsă**: `/wp-json/wp/v2/users`, `?author=1`, `/author/…`, harta de site cu utilizatori și numele autorului din oEmbed nu mai dezvăluie numele de autentificare.
- **Mesaj de autentificare generic** („Date de autentificare incorecte.”), la fel pentru utilizator inexistent, parolă greșită și „parolă uitată”. Cererea codului 2FA (Wordfence) nu e atinsă.
- **Limitarea încercărilor de autentificare**: după 8 încercări greșite (reglabil 3–50), adresa e blocată 15 minute (reglabil), iar parola corectă e refuzată cât timp blocarea e activă. Se numără pe adresă + utilizator, și pe adresă în general (la de 3 ori mai multe încercări). Se citește doar `REMOTE_ADDR`; în spatele unui proxy de încredere folosiți filtrul `techstore_client_ip`.
- **Fără editor de teme și pluginuri** în administrare (un cont furat nu poate injecta cod PHP).
- **Versiunea WordPress ascunsă** (eticheta `generator` și `?ver=` la fișierele WordPress).
- Oprire de urgență: `define( 'TECHSTORE_DISABLE_SECURITY', true );`.
- Revizuirea codului temei: toate acțiunile din administrare au verificare de drepturi și nonce; SQL-ul folosește doar numere întregi; ieșirile sunt escapate; rutele REST ale configuratorului sunt doar pentru citire și întorc doar produse publice.

### Ce nu poate face o temă (se face la hosting sau cu pluginuri)
- **2FA** pe conturile de administrator; **copii de siguranță** automate, păstrate în afara serverului, cu test de restaurare; **actualizări** la zi pentru WordPress, pluginuri și PHP.
- **Blocarea PHP în `wp-content/uploads`**: fișierul `wp-content/uploads/.htaccess` cu `<FilesMatch "\.php$"> Require all denied </FilesMatch>`.
- **Ștergerea fișierelor `readme.html` și `license.txt`** din rădăcina site-ului (dezvăluie versiunea) sau blocarea lor: `<FilesMatch "^(readme\.html|license\.txt)$"> Require all denied </FilesMatch>` în `.htaccess`.
- **Antetele pe pagini servite direct din cache LiteSpeed**: dacă după golirea cache-ului lipsesc din răspuns, setați-le în `.htaccess` (`Header always set …`).
- **Content-Security-Policy**: nu e inclus (Blocksy, WooCommerce și pluginurile folosesc scripturi inline); se poate introduce treptat, în modul „report-only”.
- **Google Fonts**: fonturile se încarcă de la Google; pentru GDPR e mai sigur să fie găzduite local.

## v2.7.1 – „Elimină tot” în Configuratorul PC

- **Buton „Elimină tot”** deasupra listei de componente (cu iconiță de coș, roșu), alături de contor: „3 din 8 componente alese”. Apare doar când e aleasă cel puțin o piesă. Un click, apoi confirmare („Eliminați toate cele 3 componente alese?”), și configurația e golită: toate piesele, bifa de asamblare, totalul și mesajele de compatibilitate. Fără confirmare nu se schimbă nimic.
- Același buton, sub numele „Elimină tot”, înlocuiește micul link „Resetează” din rezumat (aceeași acțiune, un singur nume).
- Dacă configurația fusese deschisă dintr-un link (`?config=…`), parametrul se scoate din adresă, ca piesele să nu revină la reîncărcarea paginii. Configurația salvată în browser se golește și ea.
- Accesibilitate: după eliminare, un anunț pentru cititoarele de ecran („Toate componentele au fost eliminate.”), iar focusul trece pe primul buton „Alege …”.
- Butonul „Elimină” de pe fiecare piesă rămâne neschimbat.

## v2.7.0 – butonul configurabil și cardurile de contact

- **Cardurile din pagina Contact** stau acum unul sub altul, pe toată lățimea: iconița în stânga, eticheta și valoarea (telefon, email, adresă…) în mijloc, butonul („Sună acum”, „Trimite un email”…) în dreapta. Pe telefon butonul coboară sub text, ca valorile lungi (email, adresă) să încapă pe toată lățimea.
- **Buton configurabil deasupra butonului WhatsApp** (dreapta jos). Se setează din **Tech Store → Setări → Contact și header**: activ/oprit, text, link și iconiță. Linkul poate fi o pagină din site (`/contact/`), o adresă completă (`https://…`, se deschide în tab nou), `tel:0732123456` sau `mailto:adresa@exemplu.ro`. Fără text sau fără link butonul nu apare. Pe telefon se vede doar iconița, ca la WhatsApp. Implicit: „Configurator PC”, spre `/configurator-pc/`, cu iconița de procesor.
- Cele două butoane stau într-un container comun (`.ts-fabs`): butonul „înapoi sus” al Blocksy și ultimul rând din footer urcă/lasă loc în funcție de câte butoane sunt active; panoul de filtre și pagina de configurator îl tratează ca pe un singur element.

## v2.6.1 – pagina Contact

Pagina Contact afișa „Completați telefonul și emailul în Tech Store → Setări…” chiar și după ce câmpurile erau completate. Cauza: Configurarea inițială crease pagina o singură dată, cu textul scris în ea (în acel moment telefonul și emailul erau goale), iar tema nu o mai actualiza. Telefonul și emailul din setări funcționau (bara de sus, footer, WhatsApp), doar pagina era text fix.

- Pagina conține acum shortcode-ul **`[techstore_contact]`**, care citește de fiecare dată valorile curente din Tech Store → Setări: telefon (link „Sună acum”), WhatsApp, email, program și adresă (din tabul Firmă), ca patru-cinci carduri. Câmpurile goale nu apar. Dacă nu e completat nimic, vizitatorii nu văd nimic stricat, iar administratorul vede o indicație.
- **Pagina existentă se repară singură**: imediat după încărcarea temei, textul vechi este înlocuit la afișare cu cardurile. La prima vizită în administrare, pagina din baza de date este actualizată o singură dată (versiunea veche rămâne în Revizii). O pagină Contact editată manual nu se modifică; notificarea explică să adăugați acolo `[techstore_contact]`.
- Configurarea inițială creează de acum pagina Contact cu shortcode-ul.

## v2.6.0 – sursa stocului din administrare

Până acum „Stoc propriu” / „Stoc furnizor” se putea seta doar din câmpul ascuns `_ts_stock_source` (scris de pluginul de sincronizare sau de produsele demo). Acum se poate din interfață:

- **Pe un produs:** Produse → editați produsul → Date produs → **Inventar**, sub „Stare stoc”:
  - **Sursa stocului:** *Automat* (fără etichetă de sursă, apare doar „În stoc”), *Stoc propriu* (eticheta verde „În stoc” și termenul „Livrare în 24–48h”), *Stoc furnizor* (eticheta albastră „Stoc furnizor” și termenul „Livrare în 2–5 zile lucrătoare”).
  - **Termen de livrare** (opțional): un text doar pentru produsul respectiv. Gol = termenul implicit al sursei. Maximum 120 de caractere.
  Pentru a scoate „Stoc furnizor” de pe un produs, alegeți *Stoc propriu* sau *Automat*, apoi Actualizează.
- **Pe mai multe produse:** Produse → bifați produsele → Acțiuni în masă → Editează → Aplică → **Sursă stoc** (implicit „Fără schimbare”) → Actualizează. Termenele personalizate ale produselor rămân neatinse.
- **În lista de produse:** coloana nouă **Sursă stoc** (Propriu / Furnizor / Automat) și termenul personalizat, dacă există.
- **Filtrul „În stoc (livrare rapidă)”** din magazin include acum și produsele cu sursa *Automat* (care se afișează ca „În stoc”), nu doar pe cele marcate explicit ca stoc propriu. „Stoc furnizor” arată doar produsele marcate ca furnizor.

Textele etichetelor și termenele implicite rămân în Tech Store → Setări → Magazin. Același loc are și opțiunile: „Filtru de disponibilitate” (oprit = dispare filtrul), „Badge-uri de stoc” (oprit = dispar toate etichetele de stoc) și, în Tech Store → Configurare inițială, ștergerea produselor demo (singurele care au implicit „Stoc furnizor”).

## v2.5.1

Contorul „Showing all 4 results” rămăsese în engleză și după v2.3.1: WooCommerce 10 folosește textul `Showing all %1$d result(s)` (cu `%1$d` pozițional), nu `%d`. Acum sunt acoperite ambele forme. Verificat pe site-ul live după v2.5.0: panoul unic de filtre, hero-ul, bannerul „Asamblare PC” și FPS Brands (adăugat automat de actualizarea paginii principale) funcționează.

## v2.5.0

1. **Un singur buton „Filtre”.** Toate filtrele din magazin și din categorii (preț, disponibilitate, reduceri, atribute) stau acum sub un singur buton, pe desktop și pe mobil. Butonul deschide un panou lateral cu toate filtrele. După alegerea unui filtru panoul se redeschide singur, cu aceleași secțiuni deschise. Filtrele active rămân ca etichete sub buton. Dispare „Mai multe filtre” din v2.3 și setarea „Filtre afișate direct”.
2. **Hero:** titlul, textul și butoanele („Vezi produsele”, „Configurează-ți PC-ul”) au aceeași lățime (680px), deci marginile se aliniază; butoanele sunt egale ca lățime și mai mari (62px înălțime). Pe mobil se așază unul sub altul.
3. **Asamblare:** eticheta „Asamblare & service” devine „Asamblare PC”, iar tot bannerul e centrat.
4. **FPS Brands (secțiune nouă sub Asamblare):** 4 carduri cu linkuri către celelalte site-uri și un panou de service („FPS oferă servicii de service atât hardware, cât și software pentru console și laptopuri”, cu etichete Hardware / Software / Console / Laptopuri și buton „Cere service”). Se editează din **Tech Store → Setări → FPS Brands**: titlu, descriere, link, text buton și iconiță pentru fiecare card. Un card fără link arată „În curând”, un card fără titlu nu se afișează. Linkurile către alte site-uri se deschid în tab nou; sunt acceptate https://, link-uri din acest site (/contact/), mailto: și tel:.

**Actualizarea paginii principale.** Pagina principală e salvată în baza de date, deci fișierele temei nu o schimbă singure. La prima vizită în administrare după actualizare, tema modifică pagina o singură dată: înlocuiește bannerul de asamblare (dacă nu l-ați editat) și adaugă secțiunea FPS Brands sub el; restul paginii rămâne neatins. Înainte de scriere verifică pe conținutul real că rescrierea blocurilor nu pierde nimic. Rezultatul apare într-o notificare, iar versiunea veche a paginii rămâne în Revizii (Pagini → Acasă → Revizii). Dacă bannerul a fost editat, rămâne cum e și se adaugă doar FPS Brands. Dacă pagina nu poate fi actualizată sigur, nu se modifică nimic și notificarea explică cum adăugați manual secțiunea: Patterns → Tech Store → „FPS Brands”. Secțiunea se poate muta oriunde cu shortcode-ul `[techstore_brands]`.

## v2.4.0

Corecții pe mobil și pe pagina de produs, găsite la verificarea live a v2.3.0:

- **Panoul de filtre pe mobil** era acoperit de header (titlul „Filtre” și butonul de închidere nu se vedeau), iar butonul WhatsApp stătea peste „Vezi produsele”. Cauza: `z-index: 20` pe containerul filtrelor închidea panoul într-un strat sub header. Pe mobil, containerul nu mai are strat propriu, iar WhatsApp și bara fixă dispar cât timp panoul e deschis.
- **Două bare „Adaugă în coș” pe mobil** (bara „Floating bar” Blocksy sus și bara temei jos): pe mobil rămâne doar cea a temei. Pe desktop rămâne bara Blocksy.
- **Butonul „înapoi sus” Blocksy** acoperea butonul WhatsApp: acum stă deasupra lui.
- **Ultimul rând din footer** (datele firmei) nu mai e acoperit de butonul WhatsApp sau de bara fixă pe mobil.
- „… quantity” (text pentru cititoare de ecran) tradus; imaginea de rezervă nu mai folosește încărcare leneșă (e un fișier mic și se vedea gol pentru o clipă).

## v2.3.1

Corecții după verificarea v2.3.0 pe site-ul live: contorul „Showing all 8 results” rămăsese în engleză (cheia WooCommerce corectă e „Showing all %d result”), iar din Blocksy mai apăreau în engleză login, căutare, favorite, comparare, previzualizare și recenzii. Toate sunt acum în lista de traduceri de rezervă (`inc/localization.php`, filtrabilă cu `techstore_ro_strings`).

## Noutăți în v2.3.0

Îmbunătățiri pornite din analiza site-ului live (pagina de magazin și homepage):

| Problemă văzută | Ce s-a schimbat |
|---|---|
| Texte în engleză: „Add to cart”, „Default sorting”, „SHOWING ALL 8 RESULTS”, „Original price was…”, titlul „Shop” | Modul nou `inc/localization.php`: traduceri de rezervă în română, active doar dacă limba site-ului nu e română și doar pentru textele rămase netraduse. Titlul „Shop” devine „Magazin” (setare). Soluția completă rămâne Setări → General → Limba site-ului → Română (verificată acum în Instrumente și status). |
| Produse fără poză: pătrat gri cu iconiță generică | Imagine de rezervă a temei (`assets/img/placeholder.svg`: pictogramă de componentă și „Imagine în curând”), fără padding și blend-mode. Dispare singură când produsul primește poză. |
| Antet de 250px cu titlul „Shop” împinge produsele sub prima fereastră | Antet compact pe magazin și categorii (≈100px). |
| 17 filtre pe 3 rânduri pentru 8 produse | Filtrele care nu restrâng nimic (o singură valoare, la toate produsele) nu se mai afișează. Primele 6 rămân la vedere (Preț, Disponibilitate, Reduceri, apoi atributele), restul sub „Mai multe filtre (N)” pe desktop. Pe mobil, tot în panou. Număr reglabil în Magazin → „Filtre afișate direct”. |
| Copyright afișat de două ori în footer | Rândul de copyright Blocksy se ascunde cât timp footer-ul cu informații e activ (setare, pornită implicit). |
| Titluri de produs tăiate la 2 rânduri | 3 rânduri pe card (numele componentelor sunt lungi). |

Setările noi (Contact și header → „Ascunde rândul de copyright Blocksy”; Magazin → „Filtre afișate direct”, „Imagine de rezervă”, „Traduceri de rezervă în română”, „Titlul paginii de magazin”) se adaugă singure la actualizare, cu valorile implicite de mai sus; setările existente rămân neschimbate.

Neschimbat, dar de verificat pe site: numărul de telefon din antet pare provizoriu (0740123456), iar meniul principal se strânge în „MORE” pe lățimi mici (se reglează din Blocksy → Header Builder).

## Instalare / actualizare

1. Blocksy (tema părinte) trebuie să fie instalată. Recomandat: Blocksy Companion (Pro) și WooCommerce.
2. **Aspect → Teme → Adaugă → Încarcă temă** → `blocksy-child-techstore.zip`.
   La actualizare, alegeți **„Înlocuiește versiunea curentă cu cea încărcată”**. Setările se păstrează. Cele din v1 (Customizer) se preiau automat.
3. Activați tema. În meniul din stânga apare **Tech Store**.
4. **Tech Store → Configurare inițială** creează paginile, meniul, categoriile și, opțional, produse demo.

## Panoul Tech Store → Setări

| Tab | Ce conține |
|---|---|
| Contact și header | Bara de sus, telefon, email, WhatsApp |
| Design | Schemă întunecată/deschisă, culoare de accent, culoare reducere, fundal imagini, colțuri, lățime conținut, font |
| Magazin | Badge-uri stoc propriu/furnizor, specificații pe card, reducere în %, casetă de încredere, bară fixă pe mobil, livrare gratuită |
| FPS Brands | Secțiunea de pe pagina principală: 4 carduri cu linkuri către celelalte site-uri și panoul de service |
| Monedă și prețuri | Monedă, simbol („lei”), poziție, separatori, zecimale, ascunde „,00”, text după preț („TVA inclus”), preț aproximativ în EUR (curs BNR automat sau manual) |
| Module și depanare | Mod sigur și oprirea pe rând a fiecărei părți a temei |
| Instrumente și status | Verificare automată a sistemului, resetare totală, restaurare, export/import, raport pentru suport |

Culorile pentru hover și contrast se calculează automat din culoarea de accent: dacă alegeți o culoare prea deschisă pentru text alb, butoanele o închid singure, cu contrast minim 4,5:1.

## Dacă ceva nu merge

1. **Tech Store → Instrumente și status**: verificați punctele galbene și roșii. Majoritatea au un buton care duce direct la rezolvare.
2. **Pornește Modul sigur.** Dacă problema dispare, cauza e în tema copil. Opriți Modul sigur și dezactivați modulele pe rând din „Module și depanare”, până găsiți vinovatul.
3. **Goliți cache-ul** (pluginul de cache, Cloudflare). Multe „probleme de design” sunt de fapt versiuni vechi păstrate în cache.
4. **„Resetează acest tab”** sau **„Resetează tot la implicit”**. Înainte de fiecare reset se salvează automat o copie, pe care o recuperați cu **„Restaurează setările de dinainte”**.
5. Pentru ajutor, copiați **Raportul pentru suport** de la finalul paginii Instrumente. Nu conține parole sau date de contact.

## Moneda

Moneda, poziția, separatorii și zecimalele sunt chiar opțiunile WooCommerce, sincronizate în ambele direcții. Se aplică deci peste tot: coș, checkout, emailuri.
Prețul în a doua monedă e doar informativ (ex. „≈ 884 €”). Cursul BNR se descarcă zilnic, după ora 14:30 UTC (după ce BNR publică cursul). Dacă descărcarea eșuează, se păstrează ultimul curs bun. Dacă nu există niciun curs, nu se afișează nimic.

## Configurator PC (v2.1)

Pagina **Configurator PC** (creată de Configurarea inițială, shortcode `[techstore_configurator]`): clientul alege procesor, placă de bază, RAM, placă video, stocare, sursă, carcasă și răcire. Vede doar piesele compatibile, cu totalul calculat pe loc, apoi adaugă totul în coș dintr-un click. Configurația se păstrează în browser și se poate trimite prin link sau pe WhatsApp, pentru verificare.

Compatibilitatea se verifică din atributele produselor. Fără ele, verificarea respectivă nu se face (apare o atenționare):

| Atribut | Pe ce produse | Folosit pentru |
|---|---|---|
| `Socket` | procesor, placă de bază, cooler (toate socket-urile suportate) | procesor ↔ placă de bază ↔ cooler |
| `Tip memorie` | placă de bază, RAM, opțional procesor | DDR4 / DDR5 |
| `Format` | placă de bază (ATX, Micro-ATX, Mini-ITX, E-ATX), carcasă (toate formatele suportate) | placa încape în carcasă |
| `Putere` | procesor (TDP), placă video (consum), sursă (W) | sursa ≥ consum estimat × 1,4 |

Categoriile folosite (slug): `procesoare, placi-de-baza, memorii-ram, placi-video, ssd-stocare, surse, carcase, racire` (filtrul `techstore_configurator_slots`). Serviciul de asamblare se activează din Setări → Magazin → „Produs Asamblare PC (ID)”.

## Filtre automate (v2.2)

Pe pagina magazinului și pe fiecare categorie apar automat filtre deasupra produselor, fără widget-uri:

- câte un filtru pentru fiecare atribut din **Tech Store → Setări → Magazin → Atribute folosite ca filtre** (implicit: producător, socket, chipset, tip memorie, capacitate, frecvență, memorie video, nuclee, putere, certificare, format, diagonală, rată refresh, interfață);
- preț (de la / până la), disponibilitate (stoc propriu / stoc furnizor) și „Doar produse la reducere”.

Apar doar valorile existente în categoria curentă, cu numărul de produse, calculat de WooCommerce ca la widget-ul „Filter by attribute”. Toate filtrele stau sub un singur buton „Filtre”, care deschide un panou lateral (desktop și mobil). Filtrele active apar ca etichete care se pot șterge. Link-urile folosesc parametrii standard WooCommerce (`filter_socket=am5`, `min_price` etc.).

Butonul „Filter” al Blocksy (panoul cu widget-uri) se ascunde automat. Se poate reactiva din setări.

## Pagini legale și footer (v2.1)

Completați **Tech Store → Setări → Firmă**, apoi rulați **Configurare inițială → Pagini legale + footer**. Se publică Termeni și condiții, Politica de confidențialitate, Politica de cookies (cu lista Complianz, dacă e activ), Politica de retur, Livrare și plată, Garanție și Despre noi. Datele firmei sunt inserate automat și se actualizează când le schimbați. Paginile editate manual nu mai sunt suprascrise. Textele sunt un punct de plecare și trebuie verificate de un jurist.

Footer-ul cu informații (contact, categorii, pagini legale, ANPC SAL) apare deasupra barei de copyright Blocksy. Linkurile legale vin din meniul **Footer – Informații** (Aspect → Meniuri).

## Ce adaugă tema pe site

- Bară de contact deasupra headerului și buton WhatsApp. Pe pagina de produs, mesajul WhatsApp include produsul.
- Carduri de produs cu imaginea pe fond deschis, specificații cheie și badge de stoc.
- Badge-uri **În stoc / Stoc furnizor / La comandă / Epuizat**, cu termen de livrare.
- Reducere în procente, tabul „Specificații tehnice” primul, casetă de încredere.
- Bară fixă „Adaugă în coș” pe mobil și progres spre livrarea gratuită.
- Șablonul de pagină **„Tech Store – pagină completă”**: fără titlu, fără sidebar, pe toată lățimea.
- Secțiuni gata făcute: editor → „+” → Patterns → Tech Store.

## Date folosite (le scrie pluginul de sincronizare)

| Meta produs | Valori | Efect |
|---|---|---|
| `_ts_stock_source` | `own` / `supplier` | Badge „În stoc” (verde) sau „Stoc furnizor” (albastru) |
| `_ts_delivery_text` | text | Înlocuiește termenul implicit pentru produsul respectiv |

Specificațiile de pe card vin din atributele globale cu slug-urile: `socket, chipset, nuclee, memorie-video, tip-memorie, capacitate, frecventa, putere, certificare, format, diagonala, rata-refresh, interfata` (filtrul `techstore_card_spec_attributes`).

## Structura fișierelor

```
functions.php            încarcă modulele
inc/settings-schema.php  lista tuturor setărilor (tab, tip, valoare implicită)
inc/settings.php         citire, validare, salvare, reset, backup, export/import
inc/design.php           culorile calculate din setări
inc/currency.php         simbol, sufix, a doua monedă, curs BNR
inc/woocommerce.php      badge-uri, specificații, casetă încredere, bară mobil
inc/header.php           bara de sus, WhatsApp
inc/localization.php     traduceri de rezervă în română, titlul „Magazin”
inc/brands.php           secțiunea FPS Brands (shortcode [techstore_brands])
inc/contact.php          pagina Contact din setări (shortcode [techstore_contact])
inc/admin/migrations.php actualizarea unică a paginii principale la schimbarea versiunii
inc/admin/product-stock.php câmpurile „Sursa stocului” și „Termen de livrare” (produs, editare în masă, coloană în listă)
inc/admin/               panoul de setări, status sistem, configurare inițială
assets/css/              tokens, paleta Blocksy, general, header/footer, WooCommerce, admin
patterns/                secțiunile paginii principale
template-landing.php     șablonul de pagină pe toată lățimea
```
