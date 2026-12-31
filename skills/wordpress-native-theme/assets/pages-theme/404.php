<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
add_filter(
	'document_title_parts',
	function ( $xx_parts ) {
		return array_merge( $xx_parts, array( 'title' => wp_specialchars_decode( xx_attr( 'words.not_found' ), ENT_QUOTES ) ) );
	}
);
get_header();
?>
<div class="page-head">
<p>404</p>
<h1><?php xx_text( 'words.not_found' ); ?></h1>
<a class="button" href="<?php echo esc_url( xx_home() ); ?>"><?php xx_text( 'words.home' ); ?></a>
</div>
<?php
get_footer();
