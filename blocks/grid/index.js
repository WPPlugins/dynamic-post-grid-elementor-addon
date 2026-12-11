import { registerBlockType } from '@wordpress/blocks';
import { useSelect } from '@wordpress/data';
import { InspectorControls } from '@wordpress/block-editor';
import {
  PanelBody,
  SelectControl,
  RangeControl,
  ToggleControl,
  TextControl,
  Placeholder,
} from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import ServerSideRender from '@wordpress/server-side-render';
import gridMeta from './block.json';
import listMeta from '../list/block.json';
import masonryMeta from '../masonry/block.json';
import filterMeta from '../filter/block.json';
import './editor.css';

const layoutOptions = [
  { value: '', label: __( 'Use saved setting', 'dynamic-post-grid-elementor-addon' ) },
  { value: 'grid', label: __( 'Grid', 'dynamic-post-grid-elementor-addon' ) },
  { value: 'masonry', label: __( 'Masonry', 'dynamic-post-grid-elementor-addon' ) },
  { value: 'list', label: __( 'List', 'dynamic-post-grid-elementor-addon' ) },
  { value: 'slider', label: __( 'Slider', 'dynamic-post-grid-elementor-addon' ) },
];

const orderbyOptions = [
  { value: '', label: __( 'Use saved setting', 'dynamic-post-grid-elementor-addon' ) },
  { value: 'date', label: __( 'Date', 'dynamic-post-grid-elementor-addon' ) },
  { value: 'title', label: __( 'Title', 'dynamic-post-grid-elementor-addon' ) },
  { value: 'ID', label: __( 'ID', 'dynamic-post-grid-elementor-addon' ) },
  { value: 'modified', label: __( 'Modified', 'dynamic-post-grid-elementor-addon' ) },
  { value: 'rand', label: __( 'Random', 'dynamic-post-grid-elementor-addon' ) },
  { value: 'menu_order', label: __( 'Menu Order', 'dynamic-post-grid-elementor-addon' ) },
];

const orderOptions = [
  { value: '', label: __( 'Use saved setting', 'dynamic-post-grid-elementor-addon' ) },
  { value: 'DESC', label: __( 'Descending', 'dynamic-post-grid-elementor-addon' ) },
  { value: 'ASC', label: __( 'Ascending', 'dynamic-post-grid-elementor-addon' ) },
];

function useShortcodePosts() {
  return useSelect( ( select ) => {
    return select( 'core' ).getEntityRecords( 'postType', 'depg_sc', {
      per_page: -1,
      status: 'publish',
      _fields: [ 'id', 'title' ],
    } ) || [];
  }, [] );
}

function LayoutPicker( { postId, onChange } ) {
  const posts = useShortcodePosts();
  const options = posts.map( ( p ) => ( {
    value: p.id,
    label: p.title.rendered || `#${ p.id }`,
  } ) );

  if ( posts.length === 0 ) {
    return (
      <p className="depg-block-no-layouts">
        { __( 'No layouts found. Create one in Grid Shortcodes first.', 'dynamic-post-grid-elementor-addon' ) }
      </p>
    );
  }

  return (
    <SelectControl
      label={ __( 'Select Layout', 'dynamic-post-grid-elementor-addon' ) }
      value={ postId }
      options={ [
        { value: 0, label: __( '— Choose a layout —', 'dynamic-post-grid-elementor-addon' ) },
        ...options,
      ] }
      onChange={ ( val ) => onChange( parseInt( val, 10 ) ) }
    />
  );
}

function GridSettings( { attributes, setAttributes, showLayoutOverride } ) {
  const {
    postId, layoutMode, columns, perPage,
    orderby, order, filter, loadMore, infiniteScroll,
  } = attributes;

  if ( postId < 1 ) return null;

  return (
    <PanelBody
      title={ __( 'Attribute Overrides', 'dynamic-post-grid-elementor-addon' ) }
      initialOpen={ false }
    >
      { showLayoutOverride && (
        <SelectControl
          label={ __( 'Layout Mode', 'dynamic-post-grid-elementor-addon' ) }
          value={ layoutMode }
          options={ layoutOptions }
          onChange={ ( val ) => setAttributes( { layoutMode: val } ) }
        />
      ) }

      <RangeControl
        label={ __( 'Columns', 'dynamic-post-grid-elementor-addon' ) }
        value={ columns }
        onChange={ ( val ) => setAttributes( { columns: val } ) }
        min={ 0 } max={ 4 } step={ 1 }
        allowReset resetValue={ 0 }
        help={ __( '0 = use saved setting', 'dynamic-post-grid-elementor-addon' ) }
      />

      <TextControl
        type="number"
        label={ __( 'Posts Per Page', 'dynamic-post-grid-elementor-addon' ) }
        value={ perPage }
        onChange={ ( val ) => setAttributes( { perPage: parseInt( val, 10 ) || 0 } ) }
        min={ -1 } max={ 100 }
        help={ __( '0 = use saved setting, -1 = all', 'dynamic-post-grid-elementor-addon' ) }
      />

      <SelectControl
        label={ __( 'Order By', 'dynamic-post-grid-elementor-addon' ) }
        value={ orderby }
        options={ orderbyOptions }
        onChange={ ( val ) => setAttributes( { orderby: val } ) }
      />

      <SelectControl
        label={ __( 'Order', 'dynamic-post-grid-elementor-addon' ) }
        value={ order }
        options={ orderOptions }
        onChange={ ( val ) => setAttributes( { order: val } ) }
      />

      <ToggleControl
        label={ __( 'Show Filter Buttons', 'dynamic-post-grid-elementor-addon' ) }
        checked={ filter }
        onChange={ ( val ) => setAttributes( { filter: val } ) }
      />

      <ToggleControl
        label={ __( 'Load More Button', 'dynamic-post-grid-elementor-addon' ) }
        checked={ loadMore }
        onChange={ ( val ) => setAttributes( { loadMore: val } ) }
      />

      <ToggleControl
        label={ __( 'Infinite Scroll', 'dynamic-post-grid-elementor-addon' ) }
        checked={ infiniteScroll }
        onChange={ ( val ) => setAttributes( { infiniteScroll: val } ) }
      />
    </PanelBody>
  );
}

