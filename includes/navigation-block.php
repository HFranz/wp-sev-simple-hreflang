<?php
/**
 * Registers a "Language Link" block that can be added inside the block-theme
 * Navigation block. It renders a menu item linking to the current page's
 * hreflang alternate for a chosen language — and renders nothing at all
 * (no <li>, not just hidden) when the current page has no such alternate.
 *
 * @package sevmatic
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	function () {
		wp_register_script(
			'sev-simple-hreflang-language-link',
			SEV_SIMPLE_HREFLANG_URL . 'blocks/language-link/index.js',
			array( 'wp-blocks', 'wp-block-editor', 'wp-element', 'wp-components', 'wp-i18n', 'wp-hooks' ),
			SEV_SIMPLE_HREFLANG_VERSION,
			true
		);

		wp_set_script_translations( 'sev-simple-hreflang-language-link', 'sev-simple-hreflang', SEV_SIMPLE_HREFLANG_PATH . 'languages' );

		register_block_type(
			SEV_SIMPLE_HREFLANG_PATH . 'blocks/language-link',
			array(
				'render_callback' => 'sevmatic_hreflang_render_language_link',
			)
		);
	}
);

add_action(
	'enqueue_block_editor_assets',
	function () {
		wp_enqueue_script( 'sev-simple-hreflang-language-link' );
	}
);

/**
 * Finds the alternate matching a given hreflang code.
 *
 * An exact match wins ("en-US" for "en-US"). Otherwise, a shorter target
 * also matches more specific codes, so "en" finds "en-US" or "en-GB" and
 * "zh-Hant" finds "zh-Hant-TW"; if there are several, the first one in the
 * list is taken. Comparison ignores case and accepts "_" as separator.
 *
 * @param array  $alternates      List of ['hreflang' => string, 'href' => string].
 * @param string $target_hreflang The hreflang code to look for, e.g. "en" or "en-US".
 * @return array{hreflang: string, href: string}|null
 */
function sevmatic_hreflang_find_alternate( array $alternates, string $target_hreflang ): ?array {
	$target = sevmatic_hreflang_comparable_code( $target_hreflang );

	if ( '' === $target ) {
		return null;
	}

	$prefix_match = null;

	foreach ( $alternates as $alternate ) {
		if ( empty( $alternate['hreflang'] ) || empty( $alternate['href'] ) ) {
			continue;
		}

		$code = sevmatic_hreflang_comparable_code( (string) $alternate['hreflang'] );

		if ( $code === $target ) {
			return $alternate;
		}

		// "x-default" isn't a language, so it only ever matches exactly.
		if ( null === $prefix_match && 'x-default' !== $code && 0 === strpos( $code, $target . '-' ) ) {
			$prefix_match = $alternate;
		}
	}

	return $prefix_match;
}

/**
 * Finds the href of the alternate matching a given hreflang code; see
 * sevmatic_hreflang_find_alternate() for the matching rules.
 *
 * @param array  $alternates      List of ['hreflang' => string, 'href' => string].
 * @param string $target_hreflang The hreflang code to look for, e.g. "en" or "en-US".
 */
function sevmatic_hreflang_find_alternate_href( array $alternates, string $target_hreflang ): ?string {
	$alternate = sevmatic_hreflang_find_alternate( $alternates, $target_hreflang );

	return null === $alternate ? null : $alternate['href'];
}

/**
 * Lowercased hreflang code with "-" as the only separator, for comparisons.
 *
 * @param string $code The hreflang code.
 */
function sevmatic_hreflang_comparable_code( string $code ): string {
	return strtolower( str_replace( '_', '-', trim( $code ) ) );
}

/**
 * Renders the "Language Link" block. Returns an empty string — so no <li>
 * is added to the navigation markup — when the current page has no hreflang
 * alternate matching the block's configured target language.
 *
 * @param array $attributes Block attributes.
 */
function sevmatic_hreflang_render_language_link( array $attributes ): string {
	$target_hreflang = isset( $attributes['hreflang'] ) ? trim( (string) $attributes['hreflang'] ) : '';

	if ( '' === $target_hreflang ) {
		return '';
	}

	$context = sevmatic_hreflang_get_current_context();

	if ( null === $context ) {
		return '';
	}

	$alternate = sevmatic_hreflang_find_alternate( $context['alternates'], $target_hreflang );

	if ( null === $alternate ) {
		return '';
	}

	$label = isset( $attributes['label'] ) ? trim( (string) $attributes['label'] ) : '';

	if ( '' === $label ) {
		$label = $target_hreflang;
	}

	$icon      = isset( $attributes['icon'] ) ? trim( (string) $attributes['icon'] ) : '';
	$icon_html = '' === $icon ? '' : sprintf( '<span class="wp-block-navigation-item__icon">%s</span>', esc_html( $icon ) );

	$tooltip      = isset( $attributes['tooltip'] ) ? trim( (string) $attributes['tooltip'] ) : '';
	$tooltip_html = '' === $tooltip ? '' : sprintf( ' title="%s"', esc_attr( $tooltip ) );

	$wrapper_attributes = get_block_wrapper_attributes( array( 'class' => 'wp-block-navigation-item' ) );

	return sprintf(
		'<li %1$s><a class="wp-block-navigation-item__content" href="%2$s" hreflang="%3$s"%6$s>%4$s<span class="wp-block-navigation-item__label">%5$s</span></a></li>',
		$wrapper_attributes,
		esc_url( $alternate['href'] ),
		// The language of the linked page, e.g. "en-US" even if the block targets just "en".
		esc_attr( sevmatic_hreflang_normalize_code( (string) $alternate['hreflang'] ) ?? $alternate['hreflang'] ),
		$icon_html,
		esc_html( $label ),
		$tooltip_html
	);
}
