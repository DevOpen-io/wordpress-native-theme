<?php
if ( ! defined( 'ABSPATH' ) || ! defined( 'XX_FORMS' ) ) {
	return;
}
$xx_types = array(
	'email' => 'email',
	'phone' => 'tel',
);
$xx_hints = array(
	'name'  => 'name',
	'email' => 'email',
	'phone' => 'tel',
);
?>
<form class="form" data-form="contact" data-send="<?php echo esc_url( rest_url( 'xx/v1/submit' ) ); ?>">
<?php foreach ( XX_FORMS['contact']['fields'] as $xx_k => $xx_field ) : ?>
<label for="contact-<?php echo esc_attr( $xx_k ); ?>"><?php xx_text( 'contact.' . $xx_k ); ?></label>
	<?php if ( 'textarea' === $xx_field['type'] ) : ?>
<textarea id="contact-<?php echo esc_attr( $xx_k ); ?>" name="<?php echo esc_attr( $xx_k ); ?>" rows="5" maxlength="<?php echo (int) $xx_field['max']; ?>"<?php echo empty( $xx_field['required'] ) ? '' : ' required'; ?>></textarea>
	<?php else : ?>
<input id="contact-<?php echo esc_attr( $xx_k ); ?>" name="<?php echo esc_attr( $xx_k ); ?>" type="<?php echo esc_attr( $xx_types[ $xx_field['type'] ] ?? 'text' ); ?>" autocomplete="<?php echo esc_attr( $xx_hints[ $xx_field['type'] ] ?? 'on' ); ?>" maxlength="<?php echo (int) $xx_field['max']; ?>"<?php echo empty( $xx_field['required'] ) ? '' : ' required'; ?>>
	<?php endif; ?>
<?php endforeach; ?>
<label class="consent"><input type="checkbox" name="consent" value="1" required> <span><?php xx_text( 'contact.consent' ); ?></span></label>
<?php if ( get_privacy_policy_url() ) : ?>
<a class="more" href="<?php echo esc_url( get_privacy_policy_url() ); ?>" target="_blank" rel="noopener"><?php xx_text( 'words.privacy' ); ?></a>
<?php endif; ?>
<button class="button" type="submit"><?php xx_text( 'contact.send' ); ?></button>
<p class="form-message" role="status"></p>
<span hidden data-message="ok"><?php xx_text( 'contact.ok' ); ?></span>
<span hidden data-message="fail"><?php xx_text( 'contact.fail' ); ?></span>
</form>
