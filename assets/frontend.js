/* global litiblFront */
( function () {
	'use strict';

	function post( action, data ) {
		var body = new URLSearchParams();
		body.append( 'action', action );
		body.append( 'nonce', litiblFront.nonce );
		Object.keys( data || {} ).forEach( function ( key ) {
			var value = data[ key ];
			if ( Array.isArray( value ) ) {
				value.forEach( function ( item ) { body.append( key + '[]', item ); } );
			} else if ( value && 'object' === typeof value ) {
				Object.keys( value ).forEach( function ( k ) { body.append( key + '[' + k + ']', value[ k ] ); } );
			} else {
				body.append( key, value );
			}
		} );
		return fetch( litiblFront.ajax, { method: 'POST', body: body } ).then( function ( r ) { return r.json(); } );
	}

	function esc( text ) {
		return String( text || '' ).replace( /[&<>"']/g, function ( ch ) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ ch ];
		} );
	}

	/* ================= Foglalási folyamat ================= */

	document.querySelectorAll( '.litibl' ).forEach( function ( root ) {
		var searchForm = root.querySelector( '.litibl-search' );
		var results = root.querySelector( '.litibl-results' );
		var checkout = root.querySelector( '.litibl-checkout' );
		var success = root.querySelector( '.litibl-success' );
		var form = root.querySelector( '.litibl-form' );
		var summary = root.querySelector( '.litibl-summary' );
		var agesWrap = root.querySelector( '.litibl-ages' );
		var state = { unit: 0, from: '', to: '', adults: 2, ages: [], services: {}, coupon: '' };

		if ( ! searchForm ) {
			return;
		}

		// Gyerek-életkor mezők.
		searchForm.querySelector( '.litibl-children' ).addEventListener( 'change', function () {
			var count = parseInt( this.value, 10 ) || 0;
			agesWrap.innerHTML = '';
			agesWrap.hidden = 0 === count;
			for ( var i = 0; i < count; i++ ) {
				var field = document.createElement( 'div' );
				field.className = 'litibl-field';
				field.innerHTML = '<label>' + ( i + 1 ) + '. gyermek kora</label><select name="age' + i + '">' +
					Array.from( { length: 18 }, function ( _unused, age ) {
						return '<option value="' + age + '">' + age + ' éves</option>';
					} ).join( '' ) + '</select>';
				agesWrap.appendChild( field );
			}
		} );

		// Érkezés → távozás minimum.
		searchForm.elements.from.addEventListener( 'change', function () {
			var next = new Date( this.value + 'T12:00:00' );
			next.setDate( next.getDate() + 1 );
			searchForm.elements.to.min = next.toISOString().slice( 0, 10 );
			if ( searchForm.elements.to.value <= this.value ) {
				searchForm.elements.to.value = next.toISOString().slice( 0, 10 );
			}
		} );

		function collectAges() {
			return Array.from( agesWrap.querySelectorAll( 'select' ) ).map( function ( sel ) {
				return sel.value;
			} );
		}

		// Keresés.
		searchForm.addEventListener( 'submit', function ( event ) {
			event.preventDefault();
			state.from = searchForm.elements.from.value;
			state.to = searchForm.elements.to.value;
			state.adults = searchForm.elements.adults.value;
			state.ages = collectAges();

			checkout.hidden = true;
			success.hidden = true;
			results.hidden = false;
			results.innerHTML = '<p>' + litiblFront.i18n.loading + '</p>';

			post( 'litibl_search', {
				from: state.from,
				to: state.to,
				adults: state.adults,
				child_ages: state.ages,
				property: root.dataset.property || 0
			} ).then( function ( res ) {
				if ( ! res || ! res.success ) {
					results.innerHTML = '<div class="litibl-noresult">' + esc( ( res && res.data && res.data.message ) || litiblFront.i18n.error ) + '</div>';
					return;
				}
				renderOffers( res.data.offers );
			} ).catch( function () {
				results.innerHTML = '<div class="litibl-noresult">' + litiblFront.i18n.error + '</div>';
			} );
		} );

		function renderOffers( offers ) {
			if ( ! offers.length ) {
				results.innerHTML = '<div class="litibl-noresult">' + litiblFront.i18n.noResults + '</div>';
				return;
			}
			results.innerHTML = '';
			offers.forEach( function ( offer ) {
				var card = document.createElement( 'div' );
				card.className = 'litibl-offer' + ( offer.best ? ' litibl-offer--best' : '' );
				card.innerHTML =
					( offer.best ? '<span class="litibl-offer__badge">' + litiblFront.i18n.best + '</span>' : '' ) +
					( offer.image ? '<img class="litibl-offer__img" src="' + esc( offer.image ) + '" alt="' + esc( offer.name ) + '">' : '' ) +
					'<div class="litibl-offer__body">' +
						'<h3>' + esc( offer.name ) + '</h3>' +
						'<div class="litibl-offer__meta">' + esc( offer.type ) + ' · ' + offer.capacity + ' fő' + ( offer.area ? ' · ' + esc( offer.area ) + ' m²' : '' ) + '</div>' +
						( offer.desc ? '<p class="litibl-offer__desc">' + esc( offer.desc ) + '</p>' : '' ) +
						( offer.free_qty <= 2 ? '<div class="litibl-offer__left">' + litiblFront.i18n.freeLeft.replace( '%d', offer.free_qty ) + '</div>' : '' ) +
					'</div>' +
					'<div class="litibl-offer__price">' +
						'<div class="litibl-offer__total">' + esc( offer.total ) + '</div>' +
						'<div class="litibl-offer__night">' + esc( offer.per_night ) + ' / ' + litiblFront.i18n.night + '</div>' +
						( offer.deposit ? '<div class="litibl-offer__deposit">' + litiblFront.i18n.deposit + ': ' + esc( offer.deposit ) + '</div>' : '' ) +
						'<button type="button" class="litibl-btn" data-unit="' + offer.unit_id + '">' + litiblFront.i18n.choose + '</button>' +
					'</div>';
				card.querySelector( 'button' ).addEventListener( 'click', function () {
					selectOffer( offer.unit_id );
				} );
				results.appendChild( card );
			} );
		}

		function selectOffer( unitId ) {
			state.unit = unitId;
			state.services = {};
			state.coupon = '';
			form.querySelector( '[name=coupon]' ).value = '';
			results.hidden = true;
			checkout.hidden = false;
			refreshQuote();
			checkout.scrollIntoView( { behavior: 'smooth', block: 'start' } );
		}

		root.querySelector( '.litibl-back' ).addEventListener( 'click', function () {
			checkout.hidden = true;
			results.hidden = false;
		} );

		function refreshQuote() {
			post( 'litibl_quote', {
				unit_id: state.unit,
				from: state.from,
				to: state.to,
				adults: state.adults,
				child_ages: state.ages,
				services: state.services,
				coupon: state.coupon
			} ).then( function ( res ) {
				if ( ! res || ! res.success ) {
					return;
				}
				var d = res.data;

				// Összegzés.
				var rows = d.rows.map( function ( row ) {
					return '<tr><td>' + esc( row.label ) + '</td><td>' + esc( row.amount ) + '</td></tr>';
				} ).join( '' );
				summary.innerHTML =
					'<h3>' + esc( d.summary.unit ) + '</h3>' +
					'<div class="litibl-sum-meta">' + esc( d.summary.dates ) + ' · ' + d.summary.nights + ' ' + litiblFront.i18n.night + ' · ' + d.summary.guests + ' fő</div>' +
					'<table class="litibl-sum-rows">' + rows +
					'<tr class="litibl-sum-total"><td>' + litiblFront.i18n.total + '</td><td>' + esc( d.total ) + '</td></tr></table>' +
					( d.deposit ? '<div class="litibl-sum-deposit">' + litiblFront.i18n.deposit + ': <strong>' + esc( d.deposit ) + '</strong></div>' : '' );

				// Extrák.
				var extrasWrap = form.querySelector( '.litibl-extras' );
				var list = form.querySelector( '.litibl-extras-list' );
				if ( d.extras.length ) {
					extrasWrap.hidden = false;
					if ( ! list.children.length ) {
						d.extras.forEach( function ( extra ) {
							var row = document.createElement( 'div' );
							row.className = 'litibl-extra';
							var qtyInput = extra.max_qty > 1
								? '<input type="number" min="0" max="' + extra.max_qty + '" value="0" data-service="' + extra.id + '">'
								: '<input type="checkbox" data-service="' + extra.id + '">';
							row.innerHTML = '<div class="litibl-extra__body"><strong>' + esc( extra.name ) + '</strong>' +
								( extra.desc ? '<small>' + esc( extra.desc ) + '</small>' : '' ) + '</div>' +
								'<span class="litibl-extra__price">' + esc( extra.price ) + '</span>' + qtyInput;
							list.appendChild( row );
						} );
						list.addEventListener( 'change', function ( event ) {
							var input = event.target;
							var id = input.dataset.service;
							if ( ! id ) {
								return;
							}
							state.services[ id ] = 'checkbox' === input.type ? ( input.checked ? 1 : 0 ) : ( parseInt( input.value, 10 ) || 0 );
							refreshQuote();
						} );
					}
				}

				// Kupon visszajelzés.
				var msg = form.querySelector( '.litibl-coupon-msg' );
				if ( state.coupon && d.coupon_error ) {
					msg.textContent = d.coupon_error;
					msg.className = 'litibl-coupon-msg err';
				} else if ( state.coupon && d.coupon_ok ) {
					msg.textContent = '✓ Kupon érvényesítve';
					msg.className = 'litibl-coupon-msg ok';
				} else {
					msg.textContent = '';
					msg.className = 'litibl-coupon-msg';
				}
			} );
		}

		form.querySelector( '.litibl-coupon-apply' ).addEventListener( 'click', function () {
			state.coupon = form.querySelector( '[name=coupon]' ).value.trim();
			refreshQuote();
		} );

		// Mezőérték olvasása: checkbox → 1/'', rádiócsoport → kiválasztott érték, hiányzó mező → ''.
		function val( name ) {
			var el = form.elements[ name ];
			if ( ! el ) {
				return '';
			}
			if ( el.type === 'checkbox' ) {
				return el.checked ? 1 : '';
			}
			return el.value || '';
		}

		var companyToggle = form.querySelector( '.litibl-company-toggle' );
		if ( companyToggle ) {
			companyToggle.addEventListener( 'change', function () {
				var box = form.querySelector( '.litibl-company' );
				box.hidden = ! companyToggle.checked;
				box.querySelectorAll( 'input' ).forEach( function ( input ) {
					input.required = companyToggle.checked;
				} );
			} );
		}

		// Foglalás beküldése.
		form.addEventListener( 'submit', function ( event ) {
			event.preventDefault();
			var btn = form.querySelector( '.litibl-book-btn' );
			var msg = form.querySelector( '.litibl-form-msg' );
			btn.disabled = true;
			btn.textContent = litiblFront.i18n.booking;
			msg.textContent = '';

			post( 'litibl_book', {
				unit_id: state.unit,
				from: state.from,
				to: state.to,
				adults: state.adults,
				child_ages: state.ages,
				services: state.services,
				coupon: state.coupon,
				last_name: form.elements.last_name.value,
				first_name: form.elements.first_name.value,
				email: form.elements.email.value,
				phone: form.elements.phone.value,
				arrival_time: form.elements.arrival_time.value,
				note: form.elements.note.value,
				billing_company_toggle: val( 'billing_company_toggle' ),
				billing_company: val( 'billing_company' ),
				billing_tax: val( 'billing_tax' ),
				billing_zip: val( 'billing_zip' ),
				billing_city: val( 'billing_city' ),
				billing_address: val( 'billing_address' ),
				payment_method: val( 'payment_method' ),
				terms: val( 'terms' ),
				privacy: form.elements.privacy.checked ? 1 : '',
				marketing_ok: form.elements.marketing_ok.checked ? 1 : '',
				website: form.elements.website.value
			} ).then( function ( res ) {
				btn.disabled = false;
				btn.textContent = 'Foglalás elküldése';
				if ( ! res || ! res.success ) {
					msg.textContent = ( res && res.data && res.data.message ) || litiblFront.i18n.error;
					return;
				}
				var d = res.data;
				checkout.hidden = true;
				searchForm.hidden = true;
				success.hidden = false;
				success.innerHTML =
					'<h2>' + ( d.confirmed ? '🎉 Foglalás megerősítve!' : '✉️ Foglalási kérés elküldve!' ) + '</h2>' +
					'<p>' + esc( d.message ) + '</p>' +
					'<p>Foglalási azonosító: <span class="code">' + esc( d.code ) + '</span></p>' +
					'<p>Teljes ár: <strong>' + esc( d.total ) + '</strong>' + ( d.deposit ? ' · Fizetendő előleg: <strong>' + esc( d.deposit ) + '</strong>' : '' ) + '</p>' +
					( d.bank ? '<div class="bank"><strong>Átutalási adatok</strong><br>' + esc( d.bank.owner ) + '<br>' + esc( d.bank.account ) + '<br>Közlemény: <strong>' + esc( d.bank.note ) + '</strong></div>' : '' ) +
					'<a class="portal" href="' + esc( d.portal ) + '">Foglalásom megtekintése →</a>';
				success.scrollIntoView( { behavior: 'smooth', block: 'start' } );
			} ).catch( function () {
				btn.disabled = false;
				btn.textContent = 'Foglalás elküldése';
				msg.textContent = litiblFront.i18n.error;
			} );
		} );
	} );

	/* ================= Elérhetőségi naptár widget ================= */

	document.querySelectorAll( '.litibl-cal' ).forEach( function ( widget ) {
		function load( month ) {
			post( 'litibl_month', { unit_id: widget.dataset.unit, month: month } ).then( function ( res ) {
				if ( ! res || ! res.success ) {
					return;
				}
				render( res.data );
			} );
		}

		function render( data ) {
			widget.dataset.month = data.month;
			var first = new Date( data.month + '-01T12:00:00' );
			var startDow = ( first.getDay() + 6 ) % 7; // 0=hétfő.
			var today = new Date().toISOString().slice( 0, 10 );

			var html = '<div class="litibl-cal-head">' +
				'<button type="button" data-nav="-1">←</button><strong>' + esc( data.label ) + '</strong><button type="button" data-nav="1">→</button></div>' +
				'<div class="litibl-cal-grid">';
			[ 'H', 'K', 'Sze', 'Cs', 'P', 'Szo', 'V' ].forEach( function ( d ) {
				html += '<span class="dow">' + d + '</span>';
			} );
			for ( var i = 0; i < startDow; i++ ) {
				html += '<span></span>';
			}
			Object.keys( data.days ).forEach( function ( date ) {
				var cls = date < today ? 'past' : data.days[ date ];
				html += '<span class="litibl-cal-cell ' + cls + '">' + parseInt( date.slice( 8 ), 10 ) + '</span>';
			} );
			html += '</div><div class="litibl-cal-legendf">' +
				'<span><i style="background:#bfe7d0"></i>szabad</span>' +
				'<span><i style="background:#f3ddaa"></i>részben foglalt</span>' +
				'<span><i style="background:#f2bcbc"></i>betelt</span></div>';
			widget.innerHTML = html;

			widget.querySelectorAll( '[data-nav]' ).forEach( function ( btn ) {
				btn.addEventListener( 'click', function () {
					var parts = widget.dataset.month.split( '-' );
					var d = new Date( parseInt( parts[0], 10 ), parseInt( parts[1], 10 ) - 1 + parseInt( btn.dataset.nav, 10 ), 1 );
					load( d.getFullYear() + '-' + String( d.getMonth() + 1 ).padStart( 2, '0' ) );
				} );
			} );
		}

		load( widget.dataset.month );
	} );
} )();
