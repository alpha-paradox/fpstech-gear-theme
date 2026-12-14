<?php
/**
 * Conținutul de început pentru paginile legale.
 *
 * IMPORTANT: sunt șabloane generale pentru un magazin online din România.
 * Trebuie verificate de un jurist înainte de lansare și adaptate la modul real
 * de lucru al firmei (curieri, termene, metode de plată, furnizori).
 *
 * Datele firmei se completează automat din Tech Store → Setări → Firmă, prin
 * shortcode-uri, deci textele se actualizează singure când schimbați datele.
 *
 * Format: blocuri separate de un rând gol; „## ” = titlu; rânduri cu „- ” = listă;
 * restul = paragraf. Funcția techstore_legal_to_blocks() le transformă în blocuri Gutenberg.
 *
 * @package techstore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Marcajul pus în paginile generate. Cât timp există în conținut, configurarea
 * poate actualiza pagina; dacă îl ștergeți, pagina nu mai este atinsă.
 */
const TECHSTORE_LEGAL_MARKER = 'techstore-legal-template';

/**
 * Paginile legale: slug => [titlu, conținut].
 *
 * @param string|null $lang Limba (en, hu) sau null pentru română.
 * @return array<string, array{0:string,1:string}>
 */
function techstore_legal_pages( $lang = null ) {
	// Engleză și maghiară: șabloane traduse (aceeași structură), din inc/i18n/.
	if ( null !== $lang && TECHSTORE_LANG_DEFAULT !== $lang ) {
		$file = TECHSTORE_DIR . '/inc/i18n/legal-' . sanitize_key( $lang ) . '.php';
		if ( is_readable( $file ) ) {
			$translated = include $file;
			if ( is_array( $translated ) ) {
				return $translated;
			}
		}
	}

	$pages = array();

	$pages['termeni-si-conditii'] = array(
		'Termeni și condiții',
		<<<'TXT'
Acești termeni și condiții se aplică tuturor comenzilor plasate pe [techstore_firma camp="site"]. Prin plasarea unei comenzi, confirmați că i-ați citit și că sunteți de acord cu ei.

## 1. Cine suntem

- Denumire: [techstore_firma camp="name"]
- CUI: [techstore_firma camp="cui"]
- Nr. Registrul Comerțului: [techstore_firma camp="reg"]
- Sediul social: [techstore_firma camp="address"]
- Telefon: [techstore_firma camp="phone"]
- Email: [techstore_firma camp="email"]
- Program: [techstore_firma camp="hours"]

Vânzătorul produselor și emitentul facturii este [techstore_firma camp="name"], CUI [techstore_firma camp="cui"]. Contractul de vânzare se încheie între dumneavoastră și [techstore_firma camp="name"].

## 2. Rolul nostru în vânzare

Acționăm ca comerciant (vânzător direct): vindem produsele în nume propriu și pe cont propriu, emitem factura și răspundem față de dumneavoastră pentru comandă, livrare, retur și garanție. Nu suntem marketplace, intermediar, agent sau distribuitor care vinde în numele altor firme.

Pentru produsele marcate „Stoc furnizor”, distribuitorii parteneri ne livrează produsele sau le pot expedia direct către dumneavoastră, în numele nostru. Și în acest caz vânzătorul rămânem noi, iar factura o emitem noi.

## 3. Produsele

Vindem componente PC, periferice și produse IT, din stocul propriu sau din stocul partenerilor noștri (distribuitori autorizați). Pe pagina fiecărui produs afișăm disponibilitatea: „În stoc” (produs aflat în depozitul nostru) sau „Stoc furnizor” (produs livrat prin partenerii noștri, cu un termen de livrare mai lung, afișat pe pagină).

Imaginile și descrierile au rol informativ și provin, în mare parte, de la producători și distribuitori. Pot exista diferențe minore de ambalaj sau aspect, fără impact asupra funcționalității. Specificațiile tehnice pot fi modificate de producător fără notificare prealabilă.

## 4. Comanda și încheierea contractului

Comanda se plasează online, prin coșul de cumpărături. După plasare primiți un email de confirmare a înregistrării comenzii. Contractul se consideră încheiat în momentul în care vă confirmăm disponibilitatea și expediem produsele.

Ne rezervăm dreptul de a anula o comandă, cu informarea dumneavoastră și rambursarea integrală a sumelor plătite, în cazul în care produsul nu mai este disponibil la furnizor, prețul afișat este evident eronat (de exemplu din cauza unei erori tehnice) sau datele comenzii sunt incomplete ori incorecte.

## 5. Anularea comenzii

Puteți anula gratuit o comandă până la predarea ei către curier, scriindu-ne la [techstore_firma camp="email"] sau sunând la [techstore_firma camp="phone"]. După expediere, folosiți dreptul de retragere (secțiunea 8). Cazurile, termenele și modul de rambursare sunt descrise în [techstore_link slug="politica-de-anulare" text="Politica de anulare a comenzii"].

## 6. Prețuri și plată

Prețurile sunt afișate în lei și includ TVA. Costul transportului se afișează separat, înainte de finalizarea comenzii. Metodele de plată disponibile sunt descrise în pagina [techstore_link slug="livrare-si-plata" text="Livrare și plată"]. Plățile cu cardul sunt procesate de [techstore_procesator], cu autentificare 3-D Secure; nu vedem și nu stocăm datele cardului. Factura se emite electronic și se transmite pe email.

## 7. Livrarea

Termenele și costurile de livrare sunt detaliate în pagina [techstore_link slug="livrare-si-plata" text="Livrare și plată"]. Termenul exact pentru fiecare produs este afișat pe pagina produsului.

## 8. Dreptul de retragere (retur)

Consumatorii (persoane fizice) au dreptul de a se retrage din contract în termen de 14 zile calendaristice de la primirea produsului, fără a invoca un motiv, conform OUG nr. 34/2014. Vă puteți retrage online, direct de pe site, din pagina [techstore_link slug="retragere-din-contract" text="Retragere din contract"] (butonul „Retrageți-vă din contract aici”), sau prin orice declarație neechivocă trimisă la [techstore_firma camp="return_email"]. Procedura este descrisă în [techstore_link slug="politica-de-retur" text="Politica de retur"].

## 9. Garanția

Produsele beneficiază de garanția legală de conformitate și, după caz, de garanția comercială a producătorului. Detalii în pagina [techstore_link slug="garantie" text="Garanție"].

## 10. Configurații și compatibilitate

Configuratorul de pe site verifică automat compatibilitatea principalelor componente (socket, tip memorie, format placă de bază, putere sursă), pe baza datelor tehnice disponibile. Verificarea are rol de ajutor. Pentru configurații complexe, vă recomandăm să ne contactați înainte de comandă, iar noi verificăm gratuit lista de componente.

## 11. Răspundere

Nu răspundem pentru întârzieri sau imposibilitatea de a ne îndeplini obligațiile din cauze de forță majoră ori din cauza unor terți (de exemplu curierul), în limitele permise de lege. Nu răspundem pentru pierderea datelor de pe dispozitivele clienților. Vă recomandăm să faceți copii de siguranță înainte de orice intervenție sau upgrade.

## 12. Datele personale

Prelucrăm datele personale conform Regulamentului (UE) 2016/679 (GDPR). Detalii în [techstore_link slug="politica-de-confidentialitate" text="Politica de confidențialitate"], în [techstore_link slug="politica-gdpr" text="Politica GDPR"] (drepturile dumneavoastră și cum le exercitați) și în [techstore_link slug="politica-de-cookies" text="Politica de cookies"].

## 13. Soluționarea reclamațiilor

Pentru orice problemă, vă rugăm să ne contactați întâi la [techstore_firma camp="email"] sau la [techstore_firma camp="phone"]. Răspundem în cel mult 30 de zile, de regulă mult mai repede.

Dacă nu ajungem la o soluție, vă puteți adresa Autorității Naționale pentru Protecția Consumatorilor (ANPC), inclusiv prin procedura de Soluționare Alternativă a Litigiilor (SAL), pe platforma https://reclamatiisal.anpc.ro (detalii: https://anpc.ro/sal/).

## 14. Legea aplicabilă

Acești termeni sunt guvernați de legea română. Eventualele litigii se soluționează pe cale amiabilă sau, în caz contrar, de instanțele competente din România.

Ultima actualizare: [techstore_data].
TXT
	);

	$pages['politica-de-confidentialitate'] = array(
		'Politica de confidențialitate',
		<<<'TXT'
Această politică explică ce date personale colectăm, de ce le colectăm, cât timp le păstrăm și ce drepturi aveți, conform Regulamentului (UE) 2016/679 (GDPR). Cum vă exercitați drepturile găsiți în [techstore_link slug="politica-gdpr" text="Politica GDPR"].

## 1. Operatorul de date

[techstore_firma camp="name"], CUI [techstore_firma camp="cui"], cu sediul în [techstore_firma camp="address"]. Pentru orice întrebare legată de datele personale ne puteți scrie la [techstore_firma camp="email"].

## 2. Ce date colectăm

- Date de identificare și contact: nume, prenume, telefon, email.
- Adresa de livrare și de facturare. Pentru persoane juridice: denumirea firmei și CUI-ul.
- Datele comenzilor: produse, valori, istoric.
- Date tehnice: adresa IP, tipul de browser, paginile vizitate (prin cookie-uri, doar cu acordul dumneavoastră pentru cele care nu sunt strict necesare).
- Mesajele trimise prin email, formular de contact sau WhatsApp.

Nu colectăm și nu stocăm datele cardului bancar. Plățile cu cardul sunt procesate direct de [techstore_procesator].

## 3. De ce folosim datele și pe ce temei

- Procesarea și livrarea comenzilor (executarea contractului).
- Emiterea facturilor și păstrarea evidențelor contabile (obligație legală).
- Gestionarea retururilor, garanțiilor și reclamațiilor (executarea contractului și obligație legală).
- Răspunsul la întrebări și consultanță tehnică (interes legitim sau, după caz, măsuri precontractuale).
- Prevenirea fraudelor și securitatea site-ului (interes legitim).
- Newsletter și oferte, doar dacă v-ați abonat (consimțământ, pe care îl puteți retrage oricând).
- Statistici și publicitate prin cookie-uri, doar cu acordul dumneavoastră (consimțământ).

## 4. Cui transmitem datele

Transmitem doar datele strict necesare, către:

- firmele de curierat, pentru livrare;
- distribuitorii și furnizorii parteneri, pentru produsele livrate direct din stocul lor (numele, adresa și telefonul de livrare);
- procesatorul plăților cu cardul ([techstore_procesator]), pentru plățile online;
- furnizorii de servicii de facturare, contabilitate, găzduire web și email;
- autoritățile publice, atunci când legea ne obligă.

Nu vindem datele dumneavoastră. Dacă unii furnizori de servicii prelucrează date în afara Spațiului Economic European, ne asigurăm că există garanțiile prevăzute de GDPR.

## 5. Cât timp păstrăm datele

- Documentele contabile (facturi): 5 ani de la închiderea exercițiului financiar, conform legii contabilității.
- Datele comenzilor, retururilor și garanțiilor: pe durata garanției și a termenelor legale de prescripție.
- Contul de client: până la ștergerea lui la cererea dumneavoastră.
- Newsletter: până la dezabonare.
- Mesajele trimise prin formularul de contact: cel mult 12 luni, apoi se șterg automat.
- Cookie-uri: conform [techstore_link slug="politica-de-cookies" text="Politicii de cookies"].

## 6. Drepturile dumneavoastră

Aveți dreptul de acces, de rectificare, de ștergere („dreptul de a fi uitat”), de restricționare a prelucrării, la portabilitatea datelor, de opoziție și de retragere a consimțământului. Ne puteți scrie la [techstore_firma camp="email"] și vă răspundem în cel mult o lună.

Aveți dreptul să depuneți o plângere la Autoritatea Națională de Supraveghere a Prelucrării Datelor cu Caracter Personal (ANSPDCP), www.dataprotection.ro.

## 7. Securitate

Folosim conexiune criptată (HTTPS), acces restricționat la date și furnizori de încredere. Niciun sistem nu este însă complet sigur, așa că vă recomandăm să folosiți o parolă unică pentru contul de client.

## 8. Modificări

Putem actualiza această politică. Versiunea curentă este întotdeauna publicată pe această pagină.

Ultima actualizare: [techstore_data].
TXT
	);

	$pages['politica-gdpr'] = array(
		'Politica GDPR',
		<<<'TXT'
Această pagină explică, pe scurt, cum respectăm Regulamentul (UE) 2016/679 privind protecția datelor (GDPR), ce drepturi aveți și cum le puteți exercita. Ce date colectăm, de ce și cât timp le păstrăm găsiți în detaliu în [techstore_link slug="politica-de-confidentialitate" text="Politica de confidențialitate"], iar despre cookie-uri în [techstore_link slug="politica-de-cookies" text="Politica de cookies"].

## 1. Operatorul de date

[techstore_firma camp="name"], CUI [techstore_firma camp="cui"], [techstore_firma camp="address"]. Pentru orice întrebare sau cerere legată de datele personale: [techstore_firma camp="email"], telefon [techstore_firma camp="phone"].

## 2. Principiile pe care le respectăm

- Legalitate și transparență: prelucrăm date doar pe un temei legal și vă spunem ce facem cu ele.
- Limitarea scopului: folosim datele doar pentru scopurile pentru care le-am colectat.
- Minimizarea datelor: cerem doar datele necesare (de exemplu pentru livrare și facturare).
- Exactitate: corectăm datele greșite imediat ce aflăm.
- Stocare limitată: păstrăm datele doar cât este nevoie sau cât cere legea.
- Integritate și confidențialitate: protejăm datele împotriva accesului neautorizat și a pierderii.

## 3. Drepturile dumneavoastră

- Dreptul de acces (art. 15): aflați ce date avem despre dumneavoastră și primiți o copie.
- Dreptul la rectificare (art. 16): corectăm datele inexacte sau incomplete.
- Dreptul la ștergere (art. 17): ștergem datele când nu mai sunt necesare, cu excepția celor pe care legea ne obligă să le păstrăm (de exemplu facturile).
- Dreptul la restricționarea prelucrării (art. 18).
- Dreptul la portabilitate (art. 20): primiți datele într-un format electronic folosit în mod obișnuit.
- Dreptul de opoziție (art. 21), inclusiv față de marketingul direct, oricând.
- Dreptul de a vă retrage consimțământul (art. 7), fără să fie afectată prelucrarea făcută înainte.
- Dreptul de a nu face obiectul unei decizii bazate exclusiv pe prelucrarea automată (art. 22). Nu luăm astfel de decizii.

## 4. Cum vă exercitați drepturile

Trimiteți o cerere la [techstore_firma camp="email"] (de preferință cu subiectul „Cerere GDPR”) sau prin [techstore_link slug="contact" text="formularul de contact"]. Vă putem cere informații suplimentare pentru a vă confirma identitatea. Răspundem gratuit, în cel mult o lună; în cazuri complexe termenul se poate prelungi cu încă două luni, cu informarea dumneavoastră. Datele din contul de client le puteți modifica oricând și singur, din Contul meu.

## 5. Securitatea datelor

Site-ul folosește conexiune criptată (HTTPS). Accesul la date este limitat la persoanele care au nevoie de ele, iar datele cardului nu ajung la noi (plata cu cardul este procesată de [techstore_procesator]). Dacă apare o încălcare a securității datelor, o notificăm Autorității de supraveghere în cel mult 72 de ore și vă anunțăm direct dacă există un risc ridicat pentru drepturile dumneavoastră.

## 6. Destinatari și transferuri

Transmitem datele doar partenerilor necesari (curieri, procesatorul de plăți, furnizori de servicii IT și contabilitate), enumerați în [techstore_link slug="politica-de-confidentialitate" text="Politica de confidențialitate"]. Dacă un furnizor prelucrează date în afara Spațiului Economic European, ne asigurăm că există garanțiile cerute de GDPR.

## 7. Plângeri

Dacă considerați că drepturile v-au fost încălcate, vă rugăm să ne scrieți întâi, ca să putem remedia. Aveți oricând dreptul să depuneți o plângere la Autoritatea Națională de Supraveghere a Prelucrării Datelor cu Caracter Personal (ANSPDCP), B-dul G-ral. Gheorghe Magheru nr. 28-30, sector 1, București, www.dataprotection.ro.

Ultima actualizare: [techstore_data].
TXT
	);

	$pages['politica-de-retur'] = array(
		'Politica de retur',
		<<<'TXT'
Dacă v-ați răzgândit sau produsul nu este ce vă așteptați, îl puteți returna în 14 zile calendaristice de la primire, fără să invocați un motiv, conform OUG nr. 34/2014. Dreptul se aplică persoanelor fizice (consumatori).

## Cum returnați un produs

- Anunțați-ne în termen de 14 zile de la primirea coletului. Cel mai simplu: online, din pagina [techstore_link slug="retragere-din-contract" text="Retragere din contract"], cu butonul „Retrageți-vă din contract aici”; primiți imediat pe email confirmarea de primire. Ne puteți scrie și la [techstore_firma camp="return_email"] sau suna la [techstore_firma camp="phone"], precizând numărul comenzii și produsul returnat.
- Trimiteți produsul în cel mult 14 zile de la notificare, la adresa: [techstore_firma camp="return_address"].
- Produsul trebuie să fie complet (accesorii, manuale, cabluri), de preferință în ambalajul original, bine protejat pentru transport.

## Costuri și rambursare

Costul transportului pentru retur este suportat de client, dacă nu se precizează altfel în ofertă. Rambursăm contravaloarea produsului și costul livrării inițiale standard în cel mult 14 zile de la data la care ne-ați anunțat retragerea. Putem amâna rambursarea până primim produsul sau până ne trimiteți dovada expedierii lui. Rambursarea se face prin aceeași metodă de plată, dacă nu stabilim altfel.

Răspundeți doar pentru diminuarea valorii produsului cauzată de o manipulare care depășește ceea ce este necesar pentru a-i verifica natura, caracteristicile și funcționarea (de exemplu urme de montaj, zgârieturi, piese lipsă).

## Excepții

Conform art. 16 din OUG nr. 34/2014, dreptul de retragere nu se aplică, printre altele, pentru:

- produse realizate după specificațiile clientului sau personalizate în mod clar (de exemplu sisteme asamblate și configurate la cerere);
- software, licențe sau jocuri livrate sigilate și desigilate după livrare;
- conținut digital livrat online, dacă furnizarea a început cu acordul expres al clientului.

## Produse defecte

Dacă produsul a sosit defect sau deteriorat, anunțați-ne cât mai repede. Acesta nu este un retur obișnuit, ci intră la garanție, iar costurile sunt suportate de noi. Detalii în pagina [techstore_link slug="garantie" text="Garanție"].

## Formular de retragere (opțional)

Modelul de mai jos (anexa la OUG nr. 34/2014) poate fi trimis pe email sau prin poștă. Nu este obligatoriu: formularul online din pagina [techstore_link slug="retragere-din-contract" text="Retragere din contract"] are același efect.

Către [techstore_firma camp="name"], [techstore_firma camp="return_address"], [techstore_firma camp="return_email"]:

Vă informez prin prezenta despre retragerea mea din contractul de vânzare a următoarelor produse: ………… Comandate la data de ………… / primite la data de ………… Numele consumatorului: ………… Adresa consumatorului: ………… Data: ………… Semnătura (doar dacă formularul este trimis pe hârtie).
TXT
	);

	$pages['retragere-din-contract'] = array(
		'Retragere din contract',
		<<<'TXT'
Conform OUG nr. 34/2014 (art. 11¹), vă puteți retrage online, direct de aici, din contractul încheiat pe [techstore_firma camp="site"], în termen de 14 zile calendaristice de la primirea produselor, fără să invocați un motiv. Apăsați „Retrageți-vă din contract aici”, completați datele și apăsați „Confirmați retragerea”. Primiți imediat pe email o confirmare de primire, cu conținutul declarației, data și ora.

[techstore_retragere]

## Ce urmează

- Vă contactăm cu instrucțiunile de returnare.
- Trimiteți produsele în cel mult 14 zile de la declarație, la adresa: [techstore_firma camp="return_address"].
- Rambursăm sumele plătite, inclusiv costul livrării inițiale standard, în cel mult 14 zile de la primirea declarației. Putem amâna rambursarea până primim produsele sau dovada expedierii lor.

Termenul de retragere este respectat dacă trimiteți declarația înainte de expirarea lui. Vă puteți retrage și prin orice altă declarație neechivocă trimisă la [techstore_firma camp="return_email"]. Costuri, excepții și detalii: [techstore_link slug="politica-de-retur" text="Politica de retur"].
TXT
	);

	$pages['politica-de-anulare'] = array(
		'Politica de anulare a comenzii',
		<<<'TXT'
Această politică explică cum se poate anula o comandă plasată pe [techstore_firma camp="site"] și cum se rambursează sumele plătite.

## Anularea de către client, înainte de expediere

- Puteți anula gratuit orice comandă până la predarea ei către curier.
- Scrieți-ne la [techstore_firma camp="return_email"] sau sunați la [techstore_firma camp="phone"], cu numărul comenzii. Vă confirmăm anularea pe email.
- Sistemele asamblate și configurate la cerere pot fi anulate gratuit până la începerea asamblării. După aceea vă contactăm pentru a găsi împreună o soluție.

## După expediere

Dacă comanda a fost deja predată curierului, nu o mai putem opri. Vă puteți exercita dreptul de retragere în 14 zile de la primire, online, din pagina [techstore_link slug="retragere-din-contract" text="Retragere din contract"], conform [techstore_link slug="politica-de-retur" text="Politicii de retur"].

## Anularea de către noi

Putem anula o comandă, cu informarea dumneavoastră și rambursarea integrală a sumelor plătite, dacă:

- produsul nu mai este disponibil, nici la noi, nici la furnizor;
- prețul afișat este evident eronat (de exemplu din cauza unei erori tehnice);
- datele comenzii sunt incomplete, incorecte sau nu pot fi confirmate;
- plata online a fost respinsă sau nu a fost confirmată.

## Comenzi neplătite

O comandă cu plata online nefinalizată rămâne în așteptarea plății și poate fi anulată automat dacă plata nu se confirmă. Nu se percepe nicio sumă.

## Rambursarea

- Plată cu cardul: rambursăm integral, pe același card, prin [techstore_procesator], în cel mult 14 zile de la anulare. Data la care suma apare în cont depinde de banca emitentă a cardului.
- Ordin de plată: rambursăm în contul din care s-a făcut plata, în cel mult 14 zile.
- Ramburs la curier: dacă nu ați plătit nimic, nu este nimic de rambursat.

Întrebări: [techstore_firma camp="return_email"], [techstore_firma camp="phone"]. Program: [techstore_firma camp="hours"].
TXT
	);

	$pages['livrare-si-plata'] = array(
		'Livrare și plată',
		<<<'TXT'
## Livrare

Livrăm prin curier rapid în toată România. Costul transportului este calculat automat în coș, înainte de finalizarea comenzii. [techstore_prag_livrare]

## Termene de livrare

- Produse „În stoc” (depozitul nostru): de regulă 24–48 de ore lucrătoare de la confirmarea comenzii.
- Produse „Stoc furnizor”: de regulă 2–5 zile lucrătoare, în funcție de partener.
- Termenul exact este afișat pe pagina fiecărui produs. Dacă o comandă conține produse cu termene diferite, vă contactăm pentru a stabili dacă doriți livrare împreună sau separată.

Comenzile plasate în weekend sau în zilele libere legale se procesează în prima zi lucrătoare.

## La primirea coletului

Verificați coletul în prezența curierului. Dacă ambalajul este deteriorat, cereți întocmirea unui proces-verbal de constatare și anunțați-ne în aceeași zi, cu poze, ca să putem rezolva rapid.

## Metode de plată

- Card bancar online (Visa, Mastercard), prin [techstore_procesator], cu autentificare 3-D Secure. Nu vedem și nu stocăm datele cardului.
- Ramburs, la curier (numerar sau card, dacă oferă curierul).
- Ordin de plată (transfer bancar), pe baza facturii proforma, util pentru firme.
- Plata în rate, dacă opțiunea este afișată la finalizarea comenzii.

## Factura

Factura se emite electronic (inclusiv prin sistemul național e-Factura, unde este obligatoriu) și se trimite pe email. O găsiți și în contul de client.

Program: [techstore_firma camp="hours"]. Întrebări: [techstore_firma camp="phone"], [techstore_firma camp="email"].
TXT
	);

	$pages['garantie'] = array(
		'Garanție',
		<<<'TXT'
Toate produsele vândute sunt noi și sunt însoțite de factură, care ține loc și de certificat de garanție, dacă producătorul nu oferă un certificat separat.

## Garanția legală de conformitate (persoane fizice)

Conform OUG nr. 140/2021, răspundem pentru orice lipsă de conformitate care apare în termen de 2 ani de la livrarea produsului. Dacă produsul nu este conform, aveți dreptul ca el să fie adus în conformitate (prin reparare sau înlocuire), gratuit, într-o perioadă rezonabilă de cel mult 15 zile calendaristice de la momentul în care ne-ați informat, cu excepția cazurilor justificate (de exemplu un service autorizat al producătorului). În anumite situații prevăzute de lege, puteți cere reducerea prețului sau încetarea contractului.

## Garanția pentru firme (persoane juridice)

Produsele cumpărate de persoane juridice beneficiază de garanția comercială oferită de producător sau distribuitor, de regulă 12 luni, dacă nu este specificat altfel pe pagina produsului sau pe factură.

## Cum trimiteți un produs în garanție

- Scrieți-ne la [techstore_firma camp="email"] cu numărul comenzii, produsul și o descriere a problemei (poze sau video, dacă se poate).
- Vă trimitem instrucțiunile de expediere. Pentru produsele în garanție, transportul este gratuit pentru persoanele fizice.
- Produsul este verificat de noi sau de service-ul autorizat. Vă ținem la curent cu statusul și vă anunțăm rezultatul.

## Ce nu acoperă garanția

- Defectele produse prin utilizare necorespunzătoare, șocuri mecanice, lichide, supratensiuni sau montaj greșit.
- Intervențiile neautorizate, modificările (de exemplu firmware neoficial sau overclock extrem, acolo unde producătorul exclude acest lucru) și sigiliile de garanție deteriorate.
- Uzura normală a consumabilelor.
- Datele stocate pe produs. Faceți copii de siguranță înainte de a trimite un produs în service.

Produsele „Stoc furnizor” au aceeași garanție. Ne ocupăm noi de relația cu distribuitorul, iar dumneavoastră aveți un singur punct de contact.
TXT
	);

	$pages['politica-de-cookies'] = array(
		'Politica de cookies',
		<<<'TXT'
Această pagină explică ce sunt cookie-urile, cum le folosim pe [techstore_firma camp="site"] și cum le puteți controla.

## Ce sunt cookie-urile

Cookie-urile sunt fișiere text mici, salvate de browser pe dispozitivul dumneavoastră. Ele ajută site-ul să funcționeze (de exemplu să rețină produsele din coș) și, cu acordul dumneavoastră, ne ajută să înțelegem cum este folosit site-ul.

## Ce tipuri folosim

- Strict necesare: coșul de cumpărături, autentificarea, securitatea, preferința pentru cookie-uri. Nu pot fi dezactivate, pentru că site-ul nu ar funcționa fără ele.
- Preferințe: rețin alegeri precum produsele comparate sau lista de dorințe.
- Statistici: ne arată, anonim sau agregat, ce pagini sunt vizitate (de exemplu Google Analytics). Doar cu acordul dumneavoastră.
- Marketing: permit afișarea de reclame relevante (de exemplu Google Ads, Meta). Doar cu acordul dumneavoastră.

## Lista cookie-urilor

[techstore_cookie_list]

## Cum vă controlați acordul

La prima vizită vă cerem acordul prin bannerul de cookie-uri. Vă puteți schimba oricând opțiunea din butonul de setări cookie-uri afișat pe site. Puteți șterge sau bloca cookie-urile și din setările browserului, însă unele funcții (de exemplu coșul) pot să nu mai funcționeze.

## Contact

Pentru întrebări despre cookie-uri și datele personale: [techstore_firma camp="email"]. Detalii despre prelucrarea datelor găsiți în [techstore_link slug="politica-de-confidentialitate" text="Politica de confidențialitate"].

Ultima actualizare: [techstore_data].
TXT
	);

	$pages['despre-noi'] = array(
		'Despre noi',
		<<<'TXT'
Suntem o echipă pasionată de hardware, cu experiență în service și în configurarea de sisteme pentru gaming, birou și workstation.

## Ce facem

- Vindem componente PC, periferice și sisteme gata configurate.
- Verificăm gratuit compatibilitatea componentelor înainte de livrare.
- Asamblăm și testăm sisteme la cerere.
- Oferim consultanță tehnică înainte și după cumpărare.

## De ce să cumpărați de la noi

Produse noi, cu factură și garanție. Termene de livrare afișate clar pentru fiecare produs. Un singur punct de contact pentru garanție, chiar și pentru produsele livrate de partenerii noștri. Și oameni care se pricep, la telefon: [techstore_firma camp="phone"].

[techstore_firma camp="name"] · CUI [techstore_firma camp="cui"] · [techstore_firma camp="address"]
TXT
	);

	return $pages;
}

