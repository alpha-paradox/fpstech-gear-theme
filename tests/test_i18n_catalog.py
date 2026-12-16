"""Verifica catalogul de traduceri (RO -> EN, HU).

Rulare (din radacina proiectului):  python tests/test_i18n_catalog.py

Verificari:
  1. fiecare text vizibil pe site (apeluri __() din fisierele publice, valori implicite din setari,
     texte din pattern-uri, literale t('...') din configurator.js) are traducere in engleza si maghiara;
  2. marcajele %s / %1$s / %d sunt aceleasi in original si in traducere;
  3. lista de texte JS din configurator.php == literalele t('...') din configurator.js;
  4. fisierele .mo sunt la zi fata de .po si se pot citi cu gettext.
"""

import gettext
import html
import io
import os
import re
import sys

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
THEME = os.path.join(ROOT, "blocksy-child-techstore")
sys.path.insert(0, os.path.join(ROOT, "scripts"))
import build_mo  # noqa: E402

failures = []


def check(name, ok, info=""):
    if ok:
        print("ok   " + name)
    else:
        failures.append(name)
        print("FAIL " + name + (" " + info if info else ""))


def read(rel):
    with io.open(os.path.join(THEME, rel), encoding="utf-8") as f:
        return f.read()


LANGS = {
    "en_US": build_mo.parse_po(os.path.join(THEME, "languages", "techstore-en_US.po")),
    "hu_HU": build_mo.parse_po(os.path.join(THEME, "languages", "techstore-hu_HU.po")),
}

# --- texte care nu se afiseaza vizitatorilor (administrare) sau nu au nevoie de traducere ---
ADMIN_ONLY = {
    "Adăugată în meniul principal.",
    "Butonul din pagina principală duce acum la configurator.",
    "Deschide configuratorul",
    "Configuratorul necesită WooCommerce.",
    "Pagina configuratorului nu a putut fi creată.",
    "Pagina „Configurator PC” a fost creată.",
    "Pagina „Configurator PC” exista deja.",
    "BNR nu a returnat cursul (răspuns HTTP %d). Se păstrează ultimul curs bun.",
    "Răspunsul BNR nu conține cursul EUR. Se păstrează ultimul curs bun.",
    "Tech Store – footer informații",
    "Tech Store",
    "Completați telefonul și emailul în Tech Store → Setări → Contact și header; apar aici automat. (Mesajul îl vedeți doar dumneavoastră, ca administrator.)",
}
ADMIN_FILES = {
    "inc/admin/settings-page.php", "inc/admin/system-status.php", "inc/admin/setup-wizard.php",
    "inc/admin/product-stock.php", "inc/admin/migrations.php", "inc/admin/seo-panel.php", "inc/settings.php", "inc/settings-schema.php",
    "inc/admin/products.php", "inc/admin/products-texts.php", "inc/admin/price-calculator.php", "inc/admin/inventory-connection.php",
}
# Texte identice in toate limbile (nume, coduri, unitati): nu trebuie sa fie in catalog.
NEUTRAL = re.compile(r"^[\W\d_A-Za-z·+\-–./&%$ ]*$")

GETTEXT = re.compile(
    r"\b(?:__|_e|esc_html__|esc_attr__|esc_html_e|esc_attr_e)\(\s*'((?:[^'\\]|\\.)*)'\s*,\s*'techstore'\s*\)", re.S)

# 1. gettext din fisierele publice
public = {}
for dirpath, _, files in os.walk(THEME):
    for name in files:
        if not name.endswith(".php"):
            continue
        rel = os.path.relpath(os.path.join(dirpath, name), THEME).replace(os.sep, "/")
        if rel in ADMIN_FILES or rel.startswith("inc/i18n/"):
            continue
        for m in GETTEXT.finditer(read(rel)):
            text = m.group(1).replace("\\'", "'")
            if text not in ADMIN_ONLY:
                public.setdefault(text, rel)

for lang, cat in LANGS.items():
    miss = sorted(t for t in public if t not in cat)
    check("%s: toate cele %d texte din cod au traducere" % (lang, len(public)), not miss, "lipsesc: %r" % miss[:8])

