"""Impacheteaza tema intr-un zip gata de incarcat in WordPress.

Folosire (din radacina proiectului):

    python scripts/make_zip.py

Rezultat: dist/blocksy-child-techstore_v<versiune>.zip

Versiunea se citeste din antetul `Version:` din blocksy-child-techstore/style.css
si trebuie sa fie aceeasi cu TECHSTORE_VERSION din functions.php.
Arhiva are folderul `blocksy-child-techstore/` ca singur element de top si cai cu
bara normala (/), cum cere WordPress. Un zip existent nu se suprascrie.
Mesajele sunt fara diacritice, ca sa mearga in orice consola Windows.
"""

import os
import re
import sys
import zipfile

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
FOLDER = "blocksy-child-techstore"
THEME = os.path.join(ROOT, FOLDER)


def read_version():
    with open(os.path.join(THEME, "style.css"), encoding="utf-8") as f:
        match = re.search(r"^\s*Version:\s*([0-9][0-9A-Za-z.\-]*)\s*$", f.read(), re.M)
    if not match:
        sys.exit("Nu gasesc 'Version:' in style.css")
    return match.group(1)


def check_versions_match(version):
    """TECHSTORE_VERSION din functions.php trebuie sa fie aceeasi (altfel CSS/JS raman in cache)."""
    with open(os.path.join(THEME, "functions.php"), encoding="utf-8") as f:
        match = re.search(r"define\(\s*'TECHSTORE_VERSION'\s*,\s*'([^']+)'", f.read())
    if not match or match.group(1) != version:
        found = match.group(1) if match else "lipseste"
        sys.exit("Versiuni diferite: style.css = %s, functions.php = %s. Aliniati-le inainte de impachetare." % (version, found))


def main():
    version = read_version()
    check_versions_match(version)

    out_dir = os.path.join(ROOT, "dist")
    os.makedirs(out_dir, exist_ok=True)
    out = os.path.join(out_dir, "%s_v%s.zip" % (FOLDER, version))
    if os.path.exists(out):
        sys.exit("Exista deja: %s\nStergeti-l sau cresteti versiunea." % out)

    count = 0
    with zipfile.ZipFile(out, "w", zipfile.ZIP_DEFLATED) as z:
        for dirpath, dirnames, files in os.walk(THEME):
            dirnames[:] = sorted(d for d in dirnames if d not in (".git", "node_modules"))
            for name in sorted(files):
                if name in (".DS_Store", "Thumbs.db"):
                    continue
                full = os.path.join(dirpath, name)
                arc = FOLDER + "/" + os.path.relpath(full, THEME).replace(os.sep, "/")
                z.write(full, arc)
                count += 1

    with zipfile.ZipFile(out) as z:
        assert z.testzip() is None
        assert all(n.startswith(FOLDER + "/") for n in z.namelist())
    print("OK: %s (%d fisiere, versiunea %s)" % (out, count, version))


if __name__ == "__main__":
    main()
