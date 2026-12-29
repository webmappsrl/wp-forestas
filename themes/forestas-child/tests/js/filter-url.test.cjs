// Indirizzo dell'elenco dopo il clic su una voce dei filtri (assets/js/filtri.js, oc:9239).
// Si lancia con Node 22: node --test themes/forestas-child/tests/js/*.test.cjs
const test = require( 'node:test' );
const assert = require( 'node:assert/strict' );
const fs = require( 'node:fs' );
const path = require( 'node:path' );

// Come in unsaved-changes.test.cjs: dentro forestas Node leggerebbe il file come modulo ES
const loaded = { exports: {} };
new Function( 'module', fs.readFileSync( path.join( __dirname, '../../assets/js/filtri.js' ), 'utf8' ) )( loaded );
const { filterUrl } = loaded.exports;

test( 'la prima voce accende il filtro', () => assert.equal( filterUrl( '/eventi/', '', [], [ 'tags', 'a' ] ), '/eventi/?tags=a' ) );
test( 'una seconda voce si aggiunge', () => assert.equal( filterUrl( '/eventi/', '?tags=a', [ [ 'tags', 'a' ] ], [ 'tags', 'b' ] ), '/eventi/?tags=a,b' ) );
test( 'i gruppi si combinano', () => assert.equal( filterUrl( '/eventi/', '?tags=a', [ [ 'tags', 'a' ] ], [ 'years', '2026' ] ), '/eventi/?tags=a&years=2026' ) );
test( 'la voce scelta si toglie, e il nome non resta vuoto', () => assert.equal( filterUrl( '/eventi/', '?tags=a', [ [ 'tags', 'a' ] ], [ 'tags', 'a' ] ), '/eventi/' ) );
test( 'di due voci scelte se ne toglie una', () => assert.equal( filterUrl( '/eventi/', '?tags=a%2Cb', [ [ 'tags', 'a' ], [ 'tags', 'b' ] ], [ 'tags', 'a' ] ), '/eventi/?tags=b' ) );
test( 'si torna alla prima pagina', () => assert.equal( filterUrl( '/en/enti/page/3/', '', [], [ 'entity-types', 'a' ] ), '/en/enti/?entity-types=a' ) );
test( 'da un indirizzo vecchio si passa ai nomi nuovi', () => assert.equal( filterUrl( '/eventi/', '?tag=a', [ [ 'tags', 'a' ] ], [ 'tags', 'b' ] ), '/eventi/?tags=a,b' ) );
test( 'un valore scritto in maiuscolo si spegne', () => assert.equal( filterUrl( '/eventi/', '?tags=A', [ [ 'tags', 'a' ] ], [ 'tags', 'a' ] ), '/eventi/' ) );
test( 'gli altri parametri restano, il numero di pagina no', () => assert.equal( filterUrl( '/eventi/', '?utm_source=x&paged=3', [], [ 'tags', 'a' ] ), '/eventi/?utm_source=x&tags=a' ) );
test( 'il testo cercato resta', () => {
	const url = filterUrl( '/eventi/page/2/', '?q=a%22b+%26+citt%C3%A0', [], [ 'tags', 'a' ] );
	assert.equal( new URLSearchParams( url.split( '?' )[ 1 ] ).get( 'q' ), 'a"b & città' );
} );
