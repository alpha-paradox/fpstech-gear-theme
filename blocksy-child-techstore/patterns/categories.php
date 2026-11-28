<?php
/**
 * Title: Grilă categorii
 * Slug: techstore/categories
 * Categories: techstore
 * Description: Categoriile principale cu iconițe. Schimbați link-urile cu slug-urile categoriilor dumneavoastră.
 */
?>
<!-- wp:group {"className":"ts-section","layout":{"type":"constrained"}} -->
<div class="wp-block-group ts-section"><!-- wp:paragraph {"className":"ts-eyebrow"} -->
<p class="ts-eyebrow">Categorii</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"className":"ts-section__title"} -->
<h2 class="wp-block-heading ts-section__title">Tot ce trebuie pentru sistemul tău.</h2>
<!-- /wp:heading -->

<!-- wp:html -->
<div class="ts-cats">
	<a class="ts-cat" href="/categorie-produs/procesoare/">
		<span class="ts-cat__icon"><?php echo techstore_icon( 'cpu' ); ?></span>
		<span class="ts-cat__name">Procesoare</span>
		<span class="ts-cat__meta">AMD Ryzen · Intel Core</span>
	</a>
	<a class="ts-cat" href="/categorie-produs/placi-video/">
		<span class="ts-cat__icon"><?php echo techstore_icon( 'gpu' ); ?></span>
		<span class="ts-cat__name">Plăci video</span>
		<span class="ts-cat__meta">NVIDIA GeForce · AMD Radeon</span>
	</a>
	<a class="ts-cat" href="/categorie-produs/placi-de-baza/">
		<span class="ts-cat__icon"><?php echo techstore_icon( 'board' ); ?></span>
		<span class="ts-cat__name">Plăci de bază</span>
		<span class="ts-cat__meta">AM5 · LGA1851 · LGA1700</span>
	</a>
	<a class="ts-cat" href="/categorie-produs/memorii-ram/">
		<span class="ts-cat__icon"><?php echo techstore_icon( 'ram' ); ?></span>
		<span class="ts-cat__name">Memorii RAM</span>
		<span class="ts-cat__meta">DDR5 · DDR4</span>
	</a>
	<a class="ts-cat" href="/categorie-produs/ssd-stocare/">
		<span class="ts-cat__icon"><?php echo techstore_icon( 'ssd' ); ?></span>
		<span class="ts-cat__name">SSD & stocare</span>
		<span class="ts-cat__meta">NVMe Gen4 · Gen5 · SATA</span>
	</a>
	<a class="ts-cat" href="/categorie-produs/surse/">
		<span class="ts-cat__icon"><?php echo techstore_icon( 'psu' ); ?></span>
		<span class="ts-cat__name">Surse</span>
		<span class="ts-cat__meta">80+ Gold · Platinum · ATX 3.1</span>
	</a>
	<a class="ts-cat" href="/categorie-produs/carcase/">
		<span class="ts-cat__icon"><?php echo techstore_icon( 'case' ); ?></span>
		<span class="ts-cat__name">Carcase</span>
		<span class="ts-cat__meta">ATX · mATX · ITX</span>
	</a>
	<a class="ts-cat" href="/categorie-produs/racire/">
		<span class="ts-cat__icon"><?php echo techstore_icon( 'cooler' ); ?></span>
		<span class="ts-cat__name">Răcire</span>
		<span class="ts-cat__meta">Coolere aer · AIO</span>
	</a>
	<a class="ts-cat" href="/categorie-produs/monitoare/">
		<span class="ts-cat__icon"><?php echo techstore_icon( 'monitor' ); ?></span>
		<span class="ts-cat__name">Monitoare</span>
		<span class="ts-cat__meta">144Hz · 240Hz · OLED</span>
	</a>
	<a class="ts-cat" href="/categorie-produs/periferice/">
		<span class="ts-cat__icon"><?php echo techstore_icon( 'keyboard' ); ?></span>
		<span class="ts-cat__name">Periferice</span>
		<span class="ts-cat__meta">Tastaturi · Mouse · Căști</span>
	</a>
</div>
<!-- /wp:html --></div>
<!-- /wp:group -->