/**
 * Transformă formatul simplu în blocuri Gutenberg.
 *
 * @param string $text Textul.
 * @return string Markup de blocuri.
 */
function techstore_legal_to_blocks( $text ) {
	$out    = array( '<!-- wp:paragraph {"className":"ts-legal-note"} --><p class="ts-legal-note">Text de început generat de tema Tech Store. Verificați-l cu un jurist și adaptați-l la modul real de lucru al firmei. <span hidden>' . TECHSTORE_LEGAL_MARKER . '</span></p><!-- /wp:paragraph -->' );
	$chunks = preg_split( "/\n\s*\n/", trim( $text ) );

	foreach ( $chunks as $chunk ) {
		$chunk = trim( $chunk );
		if ( str_starts_with( $chunk, '## ' ) ) {
			$out[] = '<!-- wp:heading --><h2 class="wp-block-heading">' . esc_html( substr( $chunk, 3 ) ) . '</h2><!-- /wp:heading -->';
		} elseif ( str_starts_with( $chunk, '- ' ) ) {
			$items = array();
			foreach ( preg_split( "/\n/", $chunk ) as $line ) {
				$line    = trim( preg_replace( '/^- /', '', $line ) );
				$items[] = '<!-- wp:list-item --><li>' . techstore_legal_inline( $line ) . '</li><!-- /wp:list-item -->';
			}
			$out[] = '<!-- wp:list --><ul class="wp-block-list">' . implode( '', $items ) . '</ul><!-- /wp:list -->';
		} elseif ( preg_match( '/^\[techstore_(cookie_list|retragere)\]$/', $chunk ) ) {
			$out[] = '<!-- wp:shortcode -->' . $chunk . '<!-- /wp:shortcode -->';
		} else {
			$out[] = '<!-- wp:paragraph --><p>' . techstore_legal_inline( preg_replace( '/\s*\n\s*/', ' ', $chunk ) ) . '</p><!-- /wp:paragraph -->';
		}
	}
	return implode( "\n\n", $out );
}

