import { createRoot, useState, useEffect, useMemo } from '@wordpress/element';
import { DataViews } from '@wordpress/dataviews';
import {
	ToggleControl,
	Card,
	CardBody,
	CardHeader,
	Notice,
	Spinner,
	TextControl,
	Button,
	__experimentalHStack as HStack,
	__experimentalVStack as VStack,
} from '@wordpress/components';
import apiFetch from '@wordpress/api-fetch';
import { __ } from '@wordpress/i18n';

const PATH = '/html-api-examples/v1/settings';

function App() {
	const [ examples, setExamples ] = useState( [] );
	const [ enabled, setEnabled ] = useState( {} );
	const [ cdnUrl, setCdnUrl ] = useState( '' );
	const [ loading, setLoading ] = useState( true );
	const [ error, setError ] = useState( null );
	const [ view, setView ] = useState( {
		type: 'table',
		perPage: 20,
		page: 1,
		fields: [ 'chapter', 'label', 'description', 'file', 'enabled' ],
		layout: {},
	} );

	useEffect( () => {
		apiFetch( { path: PATH } )
			.then( ( data ) => {
				setExamples( data.examples || [] );
				setEnabled( data.enabled || {} );
				setCdnUrl( data.cdn_url || '' );
				setLoading( false );
			} )
			.catch( ( err ) => {
				setError( err.message || String( err ) );
				setLoading( false );
			} );
	}, [] );

	const save = ( nextEnabled, nextCdn ) => {
		apiFetch( {
			path: PATH,
			method: 'POST',
			data: { enabled: nextEnabled, cdn_url: nextCdn ?? cdnUrl },
		} ).catch( ( err ) => setError( err.message || String( err ) ) );
	};

	const toggleExample = ( slug ) => {
		const next = { ...enabled, [ slug ]: ! enabled[ slug ] };
		setEnabled( next );
		save( next );
	};

	const fields = useMemo(
		() => [
			{
				id: 'chapter',
				label: __( 'Ch.', 'html-api-examples' ),
				enableSorting: true,
				enableGlobalSearch: false,
				getValue: ( { item } ) => item.chapter,
			},
			{
				id: 'label',
				label: __( 'Example', 'html-api-examples' ),
				enableSorting: true,
				enableGlobalSearch: true,
				render: ( { item } ) => (
					<strong>{ item.label }</strong>
				),
			},
			{
				id: 'description',
				label: __( 'Description', 'html-api-examples' ),
				enableGlobalSearch: true,
				render: ( { item } ) => (
					<span style={ { color: '#50575e' } }>{ item.description }</span>
				),
			},
			{
				id: 'file',
				label: __( 'File', 'html-api-examples' ),
				enableGlobalSearch: false,
				render: ( { item } ) => (
					<code style={ { fontSize: '11px' } }>inc/examples/{ item.file }</code>
				),
			},
			{
				id: 'enabled',
				label: __( 'Enabled', 'html-api-examples' ),
				enableSorting: false,
				enableGlobalSearch: false,
				render: ( { item } ) => (
					<ToggleControl
						__nextHasNoMarginBottom
						label=""
						checked={ !! enabled[ item.slug ] }
						onChange={ () => toggleExample( item.slug ) }
					/>
				),
			},
		],
		[ enabled ]
	);

	const data = useMemo(
		() => examples.map( ( ex ) => ( { ...ex, id: ex.slug } ) ),
		[ examples ]
	);

	if ( loading ) {
		return <Spinner />;
	}

	if ( error ) {
		return (
			<Notice status="error" isDismissible={ false }>
				{ error }
			</Notice>
		);
	}

	return (
		<VStack spacing={ 4 }>
			<Notice status="warning" isDismissible={ false }>
				{ __(
					'Educational plugin — not intended for production use. Each example demonstrates a single HTML API technique.',
					'html-api-examples'
				) }
			</Notice>

			<Card>
				<CardHeader>
					<strong>
						{ __( 'Examples', 'html-api-examples' ) }
					</strong>
				</CardHeader>
				<CardBody>
					<DataViews
						data={ data }
						fields={ fields }
						view={ view }
						onChangeView={ setView }
						paginationInfo={ {
							totalItems: data.length,
							totalPages: 1,
						} }
						defaultLayouts={ { table: {} } }
						getItemId={ ( item ) => item.slug }
					/>
				</CardBody>
			</Card>

			<Card>
				<CardHeader>
					<strong>{ __( 'CDN URL (example 4)', 'html-api-examples' ) }</strong>
				</CardHeader>
				<CardBody>
					<HStack alignment="left">
						<TextControl
							__nextHasNoMarginBottom
							label={ __( 'CDN base URL', 'html-api-examples' ) }
							help={ __(
								'Example 4 is inert until a CDN URL is set. Leave empty to disable the rewrite.',
								'html-api-examples'
							) }
							value={ cdnUrl }
							onChange={ setCdnUrl }
							placeholder="https://cdn.example.com"
						/>
						<Button
							variant="primary"
							onClick={ () => save( enabled, cdnUrl ) }
						>
							{ __( 'Save CDN URL', 'html-api-examples' ) }
						</Button>
					</HStack>
				</CardBody>
			</Card>
		</VStack>
	);
}

const root = createRoot(
	document.getElementById( 'html-api-examples-settings-root' )
);
root.render( <App /> );
