# Produse, calculator de preț și conexiune cu inventarul (v3.0.0)

Ghid pentru proprietar. Totul se găsește acum și în meniul din stânga al WordPress, sub **Tech Store**: fiecare setare are propria intrare în listă (nu doar în pagina Tech Store).

## 1. Adăugarea produselor din oferta TQC (25 de produse)

**Tech Store → Produse → „Adaugă produse noi”.** Încărcați fișierul `FPSTech_Gear_Calculator_Preturi.xlsx` (foaia „Produse”) sau un `.csv` cu aceleași coloane. Lista cu prețurile de achiziție **nu este inclusă în temă**: tema se încarcă pe site și în GitHub, iar prețurile furnizorului sunt confidențiale, deci fișierul rămâne la dumneavoastră și îl încărcați doar în administrare.

- **„Previzualizează”** arată exact ce se va crea, fără să scrie nimic; apoi **„Importă exact ce vedeți mai sus”** scrie produsele.
- Fiecare produs primește: categorie și subcategorie, atribute (producător, culoare, iluminare, control turație, dimensiune, cantitate, tip switch – **doar ce reiese din denumire sau din linkul furnizorului**, nu inventăm specificații), cod SKU, EAN (GTIN), descriere scurtă și lungă, descriere SEO, cuvânt cheie Rank Math, preț și costurile din oferta furnizorului.
- **Reguli de publicare**: produsele epuizate sau marcate „Nu lista” rămân **ciornă**; cele cu stoc propriu se publică; cele fără stoc propriu, dar disponibile la furnizor, se publică „la comandă”; cele marcate „Nu stoca” / „Doar consumabil” sau fără preț rămân ciornă. Puteți alege și „toate ca ciornă”.
- A doua importare **nu vă stinge munca**: fără „suprascrie” se actualizează doar costurile și datele de furnizor, nu prețul, textele sau SEO.
- Nu au fost încărcate poze și nu există specificații inventate. **Descrierile sunt generice** – merită completate cu text real și fotografii înainte de promovare.

## 1b. Descrieri și specificații din Excel (v3.6.0)

**Tech Store → Produse → „Descrieri și specificații din Excel”.** Pentru produsele deja create (după SKU) puteți încărca un `.xlsx` cu foaia „Produse” (SKU, Descriere scurtă, Descriere lungă) și foaia „Specificații” (SKU, Specificație, Valoare, Tip). Prețul, stocul, titlul, categoriile și SEO nu se schimbă.

- Începeți cu **„Previzualizează”**: vedeți la fiecare produs dacă descrierile se adaugă, înlocuiesc textul generat de import sau rămân.
- Implicit **ce ați scris dumneavoastră rămâne**; alegeți „Suprascriu toate” doar dacă vreți să le înlocuiți.
- Specificațiile se **adaugă** la atributele produsului (cele cu același nume se înlocuiesc, restul rămân). „Tip” cu „global” = atribut-filtru (Producător, Culoare…), altfel specificație liberă.
- Un fișier de acest fel nu merge în cardul „Adaugă produse noi” (nu are prețuri); aplicația vă trimite aici.

## 2. Gestionarea produselor (tabelul)

**Tech Store → Produse** (tabelul de jos). Coloane, în ordine: ID, poză, titlu, descriere, descriere scurtă, tip produs, status, achiziție fără TVA, timbru, ambalaj, **cost cu TVA** (calculat), preț vânzare, preț redus, **marjă de câștig** (calculată), **cât se mai poate adăuga** (calculat), SKU, stare stoc (în stoc / stoc epuizat / precomandă), cantitate stoc, sursa stocului (propriu / furnizor) și reper piață.

