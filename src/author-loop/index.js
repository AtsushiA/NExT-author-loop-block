import { registerBlockType } from '@wordpress/blocks';
import { useBlockProps, useInnerBlocksProps } from '@wordpress/block-editor';
import { createElement } from '@wordpress/element';

import metadata from './block.json';
import Edit from './edit';
import { TEMPLATE } from './template';

registerBlockType( metadata.name, {
	edit: Edit,
	template: TEMPLATE,
	save: () => <div { ...useInnerBlocksProps.save( useBlockProps.save() ) } />,
} );
