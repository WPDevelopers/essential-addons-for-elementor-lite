/**
 * The 'essential-addons-elementor' nonce for a widget's AJAX request.
 *
 * Widget scripts call this rather than eael.getNonce() directly. Their code
 * ships in the generated eael-{post_id}.js file, which can meet a general.js
 * from another version: a page cache serving HTML from before an update
 * whose browser or CDN still holds the old general.min.js, or a rollback
 * that keeps a file written by this version. That general.js has no
 * eael.getNonce(), but its pages still carry the nonce in `localize`, so
 * fall back to it. (#1073)
 *
 * Callers write `.then((nonce) => void $.ajax(...))`: a failed or aborted
 * request rejects the jqXHR, and returning it would turn every server error
 * into an "Uncaught (in promise)" console error. The widget's own error
 * callback already handles the failure.
 *
 * @return {Promise<string>} The nonce, or "" if none is available.
 */
export const eaelGetNonce = () => {
	if (window.eael && typeof eael.getNonce === "function") {
		return eael.getNonce();
	}

	return Promise.resolve((window.localize && localize.nonce) || "");
};