function GridEdit( { attributes, setAttributes, name } ) {
  const { postId } = attributes;
  const allowLayoutOverride = name === 'depg/grid';

  return (
    <>
      <InspectorControls>
        <PanelBody
          title={ __( 'Shortcode Layout', 'dynamic-post-grid-elementor-addon' ) }
          initialOpen={ true }
        >
          <LayoutPicker
            postId={ postId }
            onChange={ ( val ) => setAttributes( { postId: val } ) }
          />
        </PanelBody>

        <GridSettings
          attributes={ attributes }
          setAttributes={ setAttributes }
          showLayoutOverride={ allowLayoutOverride }
        />
      </InspectorControls>

      { postId < 1 ? (
        <Placeholder
          icon="grid-view"
          label={ __( 'Dynamic Post Grid', 'dynamic-post-grid-elementor-addon' ) }
          instructions={ __( 'Select a layout from the block settings panel to get started.', 'dynamic-post-grid-elementor-addon' ) }
        />
      ) : (
        <ServerSideRender block={ name } attributes={ attributes } />
      ) }
    </>
  );
}

function FilterEdit( { attributes, setAttributes } ) {
  const { targetId, style, taxonomy } = attributes;
  const posts = useShortcodePosts();
  const options = posts.map( ( p ) => ( {
    value: p.id,
    label: p.title.rendered || `#${ p.id }`,
  } ) );

  return (
    <>
      <InspectorControls>
        <PanelBody title={ __( 'Filter Settings', 'dynamic-post-grid-elementor-addon' ) } initialOpen={ true }>
          <SelectControl
            label={ __( 'Target Grid', 'dynamic-post-grid-elementor-addon' ) }
            value={ targetId }
            options={ [
              { value: 0, label: __( '— Choose a grid —', 'dynamic-post-grid-elementor-addon' ) },
              ...options,
            ] }
            onChange={ ( val ) => setAttributes( { targetId: parseInt( val, 10 ) } ) }
          />

          <SelectControl
            label={ __( 'Style', 'dynamic-post-grid-elementor-addon' ) }
            value={ style }
            options={ [
              { value: 'buttons', label: __( 'Buttons', 'dynamic-post-grid-elementor-addon' ) },
              { value: 'dropdown', label: __( 'Dropdown', 'dynamic-post-grid-elementor-addon' ) },
            ] }
            onChange={ ( val ) => setAttributes( { style: val } ) }
          />

          <TextControl
            label={ __( 'Taxonomy (optional)', 'dynamic-post-grid-elementor-addon' ) }
            value={ taxonomy }
            onChange={ ( val ) => setAttributes( { taxonomy: val } ) }
            help={ __( 'Leave empty to auto-detect.', 'dynamic-post-grid-elementor-addon' ) }
          />
        </PanelBody>
      </InspectorControls>

      { targetId < 1 ? (
        <Placeholder
          icon="filter"
          label={ __( 'Dynamic Grid Filter', 'dynamic-post-grid-elementor-addon' ) }
          instructions={ __( 'Select a target grid to build filter buttons for.', 'dynamic-post-grid-elementor-addon' ) }
        />
      ) : (
        <ServerSideRender block="depg/filter" attributes={ attributes } />
      ) }
    </>
  );
}

const sharedGridSettings = {
  category: 'layout',
  supports: {
    align: [ 'wide', 'full' ],
    spacing: { margin: true, padding: true },
  },
  edit: GridEdit,
};

registerBlockType( gridMeta.name, {
  ...gridMeta,
  ...sharedGridSettings,
  edit: GridEdit,
} );

registerBlockType( listMeta.name, {
  ...listMeta,
  ...sharedGridSettings,
  edit: GridEdit,
} );

registerBlockType( masonryMeta.name, {
  ...masonryMeta,
  ...sharedGridSettings,
  edit: GridEdit,
} );

registerBlockType( filterMeta.name, {
  ...filterMeta,
  category: 'layout',
  supports: {
    align: [ 'wide', 'full' ],
    spacing: { margin: true, padding: true },
  },
  edit: FilterEdit,
} );
