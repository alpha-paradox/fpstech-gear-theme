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

## 2. A termékek

PC-alkatrészeket, perifériákat és informatikai termékeket árusítunk, saját készletből vagy partnereink (hivatalos forgalmazók) készletéből. Minden termék oldalán feltüntetjük az elérhetőséget: „Raktáron” (a termék a raktárunkban van) vagy „Beszállítói készlet” (a terméket partnereink szállítják, hosszabb, az oldalon feltüntetett szállítási határidővel).

A képek és a leírások tájékoztató jellegűek, és nagyrészt a gyártóktól és a forgalmazóktól származnak. Előfordulhatnak kisebb eltérések a csomagolásban vagy a megjelenésben, a működést érintő hatás nélkül. A műszaki adatokat a gyártó előzetes értesítés nélkül módosíthatja.

## 3. A rendelés és a szerződés megkötése

A rendelést online, a kosáron keresztül adhatja le. A leadás után e-mailben visszaigazoljuk a rendelés rögzítését. A szerződés abban a pillanatban jön létre, amikor visszaigazoljuk a készletet és feladjuk a termékeket.

Fenntartjuk a jogot a rendelés törlésére – Önt tájékoztatva és a kifizetett összegeket teljes egészében visszatérítve –, ha a termék már nem elérhető a beszállítónál, a feltüntetett ár nyilvánvalóan hibás (például technikai hiba miatt), vagy a rendelés adatai hiányosak vagy helytelenek.

## 4. Árak és fizetés

Az árak lejben (RON) szerepelnek, és tartalmazzák az áfát. A szállítási költséget külön tüntetjük fel, a rendelés véglegesítése előtt. Az elérhető fizetési módokat a [techstore_link slug="livrare-si-plata" text="Szállítás és fizetés"] oldalon ismertetjük. A számlát elektronikusan állítjuk ki, és e-mailben küldjük el.

## 5. Szállítás

A szállítási határidőket és költségeket a [techstore_link slug="livrare-si-plata" text="Szállítás és fizetés"] oldalon részletezzük. Az egyes termékek pontos szállítási határideje a termék oldalán látható.

## 6. Elállási jog (visszaküldés)

A fogyasztók (magánszemélyek) a termék átvételétől számított 14 naptári napon belül indoklás nélkül elállhatnak a szerződéstől, a 34/2014. sz. sürgősségi kormányrendelet (OUG) értelmében. Az eljárást a [techstore_link slug="politica-de-retur" text="Visszaküldési szabályzat"] ismerteti.

## 7. Garancia

A termékekre a jogszabályi megfelelőségi garancia, illetve adott esetben a gyártó kereskedelmi garanciája vonatkozik. Részletek a [techstore_link slug="garantie" text="Garancia"] oldalon.

## 8. Konfigurációk és kompatibilitás

Az oldalon található konfigurátor a rendelkezésre álló műszaki adatok alapján automatikusan ellenőrzi a fő alkatrészek kompatibilitását (foglalat, memóriatípus, alaplap-formátum, tápegység teljesítménye). Az ellenőrzés segítség jellegű. Összetett konfigurációk esetén javasoljuk, hogy a rendelés előtt keressen meg minket, és az alkatrészlistát díjmentesen ellenőrizzük.

## 9. Felelősség

Nem vállalunk felelősséget a vis maior vagy harmadik felek (például a futár) okozta késedelemért, illetve a kötelezettségeink teljesítésének lehetetlenné válásáért, a jogszabály által megengedett keretek között. Nem vállalunk felelősséget az ügyfelek eszközein tárolt adatok elvesztéséért. Javasoljuk, hogy bármilyen beavatkozás vagy frissítés előtt készítsen biztonsági másolatot.

## 10. Személyes adatok

A személyes adatokat az (EU) 2016/679 rendelet (GDPR) szerint kezeljük. Részletek az [techstore_link slug="politica-de-confidentialitate" text="Adatvédelmi tájékoztatóban"] és a [techstore_link slug="politica-de-cookies" text="Süti-szabályzatban"].

## 11. Panaszok kezelése

Bármilyen probléma esetén kérjük, először a [techstore_firma camp="email"] címen vagy a [techstore_firma camp="phone"] telefonszámon keressen meg minket. Legfeljebb 30 napon belül válaszolunk, általában jóval hamarabb.

