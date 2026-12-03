<?php
/**
 * Lets editors attach alternate-language versions to posts, pages, and
 * terms, output as <link rel="alternate" hreflang="…"> in <head> (plus a
 * self-referencing link to the current page).
 *
 * Deliberately no content block: hreflang annotations are only evaluated by
 * search engines in <head> (or via HTTP header or sitemap), not in the body.
 *
 * @package sevmatic
 */

defined( 'ABSPATH' ) || exit;

define( 'SEVMATIC_HREFLANG_META_KEY', 'hreflang_alternates' );

/**
 * Post types that get the hreflang field. Defaults to posts and pages;
 * extend it via the 'sev_simple_hreflang_post_types' filter.
 *
 * Example:
 *
 *     add_filter( 'sev_simple_hreflang_post_types', function ( $types ) {
 *         $types[] = 'product';
 *         return $types;
 *     } );
 *
 * @return string[]
 */
function sevmatic_hreflang_post_types(): array {
	$post_types = (array) apply_filters( 'sev_simple_hreflang_post_types', array( 'post', 'page' ) );

	return array_values( array_unique( array_filter( array_map( 'strval', $post_types ), 'post_type_exists' ) ) );
}

/**
 * Taxonomies that get the hreflang field. Defaults to categories; extend it
 * via the 'sev_simple_hreflang_taxonomies' filter (e.g. 'post_tag',
 * 'product_cat').
 *
 * @return string[]
 */
function sevmatic_hreflang_taxonomies(): array {
	$taxonomies = (array) apply_filters( 'sev_simple_hreflang_taxonomies', array( 'category' ) );

	return array_values( array_unique( array_filter( array_map( 'strval', $taxonomies ), 'taxonomy_exists' ) ) );
}

/**
 * Validates an hreflang code and returns it in its canonical spelling
 * (language lowercase, script title case, region uppercase), or null if it
 * isn't a valid code.
 *
 * Accepted: "x-default", or an ISO 639-1 language, optionally followed by an
 * ISO 15924 script and/or an ISO 3166-1 alpha-2 region ("de", "de-AT",
 * "zh-Hant", "zh-Hant-TW"). Underscores are accepted as separators, since
 * "en_US" is a common slip (it's the WordPress locale format).
 *
 * @param string $code The code as entered by the editor.
 */
function sevmatic_hreflang_normalize_code( string $code ): ?string {
	$code = str_replace( '_', '-', trim( $code ) );

	if ( 0 === strcasecmp( $code, 'x-default' ) ) {
		return 'x-default';
	}

	$parts = explode( '-', $code );

	if ( count( $parts ) > 3 ) {
		return null;
	}

	$codes    = sevmatic_hreflang_codes();
	$language = strtolower( array_shift( $parts ) );

	if ( ! in_array( $language, $codes['languages'], true ) ) {
		return null;
	}

	$normalized = $language;

	if ( $parts && 4 === strlen( $parts[0] ) ) {
		$script = ucfirst( strtolower( array_shift( $parts ) ) );

		if ( ! in_array( $script, $codes['scripts'], true ) ) {
			return null;
		}

		$normalized .= '-' . $script;
	}

	if ( $parts ) {
		$region = strtoupper( array_shift( $parts ) );

		if ( ! in_array( $region, $codes['regions'], true ) ) {
			return null;
		}

		$normalized .= '-' . $region;
	}

	// Anything left over (e.g. "de-DE-AT") is invalid.
	return $parts ? null : $normalized;
}

/**
 * Cleans up submitted hreflang rows: trims both fields, drops rows missing
 * either one, and brings valid codes into their canonical spelling. Invalid
 * codes are kept as entered, so the editor still sees (and can fix) them;
 * they're simply not output.
 *
 * @param mixed $rows List of ['hreflang' => string, 'href' => string].
 * @return array<int, array{hreflang: string, href: string}>
 */
