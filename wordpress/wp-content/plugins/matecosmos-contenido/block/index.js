( function ( blocks, blockEditor, element ) {
	var el = element.createElement;
	var RichText = blockEditor.RichText;

	blocks.registerBlockType( 'matecosmos/consejo', {
		edit: function ( props ) {
			var blockProps = blockEditor.useBlockProps( { className: 'mc-consejo' } );

			return el(
				'div',
				blockProps,
				el( 'strong', { className: 'mc-consejo__titulo' }, 'Consejo matero' ),
				el( RichText, {
					tagName: 'p',
					value: props.attributes.texto,
					placeholder: 'Escribí el consejo…',
					onChange: function ( value ) {
						props.setAttributes( { texto: value } );
					},
				} )
			);
		},
		save: function ( props ) {
			var blockProps = blockEditor.useBlockProps.save( { className: 'mc-consejo' } );

			return el(
				'div',
				blockProps,
				el( 'strong', { className: 'mc-consejo__titulo' }, 'Consejo matero' ),
				el( RichText.Content, { tagName: 'p', value: props.attributes.texto } )
			);
		},
	} );
} )( window.wp.blocks, window.wp.blockEditor, window.wp.element );