/**
 * Text dintr-un paragraf: escapat, cu link-uri automate pentru adrese web;
 * shortcode-urile rămân neatinse.
 *
 * @param string $text Text.
 * @return string
 */
function techstore_legal_inline( $text ) {
	$parts = preg_split( '/(\[[^\]]+\])/', $text, -1, PREG_SPLIT_DELIM_CAPTURE );
	$html  = '';
	foreach ( $parts as $part ) {
		if ( preg_match( '/^\[techstore_[a-z_]+/', $part ) ) {
			$html .= $part;
			continue;
		}
		$escaped = esc_html( $part );
		$html   .= preg_replace_callback(
			'#\b(https?://[^\s,()]+?|www\.[a-z0-9.-]+\.[a-z]{2,})(?=[\s,)]|\.?$|\.\s)#i',
			function ( $m ) {
				$url = str_starts_with( $m[1], 'http' ) ? $m[1] : 'https://' . $m[1];
				return '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . $m[1] . '</a>';
			},
			$escaped
		);
	}
	return $html;
}

/* -------------------------------------------------------------------------
 * Shortcode-uri folosite în paginile legale (și oriunde altundeva)
 * ---------------------------------------------------------------------- */

add_shortcode( 'techstore_firma', 'techstore_shortcode_company' );
/**
 * [techstore_firma camp="name|cui|reg|address|return_address|hours|phone|email|return_email|site"]
 *
 * @param array $atts Atribute.
 * @return string
 */