function sevmatic_hreflang_sanitize_rows( $rows ): array {
	if ( ! is_array( $rows ) ) {
		return array();
	}

	$alternates = array();

	foreach ( $rows as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}

		$hreflang = isset( $row['hreflang'] ) ? sanitize_text_field( (string) $row['hreflang'] ) : '';
		$href     = isset( $row['href'] ) ? esc_url_raw( trim( (string) $row['href'] ) ) : '';

		if ( '' === $hreflang || '' === $href ) {
			continue;
		}

		$alternates[] = array(
			'hreflang' => sevmatic_hreflang_normalize_code( $hreflang ) ?? $hreflang,
			'href'     => $href,
		);
	}

	return $alternates;
}

add_action(
	'init',
	function () {
		$schema = array(
			'type'  => 'array',
			'items' => array(
				'type'       => 'object',
				'properties' => array(
					'hreflang' => array( 'type' => 'string' ),
					'href'     => array( 'type' => 'string' ),
				),
			),
		);

		foreach ( sevmatic_hreflang_post_types() as $post_type ) {
			// The block editor can only read/write meta through the REST API,
			// which only exposes meta for post types supporting custom fields.
			if ( ! post_type_supports( $post_type, 'custom-fields' ) ) {
				add_post_type_support( $post_type, 'custom-fields' );
			}

			register_post_meta(
				$post_type,
				SEVMATIC_HREFLANG_META_KEY,
				array(
					'type'              => 'array',
					'single'            => true,
					'default'           => array(),
					'show_in_rest'      => array( 'schema' => $schema ),
					'sanitize_callback' => 'sevmatic_hreflang_sanitize_rows',
					'auth_callback'     => function () {
						return current_user_can( 'edit_posts' );
					},
				)
			);
		}
	},
	// Late, so post types registered by themes/other plugins on 'init' exist.
	99
);

/**
 * Hides the meta from the classic "Custom Fields" box: it's an array that
 * box can't edit, and it has its own UI anyway.
 */
add_filter(
	'is_protected_meta',
	function ( $is_protected, $meta_key ) {
		return SEVMATIC_HREFLANG_META_KEY === $meta_key ? true : $is_protected;
	},
	10,
	2
);

add_action(
	'init',
	function () {
		wp_register_script(
			'sev-simple-hreflang-codes',
			SEV_SIMPLE_HREFLANG_URL . 'public/js/hreflang-codes.js',
			array( 'wp-i18n' ),
			SEV_SIMPLE_HREFLANG_VERSION,
			true
		);

		wp_add_inline_script(
			'sev-simple-hreflang-codes',
			'window.sevSimpleHreflangCodes = ' . wp_json_encode( sevmatic_hreflang_codes() ) . ';',
			'before'
		);

		wp_set_script_translations( 'sev-simple-hreflang-codes', 'sev-simple-hreflang', SEV_SIMPLE_HREFLANG_PATH . 'languages' );

		wp_register_script(
			'sev-simple-hreflang-sidebar',
			SEV_SIMPLE_HREFLANG_URL . 'public/js/hreflang-sidebar.js',
			array( 'sev-simple-hreflang-codes', 'wp-plugins', 'wp-edit-post', 'wp-element', 'wp-components', 'wp-data', 'wp-i18n' ),
			SEV_SIMPLE_HREFLANG_VERSION,
			true
		);

		wp_set_script_translations( 'sev-simple-hreflang-sidebar', 'sev-simple-hreflang', SEV_SIMPLE_HREFLANG_PATH . 'languages' );

		// Classic repeater form, used for terms (no block editor there) and
		// for post types edited with the classic editor.
		wp_register_script(
			'sev-simple-hreflang-term-repeater',
			SEV_SIMPLE_HREFLANG_URL . 'public/js/hreflang-term-repeater.js',
			array( 'sev-simple-hreflang-codes' ),
			SEV_SIMPLE_HREFLANG_VERSION,
			true
		);
	}
);

add_action(
	'enqueue_block_editor_assets',
	function () {
		$screen = get_current_screen();

		if ( $screen && in_array( $screen->post_type, sevmatic_hreflang_post_types(), true ) ) {
			wp_enqueue_script( 'sev-simple-hreflang-sidebar' );
		}
	}
);

