# Ghid SEO – FpsTech Gear

> Ce să scrieți pe fiecare pagină (pagina principală, Magazin, categorii, produse, Despre noi, Contact): vezi `SEO-TEXTE-PAGINI.md`.

Scris pentru proprietarul magazinului, nu pentru programatori. Acoperă: ce înseamnă SEO, ce s-a făcut în versiunea 2.9.0 a temei, cum se aplică și cum se modifică ulterior, și ce rămâne în sarcina dumneavoastră.

## 1. SEO pe scurt

SEO (optimizare pentru motoarele de căutare) înseamnă să ajutați Google să înțeleagă ce vindeți, ca să vă arate paginile când cineva caută „placă video rtx 4060” sau „configurator pc”. Google se uită la patru lucruri:

1. **Titlul și descrierea fiecărei pagini** – cele două rânduri pe care le vedeți în rezultatele Google (titlul albastru și textul de sub el).
2. **Harta site-ului (sitemap)** – lista tuturor paginilor și produselor, ca Google să nu rateze niciuna.
3. **Datele structurate (schema)** – informații în format pe care îl citește o mașină: „asta e un produs, costă 1.699 lei, e în stoc”. Din ele vin prețul și stocul afișate direct în Google.
4. **Calitatea și unicitatea conținutului** – partea pe care nu o poate face nicio temă: descrieri proprii la produse, poze bune, viteză.

Pe acest site primele trei sunt făcute de pluginul **Rank Math**. Tema Tech Store nu îl înlocuiește, ci îl completează.

## 2. Ce face versiunea 2.9.0

### A. Aplică setările recomandate în Rank Math (la cererea dumneavoastră)

În **Tech Store → SEO** găsiți un tabel cu toate setările recomandate. Pentru fiecare vedeți ce face, de ce e util, ce valoare are acum și ce valoare va avea. Nu se schimbă nimic până nu apăsați **„Aplică setările recomandate în Rank Math”**.

Două feluri de reguli:

- **„se setează”** – valoarea devine cea recomandată (de exemplu, paginile nu mai sunt marcate ca articole de blog).
- **„se completează”** – se scrie doar dacă acum e gol. Dacă ați scris deja o descriere pentru pagina Contact, ea nu se atinge.

Înainte de aplicare, tema salvează valorile vechi. Butonul **„Restaurează valorile de dinainte”** le pune la loc. După aplicare, tot ce s-a scris se editează normal în Rank Math (nu e blocat de temă).

Ce conține tabelul:

| Grup | Ce se face | De ce |
|---|---|---|
| Funcții Rank Math | Se pornesc: Sitemap, Schema, Local SEO, Monitor 404, Redirecționări (și WooCommerce, dacă e activ) | Fără ele, restul setărilor nu au efect sau Google află mai greu de site |
| Identitate | Firmă (nu persoană), tip „magazin de calculatoare”, descriere, email, telefon în format +40…, logo | Google afișează corect cine sunteți; telefonul și emailul apar în datele organizației |
| Distribuire | Imaginea implicită pentru Facebook/WhatsApp (logo-ul) | Linkul distribuit nu mai apare gol |
| Schema și arhive | Paginile nu mai sunt „Article”; fără pagini de autor | Acum pagina principală e declarată ca articol de blog și ca „persoană”, ceea ce e greșit pentru un magazin; paginile de autor expun numele de utilizator |
| Sitemap | Fără autori și etichete; categoriile de produse incluse | Google primește doar paginile utile |
| Setări generale | Date structurate pentru traseul „Acasă › Categorie › Produs”; text alternativ automat la imagini | Traseul apare în Google; imaginile fără „alt” primesc unul |
| Pagini principale | Titlu și descriere pentru: principală, Magazin, Contact, Configurator PC, Despre noi și paginile legale (doar dacă pagina n-are deja una) | Acum principala folosește sloganul ca descriere, iar Magazinul o descriere generică |

### B. Traduce SEO-ul în engleză și maghiară

Fără această parte, pe `/en/` și `/hu/` Google ar vedea titluri și descrieri în română (pagina ar fi tradusă, dar rezultatul din Google nu). Tema traduce, pe paginile în limba respectivă: titlul din filă, descrierea, titlul și descrierea pentru Facebook/WhatsApp și textele din datele structurate (inclusiv traseul „Acasă”).

Textele pe care le scrieți dumneavoastră (o descriere proprie la un produs, de exemplu) nu au traducere automată: le adăugați în **Tech Store → Limbi → Traduceri proprii**, în forma `text românesc => traducere`.

### C. Descriere automată când lipsește

Dacă o categorie, pagina de magazin sau un produs nu are nicio descriere, tema generează una, de exemplu: „Plăci video la FpsTech Gear: specificații, prețuri și stoc actualizate. Filtrează după caracteristici și alege piese compatibile.” O descriere scrisă de dumneavoastră în Rank Math are mereu prioritate. E o plasă de siguranță, nu un înlocuitor: o descriere proprie rămâne mai bună.

### D. Filtrele și sortarea nu mai poluează Google