function techstore_shortcode_company( $atts ) {
	$atts  = shortcode_atts( array( 'camp' => 'name' ), $atts );
	$field = sanitize_key( $atts['camp'] );

	$labels = array(
		'name'           => __( 'denumirea firmei', 'techstore' ),
		'cui'            => __( 'CUI', 'techstore' ),
		'reg'            => __( 'nr. Reg. Com.', 'techstore' ),
		'address'        => __( 'sediul social', 'techstore' ),
		'return_address' => __( 'adresa pentru retururi', 'techstore' ),
		'hours'          => __( 'programul', 'techstore' ),
		'phone'          => __( 'telefonul', 'techstore' ),
		'email'          => __( 'emailul', 'techstore' ),
		'return_email'   => __( 'emailul pentru retururi', 'techstore' ),
	);

	switch ( $field ) {
		case 'site':
			return esc_html( wp_parse_url( home_url(), PHP_URL_HOST ) );
		case 'phone':
			$value = (string) techstore_opt( 'phone' );
			return $value ? '<a href="' . esc_url( techstore_tel_url( $value ) ) . '">' . esc_html( $value ) . '</a>' : techstore_missing( $labels['phone'], 'general' );
		case 'return_email':
			// Retur, retragere și anulare: adresa din Tech Store → NETOPIA și ANPC, altfel emailul de contact.
			$value = (string) techstore_opt( 'withdraw_email' );
			$value = is_email( $value ) ? $value : (string) techstore_opt( 'email' );
			return $value ? '<a href="' . esc_url( 'mailto:' . $value ) . '">' . esc_html( $value ) . '</a>' : techstore_missing( $labels['return_email'], 'compliance' );
		case 'email':
			$value = (string) techstore_opt( 'email' );
			return $value ? '<a href="' . esc_url( 'mailto:' . $value ) . '">' . esc_html( $value ) . '</a>' : techstore_missing( $labels['email'], 'general' );
		case 'return_address':
			$value = (string) techstore_opt( 'company_return_addr' );
			$value = $value ? $value : (string) techstore_opt( 'company_address' );
			break;
		default:
			$map   = array( 'name' => 'company_name', 'cui' => 'company_cui', 'reg' => 'company_reg', 'address' => 'company_address', 'hours' => 'company_hours' );
			$value = isset( $map[ $field ] ) ? (string) techstore_opt( $map[ $field ] ) : '';
	}
	return '' !== $value ? esc_html( $value ) : techstore_missing( $labels[ $field ] ?? $field, 'company' );
}

