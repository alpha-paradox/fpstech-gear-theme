# FPSGEAR – temă WordPress (Blocksy child „Tech Store")

Tema copil pentru magazinul **fpstech-gear.ro** (WooCommerce, componente PC și periferice). Se instalează peste tema părinte **Blocksy**.

Versiunea curentă: vezi `blocksy-child-techstore/style.css` (antetul `Version:`). Istoricul modificărilor și descrierea funcțiilor sunt în [`blocksy-child-techstore/README.md`](blocksy-child-techstore/README.md).

## Ce conține

| Cale | Rol |
|---|---|
| `blocksy-child-techstore/` | Tema propriu-zisă (acesta e folderul care ajunge în WordPress) |
| `scripts/make_zip.py` | Împachetează tema în `dist/blocksy-child-techstore_v<versiune>.zip` |
| `scripts/build_mo.py` | Compilează traducerile `languages/*.po` în `.mo` (după orice modificare a unui `.po`) |
| `tests/` | Verificări automate: `test_i18n_catalog.py` (catalogul de traduceri), `test_i18n.php` (limbi, adrese, conținut), `test_security.php` (securitate), `test_seo.php` (SEO), `test_pricing.php` + `test_pricing_js.js` (calculator de preț), `test_products.php` (import produse; opțional cu calea către Excel) |
| `CLAUDE.md` | Note de lucru pentru Claude Code / alți colaboratori |

## Cum lucrezi de pe orice calculator

```powershell
git clone https://github.com/alpha-paradox/fpstech-gear-theme.git
cd fpstech-gear-theme
```

1. Editezi fișierele din `blocksy-child-techstore/`.
2. **Crești versiunea** în două locuri, la același număr: `style.css` (`Version:`) și `functions.php` (`TECHSTORE_VERSION`). Scriptul de împachetare refuză să continue dacă diferă.
3. Adaugi o secțiune nouă în `blocksy-child-techstore/README.md` (la „Noutăți", cea mai nouă prima).
4. Verifici sintaxa: `php -l fisier.php` pe fișierele PHP modificate și `node --check` pe cele JS. Rulezi testele: `python tests/test_i18n_catalog.py`, `php tests/test_i18n.php`, `php tests/test_security.php`, `php tests/test_seo.php`, `php tests/test_pricing.php`, `php tests/test_products.php`, `node tests/test_pricing_js.js`. Dacă ai schimbat un text vizibil, adaugi traducerea în `languages/techstore-en_US.po` și `techstore-hu_HU.po`, apoi `python scripts/build_mo.py`.
5. Împachetezi: `python scripts/make_zip.py`
6. Urci arhiva din `dist/` în WordPress: **Aspect → Teme → Adaugă → Încarcă temă**, apoi alegi **„Înlocuiește versiunea curentă cu cea încărcată"**. Setările din Tech Store se păstrează.
7. Golești cache-ul LiteSpeed dacă vezi încă stilurile vechi.
8. Salvezi în git:

```powershell
git add -A
git commit -m "v2.8.1: ce s-a schimbat, pe scurt"
git tag v2.8.1
git push --follow-tags
```

## Convenții

- Un commit și o etichetă (`vX.Y.Z`) pentru fiecare versiune livrată pe site.
- Arhivele `.zip` nu se țin în git (sunt în `.gitignore`); se regenerează oricând din etichetă.
- Nu se pun în repo parole, chei, exporturi de setări sau date reale ale firmei. Datele firmei, telefonul, emailul și linkurile se completează din **Tech Store → Setări** în WordPress, nu în cod.
- Conținutul paginilor (pagina principală, Contact) e în baza de date WordPress, nu în fișiere. Când o versiune trebuie să le modifice, se face prin `blocksy-child-techstore/inc/admin/migrations.php`.
