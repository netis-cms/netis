<?php declare(strict_types=1);

/**
 * Demo data of a Netis project: what import.php puts into the database and into www/upload.
 * Texts are Czech and written in Texy, as an editor would write them in the administration.
 * Days say how long ago a thing happened, so the data look fresh whenever they are imported.
 */

$lorem = <<<'TEXY'
	Každý web začíná prázdnou stránkou. **Netis** ji vyplní tím, co potřebuje skoro každý projekt: články, stránky,
	galerií obrázků a správou uživatelů. Zbytek je na vás.

	Co je uvnitř
	============

	- administrace s přehledným menu a tmavým režimem
	- blog s kategoriemi a komentáři, které schvalujete
	- statické stránky s vlastní adresou
	- role a oprávnění pro každou stránku administrace

	Texty píšete v Texy, takže formátování zvládnete bez myši. Obrázek z galerie vložíte jedním kliknutím:

	[* /upload/gallery/notebook.jpg *]

	> Dobrý redakční systém poznáte podle toho, že o něm při psaní nevíte.

	Jak pokračovat
	==============

	Otevřete administraci, zkuste upravit tento článek a podívejte se, jak vypadá na webu. Nic nerozbijete, jsou to
	jen ukázková data.
	TEXY;

$code = <<<'TEXY'
	Formulář v Nette napíšete na pár řádků a o kontrolu vstupu se postará framework. Tady je ten nejmenší, který dává
	smysl.

	Továrna na formulář
	===================

	/--code php
	$form = new Form;
	$form->addText('title', 'Název')
		->setRequired()
		->addRule($form::MaxLength, null, 255);

	$form->addSubmit('send', 'Uložit');
	$form->onSuccess[] = $this->save(...);
	\--

	Pravidlo `MaxLength` má stejnou délku jako sloupec v databázi, takže se uživatel o příliš dlouhém textu dozví dřív,
	než ho odmítne databáze.

	Vykreslení v šabloně
	====================

	/--code latte
	<form n:name="article" class="row g-3 ajax">
		{input title, class => 'form-control'}
		{input send, class => 'btn btn-primary'}
	</form>
	\--

	Třída `ajax` pošle formulář přes Naju, stránka se nenačítá znovu a překreslí se jen to, co se změnilo.
	TEXY;

$short = static fn(string $topic): string => <<<TEXY
	{$topic} Na pár odstavcích ukážeme, jak to vypadá v praxi a na co si dát pozor.

	Začněte v malém
	===============

	Nejlépe se učí na věcech, které hned použijete. Vyberte si jednu stránku, jeden formulář nebo jednu tabulku
	a dotáhněte ji do konce. Teprve potom přidávejte další.

	1) rozmyslete si, kdo bude stránku používat
	2) napište to nejjednodušší řešení
	3) ukažte ho někomu dalšímu

	[* /upload/gallery/monitor.jpg *]

	Shrnutí
	=======

	Méně je často více. Když si nejste jistí, jestli nějakou funkci potřebujete, **nejspíš ji nepotřebujete**.
	TEXY;

