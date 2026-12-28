// Confronto dei campi di un modulo per l'avviso «modifiche non salvate» (assets/js/unsaved-changes.js, oc:9212).
// Si lancia con Node 22: node --test themes/forestas-child/tests/js/*.test.cjs
const test = require( 'node:test' );
const assert = require( 'node:assert/strict' );
const fs = require( 'node:fs' );
const path = require( 'node:path' );

// Dentro forestas il package.json con `type: module` farebbe leggere a Node ogni .js come modulo ES: il file si esegue a mano
const loaded = { exports: {} };
new Function( 'module', fs.readFileSync( path.join( __dirname, '../../assets/js/unsaved-changes.js' ), 'utf8' ) )( loaded );
const { readFields, differs } = loaded.exports;

const field = ( name, value, more = {} ) => ( { name, value, type: 'text', ...more } );
const check = ( name, value, checked ) => field( name, value, { type: 'checkbox', checked } );
const changed = ( before, after, skipped ) => differs( readFields( before, skipped ), readFields( after, skipped ) );

test( 'nessuna modifica: nessun avviso', () => {
	assert.equal( changed( [ field( '_thumbnail_id', '10' ) ], [ field( '_thumbnail_id', '10' ) ] ), false );
} );

test( 'un valore cambiato si vede, e tornando a quello di prima non più', () => {
	assert.equal( changed( [ field( '_thumbnail_id', '10' ) ], [ field( '_thumbnail_id', '11' ) ] ), true );
	assert.equal( changed( [ field( 'a', '' ) ], [ field( 'a', '' ) ] ), false );
} );

test( 'spunta messa e tolta', () => {
	assert.equal( changed( [ check( 'post_category[]', '8', true ), check( 'post_category[]', '9', false ) ], [ check( 'post_category[]', '8', true ), check( 'post_category[]', '9', true ) ] ), true );
	assert.equal( changed( [ check( 'visible', '1', true ) ], [ check( 'visible', '1', false ) ] ), true );
} );

test( 'allegati: contano quelli tolti e l\'ordine', () => {
	const one = field( 'files[]', '1' ), two = field( 'files[]', '2' );
	assert.equal( changed( [ one, two ], [ two ] ), true );
	assert.equal( changed( [ one, two ], [ two, one ] ), true );
} );

test( 'un riquadro spostato nella pagina non è una modifica', () => {
	assert.equal( changed( [ field( 'a', '1' ), field( 'b', '2' ) ], [ field( 'b', '2' ), field( 'a', '1' ) ] ), false );
} );

test( 'una tendina a scelta multipla conta tutte le scelte', () => {
	const list = ( ...on ) => ( { name: 'tags', type: 'select-multiple', value: on[ 0 ] || '', options: [ '1', '2' ].map( ( value ) => ( { value, selected: on.includes( value ) } ) ) } );
	assert.equal( changed( [ list( '1' ) ], [ list( '1', '2' ) ] ), true );
	assert.equal( changed( [ list( '1', '2' ) ], [ list( '1', '2' ) ] ), false );
} );

test( 'i campi che WordPress aggiorna da solo e i pulsanti non contano', () => {
	for ( const name of [ '_wpnonce', 'samplepermalinknonce', '_ajax_nonce-add-category', 'active_post_lock', 'auto_draft', 'wp-preview', '_wp_http_referer', 'hidden_post_status', 'cur_mm' ] ) {
		assert.equal( changed( [ field( name, '1' ) ], [ field( name, '2' ) ] ), false, name );
	}
	assert.equal( changed( [], [ field( 'save', 'Aggiorna', { type: 'submit' } ) ] ), false );
	assert.equal( changed( [], [ field( '', 'senza nome' ) ] ), false );
} );

test( 'i campi di cui risponde un altro pezzo della pagina si saltano', () => {
	assert.equal( changed( [ field( 'content', 'a' ) ], [ field( 'content', 'b' ) ], ( name ) => 'content' === name ), false );
} );
