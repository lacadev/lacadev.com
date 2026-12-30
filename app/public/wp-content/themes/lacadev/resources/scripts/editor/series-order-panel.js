/**
 * Gutenberg Sidebar Panel: "Thứ tự trong chuỗi" (`_series_order`) — HUB-ORDER-SERIES-60.
 *
 * Appears ONLY on `post` edit screens when the post has at least 1 `series` term assigned.
 * Persists integer `_series_order` directly via WordPress REST post meta (empty = 0 = sort by date).
 */

import { createElement as el } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { registerPlugin } from '@wordpress/plugins';
import { PluginDocumentSettingPanel as EditPostPanel } from '@wordpress/edit-post';
import { TextControl } from '@wordpress/components';
import { useSelect, useDispatch } from '@wordpress/data';

const DocumentSettingPanel =
	( typeof window !== 'undefined' &&
		window.wp &&
		window.wp.editor &&
		window.wp.editor.PluginDocumentSettingPanel ) ||
	EditPostPanel;

function SeriesOrderPanel() {
	const { postType, seriesTerms, seriesOrder } = useSelect( ( select ) => {
		const editor = select( 'core/editor' );
		if ( ! editor ) {
			return { postType: '', seriesTerms: [], seriesOrder: 0 };
		}
		const type = editor.getCurrentPostType() || '';
		const terms = editor.getEditedPostAttribute( 'series' );
		const meta = editor.getEditedPostAttribute( 'meta' ) || {};
		return {
			postType: type,
			seriesTerms: Array.isArray( terms ) ? terms : [],
			seriesOrder: Number( meta._series_order ) || 0,
		};
	}, [] );

	const { editPost } = useDispatch( 'core/editor' );

	if ( postType !== 'post' || seriesTerms.length === 0 ) {
		return null;
	}

	if ( ! DocumentSettingPanel ) {
		return null;
	}

	return el(
		DocumentSettingPanel,
		{
			name: 'laca-series-order-panel',
			title: __( 'Thứ tự trong chuỗi', 'laca' ),
			className: 'laca-series-order-panel',
		},
		el( TextControl, {
			label: __( 'Số thứ tự bài viết', 'laca' ),
			type: 'number',
			min: 1,
			step: 1,
			value: seriesOrder > 0 ? String( seriesOrder ) : '',
			placeholder: '1',
			help: __( 'Để trống = theo ngày đăng', 'laca' ),
			onChange: ( rawVal ) => {
				const parsed =
					rawVal === ''
						? 0
						: Math.max( 0, parseInt( rawVal, 10 ) || 0 );
				editPost( { meta: { _series_order: parsed } } );
			},
		} )
	);
}

registerPlugin( 'laca-series-order-panel', {
	render: SeriesOrderPanel,
} );
