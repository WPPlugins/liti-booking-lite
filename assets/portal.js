/* Liti Booking Lite – vendégportál: megerősítés a visszavonhatatlan műveletek előtt. */
( function () {
	'use strict';

	document.addEventListener( 'submit', function ( event ) {
		var form = event.target;
		var message = form && form.getAttribute ? form.getAttribute( 'data-litibl-confirm' ) : '';
		if ( message && ! window.confirm( message ) ) {
			event.preventDefault();
		}
	} );
}() );
