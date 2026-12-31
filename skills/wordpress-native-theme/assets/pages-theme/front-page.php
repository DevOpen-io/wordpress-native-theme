<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
get_header();
?>
<?php if ( xx_shows( 'hero' ) ) : ?>
<section class="hero" id="hero">
<h1><?php xx_text( 'hero.title' ); ?></h1>
<p class="lead"><?php xx_text( 'hero.lead' ); ?></p>
<a class="button" href="<?php xx_url( 'hero.link' ); ?>"><?php xx_text( 'hero.button' ); ?></a>
<?php xx_image( 'hero.photo', array( 'class' => 'hero-photo', 'loading' => 'eager', 'fetchpriority' => 'high' ) ); ?>
</section>
<?php endif; ?>
<?php if ( xx_shows( 'about' ) ) : ?>
<section class="about" id="about">
<h2><?php xx_text( 'about.title' ); ?></h2>
<p><?php xx_text( 'about.text' ); ?></p>
</section>
<?php endif; ?>
<?php
$xx_posts = new WP_Query(
	array(
		'posts_per_page'      => 3,
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
	)
);
if ( xx_shows( 'news' ) && $xx_posts->have_posts() ) :
	?>
<section class="news" id="news">
<h2><?php xx_text( 'news.title' ); ?></h2>
<div class="cards">
	<?php
	while ( $xx_posts->have_posts() ) {
		$xx_posts->the_post();
		get_template_part( 'card' );
	}
	wp_reset_postdata();
	?>
</div>
	<?php if ( get_option( 'page_for_posts' ) ) : ?>
<a class="more" href="<?php echo esc_url( get_post_type_archive_link( 'post' ) ); ?>"><?php xx_text( 'news.all' ); ?></a>
	<?php endif; ?>
</section>
<?php endif; ?>
<?php if ( xx_shows( 'contact' ) ) : ?>
<section class="contact" id="contact">
<h2><?php xx_text( 'contact.title' ); ?></h2>
	<?php get_template_part( 'contact-form' ); ?>
</section>
<?php endif; ?>
<?php
get_footer();
