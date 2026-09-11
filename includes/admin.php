<?php
/**
 * Adds "Support" and star-rating links to the plugin's row on the Plugins
 * list page, alongside "Visit plugin site" etc.
 *
 * @package sevmatic
 */

defined( 'ABSPATH' ) || exit;

add_filter(
	'plugin_row_meta',
	function ( array $links, string $plugin_file ): array {
		if ( plugin_basename( SEV_SIMPLE_HREFLANG_FILE ) !== $plugin_file ) {
			return $links;
		}

		$links[] = sprintf(
			'<a href="%s" target="_blank" aria-label="%s" style="vertical-align:text-bottom;">%s</a>',
			esc_url( 'https://wordpress.org/support/plugin/sev-simple-hreflang/reviews/#new-post' ),
			esc_attr__( 'Rate SEV Simple hreflang', 'sev-simple-hreflang' ),
			str_repeat( '<span class="dashicons dashicons-star-filled" style="font-size:16px;width:16px;height:16px;color:#ffb900;"></span>', 5 )
		);

		$links[] = sprintf(
			'<a href="%s" target="_blank">%s</a>',
			esc_url( 'https://wordpress.org/support/plugin/sev-simple-hreflang/' ),
			esc_html__( 'Support', 'sev-simple-hreflang' )
		);

		return $links;
	},
	10,
	2
);