# 2. valori implicite text din setari
schema = read("inc/settings-schema.php")
defaults = []
for m in re.finditer(r"'(\w+)'\s*=>\s*array\(\s*'tab'\s*=>\s*'(\w+)',\s*'type'\s*=>\s*'text',\s*'default'\s*=>\s*'((?:[^'\\]|\\.)*)'", schema):
    key, _, val = m.groups()
    val = val.replace("\\'", "'")
    if key in ("filter_attributes", "currency_symbol", "thousand_sep", "decimal_sep", "alt_symbol", "extra_button_url",
               "brand1_url", "brand2_url", "brand3_url", "brand4_url", "service_url") or not re.search(r"[A-Za-zăâîșțĂÂÎȘȚ]{3}", val):
        continue
    if key.startswith("brand") and key.endswith("_title"):
        continue  # "FPS Brand 1…" sunt nume provizorii
    if val in ("FPS Brands",):
        continue
    defaults.append(val)
for lang, cat in LANGS.items():
    miss = sorted(d for d in set(defaults) if d not in cat)
    check("%s: valorile implicite din setari au traducere (%d)" % (lang, len(set(defaults))), not miss, "lipsesc: %r" % miss[:8])

# 3. text din pattern-uri
pat_texts = set()
pdir = os.path.join(THEME, "patterns")
for name in sorted(os.listdir(pdir)):
    src = read("patterns/" + name)
    src = re.sub(r"<\?php.*?\?>", " ", src, flags=re.S)
    src = re.sub(r"<!--.*?-->", " ", src, flags=re.S)
    for piece in re.split(r"<[^>]+>", src):
        t = re.sub(r"\s+", " ", html.unescape(piece)).strip()
        if not t or t.startswith("[") or not re.search(r"[A-Za-zăâîșțĂÂÎȘȚ]{3}", t):
            continue
        if re.fullmatch(r"[A-Za-z0-9+.· \-–&]+", t) and not re.search(r"[ăâîșțĂÂÎȘȚ]", t):
            # coduri tehnice (AMD Ryzen · Intel Core, DDR5 · DDR4…) raman la fel in toate limbile,
            # dar cuvintele romanesti simple (ex. Surse, Carcase) trebuie traduse
            if t not in ("Procesoare", "Surse", "Carcase", "Monitoare", "Periferice", "Categorii", "Magazin", "Răcire"):
                continue
        pat_texts.add(t)
for lang, cat in LANGS.items():
    miss = sorted(t for t in pat_texts if t not in cat)
    check("%s: textele din pattern-uri au traducere (%d)" % (lang, len(pat_texts)), not miss, "lipsesc: %r" % miss[:8])

# 4. configurator.js <-> configurator.php <-> catalog
js = read("assets/js/configurator.js")
js_keys = []
for m in re.finditer(r"\bt\('((?:[^'\\]|\\.)*)'\)", js):
    v = m.group(1).replace("\\'", "'")
    if v not in js_keys:
        js_keys.append(v)
for extra in ("placa de bază", "procesor"):  # in expresia conditionala t(cond ? 'a' : 'b')
    if extra not in js_keys:
        js_keys.append(extra)
php = read("inc/configurator.php")
a = php.index("function techstore_configurator_js_strings")
b = php.index("function techstore_configurator_i18n")
php_keys = [s.replace("\\'", "'") for s in re.findall(r"^\t\t'((?:[^'\\]|\\.)*)',$", php[a:b], flags=re.M)]
check("configurator: lista PHP == literalele t('…') din JS (%d)" % len(js_keys), sorted(js_keys) == sorted(php_keys),
      "doar in JS: %r | doar in PHP: %r" % (sorted(set(js_keys) - set(php_keys))[:5], sorted(set(php_keys) - set(js_keys))[:5]))
for lang, cat in LANGS.items():
    miss = sorted(k for k in js_keys if k not in cat)
    check("%s: toate textele din configurator.js au traducere" % lang, not miss, "lipsesc: %r" % miss[:6])
