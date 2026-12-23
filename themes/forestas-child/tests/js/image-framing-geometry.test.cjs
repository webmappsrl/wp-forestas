// Calcolo delle anteprime della parte da tenere (assets/js/image-framing-geometry.js, oc:9215).
// Si lancia con Node 22: node --test themes/forestas-child/tests/js/*.test.cjs
const test = require( 'node:test' );
const assert = require( 'node:assert/strict' );
const fs = require( 'node:fs' );
const path = require( 'node:path' );

// Dentro forestas il package.json con `type: module` farebbe leggere a Node ogni .js come modulo ES: il file si esegue a mano
const loaded = { exports: {} };
new Function( 'module', fs.readFileSync( path.join( __dirname, '../../assets/js/image-framing-geometry.js' ), 'utf8' ) )( loaded );
const G = loaded.exports;

const PHOTO = { width: 3000, height: 2000 };
const HERO = { width: 1920, height: 600 };
const SQUARE = { width: 300, height: 300 };
const at = ( x, y, zoom ) => ( { x, y, zoom } );
const rounded = ( r ) => [ r.left, r.top, r.width, r.height ].map( ( v ) => Math.round( v * 10 ) / 10 );

test( 'region: riquadro largo, si perde sopra e sotto', () => {
	assert.deepEqual( rounded( G.region( PHOTO, HERO, at( 50, 0, 1 ) ) ), [ 0, 0, 100, 46.9 ] );
	assert.deepEqual( rounded( G.region( PHOTO, HERO, at( 50, 100, 1 ) ) ), [ 0, 53.1, 100, 46.9 ] );
} );

test( 'region: riquadro stretto, si perde ai lati', () => {
	assert.deepEqual( rounded( G.region( PHOTO, SQUARE, at( 100, 50, 1 ) ) ), [ 33.3, 0, 66.7, 100 ] );
} );

test( 'region: con l\'ingrandimento resta un pezzo più piccolo', () => {
	assert.deepEqual( rounded( G.region( PHOTO, HERO, at( 30, 50, 2 ) ) ), [ 15, 38.3, 50, 23.4 ] );
} );

test( 'region: il punto scelto sta sempre nella parte che resta, dentro la foto', () => {
	const shapes = [ [ 309, 206 ], [ 640, 570 ], [ 114, 180 ], [ 1920, 600 ], [ 390, 429 ], [ 1920, 648 ], [ 390, 490 ], [ 1294, 432 ], [ 1294, 256 ], [ 300, 300 ] ];
	for ( const [ width, height ] of shapes ) {
		for ( const x of [ 0, 50, 100 ] ) {
			for ( const y of [ 0, 50, 100 ] ) {
				for ( const zoom of [ 1, 1.7, 4 ] ) {
					const r = G.region( PHOTO, { width, height }, at( x, y, zoom ) );
					const inside = ( point, start, size ) => point >= start - 1e-9 && point <= start + size + 1e-9 && start >= -1e-9 && start + size <= 100 + 1e-9;
					assert.ok( inside( x, r.left, r.width ) && inside( y, r.top, r.height ), JSON.stringify( { width, height, x, y, zoom, r } ) );
				}
			}
		}
	}
} );

test( 'isBlurred: solo se è l\'ingrandimento a far mancare i pixel', () => {
	const small = { width: 1000, height: 700 };
	assert.equal( G.isBlurred( small, HERO, at( 50, 50, 1.2 ) ), true );
	assert.equal( G.isBlurred( small, HERO, at( 50, 50, 1 ) ), false );
	assert.equal( G.isBlurred( PHOTO, HERO, at( 50, 50, 1.5 ) ), false );
	assert.equal( G.isBlurred( PHOTO, HERO, at( 50, 50, 2 ) ), true );
} );

test( 'style: lo stesso stile che il plugin scrive sul sito', () => {
	assert.equal( G.style( at( 30, 10, 1.5 ) ), 'object-position:30% 10%;transform-origin:30% 10%;scale:1.5' );
	assert.equal( G.style( at( 50, 50, 1 ) ), 'object-position:50% 50%;transform-origin:50% 50%;scale:1' );
} );