add_action(
	'admin_enqueue_scripts',
	function ( $hook_suffix ) {
		$screen = get_current_screen();

		if ( ! $screen ) {
			return;
		}

		$is_term_screen = in_array( $hook_suffix, array( 'edit-tags.php', 'term.php' ), true )
			&& in_array( $screen->taxonomy, sevmatic_hreflang_taxonomies(), true );

		$is_classic_post_screen = in_array( $hook_suffix, array( 'post.php', 'post-new.php' ), true )
			&& ! $screen->is_block_editor()
			&& in_array( $screen->post_type, sevmatic_hreflang_post_types(), true );

		if ( $is_term_screen || $is_classic_post_screen ) {
			wp_enqueue_script( 'sev-simple-hreflang-term-repeater' );
		}
	}
);

/**
 * Renders the classic repeater form for an array of hreflang/URL rows. Used
 * on the add/edit term forms and in the classic-editor meta box; only the
 * container ID suffix, the URL placeholder, and the nonce differ.
 *
 * @param array  $alternates      List of ['hreflang' => string, 'href' => string].
 * @param string $id_suffix       Suffix for the container ID ("add", "edit", or "post").
 * @param string $url_placeholder Example URL shown in empty URL fields.
 * @param string $nonce_action    Nonce action ("sevmatic_hreflang_term" or "sevmatic_hreflang_post").
 */
function sevmatic_hreflang_render_repeater_fields( array $alternates, string $id_suffix, string $url_placeholder, string $nonce_action ): void {
	?>
	<div id="sevmatic-hreflang-rows-<?php echo esc_attr( $id_suffix ); ?>">
		<?php foreach ( $alternates as $index => $alternate ) : ?>
			<div class="sevmatic-hreflang-row">
				<input type="text" name="sevmatic_hreflang[<?php echo esc_attr( $index ); ?>][hreflang]" placeholder="en-US" value="<?php echo esc_attr( $alternate['hreflang'] ?? '' ); ?>" />
				<input type="url" name="sevmatic_hreflang[<?php echo esc_attr( $index ); ?>][href]" placeholder="<?php echo esc_attr( $url_placeholder ); ?>" value="<?php echo esc_attr( $alternate['href'] ?? '' ); ?>" />
				<button type="button" class="button sevmatic-hreflang-remove-row"><?php esc_html_e( 'Remove', 'sev-simple-hreflang' ); ?></button>
			</div>
		<?php endforeach; ?>
	</div>
	<button type="button" class="button sevmatic-hreflang-add-row" data-target="sevmatic-hreflang-rows-<?php echo esc_attr( $id_suffix ); ?>" data-remove-label="<?php esc_attr_e( 'Remove', 'sev-simple-hreflang' ); ?>" data-url-placeholder="<?php echo esc_attr( $url_placeholder ); ?>">
		<?php esc_html_e( 'Add language version', 'sev-simple-hreflang' ); ?>
	</button>
	<p class="description">
		<?php esc_html_e( 'Output as <link rel="alternate" hreflang="…"> in the <head> of this page.', 'sev-simple-hreflang' ); ?>
	</p>
	<?php
	wp_nonce_field( $nonce_action, $nonce_action . '_nonce' );
}

/**
 * Reads the submitted repeater rows from $_POST, if the given nonce is
 * present and valid. Returns null if the request didn't come from the form.
 *
 * @param string $nonce_action Nonce action the form was rendered with.
 * @return array<int, array{hreflang: string, href: string}>|null
 */
function sevmatic_hreflang_get_submitted_rows( string $nonce_action ): ?array {
	$nonce_name = $nonce_action . '_nonce';

	if ( ! isset( $_POST[ $nonce_name ] )
		|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ $nonce_name ] ) ), $nonce_action ) ) {
		return null;
	}

	$raw_rows = isset( $_POST['sevmatic_hreflang'] ) && is_array( $_POST['sevmatic_hreflang'] )
		? wp_unslash( $_POST['sevmatic_hreflang'] ) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each row is sanitized in sevmatic_hreflang_sanitize_rows().
		: array();

	return sevmatic_hreflang_sanitize_rows( $raw_rows );
}

/**
 * Hooks the repeater form and its save handler into every enabled taxonomy.
 */
