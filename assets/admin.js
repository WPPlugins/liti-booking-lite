/* global jQuery, litiblAdmin */
( function ( $ ) {
	'use strict';

	var cal = document.getElementById( 'litiblCalendar' );

	function post( action, data ) {
		return $.post( litiblAdmin.ajax, $.extend( { action: action, nonce: litiblAdmin.nonce }, data || {} ) );
	}

	/* ---------------- Foglalási naptár ---------------- */

	function monthShift( ym, delta ) {
		var parts = ym.split( '-' );
		var d = new Date( parseInt( parts[0], 10 ), parseInt( parts[1], 10 ) - 1 + delta, 1 );
		return d.getFullYear() + '-' + String( d.getMonth() + 1 ).padStart( 2, '0' );
	}

	function loadCalendar() {
		if ( ! cal ) {
			return;
		}
		var propertySel = document.getElementById( 'litiblPropertyFilter' );
		cal.innerHTML = '<p class="litibl-muted">' + litiblAdmin.i18n.loading + '</p>';

		post( 'litibl_admin_calendar', {
			month: cal.dataset.month,
			property: propertySel ? propertySel.value : 0
		} ).done( function ( res ) {
			if ( ! res || ! res.success ) {
				cal.innerHTML = '<p>' + litiblAdmin.i18n.error + '</p>';
				return;
			}
			renderCalendar( res.data );
		} );
	}

	function renderCalendar( data ) {
		document.getElementById( 'litiblMonthLabel' ).textContent = data.label;

		var cellW = 34;
		var html = '<table class="litibl-cal-table"><thead><tr><th class="litibl-cal-unit"></th>';
		var d, date, dow;
		var dows = [ '', 'H', 'K', 'Sze', 'Cs', 'P', 'Szo', 'V' ];

		for ( d = 1; d <= data.days; d++ ) {
			date = data.month + '-' + String( d ).padStart( 2, '0' );
			dow = new Date( date + 'T12:00:00' ).getDay(); // 0=vasárnap
			var isWe = ( 0 === dow || 6 === dow );
			var cls = ( isWe ? 'litibl-we' : '' ) + ( date === data.today ? ' litibl-today' : '' );
			html += '<th class="' + cls + '">' + d + '<br><small>' + dows[ 0 === dow ? 7 : dow ] + '</small></th>';
		}
		html += '</tr></thead><tbody>';

		data.rows.forEach( function ( row ) {
			html += '<tr><td class="litibl-cal-unit">' + esc( row.name ) +
				( row.quantity > 1 ? ' <small class="litibl-muted">×' + row.quantity + '</small>' : '' ) + '</td>';
			html += '<td class="litibl-cal-track" colspan="' + data.days + '" data-unit="' + row.unit_id + '" style="position:relative;padding:0">';

			// Kattintható napréteg.
			html += '<div style="display:flex;height:40px">';
			for ( d = 1; d <= data.days; d++ ) {
				date = data.month + '-' + String( d ).padStart( 2, '0' );
				dow = new Date( date + 'T12:00:00' ).getDay();
				html += '<span class="litibl-cal-day' + ( ( 0 === dow || 6 === dow ) ? ' litibl-we' : '' ) + '" data-date="' + date + '" style="flex:1;border-right:1px solid #f0f2f3"></span>';
			}
			html += '</div>';

			// Foglalás-sávok.
			row.bookings.forEach( function ( b ) {
				var pos = barPosition( b.from, b.to, data );
				if ( ! pos ) {
					return;
				}
				html += '<a class="litibl-cal-booking" href="' + b.url + '" title="' + esc( b.code + ' · ' + b.guest + ' · ' + b.label + ' · ' + b.total ) + '"' +
					' style="left:' + pos.left + '%;width:' + pos.width + '%;background:' + b.color + '">' + esc( b.guest ) + '</a>';
			} );
			row.closures.forEach( function ( c ) {
				var pos = barPosition( c.from, c.to, data );
				if ( ! pos ) {
					return;
				}
				html += '<span class="litibl-cal-closure" title="' + esc( c.note || c.kind ) + '" style="left:' + pos.left + '%;width:' + pos.width + '%">🔒 ' + esc( c.note || '' ) + '</span>';
			} );

			html += '</td></tr>';
		} );

		html += '</tbody></table>';
		cal.innerHTML = html;
	}

	function barPosition( from, to, data ) {
		var monthStart = new Date( data.first + 'T12:00:00' );
		var start = ( new Date( from + 'T12:00:00' ) - monthStart ) / 86400000;
		var end = ( new Date( to + 'T12:00:00' ) - monthStart ) / 86400000;
		start = Math.max( 0, start );
		end = Math.min( data.days, end );
		if ( end <= start ) {
			return null;
		}
		// Fél napos eltolás: érkezés délben, távozás délben.
		var left = ( ( start + 0.35 ) / data.days ) * 100;
		var width = ( ( end - start - 0.7 ) / data.days ) * 100;
		return { left: left.toFixed( 3 ), width: Math.max( width, 1 ).toFixed( 3 ) };
	}

	function esc( text ) {
		return String( text || '' ).replace( /[&<>"']/g, function ( ch ) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ ch ];
		} );
	}

	if ( cal ) {
		loadCalendar();
		document.getElementById( 'litiblPrev' ).addEventListener( 'click', function () {
			cal.dataset.month = monthShift( cal.dataset.month, -1 );
			loadCalendar();
		} );
		document.getElementById( 'litiblNext' ).addEventListener( 'click', function () {
			cal.dataset.month = monthShift( cal.dataset.month, 1 );
			loadCalendar();
		} );
		document.getElementById( 'litiblToday' ).addEventListener( 'click', function () {
			cal.dataset.month = new Date().toISOString().slice( 0, 7 );
			loadCalendar();
		} );
		var propertySel = document.getElementById( 'litiblPropertyFilter' );
		if ( propertySel ) {
			propertySel.addEventListener( 'change', loadCalendar );
		}

		// Üres napra kattintás → gyorsfoglalás.
		cal.addEventListener( 'click', function ( event ) {
			var day = event.target.closest( '.litibl-cal-day' );
			if ( ! day ) {
				return;
			}
			var track = event.target.closest( '.litibl-cal-track' );
			openQuickModal( track.dataset.unit, day.dataset.date );
		} );
	}

	/* ---------------- Gyorsfoglalás ---------------- */

	var modal = document.getElementById( 'litiblQuickModal' );

	function openQuickModal( unitId, date ) {
		if ( ! modal ) {
			return;
		}
		var next = new Date( date + 'T12:00:00' );
		next.setDate( next.getDate() + 1 );
		var to = next.toISOString().slice( 0, 10 );

		document.getElementById( 'qbUnit' ).value = unitId;
		document.getElementById( 'qbFrom' ).value = date;
		document.getElementById( 'qbTo' ).value = to;
		document.getElementById( 'qbMsg' ).textContent = '';
		modal.querySelectorAll( '.qbUnitMirror' ).forEach( function ( el ) { el.value = unitId; } );
		syncMirrors();
		modal.hidden = false;
		updateQuote();
	}

	function syncMirrors() {
		if ( ! modal ) {
			return;
		}
		modal.querySelectorAll( '.qbFromMirror' ).forEach( function ( el ) { el.value = document.getElementById( 'qbFrom' ).value; } );
		modal.querySelectorAll( '.qbToMirror' ).forEach( function ( el ) { el.value = document.getElementById( 'qbTo' ).value; } );
	}

	function updateQuote() {
		var form = document.getElementById( 'litiblQuickForm' );
		post( 'litibl_admin_quote', {
			unit_id: document.getElementById( 'qbUnit' ).value,
			from: document.getElementById( 'qbFrom' ).value,
			to: document.getElementById( 'qbTo' ).value,
			adults: form.elements.adults.value
		} ).done( function ( res ) {
			var hint = document.getElementById( 'qbQuote' );
			if ( res && res.success ) {
				hint.textContent = res.data.nights + ' éj · számolt ár: ' + res.data.display;
				document.getElementById( 'qbTotal' ).placeholder = res.data.display;
			} else {
				hint.textContent = '';
			}
		} );
	}

	if ( modal ) {
		modal.querySelector( '.litibl-modal__close' ).addEventListener( 'click', function () {
			modal.hidden = true;
		} );
		modal.addEventListener( 'click', function ( event ) {
			if ( event.target === modal ) {
				modal.hidden = true;
			}
		} );
		[ 'qbFrom', 'qbTo' ].forEach( function ( id ) {
			document.getElementById( id ).addEventListener( 'change', function () {
				syncMirrors();
				updateQuote();
			} );
		} );

		document.getElementById( 'litiblQuickForm' ).addEventListener( 'submit', function ( event ) {
			event.preventDefault();
			var form = event.target;
			var data = {
				unit_id: document.getElementById( 'qbUnit' ).value,
				from: document.getElementById( 'qbFrom' ).value,
				to: document.getElementById( 'qbTo' ).value,
				adults: form.elements.adults.value,
				status: form.elements.status.value,
				total: form.elements.total.value,
				note: form.elements.note.value,
				guest_name: form.elements.guest_name.value,
				guest_phone: form.elements.guest_phone.value
			};
			post( 'litibl_admin_quick_book', data ).done( function ( res ) {
				if ( res && res.success ) {
					if ( res.data.warning ) {
						window.alert( res.data.warning );
					}
					window.location.href = res.data.url;
				} else {
					document.getElementById( 'qbMsg' ).textContent = ( res && res.data && res.data.message ) || litiblAdmin.i18n.error;
				}
			} );
		} );
	}

	/* ---------------- Megerősítés törlés előtt ---------------- */

	$( document ).on( 'click', '[data-litibl-confirm]', function ( event ) {
		if ( ! window.confirm( this.getAttribute( 'data-litibl-confirm' ) ) ) {
			event.preventDefault();
		}
	} );
} )( jQuery );