return [
	// accounts for trying the permissions; all share one password, printed by import.php
	'password' => 'Demo-heslo-2026',
	'users' => [
		['username' => 'Jana Redaktorová', 'email' => 'redaktorka@example.com', 'role' => 'editor'],
		['username' => 'Petr Moderátor', 'email' => 'moderator@example.com', 'role' => 'moderator'],
		['username' => 'Eva Čtenářová', 'email' => 'ctenarka@example.com', 'role' => null],
	],

	'roles' => [
		'editor' => [
			'title' => 'Redaktor',
			'description' => 'Píše a upravuje články, stránky a nahrává obrázky.',
			'icon' => 'bi-pencil',
			'privileges' => [
				'Backend:Admin' => ['default'],
				'Backend:Blog' => ['default', 'categories', 'edit'],
				'Backend:Page' => ['default', 'edit'],
				'Backend:Gallery' => ['default', 'upload'],
			],
		],
		'moderator' => [
			'title' => 'Správce komentářů',
			'description' => 'Schvaluje a maže komentáře blogu.',
			'icon' => 'bi-chat-dots',
			'privileges' => [
				'Backend:Blog' => ['default', 'categories', 'approveComment', 'deleteComment'],
			],
		],
	],

	'categories' => [
		'novinky' => 'Novinky',
		'navody' => 'Návody',
		'tipy' => 'Tipy a triky',
	],

	// status: published | draft; days: published that many days ago; image: a file of images/blog
	'articles' => [
		[
			'slug' => 'vitejte-v-netisu', 'title' => 'Vítejte v Netisu', 'category' => 'novinky', 'image' => 'demo-1.jpg',
			'days' => 1, 'status' => 'published',
			'perex' => 'Krátká prohlídka toho, co nový web umí hned po instalaci: články, stránky, galerie a oprávnění.',
			'content' => $lorem,
			'comments' => [
				['name' => 'Karel Novák', 'email' => 'karel@example.com', 'text' => 'Instalace proběhla napoprvé, díky za přehledný návod.', 'approved' => true, 'days' => 1],
				['name' => 'Lucie Dvořáková', 'email' => null, 'text' => 'Tmavý režim je příjemné překvapení. Dá se nastavit jako výchozí?', 'approved' => true, 'days' => 1],
				['name' => 'Jana Redaktorová', 'email' => 'redaktorka@example.com', 'text' => '#2 Lucie Dvořáková Ano, v uživatelském menu zvolte **Automaticky** a web se řídí nastavením systému.', 'approved' => true, 'days' => 0],
				['name' => 'Tomáš', 'email' => null, 'text' => 'Plánujete i e-shop?', 'approved' => false, 'days' => 0],
			],
		],
		[
			'slug' => 'prvni-formular-v-nette', 'title' => 'První formulář v Nette', 'category' => 'navody', 'image' => 'demo-2.jpg',
			'days' => 3, 'status' => 'published',
			'perex' => 'Továrna, pravidla a vykreslení v Latte. Nejmenší formulář, který dává smysl, i s ukázkami kódu.',
			'content' => $code,
			'comments' => [
				['name' => 'Martin Svoboda', 'email' => 'martin@example.com', 'text' => 'Konečně ukázka, která se vejde na obrazovku.', 'approved' => true, 'days' => 2],
				['name' => 'Petra', 'email' => null, 'text' => 'Jak je to s validací na straně prohlížeče?', 'approved' => true, 'days' => 2],
				['name' => 'Anonym', 'email' => null, 'text' => 'Levné hodinky na www.example.com !!!', 'approved' => false, 'days' => 1],
			],
		],
		[
			'slug' => 'jak-psat-v-texy', 'title' => 'Jak psát v Texy', 'category' => 'navody', 'image' => 'demo-3.jpg',
			'days' => 6, 'status' => 'published',
			'perex' => 'Nadpisy, seznamy, odkazy a obrázky bez jediného kliknutí myší.',
			'content' => $short('Texy je značkovací jazyk, ve kterém se texty píší skoro tak, jak se čtou.'),
			'comments' => [
				['name' => 'Ondřej Malý', 'email' => 'ondrej@example.com', 'text' => 'Nástrojová lišta nad polem pomůže, než si značky zapamatuju.', 'approved' => true, 'days' => 5],
			],
		],
		[
			'slug' => 'pet-tipu-pro-rychlejsi-web', 'title' => 'Pět tipů pro rychlejší web', 'category' => 'tipy', 'image' => 'demo-4.jpg',
			'days' => 9, 'status' => 'published',
			'perex' => 'Menší obrázky, méně písem a mezipaměť. Drobnosti, které návštěvník pozná.',
			'content' => $short('Rychlý web není otázka jednoho velkého zásahu, ale mnoha malých rozhodnutí.'),
			'comments' => [
				['name' => 'Hana Veselá', 'email' => null, 'text' => 'Bod o písmech mi ušetřil 200 kB. Děkuju!', 'approved' => true, 'days' => 8],
				['name' => 'Karel Novák', 'email' => 'karel@example.com', 'text' => 'Doplnil bych ještě líné načítání obrázků.', 'approved' => false, 'days' => 2],
			],
		],
		[
			'slug' => 'role-a-opravneni-v-praxi', 'title' => 'Role a oprávnění v praxi', 'category' => 'navody', 'image' => 'demo-5.jpg',
			'days' => 12, 'status' => 'published',
			'perex' => 'Redaktor píše, moderátor schvaluje komentáře a správce smí všechno. Jak to nastavit za pět minut.',
			'content' => $short('Každá stránka administrace má svá oprávnění a každá role jen ta, která potřebuje.'),
			'comments' => [],
		],
		[
			'slug' => 'co-je-noveho-v-listopadu', 'title' => 'Co je nového v listopadu', 'category' => 'novinky', 'image' => 'demo-6.jpg',
			'days' => 15, 'status' => 'published',
			'perex' => 'Nový vzhled administrace, menu akcí v tabulkách a potvrzovací dialogy.',
			'content' => $short('Listopad přinesl hlavně nový vzhled: čistší, klidnější a čitelnější.'),
			'comments' => [
				['name' => 'Lucie Dvořáková', 'email' => null, 'text' => 'Nové tabulky jsou mnohem přehlednější.', 'approved' => true, 'days' => 14],
				['name' => 'Jirka', 'email' => null, 'text' => 'Kdy bude k dispozici ke stažení?', 'approved' => false, 'days' => 1],
			],
		],
		[
			'slug' => 'obrazky-na-webu', 'title' => 'Obrázky na webu: formáty a velikosti', 'category' => 'tipy', 'image' => 'demo-1.jpg',
			'days' => 19, 'status' => 'published',
			'perex' => 'Kdy JPEG, kdy WebP a proč nenahrávat fotku z mobilu v plné velikosti.',
			'content' => $short('Obrázky tvoří většinu dat, která prohlížeč stahuje, takže se vyplatí o nich přemýšlet.'),
			'comments' => [],
		],
		[
			'slug' => 'tmavy-rezim-bez-prace', 'title' => 'Tmavý režim bez práce navíc', 'category' => 'tipy', 'image' => 'demo-2.jpg',
			'days' => 23, 'status' => 'published',
			'perex' => 'Když barvy berete z proměnných, tmavý režim dostanete skoro zadarmo.',
			'content' => $short('Tmavý režim už není vychytávka, ale očekávaná součást každé aplikace.'),
			'comments' => [
				['name' => 'Martin Svoboda', 'email' => 'martin@example.com', 'text' => 'Používám automatický režim a funguje spolehlivě.', 'approved' => true, 'days' => 20],
			],
		],
		[
			'slug' => 'staticke-stranky-a-menu', 'title' => 'Statické stránky a menu webu', 'category' => 'navody', 'image' => 'demo-3.jpg',
			'days' => 27, 'status' => 'published',
			'perex' => 'Stránka O nás nebo Kontakt vznikne za minutu a sama se zařadí do menu.',
			'content' => $short('Ne všechno na webu je článek. Stránky, které se nemění, mají vlastní místo i adresu.'),
			'comments' => [],
		],
		[
			'slug' => 'zalohujte-driv-nez-bude-pozde', 'title' => 'Zálohujte dřív, než bude pozdě', 'category' => null, 'image' => 'demo-4.jpg',
			'days' => 31, 'status' => 'published',
			'perex' => 'Databáze a nahrané soubory. Dvě věci, bez kterých web znovu nepostavíte.',
			'content' => $short('Záloha je jako pojištění: dokud ji nepotřebujete, připadá vám zbytečná.'),
			'comments' => [],
		],
		[
			'slug' => 'pripravujeme-galerii-2', 'title' => 'Připravujeme: alba v galerii', 'category' => 'novinky', 'image' => null,
			'days' => null, 'status' => 'draft',
			'perex' => 'Rozpracovaný článek o tom, co chystáme v galerii obrázků.',
			'content' => "Zatím jen poznámky:\n\n- alba\n- popisky obrázků\n- hromadné nahrávání",
			'comments' => [],
		],
		[
			'slug' => 'napady-na-clanky', 'title' => 'Nápady na další články', 'category' => null, 'image' => null,
			'days' => null, 'status' => 'draft',
			'perex' => null,
			'content' => "- vlastní komponenta krok za krokem\n- nasazení na server\n- testy v Nette Testeru",
			'comments' => [],
		],
	],

	// menu: position in the menu of the website, null = not in the menu
	'pages' => [
		[
			'slug' => 'o-nas', 'title' => 'O nás', 'status' => 'published', 'menu' => 1,
			'description' => 'Kdo za webem stojí a proč vznikl.',
			'content' => "Jsme malý tým, který staví weby na **Nette** a věří, že dobrý základ ušetří polovinu práce.\n\n"
				. "Co děláme\n=========\n\n- weby a administrace na míru\n- školení a konzultace\n- údržbu starších projektů\n\n"
				. "[* /upload/gallery/notebook-tmavy.jpg *]\n\nChcete se zeptat na cokoli dalšího? Napište nám přes stránku \"Kontakt\":/kontakt.",
		],
		[
			'slug' => 'kontakt', 'title' => 'Kontakt', 'status' => 'published', 'menu' => 2,
			'description' => 'Adresa, e-mail a telefon.',
			'content' => "Ozvěte se nám, odpovídáme do druhého pracovního dne.\n\n"
				. "Kde nás najdete\n===============\n\n**Ukázková firma s.r.o.**\nDlouhá 12\n110 00 Praha 1\n\n"
				. "- e-mail: info@example.com\n- telefon: +420 123 456 789",
		],
		[
			'slug' => 'obchodni-podminky', 'title' => 'Obchodní podmínky', 'status' => 'published', 'menu' => null,
			'description' => 'Podmínky používání webu.',
			'content' => "Úvodní ustanovení\n=================\n\nTyto podmínky jsou jen ukázkový text a nemají právní platnost.\n\n"
				. "Ochrana osobních údajů\n======================\n\nÚdaje z komentářů používáme pouze k jejich zobrazení u článku.",
		],
		[
			'slug' => 'kariera', 'title' => 'Kariéra', 'status' => 'draft', 'menu' => null,
			'description' => null,
			'content' => 'Stránka se připravuje.',
		],
	],
];
