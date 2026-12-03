/**
 * Shared hreflang code validation for the block editor sidebar and the
 * classic repeater form. Mirrors sevmatic_hreflang_normalize_code() in
 * includes/hreflang.php; the valid subtags are passed in from PHP as
 * window.sevSimpleHreflangCodes.
 */
( function ( i18n ) {
	'use strict';

	var __ = i18n.__;
	var sprintf = i18n.sprintf;
	var codes = window.sevSimpleHreflangCodes || { languages: [], scripts: [], regions: [] };

	/**
	 * Returns the code in its canonical spelling, or null if it's invalid.
	 *
	 * @param {string} code
	 * @return {?string}
	 */
	function normalize( code ) {
		code = String( code || '' ).trim().replace( /_/g, '-' );

		if ( code.toLowerCase() === 'x-default' ) {
			return 'x-default';
		}

		var parts = code.split( '-' );

		if ( parts.length > 3 ) {
			return null;
		}

		var language = parts.shift().toLowerCase();

		if ( codes.languages.indexOf( language ) === -1 ) {
			return null;
		}

		var normalized = language;

		if ( parts.length && parts[ 0 ].length === 4 ) {
			var script = parts.shift();
			script = script.charAt( 0 ).toUpperCase() + script.slice( 1 ).toLowerCase();

			if ( codes.scripts.indexOf( script ) === -1 ) {
				return null;
			}

			normalized += '-' + script;
		}

		if ( parts.length ) {
			var region = parts.shift().toUpperCase();

			if ( codes.regions.indexOf( region ) === -1 ) {
				return null;
			}

			normalized += '-' + region;
		}

		return parts.length ? null : normalized;
	}

	/**
	 * Returns a hint for the editor about the entered code, or '' if there's
	 * nothing to say (empty or already canonical).
	 *
	 * @param {string} code
	 * @return {string}
	 */
	function hint( code ) {
		var trimmed = String( code || '' ).trim();

		if ( trimmed === '' ) {
			return '';
		}

		var normalized = normalize( trimmed );

		if ( normalized === null ) {
			return __( 'Not a valid hreflang code, so this entry will not be output. Use a language code ("en"), language and country ("en-GB"), or "x-default".', 'sev-simple-hreflang' );
		}

		if ( normalized !== trimmed ) {
			/* translators: %s: the corrected hreflang code, e.g. "en-US". */
			return sprintf( __( 'Will be saved as "%s".', 'sev-simple-hreflang' ), normalized );
		}

		return '';
	}

	window.sevSimpleHreflang = {
		normalize: normalize,
		hint: hint,
	};
} )( window.wp.i18n );
