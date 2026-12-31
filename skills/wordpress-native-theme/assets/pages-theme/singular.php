<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
get_header();
while ( have_posts() ) :
	the_post();
	?>
<article class="entry">
<header class="page-head">
<h1><?php the_title(); ?></h1>
	<?php if ( is_singular( 'post' ) ) : ?>
<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>
	<?php endif; ?>
</header>
	<?php the_post_thumbnail( 'large', array( 'class' => 'entry-photo' ) ); ?>
<div class="entry-content">
	<?php
	the_content();
	wp_link_pages();
	?>
</div>
</article>
	<?php
	if ( is_singular( 'post' ) ) {
		the_post_navigation(
			array(
				'prev_text' => '%title',
				'next_text' => '%title',
			)
		);
	}
endwhile;
get_footer();