/**
 * Text vizibil pentru o dată care lipsește (ca să nu treacă neobservată).
 *
 * @param string $label Ce lipsește.
 * @param string $tab   Tabul din setări unde se completează.
 * @return string
 */
function techstore_missing( $label, $tab ) {
	/* translators: %s: ce lipsește */
	$text = sprintf( __( '[completați %s]', 'techstore' ), $label );
	if ( current_user_can( 'manage_options' ) ) {
		return '<a class="ts-missing" href="' . esc_url( admin_url( 'admin.php?page=techstore&tab=' . $tab ) ) . '">' . esc_html( $text ) . '</a>';
	}
	return '<span class="ts-missing">' . esc_html( $text ) . '</span>';
}

add_shortcode( 'techstore_link', 'techstore_shortcode_link' );
/**
 * [techstore_link slug="politica-de-retur" text="Politica de retur"] – link către o pagină după slug.
 *
 * @param array $atts Atribute.
 * @return string
 */
function techstore_shortcode_link( $atts ) {
	$atts = shortcode_atts( array( 'slug' => '', 'text' => '' ), $atts );
	$page = get_page_by_path( sanitize_title( $atts['slug'] ) );
	$text = $atts['text'] ? $atts['text'] : ( $page ? get_the_title( $page ) : $atts['slug'] );
	if ( ! $page || 'publish' !== $page->post_status ) {
		return esc_html( $text );
	}
	return '<a href="' . esc_url( get_permalink( $page ) ) . '">' . esc_html( $text ) . '</a>';
}

