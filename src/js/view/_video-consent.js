/**
 * Cookie consent for YouTube and Vimeo players that EA widgets load from JavaScript
 * (Filterable Gallery lightbox, Sticky Video). A consent plugin cannot block those
 * players in the page HTML, so the widgets ask here before they load one.
 *
 * Complianz is supported out of the box, with its own rules: YouTube needs marketing
 * consent, Vimeo statistics consent unless the URL carries dnt=1, and a per-service
 * choice wins over the category. Other consent plugins turn the check on with the PHP
 * filter eael/video-consent and decide it with the JS filter eael.videoConsent.blocked.
 *
 * Exposed as eael.videoConsent (see general.js).
 */

const EVENTS = [
	"cmplz_status_change",
	"cmplz_status_change_service",
	"cmplz_revoke",
	// Fired when Complianz loads: for categories accepted on an earlier visit, and once
	// its banner is ready. Covers a Complianz script that loads after the widget.
	"cmplz_enable_category",
	"cmplz_cookie_warning_loaded",
];

let namespaces = 0;

const videoConsent = {
	/**
	 * The consent a video URL needs, as { service, category }, or null.
	 */
	serviceForUrl(src) {
		let url;
		try {
			url = new URL(src, document.baseURI);
		} catch (error) {
			return null;
		}

		const host = url.hostname.toLowerCase();
		if (/(^|\.)(youtube\.com|youtube-nocookie\.com|youtu\.be)$/.test(host)) {
			return { service: "youtube", category: "marketing" };
		}
		if (/(^|\.)vimeo\.com$/.test(host)) {
			const dnt = url.searchParams.get("dnt");
			return dnt === "1" || dnt === "true" ? null : { service: "vimeo", category: "statistics" };
		}
		return null;
	},

	/**
	 * The consent a Plyr provider ("youtube", "vimeo") needs, or null.
	 */
	serviceForProvider(provider) {
		if (provider === "youtube") {
			return { service: "youtube", category: "marketing" };
		}
		if (provider === "vimeo") {
			return { service: "vimeo", category: "statistics" };
		}
		return null;
	},

	hasConsent(consent) {
		if (typeof window.cmplz_has_service_consent === "function") {
			return window.cmplz_has_service_consent(consent.service, consent.category) === true;
		}
		if (typeof window.cmplz_has_consent === "function") {
			return window.cmplz_has_consent(consent.category) === true;
		}
		return false;
	},

	/**
	 * Whether a player must not load yet.
	 *
	 * @param {Object|null} consent  From serviceForUrl() or serviceForProvider().
	 * @param {Object}      settings The widget's video_consent settings (from PHP), or {}.
	 * @param {Object}      context  { widget, element } for the JS filter.
	 */
	isBlocked(consent, settings, context) {
		settings = settings || {};
		let blocked =
			!!consent &&
			(settings.required === true || typeof window.cmplz_has_consent === "function") &&
			!this.hasConsent(consent);

		if (window.eael && window.eael.hooks) {
			blocked = window.eael.hooks.applyFilters("eael.videoConsent.blocked", blocked, consent, settings, context || {});
		}
		return !!blocked;
	},

	canManage() {
		return typeof window.cmplz_set_banner_status === "function";
	},

	manage() {
		if (this.canManage()) {
			window.cmplz_set_banner_status("show");
		}
	},

	/**
	 * Fill a consent panel: <div class="..."><p></p><button type="button"></button></div>.
	 * onManage runs before the consent banner opens (to close a lightbox, for example).
	 */
	fillPanel($panel, settings, onManage) {
		settings = settings || {};
		const canManage = this.canManage();

		$panel.find("p").text(
			canManage
				? settings.notice || "This video is blocked until you accept the matching cookies. Accept them in the consent settings, then open the video again."
				: settings.unavailable || "Cookie preferences are still loading. Please close this window and try again."
		);
		$panel
			.find("button")
			.text(settings.button || "Manage consent")
			.toggle(canManage)
			.off("click.eaelVideoConsent")
			.on("click.eaelVideoConsent", () => {
				if (typeof onManage === "function") {
					onManage();
				}
				this.manage();
			});
	},

	/**
	 * A new event namespace, one per widget instance.
	 */
	namespace() {
		namespaces += 1;
		return ".eaelVideoConsent" + namespaces;
	},

	/**
	 * Run callback whenever consent may have changed. Binding again with the same
	 * namespace replaces the earlier callback.
	 */
	onChange(namespace, callback) {
		jQuery(document)
			.off(namespace)
			.on(EVENTS.map((name) => name + namespace).join(" "), callback);
	},
};

export default videoConsent;
