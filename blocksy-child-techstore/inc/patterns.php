<?php
/**
 * Categoria de pattern-uri „Tech Store”. Pattern-urile sunt în /patterns
 * și sunt înregistrate automat de WordPress (antetul fiecărui fișier).
 *
 * Folosire: editați o pagină → „+” → Patterns → Tech Store.
 *
 * @package techstore
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	function () {
		register_block_pattern_category(
			'techstore',
			array( 'label' => __( 'Tech Store', 'techstore' ) )
		);
	}
);