add_shortcode( 'techstore_data', 'techstore_shortcode_date' );
/**
 * [techstore_data] – data ultimei modificări a paginii curente.
 *
 * @return string
 */
function techstore_shortcode_date() {
	return esc_html( get_the_modified_date( 'j F Y' ) );
}

add_shortcode( 'techstore_prag_livrare', 'techstore_shortcode_free_shipping' );
/**
 * [techstore_prag_livrare] – propoziție cu pragul de livrare gratuită, dacă e setat.
 *
 * @return string
 */
function techstore_shortcode_free_shipping() {
	$min = (float) techstore_opt( 'free_shipping_min' );
	if ( $min <= 0 || ! function_exists( 'wc_price' ) ) {
		return '';
	}
	/* translators: %s: suma */
	return sprintf( esc_html__( 'Pentru comenzile de peste %s, livrarea este gratuită.', 'techstore' ), wp_kses_post( wc_price( $min ) ) );
}

add_shortcode( 'techstore_cookie_list', 'techstore_shortcode_cookie_list' );
/**
 * [techstore_cookie_list] – lista generată de Complianz, dacă e activ; altfel un text general.
 *
 * @return string
 */
function techstore_shortcode_cookie_list() {
	if ( shortcode_exists( 'cmplz-cookies' ) ) {
		return do_shortcode( '[cmplz-cookies]' );
	}
	if ( shortcode_exists( 'cmplz-document' ) ) {
		return do_shortcode( '[cmplz-document type="cookie-statement" region="eu"]' );
	}
	return '<p>' . esc_html__( 'Lista detaliată a cookie-urilor (nume, scop, durată) este afișată în bannerul de cookie-uri, la „Preferințe”.', 'techstore' ) . '</p>';
}

