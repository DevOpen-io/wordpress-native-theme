<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( 'site' !== xx_page_type() ) {
	get_template_part( 'text-page' );
	return;
}

$xx_lang = xx_lang();
?><!DOCTYPE html>
<html <?php language_attributes(); ?><?php echo xx_attributes( $xx_lang, 'html' ); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<?php wp_head(); ?>
<?php echo xx_part( $xx_lang, 'head' ); ?>
<?php xx_child_theme_style(); ?>
<?php do_action( 'xx_head_end' ); ?>
</head>
<body<?php echo xx_attributes( $xx_lang, 'body' ); ?>>
<?php wp_body_open(); ?>
<?php echo xx_part( $xx_lang, 'body' ); ?>
<?php wp_footer(); ?>
</body>
</html>
