# NETOPIA pe fpstech-gear.ro – ghid pas cu pas (tema v3.2.0)

NETOPIA verifică site-ul înainte să activeze plata cu cardul. Lista lor are două părți: **1. Condiții obligatorii** (13 puncte) și **2. Logo** (sigla NETOPIA și pictograma ANPC). Mai jos: ce face tema, ce faceți dumneavoastră și unde.

> Tema **nu** procesează plăți. Plata cu cardul o face pluginul oficial **NETOPIA Payments** pentru WooCommerce. Tema se ocupă de ce verifică NETOPIA pe site: paginile legale, formularul de retragere, siglele.

## Pasul 1 – Încărcați tema și verificați paginile

1. Încărcați `blocksy-child-techstore_v3.2.0.zip` (Aspect → Teme → Adaugă → Încarcă).
2. Intrați o dată în administrare. Tema face singură, o singură dată:
   - creează pagina **Retragere din contract** (cu formularul online) și pagina **Politica de anulare a comenzii**;
   - actualizează **Termeni și condiții**, **Politica de retur**, **Livrare și plată** și **Politica de confidențialitate** cu secțiunile cerute (doar paginile încă generate de temă, adică cele cu nota „Text de început…”; o pagină editată de dumneavoastră fără notă nu se atinge). Versiunea veche rămâne în **Revizii**;
   - pune cele două pagini noi în meniul din footer, după „Politica de retur”.
3. Goliți cache-ul LiteSpeed (LiteSpeed Cache → Golește tot).

## Pasul 2 – Siglele (secțiunea „2. Logo” din lista NETOPIA)

Tech Store → **NETOPIA și ANPC**:

- **Sigla NETOPIA (recomandat, din v3.6.1)**: în contul NETOPIA, la **Identitate vizuală**, copiați codul `<iframe …>` și lipiți-l în Tech Store → NETOPIA și ANPC → „Insigna NETOPIA”. Tema potrivește singură culoarea, ca sigla să iasă albă pe footer.
- **Variantă cu imagine**: în contul NETOPIA, secțiunea **Identitate vizuală**, descărcați sigla. În WordPress: Media → Adaugă, încărcați-o, copiați „Adresa fișierului” și lipiți-o în câmpul „Sigla NETOPIA”. Apare în footer, la „Plăți securizate”, cu link către netopia-payments.com. Până o puneți, footer-ul folosește sigla mică din pluginul NETOPIA Payments.
- **Pictograma ANPC SAL**: de la v3.4.0 e inclusă în temă (fișierul oficial de pe anpc.ro/sal) și duce la https://reclamatiisal.anpc.ro. Nu trebuie făcut nimic. Pictograma SOL nu mai e necesară (Ordinul ANPC 270/2026).

## Pasul 3 – Citiți textele

De la v3.3.0, nota „Text de început generat de tema…” nu mai apare pe site (rămâne doar în editor, ca reamintire). Citiți totuși paginile (mai ales cele de mai jos) și corectați ce nu corespunde realității.

De verificat în mod special:

- **Politica de anulare**: anularea gratuită până la predarea la curier și regula pentru sistemele asamblate la cerere („gratuit până la începerea asamblării”) sunt propuneri; schimbați-le dacă lucrați altfel.
- **Politica de retur**: cine plătește transportul la retur (acum: clientul) și dacă oferiți „Retur gratuit în 14 zile” (textul din caseta de pe pagina produsului, Tech Store → Magazin, trebuie să spună același lucru).
- **Livrare și plată**: metodele de plată listate sunt cardul (NETOPIA), rambursul și transferul bancar (v3.7.0 a scos rândul despre plata în rate); pragul de livrare gratuită trebuie să fie cel din WooCommerce → Livrare.

## Pasul 4 – Pluginul de plată

1. Pluginuri → Adaugă → căutați **NETOPIA Payments** (pluginul oficial NETOPIA pentru WooCommerce) → Instalează → Activează.
2. WooCommerce → Setări → Plăți → NETOPIA: completați datele din contul NETOPIA (semnătura / cheile), **întâi în modul sandbox**, faceți o comandă de test, apoi treceți pe live.
3. Tech Store → Instrumente și status arată dacă metoda NETOPIA e activă.

