<?php
/**
 * Title: Explore
 * Slug: woo-demo-home-living/explore
 * Categories: featured
 * Description: Store-specific section for the Woo demo storefront.
 */
?>

<!-- wp:group {"align":"full","metadata":{"name":"Explore the collection"},"style":{"spacing":{"padding":{"top":"var:preset|spacing|70","bottom":"var:preset|spacing|70","left":"var:preset|spacing|50","right":"var:preset|spacing|50"},"margin":{"top":"0","bottom":"0"}}},"layout":{"type":"constrained"}} --><div class="wp-block-group alignfull" style="margin-top:0;margin-bottom:0;padding-top:var(--wp--preset--spacing--70);padding-right:var(--wp--preset--spacing--50);padding-bottom:var(--wp--preset--spacing--70);padding-left:var(--wp--preset--spacing--50)"><!-- wp:columns {"align":"wide","verticalAlignment":"center"} --><div class="wp-block-columns alignwide are-vertically-aligned-center"><!-- wp:column {"width":"45%"} --><div class="wp-block-column" style="flex-basis:45%"><!-- wp:heading {"level":2} --><h2 class="wp-block-heading">Find your room to grow</h2><!-- /wp:heading --><!-- wp:paragraph --><p>Browse furniture, decor, textiles, and tabletop pieces.</p><!-- /wp:paragraph --><?php if ( function_exists( 'wc_get_page_permalink' ) ) : ?>
<!-- wp:buttons --><div class="wp-block-buttons"><!-- wp:button --><div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">Explore the shop</a></div><!-- /wp:button --></div><!-- /wp:buttons --><?php endif; ?></div><!-- /wp:column --><!-- wp:column {"width":"55%"} --><div class="wp-block-column" style="flex-basis:55%"><!-- wp:image {"url":"<?php echo esc_url( get_stylesheet_directory_uri() ); ?>/assets/images/product-5.jpg","sizeSlug":"full","linkDestination":"none","aspectRatio":"1","scale":"cover"} --><figure class="wp-block-image size-full"><img src="<?php echo esc_url( get_stylesheet_directory_uri() ); ?>/assets/images/product-5.jpg" alt="Home &amp; Living collection preview" style="aspect-ratio:1;object-fit:cover"/></figure><!-- /wp:image --></div><!-- /wp:column --></div><!-- /wp:columns --></div><!-- /wp:group -->
