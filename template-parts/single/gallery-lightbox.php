<?php
/**
 * Gallery lightbox overlay, shared by the grid and slider gallery layouts.
 */

defined( 'ABSPATH' ) || exit;
?>
<div id="lightbox" class="fixed inset-0 z-lightbox hidden bg-void/95 backdrop-blur-sm">
	<div class="absolute inset-0 flex flex-col">
		<div class="h-header shrink-0 flex items-center justify-between px-5 border-b border-iron">
			<span id="lbNum" class="font-mono text-meta text-azure">001 / 001</span>
			<div class="flex items-center gap-2">
				<a id="lbFile" href="#" class="hidden sm:flex h-control px-4 rounded-card border border-iron font-mono text-eyebrow text-smoke hover:text-paper hover:border-steel items-center gap-2 leading-none" target="_blank" rel="noopener"><i class="fa-solid fa-download text-meta" aria-hidden="true"></i> <?php esc_html_e( 'Full size', 'nightshade' ); ?></a>
				<button id="lbClose" type="button" class="h-control px-4 rounded-card border border-iron text-ui text-paper hover:border-steel flex items-center gap-2 leading-none"><?php esc_html_e( 'Close', 'nightshade' ); ?> <span class="font-mono text-eyebrow text-smoke">ESC</span></button>
			</div>
		</div>
		<div class="flex-1 min-h-0 grid place-items-center p-5">
			<img id="lbImg" src="" alt="<?php esc_attr_e( 'Gallery image', 'nightshade' ); ?>" class="max-h-full max-w-full object-contain rounded-card">
		</div>
		<div class="shrink-0 px-5 pb-6 pt-2 flex flex-wrap items-center justify-center gap-4">
			<button id="lbPrev" type="button" class="w-10 h-control-lg rounded-card border border-iron text-paper grid place-items-center hover:border-azure hover:text-azure" aria-label="<?php esc_attr_e( 'Previous frame', 'nightshade' ); ?>"><i class="fa-solid fa-chevron-left text-ui" aria-hidden="true"></i></button>
			<div class="text-center max-w-intro">
				<p id="lbCap" class="text-ui text-bone"></p>
			</div>
			<button id="lbNext" type="button" class="w-10 h-control-lg rounded-card border border-iron text-paper grid place-items-center hover:border-azure hover:text-azure" aria-label="<?php esc_attr_e( 'Next frame', 'nightshade' ); ?>"><i class="fa-solid fa-chevron-right text-ui" aria-hidden="true"></i></button>
		</div>
	</div>
</div>
