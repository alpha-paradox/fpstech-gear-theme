# Note de lucru – tema FPSGEAR (Blocksy child „Tech Store")

Proiect: tema WordPress/WooCommerce a magazinului fpstech-gear.ro. Cod în `blocksy-child-techstore/`. Utilizatorul preferă răspunsuri și texte de interfață în **română**.

## Reguli de lucru

- Fiecare versiune nouă: crești `Version:` din `style.css` **și** `TECHSTORE_VERSION` din `functions.php` (același număr), adaugi o secțiune în `blocksy-child-techstore/README.md`, apoi `python scripts/make_zip.py` (produce `dist/blocksy-child-techstore_v<versiune>.zip`).
- Verificări înainte de livrare: `php -l` pe fiecare fișier PHP modificat, `node --check` pe JS, acolade echilibrate în CSS. Dacă nu ai PHP local, spune clar că sintaxa PHP nu a fost verificată.
- Un commit + etichetă `vX.Y.Z` per versiune livrată.
- Nu pune în repo parole, chei, exporturi de setări sau date reale ale firmei.

## Arhitectura pe scurt

- `functions.php` încarcă modulele din `inc/`; setările temei (panou „Tech Store") sunt definite în `inc/settings-schema.php` și citite cu `techstore_opt('cheie')`. Un modul se oprește cu `techstore_module_on('cheie')`.
- Front-end: `assets/css/` (tokens, main, woocommerce, configurator, header-footer), `assets/js/` (main.js: filtre + bară fixă produs; configurator.js: Configurator PC).
- Pagina principală și pagina Contact sunt **conținut în baza de date**. Schimbările lor la actualizarea temei se fac cu pași de migrare în `inc/admin/migrations.php` (rulează o singură dată, la prima vizită în administrare), nu prin editarea pattern-urilor.
- Textele în engleză ale WooCommerce/Blocksy sunt acoperite de `inc/localization.php` doar ca soluție de rezervă; soluția corectă este limba site-ului setată pe Română.
- Strict: nu schimba semnificația cheilor din setări existente (utilizatorii au valori salvate). Setările noi se adaugă cu valori implicite sigure.

## Site live (public)

https://fpstech-gear.ro – verifică modificările vizuale acolo după încărcarea temei. LiteSpeed Cache combină și minifică CSS-ul, deci după o actualizare golește cache-ul.