- Tot ce nu e „calculat” se editează direct în tabel; rândurile modificate se colorează galben și **doar ele** se salvează la „Salvează modificările din tabel”.
- **Ecran complet**: butonul din dreapta-sus. Antetul și primele patru coloane (bifă, ID, poză, titlu) rămân fixe când derulezi spre dreapta. Esc sau „Ieși din ecran complet” te scoate.
- **Marja** se colorează: verde = la sau peste ținta din „Prețuri și furnizor”, portocaliu = sub ea, roșu = pierdere. **Cât se mai poate adăuga** arată cu câți lei poți urca prețul până la marja dorită și cât mai ai până la reperul din piață (sau cu cât ești peste el).
- Acțiuni în masă (pentru produsele bifate): recalculează prețul din calculator, publică, treci în ciornă.
- Stare stoc: „stoc epuizat” pune cantitatea pe 0; „precomandă” permite comenzi fără stoc; „în stoc” fără cantitate înseamnă că nu numărați bucățile.
- În pagina de editare a produsului WooCommerce există și secțiunea **„Costuri și furnizor”**, iar în lista de produse WordPress, coloana **Marjă**.

## 3. Calculatorul de preț

**Tech Store → Calculator preț.** Aceeași formulă ca în foaia „Calculator preț” din Excel:

- cost marfă = (achiziție × (1 − discount) + timbru) × (1 + TVA)
- prag fără pierdere = (cost + ambalaj + transport) ÷ (1 − comision − rezervă)
- preț = (cost + ambalaj + transport) ÷ (1 − comision − rezervă − marjă), rotunjit în sus la un preț terminat în ,90
- marja arătată este contribuția împărțită la preț (nu adaos comercial, nu profit net)

Aveți și modul **„după adaos”** (cost × multiplicator, implicit 1,5). Alegeți un produs ca să preluați costurile lui; nimic nu se schimbă pe site până nu apăsați **„Salvează în produs”**. Procentele implicite (TVA 21%, comision 2%, rezervă 2%, marjă 20%, ambalaj 3 lei) se schimbă în **Tech Store → Prețuri și furnizor**.

## 4. Conexiunea cu inventarul principal

**Tech Store → Conexiune inventar.** API-ul este **oprit implicit**.

1. Bifați „Activează API-ul” și salvați. Opțional, completați adresele IP permise.
2. Apăsați „Generează token”. Tokenul se arată **o singură dată** – copiați-l. Pe site se păstrează doar o amprentă (hash), nu tokenul în sine.
3. Pagina listează toate variabilele (`FPS_API_BASE`, `FPS_API_INVENTORY`, `FPS_API_TOKEN` etc.), un bloc `.env` gata de copiat și exemple `curl` / Python.

Endpoint-uri (`/wp-json/techstore/v1/`): `ping` (test), `inventory` GET (listă, cu `X-WP-Total`) și `inventory` POST (până la 200 de produse o dată). Se recunoaște produsul după `id`, `sku` sau `ean`. Se pot actualiza: stoc, stare stoc, sursa stocului, status (publicat/ciornă), preț, preț redus, costuri. Autentificare: `Authorization: Bearer <token>` sau `X-FPS-Token`. După 20 de încercări greșite, accesul se blochează 10 minute. Aveți și export CSV al produselor. **Nu puneți tokenul în fișiere publice sau în git; dacă a ajuns unde nu trebuia, apăsați „Revocă” și generați altul.**

## 5. SEO pe limbi (setările din „2.9.1”)

**Tech Store → SEO** are trei opțiuni noi, toate pornite în afară de diagnostic:

- **Indexare pagini traduse** – paginile `/en/` și `/hu/` nu mai rămân „noindex” doar pentru că sunt în altă limbă, dacă pagina în română e indexabilă.
- **Etichete hreflang de rezervă** – dacă lipsesc din antet, se adaugă.
- **Diagnostic SEO** (oprit) – pornit, scrie în codul sursă al paginii un comentariu `<!-- techstore-seo … -->` cu motivul pentru care o pagină e indexabilă sau nu. Folosiți-l pe `/en/`, apoi opriți-l.

Atenție: nu apăsasem încă „Aplică” în Tech Store → SEO la ultima verificare – fără el, setările recomandate pentru Rank Math nu se aplică.

## Ce rămâne în sarcina dumneavoastră

- Texte reale de produs, fotografii, garanție și retur pe produs (punctele „critic 1–5”).
- Verificarea prețurilor generate față de piață înainte de a publica produsele.
- Search Console: trimiteți sitemap-ul și verificați indexarea `/en/` și `/hu/`.
