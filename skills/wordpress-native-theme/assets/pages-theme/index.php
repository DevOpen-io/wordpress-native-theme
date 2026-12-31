<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
get_header();
?>
<div class="page-head">
<h1>
<?php
if ( is_search() ) {
	xx_text( 'words.search' );
	echo ' “' . esc_html( get_search_query( false ) ) . '”';
} elseif ( is_home() && get_option( 'page_for_posts' ) ) {
	single_post_title();
} elseif ( is_home() ) {
	xx_text( 'words.blog' );
} else {
	echo wp_kses_post( get_the_archive_title() );
}
?>
</h1>
</div>
<?php if ( have_posts() ) : ?>
<div class="cards">
	<?php
	while ( have_posts() ) {
		the_post();
		get_template_part( 'card' );
	}
	?>
</div>
	<?php
	the_posts_pagination(
		array(
			'prev_text' => xx_attr( 'words.newer' ),
			'next_text' => xx_attr( 'words.older' ),
		)
	);
	?>
<?php else : ?>
<p class="empty"><?php xx_text( 'words.nothing' ); ?></p>
<?php endif; ?>
<?php
get_footer();
