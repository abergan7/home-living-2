<?php
/**
 * Title: Categories
 * Slug: woo-demo-home-living/categories
 * Categories: featured
 * Description: Store-specific section for the Woo demo storefront.
 */

$categories      = array(
	'lighting' => array( 'Lighting', 'product-1.jpg', 'Lighting product preview' ),
	'tabletop' => array( 'Tabletop', 'product-2.jpg', 'Tabletop product preview' ),
);
$image_directory = get_stylesheet_directory_uri() . '/assets/images/';
?>

<!-- wp:group {"align":"full","metadata":{"name":"Featured categories"},"style":{"spacing":{"padding":{"top":"var:preset|spacing|70","bottom":"var:preset|spacing|70","left":"var:preset|spacing|50","right":"var:preset|spacing|50"},"margin":{"top":"0","bottom":"0"}}},"layout":{"type":"constrained"}} --><div class="wp-block-group alignfull" style="margin-top:0;margin-bottom:0;padding-top:var(--wp--preset--spacing--70);padding-right:var(--wp--preset--spacing--50);padding-bottom:var(--wp--preset--spacing--70);padding-left:var(--wp--preset--spacing--50)">
<!-- wp:heading {"align":"wide","level":2} --><h2 class="wp-block-heading alignwide">Shop by category</h2><!-- /wp:heading -->
<!-- wp:columns {"align":"wide","verticalAlignment":"center"} --><div class="wp-block-columns alignwide are-vertically-aligned-center">
<?php
foreach ( $categories as $slug => list( $category_title, $image, $alt ) ) :
	$url = woo_demo_home_living_category_url( $slug );
	?>
<!-- wp:column --><div class="wp-block-column">
<!-- wp:image {"sizeSlug":"full","linkDestination":"none","aspectRatio":"1","scale":"cover"} --><figure class="wp-block-image size-full"><img src="<?php echo esc_url( $image_directory . $image ); ?>" alt="<?php echo esc_attr( $alt ); ?>" style="aspect-ratio:1;object-fit:cover"/></figure><!-- /wp:image -->
<!-- wp:heading {"level":3} --><h3 class="wp-block-heading"><?php woo_demo_home_living_render_category_heading( $category_title, $url ); ?></h3><!-- /wp:heading -->
</div><!-- /wp:column -->
<?php endforeach; ?>
</div><!-- /wp:columns -->
</div><!-- /wp:group -->
