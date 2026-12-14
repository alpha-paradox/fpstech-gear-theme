<?php
/**
 * Jogi oldalak: magyar sablonok.
 *
 * Ugyanaz a szerkezet és ugyanazok a shortcode-ok, mint a román sablonokban (inc/legal-content.php):
 * üres sorral elválasztott blokkok; "## " = címsor; "- " = listaelem.
 * Általános kiinduló szövegek egy romániai webáruházhoz; használat előtt jogásszal ellenőriztetendők.
 *
 * @package techstore
 */

defined( 'ABSPATH' ) || exit;

return array(

	'termeni-si-conditii' => array(
		'Általános szerződési feltételek',
		<<<'TXT'
Jelen általános szerződési feltételek a [techstore_firma camp="site"] oldalon leadott minden rendelésre vonatkoznak. A rendelés leadásával megerősíti, hogy elolvasta és elfogadja azokat.

## 1. Kik vagyunk

- Cégnév: [techstore_firma camp="name"]
- Adószám (CUI): [techstore_firma camp="cui"]
- Cégjegyzékszám: [techstore_firma camp="reg"]
- Székhely: [techstore_firma camp="address"]
- Telefon: [techstore_firma camp="phone"]
- E-mail: [techstore_firma camp="email"]
- Nyitvatartás: [techstore_firma camp="hours"]

A termékek eladója és a számla kiállítója: [techstore_firma camp="name"], adószám (CUI): [techstore_firma camp="cui"]. Az adásvételi szerződés Ön és a(z) [techstore_firma camp="name"] között jön létre.

## 2. Szerepünk az értékesítésben

Kereskedőként (közvetlen eladóként) járunk el: a termékeket saját nevünkben és saját számlánkra értékesítjük, mi állítjuk ki a számlát, és mi felelünk Ön felé a rendelésért, a szállításért, a visszaküldésért és a garanciáért. Nem vagyunk piactér (marketplace), közvetítő, ügynök vagy más cégek nevében értékesítő forgalmazó.

A „Beszállítói készlet” jelölésű termékeket partner forgalmazóink nekünk szállítják, vagy a nevünkben közvetlenül Önnek is feladhatják. Az eladó ebben az esetben is mi vagyunk, és a számlát is mi állítjuk ki.

## 3. A termékek

PC-alkatrészeket, perifériákat és informatikai termékeket árusítunk, saját készletből vagy partnereink (hivatalos forgalmazók) készletéből. Minden termék oldalán feltüntetjük az elérhetőséget: „Raktáron” (a termék a raktárunkban van) vagy „Beszállítói készlet” (a terméket partnereink szállítják, hosszabb, az oldalon feltüntetett szállítási határidővel).

A képek és a leírások tájékoztató jellegűek, és nagyrészt a gyártóktól és a forgalmazóktól származnak. Előfordulhatnak kisebb eltérések a csomagolásban vagy a megjelenésben, a működést érintő hatás nélkül. A műszaki adatokat a gyártó előzetes értesítés nélkül módosíthatja.

## 4. A rendelés és a szerződés megkötése

A rendelést online, a kosáron keresztül adhatja le. A leadás után e-mailben visszaigazoljuk a rendelés rögzítését. A szerződés abban a pillanatban jön létre, amikor visszaigazoljuk a készletet és feladjuk a termékeket.

Fenntartjuk a jogot a rendelés törlésére – Önt tájékoztatva és a kifizetett összegeket teljes egészében visszatérítve –, ha a termék már nem elérhető a beszállítónál, a feltüntetett ár nyilvánvalóan hibás (például technikai hiba miatt), vagy a rendelés adatai hiányosak vagy helytelenek.

## 5. A rendelés lemondása

A rendelést díjmentesen lemondhatja, amíg át nem adtuk a futárnak: írjon a [techstore_firma camp="email"] címre, vagy hívja a [techstore_firma camp="phone"] számot. A feladás után az elállási jogot gyakorolhatja (8. pont). Az eseteket, határidőket és a visszatérítés módját a [techstore_link slug="politica-de-anulare" text="Rendeléslemondási szabályzat"] ismerteti.

## 6. Árak és fizetés

Az árak lejben (RON) szerepelnek, és tartalmazzák az áfát. A szállítási költséget külön tüntetjük fel, a rendelés véglegesítése előtt. Az elérhető fizetési módokat a [techstore_link slug="livrare-si-plata" text="Szállítás és fizetés"] oldalon ismertetjük. A kártyás fizetéseket a(z) [techstore_procesator] dolgozza fel, 3-D Secure hitelesítéssel; a kártya adatait nem látjuk és nem tároljuk. A számlát elektronikusan állítjuk ki, és e-mailben küldjük el.

## 7. Szállítás

A szállítási határidőket és költségeket a [techstore_link slug="livrare-si-plata" text="Szállítás és fizetés"] oldalon részletezzük. Az egyes termékek pontos szállítási határideje a termék oldalán látható.

## 8. Elállási jog (visszaküldés)

A fogyasztók (magánszemélyek) a termék átvételétől számított 14 naptári napon belül indoklás nélkül elállhatnak a szerződéstől, a 34/2014. sz. sürgősségi kormányrendelet (OUG) értelmében. Online, közvetlenül a weboldalon is elállhat a [techstore_link slug="retragere-din-contract" text="Elállás a szerződéstől"] oldalon (a „Itt állhat el a szerződéstől” gombbal), vagy a [techstore_firma camp="return_email"] címre küldött bármilyen egyértelmű nyilatkozattal. Az eljárást a [techstore_link slug="politica-de-retur" text="Visszaküldési szabályzat"] ismerteti.

## 9. Garancia

A termékekre a jogszabályi megfelelőségi garancia, illetve adott esetben a gyártó kereskedelmi garanciája vonatkozik. Részletek a [techstore_link slug="garantie" text="Garancia"] oldalon.

## 10. Konfigurációk és kompatibilitás

Az oldalon található konfigurátor a rendelkezésre álló műszaki adatok alapján automatikusan ellenőrzi a fő alkatrészek kompatibilitását (foglalat, memóriatípus, alaplap-formátum, tápegység teljesítménye). Az ellenőrzés segítség jellegű. Összetett konfigurációk esetén javasoljuk, hogy a rendelés előtt keressen meg minket, és az alkatrészlistát díjmentesen ellenőrizzük.

## 11. Felelősség

Nem vállalunk felelősséget a vis maior vagy harmadik felek (például a futár) okozta késedelemért, illetve a kötelezettségeink teljesítésének lehetetlenné válásáért, a jogszabály által megengedett keretek között. Nem vállalunk felelősséget az ügyfelek eszközein tárolt adatok elvesztéséért. Javasoljuk, hogy bármilyen beavatkozás vagy frissítés előtt készítsen biztonsági másolatot.

## 12. Személyes adatok

A személyes adatokat az (EU) 2016/679 rendelet (GDPR) szerint kezeljük. Részletek az [techstore_link slug="politica-de-confidentialitate" text="Adatvédelmi tájékoztatóban"], a [techstore_link slug="politica-gdpr" text="GDPR-szabályzatban"] (az Ön jogai és gyakorlásuk módja) és a [techstore_link slug="politica-de-cookies" text="Süti-szabályzatban"].

## 13. Panaszok kezelése

Bármilyen probléma esetén kérjük, először a [techstore_firma camp="email"] címen vagy a [techstore_firma camp="phone"] telefonszámon keressen meg minket. Legfeljebb 30 napon belül válaszolunk, általában jóval hamarabb.

Ha nem jutunk megoldásra, fordulhat az Országos Fogyasztóvédelmi Hatósághoz (ANPC), beleértve az Alternatív Vitarendezési (SAL) eljárást is, a https://reclamatiisal.anpc.ro platformon (részletek: https://anpc.ro/sal/).

## 14. Irányadó jog

Jelen feltételekre a román jog az irányadó. Az esetleges vitákat békés úton, ennek hiányában a romániai illetékes bíróságok rendezik.

Utolsó frissítés: [techstore_data].
TXT
	),

	'politica-de-confidentialitate' => array(
		'Adatvédelmi tájékoztató',
		<<<'TXT'
Ez a tájékoztató ismerteti, hogy milyen személyes adatokat gyűjtünk, miért, meddig őrizzük meg őket, és milyen jogai vannak, az (EU) 2016/679 rendelet (GDPR) szerint. Jogai gyakorlásának módját a [techstore_link slug="politica-gdpr" text="GDPR-szabályzat"] ismerteti.

## 1. Az adatkezelő

[techstore_firma camp="name"], adószám (CUI) [techstore_firma camp="cui"], székhelye: [techstore_firma camp="address"]. A személyes adatokkal kapcsolatos kérdéseivel a [techstore_firma camp="email"] címen kereshet meg minket.

## 2. Milyen adatokat gyűjtünk

- Azonosító és elérhetőségi adatok: vezetéknév, keresztnév, telefon, e-mail.
- Szállítási és számlázási cím. Jogi személyek esetén: a cég neve és adószáma.
- A rendelések adatai: termékek, értékek, előzmények.
- Technikai adatok: IP-cím, böngészőtípus, meglátogatott oldalak (sütik útján, a nem feltétlenül szükségesek esetében csak az Ön hozzájárulásával).
- E-mailben, kapcsolatfelvételi űrlapon vagy WhatsAppon küldött üzenetek.

A bankkártya adatait nem gyűjtjük és nem tároljuk. A kártyás fizetéseket közvetlenül a(z) [techstore_procesator] kezeli.

## 3. Miért használjuk az adatokat, és milyen jogalapon

- A rendelések feldolgozása és kiszállítása (a szerződés teljesítése).
- Számlák kiállítása és számviteli nyilvántartás vezetése (jogi kötelezettség).
- Visszaküldések, garanciális ügyek és panaszok kezelése (a szerződés teljesítése és jogi kötelezettség).
- Kérdések megválaszolása és műszaki tanácsadás (jogos érdek, adott esetben szerződéskötést megelőző intézkedés).
- Csalás megelőzése és az oldal biztonsága (jogos érdek).
- Hírlevél és ajánlatok, csak ha feliratkozott (hozzájárulás, amelyet bármikor visszavonhat).
- Statisztika és hirdetések sütik útján, csak az Ön hozzájárulásával (hozzájárulás).

## 4. Kinek továbbítjuk az adatokat

Csak a feltétlenül szükséges adatokat továbbítjuk, a következőknek:

- futárszolgálatoknak, a kiszállításhoz;
- partner forgalmazóknak és beszállítóknak, a közvetlenül az ő készletükből szállított termékekhez (a szállítási név, cím és telefonszám);
- a kártyás fizetések feldolgozójának ([techstore_procesator]), az online fizetésekhez;
- számlázási, könyvelési, webtárhely- és e-mail-szolgáltatóknak;
- hatóságoknak, amikor a jogszabály erre kötelez.

Az Ön adatait nem adjuk el. Ha egyes szolgáltatók az Európai Gazdasági Térségen kívül kezelnek adatokat, gondoskodunk a GDPR által előírt garanciákról.

## 5. Mennyi ideig őrizzük meg az adatokat

- Számviteli bizonylatok (számlák): a pénzügyi év lezárásától számított 5 évig, a számviteli törvény szerint.
- A rendelések, visszaküldések és garanciák adatai: a garancia időtartama és a törvényes elévülési határidők alatt.
- Vásárlói fiók: az Ön kérésére történő törlésig.
- Hírlevél: a leiratkozásig.
- A kapcsolatfelvételi űrlapon küldött üzenetek: legfeljebb 12 hónapig, utána automatikusan törlődnek.
- Sütik: a [techstore_link slug="politica-de-cookies" text="Süti-szabályzat"] szerint.

## 6. Az Ön jogai

Önt megilleti a hozzáférés, a helyesbítés, a törlés („az elfeledtetéshez való jog”), az adatkezelés korlátozása, az adathordozhatóság, a tiltakozás és a hozzájárulás visszavonásának joga. A [techstore_firma camp="email"] címen írhat nekünk, és legfeljebb egy hónapon belül válaszolunk.

Jogosult panaszt tenni a Román Adatvédelmi Hatóságnál (ANSPDCP), www.dataprotection.ro.

## 7. Biztonság

Titkosított kapcsolatot (HTTPS), korlátozott adat-hozzáférést és megbízható szolgáltatókat használunk. Egyetlen rendszer sem teljesen biztonságos, ezért javasoljuk, hogy a vásárlói fiókjához egyedi jelszót használjon.

## 8. Módosítások

Ezt a tájékoztatót frissíthetjük. Az aktuális változat mindig ezen az oldalon olvasható.

Utolsó frissítés: [techstore_data].
TXT
	),

	'politica-gdpr' => array(
		'GDPR-szabályzat',
		<<<'TXT'
Ez az oldal röviden ismerteti, hogyan tartjuk be az adatvédelemről szóló (EU) 2016/679 rendeletet (GDPR), milyen jogai vannak, és hogyan gyakorolhatja azokat. Hogy milyen adatokat gyűjtünk, miért és meddig őrizzük meg őket, részletesen az [techstore_link slug="politica-de-confidentialitate" text="Adatvédelmi tájékoztató"] ismerteti, a sütikről pedig a [techstore_link slug="politica-de-cookies" text="Süti-szabályzat"] szól.

## 1. Az adatkezelő

[techstore_firma camp="name"], adószám (CUI): [techstore_firma camp="cui"], [techstore_firma camp="address"]. Személyes adatokkal kapcsolatos kérdés vagy kérés esetén: [techstore_firma camp="email"], telefon: [techstore_firma camp="phone"].

## 2. Az általunk követett elvek

- Jogszerűség és átláthatóság: csak jogalap birtokában kezelünk adatokat, és tájékoztatjuk, mit teszünk velük.
- Célhoz kötöttség: az adatokat csak arra a célra használjuk, amelyre gyűjtöttük őket.
- Adattakarékosság: csak a szükséges adatokat kérjük (például a szállításhoz és a számlázáshoz).
- Pontosság: a hibás adatokat azonnal kijavítjuk, amint tudomást szerzünk róluk.
- Korlátozott tárolhatóság: az adatokat csak a szükséges ideig vagy a törvény által előírt ideig őrizzük.
- Integritás és bizalmas jelleg: védjük az adatokat a jogosulatlan hozzáféréstől és az elvesztéstől.

## 3. Az Ön jogai

- Hozzáférési jog (15. cikk): megtudhatja, milyen adatokat tárolunk Önről, és másolatot kaphat.
- Helyesbítéshez való jog (16. cikk): kijavítjuk a pontatlan vagy hiányos adatokat.
- Törléshez való jog (17. cikk): töröljük az adatokat, ha már nincs rájuk szükség, kivéve azokat, amelyeket a törvény szerint meg kell őriznünk (például a számlákat).
- Az adatkezelés korlátozásához való jog (18. cikk).
- Adathordozhatósághoz való jog (20. cikk): az adatokat széles körben használt elektronikus formátumban kapja meg.
- Tiltakozáshoz való jog (21. cikk), a közvetlen üzletszerzéssel szemben is, bármikor.
- A hozzájárulás visszavonásának joga (7. cikk), a korábbi adatkezelés jogszerűségének érintése nélkül.
- Az a jog, hogy ne terjedjen ki Önre kizárólag automatizált adatkezelésen alapuló döntés (22. cikk). Ilyen döntéseket nem hozunk.

## 4. Hogyan gyakorolhatja jogait

Küldje el kérését a [techstore_firma camp="email"] címre (lehetőleg „GDPR-kérés” tárggyal), vagy a [techstore_link slug="contact" text="kapcsolatfelvételi űrlapon"]. Személyazonossága megerősítéséhez további információt kérhetünk. Díjmentesen, legfeljebb egy hónapon belül válaszolunk; összetett esetekben a határidő további két hónappal meghosszabbítható, erről tájékoztatjuk. Az ügyfélfiókja adatait bármikor maga is módosíthatja a Fiókom oldalon.

## 5. Adatbiztonság

A weboldal titkosított kapcsolatot (HTTPS) használ. Az adatokhoz csak azok férnek hozzá, akiknek szükségük van rájuk, a kártyaadatok pedig nem jutnak el hozzánk (a kártyás fizetést a(z) [techstore_procesator] dolgozza fel). Adatvédelmi incidens esetén legfeljebb 72 órán belül értesítjük a felügyeleti hatóságot, és közvetlenül Önt is, ha jogaira nézve magas a kockázat.

## 6. Címzettek és adattovábbítás

Az adatokat csak a szükséges partnereknek továbbítjuk (futárszolgálatok, fizetésfeldolgozó, informatikai és könyvelési szolgáltatók), akiket az [techstore_link slug="politica-de-confidentialitate" text="Adatvédelmi tájékoztató"] sorol fel. Ha egy szolgáltató az Európai Gazdasági Térségen kívül kezel adatokat, gondoskodunk a GDPR által előírt garanciákról.

## 7. Panaszok

Ha úgy gondolja, hogy megsértették a jogait, kérjük, először írjon nekünk, hogy orvosolhassuk. Bármikor panaszt tehet a romániai adatvédelmi felügyeleti hatóságnál (ANSPDCP), B-dul G-ral. Gheorghe Magheru nr. 28-30, sector 1, Bukarest, www.dataprotection.ro.

Utolsó frissítés: [techstore_data].
TXT
	),

	'politica-de-retur' => array(
		'Visszaküldési szabályzat',
		<<<'TXT'
Ha meggondolta magát, vagy a termék nem olyan, mint amire számított, az átvételtől számított 14 naptári napon belül indoklás nélkül visszaküldheti, a 34/2014. sz. sürgősségi kormányrendelet (OUG) szerint. A jog magánszemélyekre (fogyasztókra) vonatkozik.

## Hogyan küldhet vissza egy terméket

- Értesítsen minket a csomag átvételétől számított 14 napon belül. A legegyszerűbb: online, az [techstore_link slug="retragere-din-contract" text="Elállás a szerződéstől"] oldalon, a „Itt állhat el a szerződéstől” gombbal; az átvételi visszaigazolást azonnal megkapja e-mailben. Írhat nekünk a [techstore_firma camp="return_email"] címre, vagy hívhatja a [techstore_firma camp="phone"] számot is, megadva a rendelésszámot és a visszaküldött terméket.
- Küldje el a terméket az értesítéstől számított legfeljebb 14 napon belül erre a címre: [techstore_firma camp="return_address"].
- A terméknek hiánytalannak kell lennie (tartozékok, kézikönyvek, kábelek), lehetőleg az eredeti csomagolásban, a szállításhoz megfelelően védve.

## Költségek és visszatérítés

A visszaküldés szállítási költségét az ügyfél viseli, hacsak az ajánlatban másként nem szerepel. A termék árát és az eredeti standard szállítás költségét legfeljebb 14 napon belül térítjük vissza attól a naptól számítva, amikor tájékoztatott minket az elállásról. A visszatérítést elhalaszthatjuk addig, amíg megkapjuk a terméket, vagy amíg igazolja a feladását. A visszatérítés ugyanazzal a fizetési móddal történik, hacsak másként nem állapodunk meg.

Csak a termék értékcsökkenéséért felel, amely a termék jellegének, tulajdonságainak és működésének megállapításához szükségesnél nagyobb mértékű kezelésből ered (például beszerelés nyomai, karcolások, hiányzó alkatrészek).

## Kivételek

A 34/2014. sz. sürgősségi kormányrendelet 16. cikke értelmében az elállási jog többek között nem vonatkozik a következőkre:

- az ügyfél előírásai szerint készített vagy egyértelműen személyre szabott termékek (például igény szerint összeállított és konfigurált rendszerek);
- lezárt csomagolásban szállított, majd a szállítás után felbontott szoftverek, licencek vagy játékok;
- online szállított digitális tartalom, ha a teljesítés az ügyfél kifejezett hozzájárulásával kezdődött meg.

## Hibás termékek

Ha a termék hibásan vagy sérülten érkezett, kérjük, minél előbb értesítsen minket. Ez nem szokásos visszaküldés, hanem garanciális ügy, a költségeket mi viseljük. Részletek a [techstore_link slug="garantie" text="Garancia"] oldalon.

## Elállási nyilatkozat (nem kötelező)

Az alábbi minta (a 34/2014. sz. sürgősségi kormányrendelet melléklete) e-mailben vagy postán küldhető el. Nem kötelező: az [techstore_link slug="retragere-din-contract" text="Elállás a szerződéstől"] oldalon található online űrlap ugyanilyen hatályú.

Címzett: [techstore_firma camp="name"], [techstore_firma camp="return_address"], [techstore_firma camp="return_email"]:

Ezúton értesítem, hogy elállok az alábbi termékek adásvételi szerződésétől: ………… Megrendelés dátuma ………… / átvétel dátuma ………… A fogyasztó neve: ………… A fogyasztó címe: ………… Dátum: ………… Aláírás (csak ha az űrlapot papíron küldi).
TXT
	),

	'retragere-din-contract' => array(
		'Elállás a szerződéstől',
		<<<'TXT'
A 34/2014. sz. sürgősségi kormányrendelet (11¹. cikk) értelmében innen, online is elállhat a [techstore_firma camp="site"] oldalon kötött szerződéstől, a termékek átvételétől számított 14 naptári napon belül, indoklás nélkül. Nyomja meg az „Itt állhat el a szerződéstől” gombot, töltse ki az adatokat, majd nyomja meg az „Elállás megerősítése” gombot. Azonnal megkapja e-mailben az átvételi visszaigazolást, a nyilatkozat tartalmával, dátumával és időpontjával.

[techstore_retragere]

## Mi következik ezután

- Felvesszük Önnel a kapcsolatot a visszaküldési útmutatóval.
- Küldje el a termékeket a nyilatkozattól számított legfeljebb 14 napon belül erre a címre: [techstore_firma camp="return_address"].
- A kifizetett összegeket, beleértve az eredeti normál szállítási költséget is, a nyilatkozat beérkezésétől számított legfeljebb 14 napon belül visszatérítjük. A visszatérítést visszatarthatjuk, amíg meg nem kapjuk a termékeket vagy a feladásuk igazolását.

Az elállási határidő akkor teljesül, ha a nyilatkozatot a határidő lejárta előtt elküldi. Bármilyen más, a [techstore_firma camp="return_email"] címre küldött egyértelmű nyilatkozattal is elállhat. Költségek, kivételek és részletek: [techstore_link slug="politica-de-retur" text="Visszaküldési szabályzat"].
TXT
	),

	'politica-de-anulare' => array(
		'Rendeléslemondási szabályzat',
		<<<'TXT'
Ez a szabályzat ismerteti, hogyan mondható le a [techstore_firma camp="site"] oldalon leadott rendelés, és hogyan térítjük vissza a kifizetett összegeket.

## Lemondás a vásárló részéről, feladás előtt

- Bármely rendelést díjmentesen lemondhat, amíg át nem adtuk a futárnak.
- Írjon nekünk a [techstore_firma camp="return_email"] címre, vagy hívja a [techstore_firma camp="phone"] számot, a rendelésszámmal. A lemondást e-mailben visszaigazoljuk.
- Az egyedi igény szerint összeszerelt és konfigurált rendszerek az összeszerelés megkezdéséig díjmentesen lemondhatók. Ezt követően felvesszük Önnel a kapcsolatot, hogy közösen megoldást találjunk.

## Feladás után

Ha a rendelést már átadtuk a futárnak, már nem tudjuk leállítani. Az átvételtől számított 14 napon belül online gyakorolhatja elállási jogát az [techstore_link slug="retragere-din-contract" text="Elállás a szerződéstől"] oldalon, a [techstore_link slug="politica-de-retur" text="Visszaküldési szabályzat"] szerint.

## Lemondás a mi részünkről

Lemondhatunk egy rendelést – Önt tájékoztatva és a kifizetett összegeket teljes egészében visszatérítve –, ha:

- a termék már nem elérhető, sem nálunk, sem a beszállítónál;
- a feltüntetett ár nyilvánvalóan hibás (például technikai hiba miatt);
- a rendelés adatai hiányosak, helytelenek vagy nem igazolhatók;
- az online fizetést elutasították, vagy nem igazolták vissza.

## Ki nem fizetett rendelések

Az a rendelés, amelynek online fizetése nem fejeződött be, fizetésre vár, és automatikusan törölhető, ha a fizetés nem igazolódik. Semmilyen összeget nem terhelünk.

## Visszatérítés

- Kártyás fizetés: a teljes összeget ugyanarra a kártyára térítjük vissza, a(z) [techstore_procesator] rendszerén keresztül, a lemondástól számított legfeljebb 14 napon belül. Az összeg jóváírásának időpontja a kártyát kibocsátó banktól függ.
- Átutalás: arra a számlára térítünk vissza, amelyről a fizetés érkezett, legfeljebb 14 napon belül.
- Utánvét: ha nem fizetett semmit, nincs mit visszatéríteni.

Kérdések: [techstore_firma camp="return_email"], [techstore_firma camp="phone"]. Nyitvatartás: [techstore_firma camp="hours"].
TXT
	),

	'livrare-si-plata' => array(
		'Szállítás és fizetés',
		<<<'TXT'
## Szállítás

Gyorsfutárral szállítunk egész Romániában. A szállítási költséget a kosárban automatikusan kiszámítjuk, a rendelés véglegesítése előtt. [techstore_prag_livrare]

## Szállítási határidők

- „Raktáron” lévő termékek (a mi raktárunkból): általában 24–48 munkaóra a rendelés visszaigazolásától számítva.
- „Beszállítói készlet” termékek: általában 2–5 munkanap, a partnertől függően.
- A pontos határidő az egyes termékek oldalán látható. Ha egy rendelés eltérő határidejű termékeket tartalmaz, felvesszük Önnel a kapcsolatot, hogy egyeztessük, együtt vagy külön kéri-e a szállítást.

A hétvégén vagy munkaszüneti napokon leadott rendeléseket a következő munkanapon dolgozzuk fel.

## A csomag átvételekor

Ellenőrizze a csomagot a futár jelenlétében. Ha a csomagolás sérült, kérjen jegyzőkönyvet a sérülésről, és ugyanazon a napon értesítsen minket fényképekkel, hogy gyorsan megoldhassuk.

## Fizetési módok

- Online bankkártya (Visa, Mastercard), a(z) [techstore_procesator] rendszerén keresztül, 3-D Secure hitelesítéssel. Nem látjuk és nem tároljuk a kártya adatait.
- Utánvét, a futárnál (készpénzzel vagy kártyával, ha a futár kínálja).
- Átutalás (banki utalás) a proforma számla alapján, cégeknek hasznos.
- Részletfizetés, ha a lehetőség megjelenik a rendelés véglegesítésekor.

## Számla

A számlát elektronikusan állítjuk ki (a nemzeti e-Factura rendszeren keresztül is, ahol kötelező), és e-mailben küldjük el. A vásárlói fiókjában is megtalálja.

Nyitvatartás: [techstore_firma camp="hours"]. Kérdések: [techstore_firma camp="phone"], [techstore_firma camp="email"].
TXT
	),

	'garantie' => array(
		'Garancia',
		<<<'TXT'
Az értékesített termékek mind újak, és számla kíséri őket, amely garanciajegyként is szolgál, ha a gyártó nem ad külön garanciajegyet.

## Jogszabályi megfelelőségi garancia (magánszemélyek)

A 140/2021. sz. sürgősségi kormányrendelet (OUG) értelmében felelünk minden olyan megfelelőségi hibáért, amely a termék kiszállításától számított 2 éven belül jelentkezik. Ha a termék nem felel meg, Önnek joga van kérni, hogy hozzák összhangba (javítással vagy cserével), díjmentesen, ésszerű időn belül, legfeljebb 15 naptári napon belül attól a pillanattól, hogy tájékoztatott minket, kivéve indokolt eseteket (például a gyártó hivatalos szervize). A jogszabályban meghatározott esetekben kérheti az ár csökkentését vagy a szerződés megszüntetését.

## Garancia cégeknek (jogi személyek)

A jogi személyek által vásárolt termékekre a gyártó vagy a forgalmazó kereskedelmi garanciája vonatkozik, általában 12 hónap, hacsak a termék oldalán vagy a számlán másként nem szerepel.

## Hogyan küldhet be egy terméket garanciális ügyintézésre

- Írjon nekünk a [techstore_firma camp="email"] címen a rendelésszámmal, a termékkel és a probléma leírásával (ha lehetséges, fényképekkel vagy videóval).
- Elküldjük a feladási utasításokat. A garanciális termékek szállítása magánszemélyeknek díjmentes.
- A terméket mi vagy a hivatalos szerviz ellenőrzi. Folyamatosan tájékoztatjuk az állapotról, és értesítjük az eredményről.

## Mire nem terjed ki a garancia

- A szakszerűtlen használatból, mechanikai ütésből, folyadékból, túlfeszültségből vagy hibás beszerelésből eredő hibák.
- A jogosulatlan beavatkozások, módosítások (például nem hivatalos firmware vagy szélsőséges túlhajtás, ahol a gyártó ezt kizárja) és a sérült garanciapecsétek.
- A fogyóeszközök szokásos elhasználódása.
- A terméken tárolt adatok. Szervizbe küldés előtt készítsen biztonsági másolatot.

A „Beszállítói készlet” termékekre ugyanez a garancia vonatkozik. A forgalmazóval mi tartjuk a kapcsolatot, Önnek egyetlen kapcsolattartója van.
TXT
	),

	'politica-de-cookies' => array(
		'Süti-szabályzat',
		<<<'TXT'
Ez az oldal ismerteti, mik azok a sütik (cookie-k), hogyan használjuk őket a [techstore_firma camp="site"] oldalon, és hogyan szabályozhatja őket.

## Mik azok a sütik

A sütik kis szövegfájlok, amelyeket a böngésző az Ön eszközén ment el. Segítik az oldal működését (például megjegyzik a kosárban lévő termékeket), és az Ön hozzájárulásával segítenek megérteni, hogyan használják az oldalt.

## Milyen típusokat használunk

- Feltétlenül szükségesek: bevásárlókosár, bejelentkezés, biztonság, süti-beállítás. Nem kapcsolhatók ki, mert nélkülük az oldal nem működne.
- Beállítások: megjegyzik az olyan választásokat, mint az összehasonlított termékek vagy a kívánságlista.
- Statisztika: névtelenül vagy összesítve megmutatják, mely oldalakat látogatják (például Google Analytics). Csak az Ön hozzájárulásával.
- Marketing: releváns hirdetések megjelenítését teszik lehetővé (például Google Ads, Meta). Csak az Ön hozzájárulásával.

## A sütik listája

[techstore_cookie_list]

## Hogyan szabályozhatja a hozzájárulását

Az első látogatáskor a süti-sávon keresztül kérjük a hozzájárulását. Döntését bármikor megváltoztathatja az oldalon megjelenő süti-beállítások gombbal. A sütiket a böngésző beállításaiban is törölheti vagy blokkolhatja, de egyes funkciók (például a kosár) ekkor nem biztos, hogy működni fognak.

## Kapcsolat

A sütikkel és a személyes adatokkal kapcsolatos kérdésekkel forduljon ide: [techstore_firma camp="email"]. Az adatkezelés részleteit az [techstore_link slug="politica-de-confidentialitate" text="Adatvédelmi tájékoztatóban"] találja.

Utolsó frissítés: [techstore_data].
TXT
	),

	'despre-noi' => array(
		'Rólunk',
		<<<'TXT'
Egy hardver iránt szenvedélyesen elkötelezett csapat vagyunk, szerviz- és gaming-, irodai és munkaállomás-konfigurációs tapasztalattal.

## Mit csinálunk

- PC-alkatrészeket, perifériákat és kész konfigurációkat árusítunk.
- A kiszállítás előtt díjmentesen ellenőrizzük az alkatrészek kompatibilitását.
- Igény szerint összeállítunk és letesztelünk rendszereket.
- Műszaki tanácsadást nyújtunk a vásárlás előtt és után.

## Miért érdemes tőlünk vásárolni

Új termékek, számlával és garanciával. Minden termékhez egyértelműen feltüntetett szállítási határidő. Egyetlen kapcsolattartó a garanciához, a partnereink által szállított termékek esetén is. És hozzáértő emberek a telefonnál: [techstore_firma camp="phone"].

[techstore_firma camp="name"] · adószám (CUI) [techstore_firma camp="cui"] · [techstore_firma camp="address"]
TXT
	),

);