## Lista NETOPIA, punct cu punct

| # | Condiția NETOPIA | Unde e pe site | Cine |
|---|---|---|---|
| 1 | Descrierea clară și completă a produselor | pagina fiecărui produs | **dumneavoastră**: produsele demo / fără descriere și fără poze trebuie completate sau ascunse înainte de verificare |
| 2 | Prețuri și moneda | prețuri în lei, cu TVA, pe card și în pagina produsului | tema (deja) |
| 3 | Datele de contact complete (nume, CUI, adresă, telefon, email) | footer + Termeni (secțiunea 1) + Contact | tema, din Tech Store → Firmă (deja completate) |
| 4 | Domeniu care nu e de risc | componente PC și periferice | – |
| 5 | Termeni și condiții | pagina Termeni și condiții; la finalizarea comenzii clientul trebuie să bifeze „Am citit și sunt de acord cu Termenii și condițiile site-ului”, altfel comanda nu se plasează și apare un mesaj roșu lângă căsuță | tema |
| 6 | Entitatea juridică care vinde și emite factura, în Termeni | Termeni, secțiunea 1: „Vânzătorul produselor și emitentul facturii este …” | tema (nou în 3.2.0) |
| 7 | Rolul firmei (comerciant / marketplace / intermediar …), în Termeni | Termeni, secțiunea 2 „Rolul nostru în vânzare”: comerciant, vânzător direct | tema (nou în 3.2.0) |
| 8 | Politica de confidențialitate | pagina Politica de confidențialitate | tema |
| 9 | Politica de livrare | pagina Livrare și plată | tema |
| 10 | Politica de anulare a comenzii | pagina **Politica de anulare a comenzii** + Termeni, secțiunea 5 | tema (nou în 3.2.0) |
| 11 | Modalitate online de retragere (art. 11¹ OUG 34/2014) | pagina **Retragere din contract**: butonul „Retrageți-vă din contract aici”, confirmarea „Confirmați retragerea”, confirmare pe email cu data și ora; link în footer, în Politica de retur și în pagina comenzii din „Contul meu” | tema (nou în 3.2.0) |
| 12 | Politica GDPR | pagina **Politica GDPR** (drepturile și cum se exercită) + Politica de confidențialitate (ce date, de ce, cât timp) | tema (pagina GDPR nouă în 3.3.0) |
| 13 | SSL (https) | https://fpstech-gear.ro | găzduirea (deja) |
| Logo | Sigla NETOPIA | footer, „Plăți securizate” | **dumneavoastră**: Pasul 2 |
| Logo | Măsurile ANPC (SAL) | footer, pictograma oficială SAL → https://reclamatiisal.anpc.ro | tema (din 3.4.0) |

## Formularul de retragere – ce se întâmplă la o declarație

- Clientul completează numele, emailul, numărul comenzii (și, opțional, produsele, data primirii, IBAN pentru ramburs) și apasă **Confirmați retragerea**.
- Primește imediat pe email o **confirmare de primire** cu tot textul declarației, data și ora (legea o cere pe „suport durabil”; emailul este acel suport).
- Dumneavoastră primiți un email la adresa din „Email pentru declarațiile de retragere” (gol = emailul de contact).
- Declarația se păstrează în **WooCommerce → Retrageri din contract**. Dacă numărul comenzii și emailul se potrivesc, apare și ca notă în comandă.
- Protecții: câmp-capcană pentru roboți, maximum 5 declarații pe oră de la aceeași conexiune. Formularul funcționează și cu pagina din cache.

**Important**: confirmarea ajunge doar dacă site-ul poate trimite emailuri. Faceți o declarație de test cu adresa dumneavoastră; dacă emailul nu vine, instalați un plugin SMTP (de exemplu cu contul de email al domeniului). Ștergeți apoi declarația de test din WooCommerce → Retrageri din contract.
