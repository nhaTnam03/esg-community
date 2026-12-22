<?php
/** Homepage contact section. */
defined( 'ABSPATH' ) || exit;

$email = class_exists( 'ESG_Channels' ) ? ESG_Channels::get( 'email' ) : 'hello@esgcommunity.vn';
?>
<section id="contact" class="esg-home-contact" aria-labelledby="esg-home-contact-title">
	<div class="esg-home-contact-inner">
		<div class="esg-home-contact-info">
			<div>
				<h2 id="esg-home-contact-title">Liên Hệ</h2>
				<p>Hãy kết nối với chúng tôi để cùng thảo luận về các giải pháp phát triển bền vững và cơ hội hợp tác.</p>
				<a class="esg-home-contact-email" href="mailto:<?php echo esc_attr( $email ); ?>">
					<span aria-hidden="true"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg></span>
					<?php echo esc_html( $email ); ?>
				</a>
			</div>
			<?php if ( class_exists( 'ESG_Channels' ) ) : ?>
				<div class="esg-home-contact-socials">
					<p>Theo dõi chúng tôi</p>
					<?php echo ESG_Channels::render_social_icons( 'contact' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</div>
			<?php endif; ?>
		</div>
		<div class="esg-paper-card esg-home-contact-form">
			<?php echo do_shortcode( '[esg_contact_form compact="yes"]' ); ?>
		</div>
	</div>
</section>
