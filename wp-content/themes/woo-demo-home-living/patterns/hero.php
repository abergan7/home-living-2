<?php
/**
 * Title: Category-led home hero
 * Slug: woo-demo-home-living/hero
 * Categories: featured
 * Description: An introduction followed by two featured home categories.
 * Viewport width: 1440
 *
 * @package purple
 */

$categories      = array(
	'furniture' => array( 'Furniture', 'Thoughtful shapes for the rooms you live in.', 'product-5.jpg', 'Nesting oak side tables' ),
	'tabletop'  => array( 'Tabletop', 'Everyday pieces worth setting out.', 'product-2.jpg', 'Stoneware dinner plate' ),
);
$image_directory = get_stylesheet_directory_uri() . '/assets/images/';
?>

<!-- wp:group {"align":"full","className":"demo-home-hero","backgroundColor":"theme-5","layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull demo-home-hero has-theme-5-background-color has-background">
<!-- wp:group {"align":"wide","className":"demo-home-intro","layout":{"type":"constrained"}} -->
<div class="wp-block-group alignwide demo-home-intro">
<!-- wp:paragraph {"fontSize":"small"} --><p class="has-small-font-size">Home &amp; Living</p><!-- /wp:paragraph -->
<!-- wp:heading {"level":2,"fontSize":"xx-large"} --><h2 class="wp-block-heading has-xx-large-font-size">Make room for the everyday</h2><!-- /wp:heading -->
<!-- wp:paragraph --><p>Warm lighting, useful objects, and inviting textures for the spaces you call home.</p><!-- /wp:paragraph -->
</div><!-- /wp:group -->
<!-- wp:columns {"align":"wide","className":"demo-home-tiles"} -->
<div class="wp-block-columns alignwide demo-home-tiles">
<?php
foreach ( $categories as $slug => list( $category_title, $description, $image, $alt ) ) :
	$url = woo_demo_home_living_category_url( $slug );
	?>
<!-- wp:column --><div class="wp-block-column">
<!-- wp:group {"className":"demo-home-tile","backgroundColor":"theme-1","layout":{"type":"constrained"}} --><div class="wp-block-group demo-home-tile has-theme-1-background-color has-background">
<!-- wp:image {"sizeSlug":"full","linkDestination":"<?php echo $url ? 'custom' : 'none'; ?>"} -->
<figure class="wp-block-image size-full">
	<?php if ( $url ) : ?>
		<a href="<?php echo esc_url( $url ); ?>">
	<?php endif; ?>
	<img src="<?php echo esc_url( $image_directory . $image ); ?>" alt="<?php echo esc_attr( $alt ); ?>"/>
	<?php if ( $url ) : ?>
		</a>
	<?php endif; ?>
</figure><!-- /wp:image -->
<!-- wp:heading {"level":3,"fontSize":"x-large"} --><h3 class="wp-block-heading has-x-large-font-size"><?php woo_demo_home_living_render_category_heading( $category_title, $url ); ?></h3><!-- /wp:heading -->
<!-- wp:paragraph --><p><?php echo esc_html( $description ); ?></p><!-- /wp:paragraph -->
</div><!-- /wp:group -->
</div><!-- /wp:column -->
<?php endforeach; ?>
</div><!-- /wp:columns -->
</div><!-- /wp:group -->