add_action(
	'init',
	function () {
		foreach ( sevmatic_hreflang_taxonomies() as $taxonomy ) {
			add_action(
				"{$taxonomy}_add_form_fields",
				function () {
					?>
					<div class="form-field">
						<label><?php esc_html_e( 'hreflang (alternate language versions)', 'sev-simple-hreflang' ); ?></label>
						<?php sevmatic_hreflang_render_repeater_fields( array(), 'add', 'https://example.com/en/category/', 'sevmatic_hreflang_term' ); ?>
					</div>
					<?php
				}
			);

			add_action(
				"{$taxonomy}_edit_form_fields",
				function ( WP_Term $term ) {
					$alternates = get_term_meta( $term->term_id, SEVMATIC_HREFLANG_META_KEY, true );

					if ( ! is_array( $alternates ) ) {
						$alternates = array();
					}
					?>
					<tr class="form-field">
						<th scope="row"><label><?php esc_html_e( 'hreflang (alternate language versions)', 'sev-simple-hreflang' ); ?></label></th>
						<td><?php sevmatic_hreflang_render_repeater_fields( $alternates, 'edit', 'https://example.com/en/category/', 'sevmatic_hreflang_term' ); ?></td>
					</tr>
					<?php
				}
			);

			add_action( "create_{$taxonomy}", 'sevmatic_hreflang_save_term_meta' );
			add_action( "edited_{$taxonomy}", 'sevmatic_hreflang_save_term_meta' );
		}
	},
	99
);

/**
 * Saves the hreflang rows for a term. Runs both on create and on edit
 * (create_{$taxonomy}/edited_{$taxonomy} fire regardless of whether the
 * request came in classically or via AJAX).
 *
 * @param int $term_id The term ID of the saved term.
 */
function sevmatic_hreflang_save_term_meta( int $term_id ): void {
	if ( ! current_user_can( 'edit_term', $term_id ) ) {
		return;
	}

	$alternates = sevmatic_hreflang_get_submitted_rows( 'sevmatic_hreflang_term' );

	if ( null === $alternates ) {
		return;
	}

	if ( empty( $alternates ) ) {
		delete_term_meta( $term_id, SEVMATIC_HREFLANG_META_KEY );
	} else {
		update_term_meta( $term_id, SEVMATIC_HREFLANG_META_KEY, $alternates );
	}
}

/**
 * Meta box for post types edited with the classic editor (e.g. WooCommerce
 * products). Hidden in the block editor, which uses the sidebar panel.
 */
add_action(
	'add_meta_boxes',
	function () {
		add_meta_box(
			'sev-simple-hreflang',
			__( 'hreflang (alternate language versions)', 'sev-simple-hreflang' ),
			function ( WP_Post $post ) {
				$alternates = get_post_meta( $post->ID, SEVMATIC_HREFLANG_META_KEY, true );

				sevmatic_hreflang_render_repeater_fields(
					is_array( $alternates ) ? $alternates : array(),
					'post',
					'https://example.com/en/page/',
					'sevmatic_hreflang_post'
				);
			},
			sevmatic_hreflang_post_types(),
			'normal',
			'default',
			array( '__back_compat_meta_box' => true )
		);
	}
);

/**
 * Saves the hreflang rows submitted through the classic-editor meta box.
 * Block-editor saves go through the REST API instead and never carry the
 * meta box nonce, so they're ignored here.
 *
 * @param int $post_id The ID of the saved post.
 */
function sevmatic_hreflang_save_post_meta( int $post_id ): void {
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}

	if ( ! in_array( get_post_type( $post_id ), sevmatic_hreflang_post_types(), true ) ) {
		return;
	}

	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$alternates = sevmatic_hreflang_get_submitted_rows( 'sevmatic_hreflang_post' );

	if ( null === $alternates ) {
		return;
	}

	if ( empty( $alternates ) ) {
		delete_post_meta( $post_id, SEVMATIC_HREFLANG_META_KEY );
	} else {
		update_post_meta( $post_id, SEVMATIC_HREFLANG_META_KEY, $alternates );
	}
}
add_action( 'save_post', 'sevmatic_hreflang_save_post_meta' );

