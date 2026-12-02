/* Bakeout admin: batch scan with progress, and synced scrolling of the before/after previews. */
( function () {
	'use strict';
	var cfg = window.bakeoutAdmin || {};

	function scan( form, restart ) {
		var progress = form.querySelector( '.bakeout-progress' );
		var button = form.querySelector( 'button' );
		button.disabled = true;
		var body = new FormData();
		body.append( 'action', 'bakeout_scan' );
		body.append( '_ajax_nonce', cfg.nonce );
		body.append( 'restart', restart ? '1' : '0' );
		fetch( cfg.ajax, { method: 'POST', credentials: 'same-origin', body: body } )
			.then( function ( r ) { return r.json(); } )
			.then( function ( r ) {
				if ( ! r || ! r.success ) { throw new Error( 'scan' ); }
				var done = r.data.total - r.data.left;
				progress.textContent = cfg.scanning.replace( '%1$d', done ).replace( '%2$d', r.data.total );
				if ( r.data.done ) {
					window.location.reload();
				} else {
					scan( form, false );
				}
			} )
			.catch( function () {
				progress.textContent = cfg.failed;
				button.disabled = false;
			} );
	}

	function syncScroll() {
		var frames = document.querySelectorAll( '.bakeout-frames iframe' );
		var box = document.querySelector( '.bakeout-sync' );
		if ( frames.length !== 2 ) { return; }
		var busy = false;
		function bind( from, to ) {
			from.addEventListener( 'load', function () {
				var win;
				try { win = from.contentWindow; win.document; } catch ( e ) { return; }
				win.addEventListener( 'scroll', function () {
					if ( busy || ( box && ! box.checked ) ) { return; }
					try {
						var fromDoc = win.document.documentElement;
						var toWin = to.contentWindow;
						var toDoc = toWin.document.documentElement;
						var ratio = win.scrollY / Math.max( 1, fromDoc.scrollHeight - win.innerHeight );
						busy = true;
						toWin.scrollTo( 0, ratio * Math.max( 0, toDoc.scrollHeight - toWin.innerHeight ) );
						window.requestAnimationFrame( function () { busy = false; } );
					} catch ( e ) { busy = false; }
				} );
			} );
		}
		bind( frames[ 0 ], frames[ 1 ] );
		bind( frames[ 1 ], frames[ 0 ] );
	}

	document.addEventListener( 'DOMContentLoaded', function () {
		var form = document.querySelector( '.bakeout-scan-form' );
		if ( form && window.fetch ) {
			form.addEventListener( 'submit', function ( e ) {
				e.preventDefault();
				scan( form, form.querySelector( 'input[name="restart"]' ).value === '1' );
			} );
			if ( form.getAttribute( 'data-scanning' ) === '1' ) {
				scan( form, false );
			}
		}
		syncScroll();
	} );
}() );
