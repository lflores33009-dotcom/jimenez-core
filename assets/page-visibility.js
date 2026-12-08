/* "Hide this page from Google" switch in the page editor sidebar. Saves the _jimenez_noindex field. */
( function ( wp ) {
	var el = wp.element.createElement;
	var Panel = ( wp.editor && wp.editor.PluginDocumentSettingPanel ) || ( wp.editPost && wp.editPost.PluginDocumentSettingPanel );
	if ( ! Panel || ! wp.plugins ) { return; }

	function Visibility() {
		var type = wp.data.useSelect( function ( s ) { return s( 'core/editor' ).getCurrentPostType(); }, [] );
		var meta = wp.data.useSelect( function ( s ) { return s( 'core/editor' ).getEditedPostAttribute( 'meta' ) || {}; }, [] );
		var editor = wp.data.useDispatch( 'core/editor' );
		if ( 'page' !== type ) { return null; }
		var hidden = !! meta._jimenez_noindex;
		return el( Panel, { name: 'jimenez-visibility', title: 'Google visibility', className: 'jimenez-visibility' },
			el( wp.components.ToggleControl, {
				label: 'Hide this page from Google',
				checked: hidden,
				help: hidden ? 'Hidden. Google will not list this page. Turn this off once the page has real text.' : 'Visible. Google can list this page.',
				onChange: function ( value ) { editor.editPost( { meta: { _jimenez_noindex: value } } ); }
			} )
		);
	}
	wp.plugins.registerPlugin( 'jimenez-visibility', { render: Visibility } );
}( window.wp ) );
