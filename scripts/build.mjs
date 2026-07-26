import { existsSync } from 'node:fs';
import { resolve } from 'node:path';

const requiredPaths = [
	'alynt-classmarker-bridge.php',
	'includes',
	'languages/alynt-classmarker-bridge.pot',
	'uninstall.php',
	'readme.txt',
	'LICENSE',
];

const missingPaths = requiredPaths.filter( ( relativePath ) => ! existsSync( resolve( relativePath ) ) );

if ( missingPaths.length > 0 ) {
	console.error( `Build preflight failed. Missing release input(s): ${ missingPaths.join( ', ' ) }` );
	process.exit( 1 );
}

if ( existsSync( resolve( 'assets/src' ) ) ) {
	console.error(
		'Build preflight failed. assets/src exists, but this plugin has no approved asset pipeline. '
		+ 'Define the genuine asset requirement and build contract before adding source assets.'
	);
	process.exit( 1 );
}

console.log( 'Build preflight passed: required release inputs exist and no asset compilation is required.' );
