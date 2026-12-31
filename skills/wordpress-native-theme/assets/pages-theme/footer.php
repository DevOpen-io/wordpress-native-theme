<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$xx_privacy = get_privacy_policy_url();
?>
</main>
<footer class="site-footer">
<p>© <?php echo esc_html( wp_date( 'Y' ) . ' ' . get_bloginfo( 'name' ) ); ?></p>
<?php xx_menu( 'footer' ); ?>
<?php if ( $xx_privacy && ! has_nav_menu( 'footer' ) ) : ?>
<a href="<?php echo esc_url( $xx_privacy ); ?>"><?php xx_text( 'words.privacy' ); ?></a>
<?php endif; ?>
</footer>
<?php wp_footer(); ?>
</body>
</html>
