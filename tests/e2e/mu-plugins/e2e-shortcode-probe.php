<?php
/**
 * MU-Plugin: Probe shortcode for E2E tests.
 *
 * Form specs type `[eael_e2e_probe]` into form fields and assert that the
 * marker below never shows up on the page: field text must stay plain text.
 */

add_shortcode(
	'eael_e2e_probe',
	function () {
		return '<span class="eael-e2e-probe">EAEL_E2E_PROBE_RAN</span>';
	}
);
