/**
 * Tech Store – panoul de setări: selectoare de culoare, confirmări, textul comutatoarelor.
 */
(function ($) {
	'use strict';

	$(function () {
		if ($.fn.wpColorPicker) {
			$('.ts-color').wpColorPicker();
		}

		// Confirmare pentru acțiunile de resetare/import.
		$(document).on('click', '[data-confirm]', function (event) {
			if (!window.confirm($(this).data('confirm'))) {
				event.preventDefault();
			}
		});

		// „Activ” / „Oprit” lângă comutator.
		$(document).on('change', '.ts-switch input', function () {
			$(this).siblings('.ts-switch__text').text(this.checked ? 'Activ' : 'Oprit');
		});
	});
})(jQuery);
