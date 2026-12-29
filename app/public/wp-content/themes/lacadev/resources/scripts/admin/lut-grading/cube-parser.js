/**
 * Strict Adobe .cube 3D LUT parser (mirrors PHP LutLibrary::parseCube rules).
 */

const MIN_LUT_SIZE = 2;
const MAX_LUT_SIZE = 65;
const FLOAT_TOKEN = /^[+-]?(?:\d+\.?\d*|\.\d+)(?:[eE][+-]?\d+)?$/;

export function parseCubeText( text ) {
	if ( typeof text !== 'string' || text.length === 0 ) {
		throw new Error( 'Empty .cube file' );
	}
	if ( text.includes( '\0' ) ) {
		throw new Error( 'Invalid binary content in .cube file' );
	}

	const cleaned = text.charCodeAt( 0 ) === 0xfeff ? text.slice( 1 ) : text;
	const lines = cleaned.split( /\r\n|\r|\n/ );

	let size = 0;
	let domainMin = [ 0, 0, 0 ];
	let domainMax = [ 1, 1, 1 ];
	const rawValues = [];

	for ( let i = 0; i < lines.length; i++ ) {
		const line = lines[ i ].trim();
		if ( ! line || line.startsWith( '#' ) ) {
			continue;
		}

		if ( /^LUT_1D_SIZE\b/i.test( line ) ) {
			throw new Error( '1D LUTs are not supported' );
		}

		if ( /^TITLE(?:\s|$)/i.test( line ) ) {
			continue;
		}

		const sizeMatch = line.match( /^LUT_3D_SIZE\s+(\d+)$/i );
		if ( sizeMatch ) {
			if ( size !== 0 ) {
				throw new Error( 'Duplicate LUT_3D_SIZE' );
			}
			const n = parseInt( sizeMatch[ 1 ], 10 );
			if ( n < MIN_LUT_SIZE || n > MAX_LUT_SIZE ) {
				throw new Error( 'LUT_3D_SIZE out of range (2..65)' );
			}
			size = n;
			continue;
		}

		const parts = line.split( /\s+/ );
		if ( parts.length === 4 && /^DOMAIN_MIN$/i.test( parts[ 0 ] ) ) {
			const vals = [
				Number( parts[ 1 ] ),
				Number( parts[ 2 ] ),
				Number( parts[ 3 ] ),
			];
			if ( ! vals.every( Number.isFinite ) ) {
				throw new Error( 'Invalid DOMAIN_MIN' );
			}
			domainMin = vals;
			continue;
		}

		if ( parts.length === 4 && /^DOMAIN_MAX$/i.test( parts[ 0 ] ) ) {
			const vals = [
				Number( parts[ 1 ] ),
				Number( parts[ 2 ] ),
				Number( parts[ 3 ] ),
			];
			if ( ! vals.every( Number.isFinite ) ) {
				throw new Error( 'Invalid DOMAIN_MAX' );
			}
			domainMax = vals;
			continue;
		}

		if (
			parts.length === 3 &&
			FLOAT_TOKEN.test( parts[ 0 ] ) &&
			FLOAT_TOKEN.test( parts[ 1 ] ) &&
			FLOAT_TOKEN.test( parts[ 2 ] )
		) {
			const r = Number( parts[ 0 ] );
			const g = Number( parts[ 1 ] );
			const b = Number( parts[ 2 ] );
			if (
				! Number.isFinite( r ) ||
				! Number.isFinite( g ) ||
				! Number.isFinite( b )
			) {
				throw new Error( 'Invalid float in .cube data' );
			}
			rawValues.push( r, g, b );
			if ( size > 0 && rawValues.length > size * size * size * 3 ) {
				throw new Error( 'Too many rows in .cube file' );
			}
			continue;
		}

		throw new Error( `Invalid line ${ i + 1 } in .cube file` );
	}

	if ( size < MIN_LUT_SIZE || size > MAX_LUT_SIZE ) {
		throw new Error( 'Missing LUT_3D_SIZE' );
	}

	for ( let c = 0; c < 3; c++ ) {
		if ( domainMax[ c ] <= domainMin[ c ] ) {
			throw new Error( 'DOMAIN_MAX must be greater than DOMAIN_MIN' );
		}
	}

	const expectedCount = size * size * size;
	if ( rawValues.length !== expectedCount * 3 ) {
		throw new Error(
			`Row count mismatch: ${
				rawValues.length / 3
			} != ${ expectedCount }`
		);
	}

	// Pack as RGBA Float32Array for direct WebGL2 RGBA16F / CPU upload
	const rgba = new Float32Array( expectedCount * 4 );
	for ( let i = 0; i < expectedCount; i++ ) {
		rgba[ i * 4 ] = rawValues[ i * 3 ];
		rgba[ i * 4 + 1 ] = rawValues[ i * 3 + 1 ];
		rgba[ i * 4 + 2 ] = rawValues[ i * 3 + 2 ];
		rgba[ i * 4 + 3 ] = 1.0;
	}

	return {
		size,
		domainMin,
		domainMax,
		data: rgba,
	};
}
