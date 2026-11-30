"""Compileaza fisierele .po din blocksy-child-techstore/languages/ in .mo (cele citite de WordPress).

Folosire (din radacina proiectului):

    python scripts/build_mo.py

Dupa orice modificare a unui fisier .po rulati scriptul si faceti commit si la .mo.
Fara dependente externe (nu e nevoie de gettext/msgfmt). Mesajele sunt fara diacritice,
ca sa mearga in orice consola Windows.
"""

import os
import re
import struct
import sys

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
LANG_DIR = os.path.join(ROOT, "blocksy-child-techstore", "languages")


def _unquote(line):
    line = line.strip()
    if not (line.startswith('"') and line.endswith('"')):
        raise ValueError("linie invalida: " + line)
    body = line[1:-1]
    out = []
    i = 0
    while i < len(body):
        c = body[i]
        if c == "\\" and i + 1 < len(body):
            n = body[i + 1]
            out.append({"n": "\n", "t": "\t", '"': '"', "\\": "\\", "r": "\r"}.get(n, n))
            i += 2
        else:
            out.append(c)
            i += 1
    return "".join(out)


def parse_po(path):
    """Intoarce dict {msgid: msgstr}; intrarile fara traducere si cele 'fuzzy' se ignora (antetul se pastreaza)."""
    entries = {}
    msgid = msgstr = None
    section = None
    fuzzy = False

    def flush():
        nonlocal msgid, msgstr, fuzzy
        if msgid is not None and msgstr is not None:
            if (msgstr != "" and not fuzzy) or msgid == "":
                entries[msgid] = msgstr
        msgid = msgstr = None
        fuzzy = False

    with open(path, encoding="utf-8") as f:
        for raw in f:
            line = raw.rstrip("\n")
            if not line.strip():
                flush()
                section = None
                continue
            if line.startswith("#"):
                if line.startswith("#,") and "fuzzy" in line:
                    fuzzy = True
                continue
            if line.startswith("msgid "):
                flush() if msgstr is not None else None
                msgid = _unquote(line[6:])
                msgstr = None
                section = "id"
            elif line.startswith("msgstr "):
                msgstr = _unquote(line[7:])
                section = "str"
            elif line.startswith('"'):
                if section == "id":
                    msgid += _unquote(line)
                elif section == "str":
                    msgstr += _unquote(line)
            elif line.startswith("msgctxt") or line.startswith("msgid_plural") or line.startswith("msgstr["):
                raise ValueError("context/plural nu sunt folosite in aceasta tema: " + line)
    flush()
    return entries


def write_mo(entries, path):
    keys = sorted(entries.keys(), key=lambda k: k.encode("utf-8"))
    ids = b""
    strs = b""
    offsets = []
    for k in keys:
        kb = k.encode("utf-8")
        vb = entries[k].encode("utf-8")
        offsets.append((len(ids), len(kb), len(strs), len(vb)))
        ids += kb + b"\0"
        strs += vb + b"\0"
    n = len(keys)
    keystart = 7 * 4 + 16 * n
    valuestart = keystart + len(ids)
    koffsets = []
    voffsets = []
    for o1, l1, o2, l2 in offsets:
        koffsets += [l1, o1 + keystart]
        voffsets += [l2, o2 + valuestart]
    data = struct.pack("Iiiiiii", 0x950412DE, 0, n, 7 * 4, 7 * 4 + n * 8, 0, 0)
    data += struct.pack("%di" % len(koffsets), *koffsets)
    data += struct.pack("%di" % len(voffsets), *voffsets)
    data += ids + strs
    with open(path, "wb") as f:
        f.write(data)


def main():
    if not os.path.isdir(LANG_DIR):
        sys.exit("Nu exista folderul " + LANG_DIR)
    built = 0
    for name in sorted(os.listdir(LANG_DIR)):
        if re.match(r"^techstore-[a-z]{2}_[A-Z]{2}\.po$", name):
            src = os.path.join(LANG_DIR, name)
            dst = src[:-3] + ".mo"
            entries = parse_po(src)
            write_mo(entries, dst)
            print("OK: %s -> %s (%d texte)" % (name, os.path.basename(dst), len(entries) - 1))
            built += 1
    if not built:
        sys.exit("Niciun fisier techstore-xx_XX.po gasit")


if __name__ == "__main__":
    main()
