<?php
/**
 * Title: Produse recomandate
 * Slug: techstore/featured-products
 * Categories: techstore
 * Description: Titlu de secțiune și grilă cu produsele marcate „Recomandat” (steluța din lista de produse).
 */
?>
<!-- wp:group {"className":"ts-section","layout":{"type":"constrained"}} -->
<div class="wp-block-group ts-section"><!-- wp:group {"className":"ts-section__head","layout":{"type":"flex","justifyContent":"space-between","verticalAlignment":"bottom"}} -->
<div class="wp-block-group ts-section__head"><!-- wp:heading {"className":"ts-section__title"} -->
<h2 class="wp-block-heading ts-section__title">Recomandate acum</h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"className":"ts-link-arrow"} -->
<p class="ts-link-arrow"><a href="/magazin/">Toate produsele →</a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:shortcode -->
[products limit="8" columns="4" visibility="featured" orderby="date"]
<!-- /wp:shortcode --></div>
<!-- /wp:group -->