add_shortcode( 'techstore_procesator', 'techstore_shortcode_processor' );
/**
 * [techstore_procesator] – numele procesatorului plăților cu cardul (Tech Store → NETOPIA și ANPC).
 *
 * @return string
 */
function techstore_shortcode_processor() {
	$name = trim( (string) techstore_opt( 'card_processor' ) );
	return '' !== $name ? esc_html( $name ) : esc_html__( 'procesatorul de plăți', 'techstore' );
}

add_filter( 'the_content', 'techstore_legal_hide_note', 8 );
add_filter( 'woocommerce_format_content', 'techstore_legal_hide_note', 99 ); // Termenii afișați în pagina de finalizare a comenzii.
/**
 * Nota „Text de început generat de tema…” nu se afișează niciodată pe site (v3.3.0; înainte depindea
 * de o bifă). Rămâne doar în conținutul salvat, ca reamintire în editor, împreună cu marcajul,
 * deci tema poate actualiza în continuare paginile needitate.
 *
 * @param string $content Conținutul (blocuri sau HTML deja randat).
 * @return string
 */
function techstore_legal_hide_note( $content ) {
	if ( ! is_string( $content ) || false === strpos( $content, 'ts-legal-note' ) ) {
		return $content;
	}
	$content = (string) preg_replace( '#<!-- wp:paragraph \{"className":"ts-legal-note"\} -->.*?<!-- /wp:paragraph -->\s*#s', '', $content );
	return (string) preg_replace( '#<p[^>]*\bts-legal-note\b[^>]*>.*?</p>\s*#s', '', $content );
}