Fiecare combinație de filtre (`?filter_socket=am5&orderby=price`) e o adresă nouă pentru Google, cu același conținut ca lista simplă. Zeci de astfel de adrese diluează clasamentul și consumă timpul pe care Google îl alocă site-ului. Tema:

- marchează aceste adrese **„noindex, follow”** (nu apar în rezultate, dar Google urmărește produsele din ele);
- adaugă reguli în **robots.txt** care opresc parcurgerea sortării, filtrelor și căutării interne.

Toate cele patru măsuri automate (traducere, descriere de rezervă, noindex, robots.txt) se pot opri separat din **Tech Store → SEO**.

## 3. Cum aplicați, pas cu pas

1. Încărcați tema 2.9.0 (Aspect → Teme → Adaugă → Încarcă) și activați-o dacă e nevoie.
2. Mergeți la **Tech Store → SEO**. Citiți „Verificări” (ce e bine, ce nu).
3. Ștergeți produsele demonstrative dacă mai sunt (Tech Store → Configurare inițială), ca să nu ajungă în Google.
4. Verificați Tabelul recomandărilor, apoi apăsați **Aplică**.
5. Tech Store → Instrumente → **Regenerează cache-ul și link-urile** (golește și LiteSpeed).
6. Verificați: deschideți site-ul, clic dreapta → „Vizualizare cod sursă” și căutați `<title>` și `description`; sau folosiți testul Google pentru rezultate îmbogățite (search.google.com/test/rich-results) pe adresa unui produs.

## 4. Cum modificați ulterior

Totul se editează în Rank Math, nu în temă:

- **Titlul/descrierea unei pagini sau a unui produs:** editați pagina/produsul și coborâți la caseta „Rank Math SEO”.
- **Descrierea unei categorii:** Produse → Categorii → editați categoria → câmpul „Descriere”.
- **Datele firmei, telefon, program, adresă:** Rank Math → Titluri și meta → Local SEO.
- **Șabloane de titlu (ce apare după numele produsului, separator):** Rank Math → Titluri și meta.
- **Redirecționări și linkuri rupte:** Rank Math → Redirecționări / Monitor 404.

Dacă apăsați din nou „Aplică”, tema rescrie doar valorile de tip „se setează” care au fost schimbate între timp; cele „se completează” nu se calcă.

## 5. Ce rămâne în sarcina dumneavoastră

Nimic din lista de mai jos nu se poate face dintr-o temă.

1. **Google Search Console** (search.google.com/search-console): adăugați site-ul, verificați proprietatea și trimiteți `https://fpstech-gear.ro/sitemap_index.xml`. Fără asta, Google află de site mult mai greu, iar dumneavoastră nu vedeți cu ce căutări vin oamenii.
2. **Descrieri proprii la produse.** Cel mai mare câștig SEO pentru un magazin. Două-trei propoziții scrise de dumneavoastră (pentru cine e produsul, ce îl face bun) plus specificațiile. Textul copiat de la furnizor există și pe alte zeci de site-uri; Google nu îl premiază.
3. **Adresa firmei** în Rank Math → Local SEO (stradă, oraș, județ, cod poștal). Tema nu o poate descompune corect din textul liber.
4. **Profilul Google Business**, dacă aveți punct de lucru: apare pe hartă și în căutările locale.
5. **Profilurile sociale** (Facebook, Instagram, YouTube) în Rank Math → Titluri și meta → Setări globale.
6. **Poze reale, clare**, cu nume de fișier descriptiv (`rtx-4060-asus.jpg`, nu `IMG_1234.jpg`).
7. **Datele pentru returnare, livrare și garanție.** După ce le definitivați (partea critică pe care o faceți dumneavoastră), se pot adăuga în datele structurate ale produselor, ceea ce activează în Google informațiile despre retur și livrare lângă preț. Nu le-am pus acum ca să nu declar către Google ceva ce poate nu e valabil.
8. **Imagine 1200×630** pentru distribuire (în locul logo-ului), în Rank Math → Titluri și meta → Setări globale.

## 6. Limite (ca să nu aveți așteptări greșite)

- SEO nu aduce rezultate peste noapte: după trimiterea sitemap-ului, indexarea durează de la câteva zile la câteva săptămâni, iar clasamentul se construiește în luni.
- Nimeni nu poate promite o poziție în Google; aici s-au corectat greșelile tehnice și s-a pus baza. Conținutul (descrieri, poze, recenzii) face diferența.
- Modificările din Rank Math ajung în pagini imediat, dar în Google apar după ce acesta reparcurge paginile.
- Dacă pe server există un fișier `robots.txt` real, regulile adăugate de temă nu se aplică (le puneți atunci direct în acel fișier); altfel robots.txt e generat dinamic și le include.
- Cu LiteSpeed Cache, după orice schimbare SEO goliți cache-ul, altfel Google vede varianta veche.

## 7. Oprire de urgență

Dacă ceva din măsurile automate vă deranjează: **Tech Store → SEO** (bife separate) sau, pentru oprire completă, în `wp-config.php`:

```php
define( 'TECHSTORE_DISABLE_SEO', true );
```

Setările scrise în Rank Math rămân; pentru a le anula, folosiți „Restaurează valorile de dinainte”.
