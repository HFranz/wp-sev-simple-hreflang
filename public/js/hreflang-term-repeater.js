( function () {
	'use strict';

	function createRow( index, removeLabel, urlPlaceholder ) {
		var row = document.createElement( 'div' );
		row.className = 'sevmatic-hreflang-row';

		var hreflangInput = document.createElement( 'input' );
		hreflangInput.type = 'text';
		hreflangInput.name = 'sevmatic_hreflang[' + index + '][hreflang]';
		hreflangInput.placeholder = 'en-US';

		var hrefInput = document.createElement( 'input' );
		hrefInput.type = 'url';
		hrefInput.name = 'sevmatic_hreflang[' + index + '][href]';
		hrefInput.placeholder = urlPlaceholder || 'https://example.com/en/';

		var removeButton = document.createElement( 'button' );
		removeButton.type = 'button';
		removeButton.className = 'button sevmatic-hreflang-remove-row';
		removeButton.textContent = removeLabel;

		row.appendChild( hreflangInput );
		row.appendChild( hrefInput );
		row.appendChild( removeButton );

		return row;
	}

	/**
	 * Shows (or clears) the validation hint below a row's hreflang field.
	 *
	 * @param {HTMLInputElement} input
	 */
	function updateHint( input ) {
		var row = input.closest( '.sevmatic-hreflang-row' );

		if ( ! row ) {
			return;
		}

		var message = window.sevSimpleHreflang.hint( input.value );
		var hintElement = row.querySelector( '.sevmatic-hreflang-hint' );

		if ( ! message ) {
			if ( hintElement ) {
				hintElement.remove();
			}
			return;
		}

		if ( ! hintElement ) {
			hintElement = document.createElement( 'p' );
			hintElement.className = 'description sevmatic-hreflang-hint';
			row.appendChild( hintElement );
		}

		hintElement.textContent = message;
	}

	function isHreflangInput( element ) {
		return element instanceof HTMLInputElement && /\[hreflang\]$/.test( element.name ) && element.closest( '.sevmatic-hreflang-row' );
	}

	document.addEventListener( 'input', function ( event ) {
		if ( isHreflangInput( event.target ) ) {
			updateHint( event.target );
		}
	} );

	document.addEventListener( 'DOMContentLoaded', function () {
		document.querySelectorAll( '.sevmatic-hreflang-row input[name$="[hreflang]"]' ).forEach( updateHint );
	} );

	document.addEventListener( 'click', function ( event ) {
		var addButton = event.target.closest( '.sevmatic-hreflang-add-row' );

		if ( addButton ) {
			event.preventDefault();

			var container = document.getElementById( addButton.dataset.target );

			if ( ! container ) {
				return;
			}

			// Unique index even after rows were removed in between.
			var index = Date.now();

			container.appendChild( createRow( index, addButton.dataset.removeLabel, addButton.dataset.urlPlaceholder ) );
			return;
		}

		var removeButton = event.target.closest( '.sevmatic-hreflang-remove-row' );

		if ( removeButton ) {
			event.preventDefault();
			removeButton.closest( '.sevmatic-hreflang-row' ).remove();
		}
	} );
} )();