# literale romanesti ramase in JS in afara t()? (cautam diacritice in siruri care nu sunt in t(...))
stripped = re.sub(r"\bt\('(?:[^'\\]|\\.)*'\)", "t()", js)
stripped = re.sub(r"\bt\([^()]*\?\s*'[^']*'\s*:\s*'[^']*'\)", "t()", stripped)  # t(conditie ? 'a' : 'b')
stripped = re.sub(r"//.*", "", stripped)
stripped = re.sub(r"/\*.*?\*/", "", stripped, flags=re.S)
leftover = sorted(set(re.findall(r"'([^'\n]*[ăâîșțĂÂÎȘȚ][^'\n]*)'", stripped)))
check("configurator.js: niciun text romanesc in afara t()", not leftover, repr(leftover[:5]))

# 5. marcaje de format si completitudine
PH = re.compile(r"%(?:\d+\$)?[sd]")
for lang, cat in LANGS.items():
    bad = [k for k, v in cat.items() if k and sorted(PH.findall(k)) != sorted(PH.findall(v))]
    check("%s: aceleasi marcaje %%s/%%1$s in traduceri" % lang, not bad, repr(bad[:4]))
    empty = [k for k, v in cat.items() if k and not v.strip()]
    check("%s: nicio traducere goala" % lang, not empty)
    same = [k for k, v in cat.items() if k and v == k and re.search(r"[ăâîșțĂÂÎȘȚ]", k)]
    check("%s: nicio traducere identica cu originalul romanesc (cu diacritice)" % lang, not same, repr(same[:4]))

# 6. .mo la zi
for lang, cat in LANGS.items():
    mo_path = os.path.join(THEME, "languages", "techstore-%s.mo" % lang)
    with open(mo_path, "rb") as f:
        t = gettext.GNUTranslations(f)
    mo_cat = t._catalog  # noqa: SLF001
    for_cmp = {k: v for k, v in cat.items() if k}
    mism = [k for k in for_cmp if mo_cat.get(k) != for_cmp[k]]
    check("%s: .mo la zi fata de .po (%d texte)" % (lang, len(for_cmp)), not mism and len([k for k in mo_cat if k]) == len(for_cmp),
          "diferente: %r" % mism[:3])

# 7. pagini legale: aceleasi pagini, aceleasi shortcode-uri
ro_legal = read("inc/legal-content.php")
ro_slugs = re.findall(r"\$pages\['([a-z\-]+)'\]\s*=\s*array\(", ro_legal)
SC = re.compile(r"\[techstore_[a-z_]+[^\]]*\]")
for lang in ("en", "hu"):
    src = read("inc/i18n/legal-%s.php" % lang)
    slugs = re.findall(r"^\t'([a-z\-]+)'\s*=>\s*array\(", src, flags=re.M)
    check("legal-%s: aceleasi %d pagini ca in romana" % (lang, len(ro_slugs)), slugs == ro_slugs, "%r vs %r" % (slugs, ro_slugs))
    # shortcode-urile (fara textul legaturilor) trebuie sa fie aceleasi ca numar si tip
    def shortcodes(s):
        out = []
        for m in SC.finditer(s):
            sc = re.sub(r' text="[^"]*"', "", m.group(0))
            out.append(sc)
        return sorted(out)
    for slug in ro_slugs:
        ro_block = re.search(r"\$pages\['%s'\].*?<<<'TXT'\n(.*?)\n\s*TXT" % re.escape(slug), ro_legal, flags=re.S).group(1)
        tr_block = re.search(r"'%s'\s*=>\s*array\(.*?<<<'TXT'\n(.*?)\nTXT" % re.escape(slug), src, flags=re.S).group(1)
        check("legal-%s/%s: aceleasi shortcode-uri" % (lang, slug), shortcodes(ro_block) == shortcodes(tr_block))
        check("legal-%s/%s: aceleasi titluri de sectiune (##)" % (lang, slug),
              len(re.findall(r"^\s*## ", ro_block, flags=re.M)) == len(re.findall(r"^\s*## ", tr_block, flags=re.M)))
        ro_items = len(re.findall(r"^\s*- ", ro_block, flags=re.M))
        tr_items = len(re.findall(r"^\s*- ", tr_block, flags=re.M))
        check("legal-%s/%s: acelasi numar de elemente de lista (%d)" % (lang, slug, ro_items), ro_items == tr_items)

print()
if failures:
    print("%d EROARE/ERORI" % len(failures))
    sys.exit(1)
print("TOATE VERIFICARILE AU TRECUT")