Ha nem jutunk megoldásra, fordulhat az Országos Fogyasztóvédelmi Hatósághoz (ANPC), beleértve az Alternatív Vitarendezési (SAL) eljárást is: https://anpc.ro/ce-este-sal/ és https://reclamatiisal.anpc.ro/.

## 12. Irányadó jog

Jelen feltételekre a román jog az irányadó. Az esetleges vitákat békés úton, ennek hiányában a romániai illetékes bíróságok rendezik.

Utolsó frissítés: [techstore_data].
TXT
	),

	'politica-de-confidentialitate' => array(
		'Adatvédelmi tájékoztató',
		<<<'TXT'
Ez a tájékoztató ismerteti, hogy milyen személyes adatokat gyűjtünk, miért, meddig őrizzük meg őket, és milyen jogai vannak, az (EU) 2016/679 rendelet (GDPR) szerint.

## 1. Az adatkezelő

[techstore_firma camp="name"], adószám (CUI) [techstore_firma camp="cui"], székhelye: [techstore_firma camp="address"]. A személyes adatokkal kapcsolatos kérdéseivel a [techstore_firma camp="email"] címen kereshet meg minket.

## 2. Milyen adatokat gyűjtünk

- Azonosító és elérhetőségi adatok: vezetéknév, keresztnév, telefon, e-mail.
- Szállítási és számlázási cím. Jogi személyek esetén: a cég neve és adószáma.
- A rendelések adatai: termékek, értékek, előzmények.
- Technikai adatok: IP-cím, böngészőtípus, meglátogatott oldalak (sütik útján, a nem feltétlenül szükségesek esetében csak az Ön hozzájárulásával).
- E-mailben, kapcsolatfelvételi űrlapon vagy WhatsAppon küldött üzenetek.

A bankkártya adatait nem gyűjtjük és nem tároljuk. A kártyás fizetéseket közvetlenül a fizetésfeldolgozó kezeli.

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
- a fizetésfeldolgozónak, az online fizetésekhez;
- számlázási, könyvelési, webtárhely- és e-mail-szolgáltatóknak;
- hatóságoknak, amikor a jogszabály erre kötelez.

Az Ön adatait nem adjuk el. Ha egyes szolgáltatók az Európai Gazdasági Térségen kívül kezelnek adatokat, gondoskodunk a GDPR által előírt garanciákról.

## 5. Mennyi ideig őrizzük meg az adatokat

- Számviteli bizonylatok (számlák): a pénzügyi év lezárásától számított 5 évig, a számviteli törvény szerint.
- A rendelések, visszaküldések és garanciák adatai: a garancia időtartama és a törvényes elévülési határidők alatt.
- Vásárlói fiók: az Ön kérésére történő törlésig.
- Hírlevél: a leiratkozásig.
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

	'politica-de-retur' => array(
		'Visszaküldési szabályzat',
		<<<'TXT'
Ha meggondolta magát, vagy a termék nem olyan, mint amire számított, az átvételtől számított 14 naptári napon belül indoklás nélkül visszaküldheti, a 34/2014. sz. sürgősségi kormányrendelet (OUG) szerint. A jog magánszemélyekre (fogyasztókra) vonatkozik.

## Hogyan küldhet vissza egy terméket

- Értesítsen minket a csomag átvételétől számított 14 napon belül a [techstore_firma camp="email"] címen vagy a [techstore_firma camp="phone"] telefonszámon. Kérjük, adja meg a rendelésszámot és a visszaküldött terméket. Az alábbi űrlapot is használhatja, de ez nem kötelező.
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

Címzett: [techstore_firma camp="name"], [techstore_firma camp="return_address"], [techstore_firma camp="email"]:

Ezúton értesítem, hogy elállok az alábbi termékek adásvételi szerződésétől: ………… Megrendelés dátuma ………… / átvétel dátuma ………… A fogyasztó neve: ………… A fogyasztó címe: ………… Dátum: ………… Aláírás (csak ha az űrlapot papíron küldi).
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

- Online bankkártya (Visa, Mastercard), biztonságos feldolgozón keresztül. Nem látjuk és nem tároljuk a kártya adatait.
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
