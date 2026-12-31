import { createContext, useContext, useState, useCallback } from 'react';
import { __ } from '@wordpress/i18n';
import { boot } from './utils';

const AppContext = createContext( null );

/**
 * Shared state: whether AI access is on, so the header and admin bar stay in step.
 * @param root0
 * @param root0.children
 */
export function AppProvider( { children } ) {
	const [ enabled, setEnabledState ] = useState( !! boot().enabled );
	const setEnabled = useCallback( ( on ) => {
		setEnabledState( !! on );
		const node = document.getElementById( 'wp-admin-bar-sitetwine-status' );
		if ( node ) {
			node.classList.toggle( 'sitetwine-ab-on', !! on );
			node.classList.toggle( 'sitetwine-ab-off', ! on );
			const label = node.querySelector( '.sitetwine-ab-label' );
			if ( label ) {
				label.textContent = on
					? __( 'AI access on', 'sitetwine' )
					: __( 'AI access paused', 'sitetwine' );
			}
		}
	}, [] );
	return (
		<AppContext.Provider value={ { enabled, setEnabled } }>
			{ children }
		</AppContext.Provider>
	);
}

export function useApp() {
	return useContext( AppContext );
}