/**
 * Resolves the URL and stored hreflang alternates for the currently
 * requested view, if it's one of the supported contexts (singular view of an
 * enabled post type, static posts page, archive of an enabled taxonomy).
 * Returns null if none of those apply.
 */
function sevmatic_hreflang_get_current_context(): ?array {
	if ( is_singular( sevmatic_hreflang_post_types() ) ) {
		$post_id    = get_queried_object_id();
		$url        = get_permalink( $post_id );
		$alternates = get_post_meta( $post_id, SEVMATIC_HREFLANG_META_KEY, true );
	} elseif ( is_home() && ! is_front_page() ) {
		// Static posts page (Settings > Reading > "Posts page"): rendered as
		// an archive, so is_singular() is false here even though the page
		// has its own ID with its own post meta.
		$post_id = (int) get_option( 'page_for_posts' );

		if ( ! $post_id ) {
			return null;
		}

		$url        = get_permalink( $post_id );
		$alternates = get_post_meta( $post_id, SEVMATIC_HREFLANG_META_KEY, true );
	} elseif ( is_category() || is_tag() || is_tax() ) {
		$term = get_queried_object();

		if ( ! $term instanceof WP_Term || ! in_array( $term->taxonomy, sevmatic_hreflang_taxonomies(), true ) ) {
			return null;
		}

		$url = get_term_link( $term );

		if ( is_wp_error( $url ) ) {
			return null;
		}

		$alternates = get_term_meta( $term->term_id, SEVMATIC_HREFLANG_META_KEY, true );
	} else {
		return null;
	}

	if ( ! $url ) {
		return null;
	}

	return array(
		'url'        => $url,
		'alternates' => is_array( $alternates ) ? $alternates : array(),
	);
}

/**
 * The site language as a valid hreflang code. WordPress locale variants
 * like "de_DE_formal" come out of get_bloginfo( 'language' ) as
 * "de-DE-formal", which isn't a valid hreflang code, so trailing parts are
 * dropped until the rest is valid ("de-DE").
 */
function sevmatic_hreflang_site_language(): string {
	$language = (string) get_bloginfo( 'language' );
	$parts    = explode( '-', str_replace( '_', '-', $language ) );

	while ( $parts ) {
		$normalized = sevmatic_hreflang_normalize_code( implode( '-', $parts ) );

		if ( null !== $normalized ) {
			return $normalized;
		}

		array_pop( $parts );
	}

	return $language;
}

add_action(
	'wp_head',
	function () {
		$context = sevmatic_hreflang_get_current_context();

		if ( null === $context ) {
			return;
		}

		$self_hreflang = sevmatic_hreflang_site_language();
		$links         = array();

		foreach ( $context['alternates'] as $alternate ) {
			if ( empty( $alternate['hreflang'] ) || empty( $alternate['href'] ) ) {
				continue;
			}

			// Invalid codes are ignored by search engines anyway; the editor
			// shows a warning for them.
			$hreflang = sevmatic_hreflang_normalize_code( (string) $alternate['hreflang'] );

			if ( null === $hreflang ) {
				continue;
			}

			// Avoid a duplicate if the page was also entered as its own alternate by mistake.
			if ( 0 === strcasecmp( $hreflang, $self_hreflang ) ) {
				continue;
			}

			$links[] = array( $hreflang, $alternate['href'] );
		}

		// A self-referencing link on its own carries no information, so it's
		// only output alongside at least one actual alternate.
		if ( empty( $links ) ) {
			return;
		}

		// Self-referencing hreflang: Google's guidelines recommend that a
		// page with hreflang annotations also list itself as an alternate.
		array_unshift( $links, array( $self_hreflang, $context['url'] ) );

		foreach ( $links as $link ) {
			printf(
				'<link rel="alternate" hreflang="%s" href="%s" />' . "\n",
				esc_attr( $link[0] ),
				esc_url( $link[1] )
			);
		}
	},
	3 // Right after the feed links (feed_links() runs at priority 2), instead of behind rsd_link, wlwmanifest_link, etc. (priority 10).
);
