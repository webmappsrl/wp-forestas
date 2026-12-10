/**
 * Slider della home (oc:9005), con le impostazioni della vista slider_homepage di Drupal (optionset
 * «slider_homepage» e data-slick della pagina): dissolvenza, 600 ms, una slide ogni 3 secondi, numeri senza frecce,
 * non trascinabile, non infinito, pausa al passaggio del mouse. Con il focus della tastiera dentro lo slider la rotazione
 * si ferma e riparte solo con «Riprendi», come dicono le linee guida W3C sui caroselli (WAI-ARIA Authoring Practices,
 * «Carousel»); Drupal si ferma solo finché il focus resta dentro. Il pulsante pausa/riprendi è quello di Drupal
 * (sase-slick-pause, classe is-paused). Con «riduci il movimento» parte fermo; la traccia non annuncia ogni
 * cambio allo screen reader (aria-live off).
 */
( function ( $ ) {
	'use strict';

	$( function () {
		$( '[data-forestas-slider]' ).each( function () {
			var $slider = $( this );
			var $pause = $slider.closest( '.sase-homepage-slider-section' ).find( '.sase-slick-pause' );
			var many = $slider.children().length > 1;
			var reduced = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

			// Slick dà ai numeri «1 of 4» in inglese e li riscrive dopo «init» e a ogni cambio di slide (initADA): si
			// rimettono l'etichetta tradotta dal server e aria-live spento subito dopo ogni suo passaggio
			var relabel = function () {
				var label = $slider.attr( 'data-label-dot' ) || '';
				var $dots = $slider.find( '.slick-dots button' );
				$slider.find( '.slick-list' ).attr( 'aria-live', 'off' );
				$dots.each( function ( index ) {
					$( this ).attr( 'aria-label', label.replace( '%1$d', index + 1 ).replace( '%2$d', $dots.length ) );
				} );
			};
			$slider.on( 'init afterChange', function () {
				window.setTimeout( relabel, 0 );
			} );
			$slider.slick( {
				// Senza il div in più che Slick mette attorno a ogni slide: la slide è .slick__slide, come Drupal
				rows: 0,
				autoplay: many && ! reduced,
				autoplaySpeed: 3000,
				dots: many,
				arrows: false,
				draggable: false,
				infinite: false,
				fade: true,
				speed: 600,
				swipeToSlide: true,
				pauseOnHover: true,
				pauseOnFocus: true
			} );
			if ( reduced ) {
				$pause.addClass( 'is-paused' );
			}
			// Il focus arrivato su una slide mentre la rotazione la sta già sostituendo (Tab nello stesso istante del cambio)
			// la riporta davanti, così il link o il pulsante col focus resta visibile (WCAG 2.4.11). Durante la dissolvenza
			// Slick ignora i cambi richiesti, e «afterChange» arriva prima che la dissolvenza risulti finita: si riprova
			// subito dopo
			var showFocused = function () {
				var $slide = $( document.activeElement ).closest( '.slick-slide' );
				if ( $slide.length && $.contains( this, $slide[ 0 ] ) && ! $slide.hasClass( 'slick-current' ) ) {
					$slider.slick( 'slickGoTo', parseInt( $slide.attr( 'data-slick-index' ), 10 ), true );
				}
			}.bind( this );
			// Focus della tastiera (o di VoiceOver su un link o un pulsante della slide): pausa, come premere il pulsante
			$slider.on( 'focusin', function () {
				if ( many && ! $pause.hasClass( 'is-paused' ) ) {
					$slider.slick( 'slickPause' );
					$pause.addClass( 'is-paused' );
				}
				showFocused();
			} );
			$slider.on( 'afterChange', function () {
				window.setTimeout( showFocused, 0 );
			} );
			$pause.on( 'click', function () {
				if ( $pause.hasClass( 'is-paused' ) ) {
					$slider.slick( 'slickPlay' );
					$pause.removeClass( 'is-paused' );
				} else {
					$slider.slick( 'slickPause' );
					$pause.addClass( 'is-paused' );
				}
			} );
		} );
	} );
}( jQuery ) );
