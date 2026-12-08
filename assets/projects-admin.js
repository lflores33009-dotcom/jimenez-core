/* Projects: gallery picker (add several, drag to reorder, remove) and before/after pickers. */
( function ( $ ) {
	var $ids = $( '#jsp-gallery-ids' );
	var $thumbs = $( '#jsp-gallery-thumbs' );
	if ( ! $ids.length ) {
		return;
	}

	function sync() {
		var ids = $thumbs.children( 'li' ).map( function () { return $( this ).data( 'id' ); } ).get();
		$ids.val( ids.join( ',' ) ).trigger( 'change' );
	}

	function thumb( att ) {
		var size = att.sizes && ( att.sizes.thumbnail || att.sizes.medium || att.sizes.full );
		var $li = $( '<li/>' ).attr( 'data-id', att.id );
		$( '<img/>' ).attr( { src: size ? size.url : att.url, alt: att.alt || '' } ).appendTo( $li );
		$( '<button type="button" class="jsp-admin__remove" aria-label="Remove this photo">&times;</button>' ).appendTo( $li );
		return $li;
	}

	$thumbs.sortable( { items: '> li', tolerance: 'pointer', update: sync } );
	$thumbs.on( 'click', '.jsp-admin__remove', function () {
		$( this ).closest( 'li' ).remove();
		sync();
	} );

	var frame;
	$( '#jsp-gallery-add' ).on( 'click', function ( e ) {
		e.preventDefault();
		if ( ! frame ) {
			frame = wp.media( {
				title: 'Add project photos',
				button: { text: 'Add to project' },
				library: { type: 'image' },
				multiple: 'add'
			} );
			frame.on( 'select', function () {
				var have = $ids.val() ? $ids.val().split( ',' ) : [];
				frame.state().get( 'selection' ).each( function ( model ) {
					var att = model.toJSON();
					if ( have.indexOf( String( att.id ) ) === -1 ) {
						$thumbs.append( thumb( att ) );
						have.push( String( att.id ) );
					}
				} );
				sync();
			} );
		}
		frame.open();
	} );

	$( '.jsp-admin__slot' ).each( function () {
		var $slot = $( this );
		var $input = $slot.find( 'input[type=hidden]' );
		var $preview = $slot.find( '.jsp-admin__preview' );
		var $clear = $slot.find( '.jsp-admin__clear' );
		var pick;
		$slot.find( '.jsp-admin__pick' ).on( 'click', function ( e ) {
			e.preventDefault();
			if ( ! pick ) {
				pick = wp.media( {
					title: $slot.data( 'slot' ) === 'before' ? 'Choose the before photo' : 'Choose the after photo',
					button: { text: 'Use this photo' },
					library: { type: 'image' },
					multiple: false
				} );
				pick.on( 'select', function () {
					var att = pick.state().get( 'selection' ).first().toJSON();
					var size = att.sizes && ( att.sizes.thumbnail || att.sizes.full );
					$input.val( att.id ).trigger( 'change' );
					$preview.empty().append( $( '<img/>' ).attr( { src: size ? size.url : att.url, alt: '' } ) );
					$clear.prop( 'hidden', false );
				} );
			}
			pick.open();
		} );
		$clear.on( 'click', function ( e ) {
			e.preventDefault();
			$input.val( '' ).trigger( 'change' );
			$preview.empty();
			$clear.prop( 'hidden', true );
		} );
	} );
} )( jQuery );
