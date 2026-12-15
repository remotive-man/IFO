<?php
/**
 * Title: IFO obituary header
 * Slug: ifo/obituary-header
 * Categories: text
 * Inserter: no
 * Description: In memoriam band for the Obituary page: the grave of Isma'il and Lois Lamya' al Faruqi.
 *
 * @package IFO
 */

$ifo_memorial = get_theme_file_uri( 'assets/img/memorial.webp' );
?>
<!-- wp:group {"className":"ifo-memorial","layout":{"type":"default"}} -->
<div class="wp-block-group ifo-memorial">
	<!-- wp:image {"sizeSlug":"large","linkDestination":"none","className":"ifo-memorial__photo"} -->
	<figure class="wp-block-image size-large ifo-memorial__photo"><img src="<?php echo esc_url( $ifo_memorial ); ?>" alt="<?php echo esc_attr__( 'The grave of Dr. Isma’il Raji al Faruqi and Dr. Lois Lamya’ Ibsen al Faruqi', 'ifo' ); ?>" /></figure>
	<!-- /wp:image -->
	<!-- wp:group {"className":"ifo-memorial__text","layout":{"type":"default"}} -->
	<div class="wp-block-group ifo-memorial__text">
		<!-- wp:paragraph {"className":"ifo-memorial__kicker"} -->
		<p class="ifo-memorial__kicker"><?php esc_html_e( 'In memoriam', 'ifo' ); ?></p>
		<!-- /wp:paragraph -->
		<!-- wp:paragraph {"className":"ifo-memorial__names"} -->
		<p class="ifo-memorial__names"><?php esc_html_e( 'Dr. Isma’il Raji al Faruqi', 'ifo' ); ?> <span>1921 – 1986</span></p>
		<!-- /wp:paragraph -->
		<!-- wp:paragraph {"className":"ifo-memorial__names"} -->
		<p class="ifo-memorial__names"><?php esc_html_e( 'Dr. Lois Lamya’ al Faruqi', 'ifo' ); ?> <span>1926 – 1986</span></p>
		<!-- /wp:paragraph -->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->
