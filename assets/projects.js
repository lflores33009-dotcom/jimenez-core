/* Projects: type filters, photo lightbox, before and after slider. No dependencies. */
( function () {
	var reduce = window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
	var SIZES = [ 'is-lg', 'is-md', 'is-sm', 'is-sm', 'is-sm' ];

	/* ---------- Filters ---------- */
	function layout( grid ) {
		var i = 0;
		Array.prototype.forEach.call( grid.children, function ( card ) {
			card.classList.remove( 'is-lg', 'is-md', 'is-sm' );
			if ( ! card.hidden ) {
				card.classList.add( SIZES[ i % SIZES.length ] );
				i++;
			}
		} );
		return i;
	}

	document.querySelectorAll( '[data-jsp]' ).forEach( function ( root ) {
		var grid = root.querySelector( '.jsp-grid' );
		var status = root.querySelector( '[data-jsp-status]' );
		var chips = root.querySelectorAll( '[data-filter]' );
		if ( ! grid || ! chips.length ) {
			return;
		}
		layout( grid );

		function apply( type, announce ) {
			chips.forEach( function ( chip ) {
				chip.setAttribute( 'aria-pressed', chip.getAttribute( 'data-filter' ) === type ? 'true' : 'false' );
			} );
			var swap = function () {
				Array.prototype.forEach.call( grid.children, function ( card ) {
					var types = ( card.getAttribute( 'data-types' ) || '' ).split( ' ' );
					card.hidden = type !== 'all' && types.indexOf( type ) === -1;
				} );
				var shown = layout( grid );
				if ( status && announce ) {
					var chip = root.querySelector( '[data-filter="' + type + '"]' );
					var name = chip ? chip.firstChild.textContent.trim().toLowerCase() : '';
					status.textContent = type === 'all' ? 'Showing all ' + shown + ' projects.' : 'Showing ' + shown + ' ' + ( shown === 1 ? 'project' : 'projects' ) + ': ' + name + '.';
				}
			};
			if ( ! reduce && document.startViewTransition ) {
				document.startViewTransition( swap );
			} else {
				swap();
			}
		}

		chips.forEach( function ( chip ) {
			chip.addEventListener( 'click', function ( e ) {
				e.preventDefault();
				var type = chip.getAttribute( 'data-filter' );
				apply( type, true );
				if ( window.history && history.replaceState ) {
					var url = new URL( location.href );
					if ( type === 'all' ) { url.searchParams.delete( 'type' ); } else { url.searchParams.set( 'type', type ); }
					url.hash = '';
					history.replaceState( null, '', url.toString() );
				}
			} );
		} );
	} );

	/* ---------- Lightbox ---------- */
	var links = document.querySelectorAll( '[data-lightbox]' );
	if ( links.length && typeof HTMLDialogElement === 'function' ) {
		var dlg = document.createElement( 'dialog' );
		dlg.className = 'jsp-lb';
		dlg.setAttribute( 'aria-label', 'Project photos' );
		dlg.innerHTML =
			'<div class="jsp-lb__stage"><img class="jsp-lb__img" alt="" decoding="async"></div>' +
			'<div class="jsp-lb__bar">' +
				'<p class="jsp-lb__count" aria-live="polite"></p>' +
				'<div class="jsp-lb__nav">' +
					'<button type="button" class="jsp-lb__btn" data-lb="prev" aria-label="Previous photo"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg></button>' +
					'<button type="button" class="jsp-lb__btn" data-lb="next" aria-label="Next photo"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg></button>' +
					'<button type="button" class="jsp-lb__btn jsp-lb__close" data-lb="close" aria-label="Close photos"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>' +
				'</div>' +
			'</div>';
		document.body.appendChild( dlg );
		var img = dlg.querySelector( '.jsp-lb__img' );
		var count = dlg.querySelector( '.jsp-lb__count' );
		var set = [];
		var index = 0;
		var opener = null;

		var show = function ( i ) {
			index = ( i + set.length ) % set.length;
			var a = set[ index ];
			var thumb = a.querySelector( 'img' );
			img.removeAttribute( 'srcset' );
			img.src = a.getAttribute( 'href' );
			if ( a.getAttribute( 'data-srcset' ) ) {
				img.setAttribute( 'srcset', a.getAttribute( 'data-srcset' ) );
				img.setAttribute( 'sizes', '92vw' );
			}
			img.alt = thumb ? thumb.alt : '';
			if ( a.getAttribute( 'data-width' ) ) {
				img.width = +a.getAttribute( 'data-width' );
				img.height = +a.getAttribute( 'data-height' );
			}
			count.textContent = ( index + 1 ) + ' of ' + set.length;
			dlg.classList.toggle( 'is-single', set.length < 2 );
			[ index - 1, index + 1 ].forEach( function ( n ) {
				var next = set[ ( n + set.length ) % set.length ];
				if ( next ) { ( new Image() ).src = next.getAttribute( 'href' ); }
			} );
		};

		var close = function () {
			if ( ! dlg.open || dlg.classList.contains( 'is-closing' ) ) { return; }
			if ( reduce ) { dlg.close(); return; }
			dlg.classList.add( 'is-closing' );
			setTimeout( function () { dlg.classList.remove( 'is-closing' ); dlg.close(); }, 160 );
		};

		dlg.addEventListener( 'close', function () {
			document.documentElement.classList.remove( 'jsp-lb-open' );
			if ( opener ) { opener.focus( { preventScroll: true } ); }
		} );
		dlg.addEventListener( 'cancel', function ( e ) { e.preventDefault(); close(); } );
		dlg.addEventListener( 'click', function ( e ) {
			var btn = e.target.closest( '[data-lb]' );
			if ( btn ) {
				var act = btn.getAttribute( 'data-lb' );
				if ( act === 'close' ) { close(); } else { show( index + ( act === 'next' ? 1 : -1 ) ); }
				return;
			}
			if ( e.target === dlg || e.target.classList.contains( 'jsp-lb__stage' ) ) { close(); }
		} );
		dlg.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'ArrowRight' ) { e.preventDefault(); show( index + 1 ); }
			if ( e.key === 'ArrowLeft' ) { e.preventDefault(); show( index - 1 ); }
			if ( e.key === 'Home' ) { e.preventDefault(); show( 0 ); }
			if ( e.key === 'End' ) { e.preventDefault(); show( set.length - 1 ); }
		} );

		/* Swipe on touch screens. */
		var startX = null;
		dlg.addEventListener( 'pointerdown', function ( e ) { if ( e.pointerType !== 'mouse' ) { startX = e.clientX; } } );
		dlg.addEventListener( 'pointerup', function ( e ) {
			if ( startX === null ) { return; }
			var dx = e.clientX - startX;
			startX = null;
			if ( Math.abs( dx ) > 50 && set.length > 1 ) { show( index + ( dx < 0 ? 1 : -1 ) ); }
		} );

		links.forEach( function ( a ) {
			a.addEventListener( 'click', function ( e ) {
				if ( e.metaKey || e.ctrlKey || e.shiftKey || e.button !== 0 ) { return; }
				e.preventDefault();
				var group = a.closest( '[data-lightbox-group]' );
				set = Array.prototype.slice.call( ( group || document ).querySelectorAll( '[data-lightbox]' ) );
				opener = a;
				show( set.indexOf( a ) );
				document.documentElement.classList.add( 'jsp-lb-open' );
				dlg.showModal();
				dlg.querySelector( '[data-lb="' + ( set.length > 1 ? 'next' : 'close' ) + '"]' ).focus( { preventScroll: true } );
			} );
		} );
	}

	/* ---------- Before and after ---------- */
	document.querySelectorAll( '[data-ba]' ).forEach( function ( fig ) {
		var range = fig.querySelector( '.jsp-ba__range' );
		var frame = fig.querySelector( '.jsp-ba__frame' );
		var set = function ( v ) {
			v = Math.max( 0, Math.min( 100, v ) );
			fig.style.setProperty( '--pos', v + '%' );
			range.value = v;
		};
		range.addEventListener( 'input', function () { set( +range.value ); } );
		var drag = false;
		var at = function ( e ) {
			var r = frame.getBoundingClientRect();
			set( ( ( e.clientX - r.left ) / r.width ) * 100 );
		};
		frame.addEventListener( 'pointerdown', function ( e ) { drag = true; frame.setPointerCapture( e.pointerId ); at( e ); } );
		frame.addEventListener( 'pointermove', function ( e ) { if ( drag ) { at( e ); } } );
		frame.addEventListener( 'pointerup', function () { drag = false; } );
		frame.addEventListener( 'pointercancel', function () { drag = false; } );
	} );
} )();
