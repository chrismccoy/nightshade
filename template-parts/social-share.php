<?php
/**
 * Social share buttons. URLs are built server-side; no third-party JavaScript.
 */

defined( 'ABSPATH' ) || exit;

$nightshade_url   = rawurlencode( get_permalink() );
$nightshade_title = rawurlencode( get_the_title() );

$nightshade_networks = [
	'x'        => [
		'label' => __( 'Share on X', 'nightshade' ),
		'icon'  => 'fa-brands fa-x-twitter',
		'url'   => 'https://twitter.com/intent/tweet?url=' . $nightshade_url . '&text=' . $nightshade_title,
	],
	'facebook' => [
		'label' => __( 'Share on Facebook', 'nightshade' ),
		'icon'  => 'fa-brands fa-facebook',
		'url'   => 'https://www.facebook.com/sharer/sharer.php?u=' . $nightshade_url,
	],
	'linkedin' => [
		'label' => __( 'Share on LinkedIn', 'nightshade' ),
		'icon'  => 'fa-brands fa-linkedin',
		'url'   => 'https://www.linkedin.com/sharing/share-offsite/?url=' . $nightshade_url,
	],
	'reddit'   => [
		'label' => __( 'Share on Reddit', 'nightshade' ),
		'icon'  => 'fa-brands fa-reddit',
		'url'   => 'https://www.reddit.com/submit?url=' . $nightshade_url . '&title=' . $nightshade_title,
	],
	'email'    => [
		'label' => __( 'Share by email', 'nightshade' ),
		'icon'  => 'fa-regular fa-envelope',
		'url'   => 'mailto:?subject=' . $nightshade_title . '&body=' . $nightshade_url,
	],
];
?>
<div class="flex items-center gap-2" role="group" aria-label="<?php esc_attr_e( 'Share', 'nightshade' ); ?>">
	<?php foreach ( $nightshade_networks as $nightshade_net ) : ?>
		<a href="<?php echo esc_url( $nightshade_net['url'] ); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php echo esc_attr( $nightshade_net['label'] ); ?>" class="h-control w-control rounded-card border border-iron bg-carbon text-paper hover:border-steel hover:bg-graphite grid place-items-center leading-none">
			<i class="<?php echo esc_attr( $nightshade_net['icon'] ); ?> text-meta" aria-hidden="true"></i>
			<span class="sr-only"><?php echo esc_html( $nightshade_net['label'] ); ?></span>
		</a>
	<?php endforeach; ?>
</div>
