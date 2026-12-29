/* AI Search SEO admin: image picker, crawler presets and length counters. */
( function ( $ ) {
	$( document ).on( 'click', '.aiss-pick', function ( e ) {
		e.preventDefault();
		var cell = $( this ).closest( '.aiss-image' );
		var frame = wp.media( { title: $( this ).text(), multiple: false, library: { type: 'image' } } );
		frame.on( 'select', function () {
			var url = frame.state().get( 'selection' ).first().toJSON().url;
			cell.find( 'input' ).val( url );
			cell.find( '.aiss-preview' ).html( $( '<img alt="">' ).attr( 'src', url ) );
		} );
		frame.open();
	} );

	$( document ).on( 'click', '.aiss-presets [data-preset]', function () {
		var preset = $( this ).data( 'preset' );
		$( '.aiss-bots tbody tr' ).each( function () {
			var training = 'training' === $( this ).data( 'purpose' );
			var block = 'none' === preset || ( 'no-training' === preset && training );
			$( this ).find( 'select' ).val( block ? 'block' : 'allow' );
		} );
	} );

	function count( field ) {
		var max = parseInt( field.data( 'max' ), 10 );
		var len = field.val().length;
		field.siblings( '.aiss-counter' ).text( len + ' / ' + max ).toggleClass( 'aiss-over', len > max );
	}
	$( '.aiss-count' ).each( function () {
		count( $( this ) );
	} ).on( 'input', function () {
		count( $( this ) );
	} );
} )( jQuery );
