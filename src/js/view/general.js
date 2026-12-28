import { createHooks } from "@wordpress/hooks";
import videoConsent from "./_video-consent";

window.isEditMode = false;
window.eael = window.ea = {
	hooks: createHooks(),
	isEditMode: false,
	elementStatusCheck:function(name){
		if (window.eaElementList && name in window.eaElementList) {
			return true;
		} else {
			window.eaElementList = {...window.eaElementList, [name]: true}
		}
		return false;
	},
	videoConsent: videoConsent,
	debounce: function(func, delay) {
		var timeout;
		return function() {
			var context = this;
			var args = arguments;
			clearTimeout(timeout);
			timeout = setTimeout(function() {
				func.apply(context, args);
			}, delay);
		};
	}
};

eael.hooks.addAction("widgets.reinit", "ea", ($content) => {
	let filterGallery = jQuery(".eael-filter-gallery-container", $content);
	let postGridGallery = jQuery(
		".eael-post-grid:not(.eael-post-carousel)",
		$content
	);
	let twitterfeedGallery = jQuery(".eael-twitter-feed-masonry", $content);
	let instaGallery = jQuery(".eael-instafeed", $content);
	let paGallery = jQuery(".premium-gallery-container", $content);
	let eventCalendar = jQuery(".eael-event-calendar-cls", $content);
	let testimonialSlider = jQuery(".eael-testimonial-slider", $content);
	let teamMemberCarousel = jQuery(".eael-tm-carousel", $content);
	let postCarousel = jQuery(
		".eael-post-carousel:not(.eael-post-grid)",
		$content
	);
	let logoCarousel = jQuery(".eael-logo-carousel", $content);
	let twitterCarousel = jQuery(".eael-twitter-feed-carousel", $content);

	if (filterGallery.length) {
		filterGallery.isotope("layout");
	}

	if (postGridGallery.length) {
		postGridGallery.isotope("layout");
	}

	if (twitterfeedGallery.length) {
		twitterfeedGallery.isotope("layout");
	}

	if (instaGallery.length) {
		instaGallery.isotope("layout");
	}

	if (paGallery.length) {
		paGallery.isotope("layout");
	}

	if (eventCalendar.length) {
		eael.hooks.doAction("eventCalendar.reinit");
	}

	if (testimonialSlider.length) {
		eael.hooks.doAction("testimonialSlider.reinit");
	}

	if (teamMemberCarousel.length) {
		eael.hooks.doAction("teamMemberCarousel.reinit");
	}

	if (postCarousel.length) {
		eael.hooks.doAction("postCarousel.reinit");
	}

	if (logoCarousel.length) {
		eael.hooks.doAction("logoCarousel.reinit");
	}

	if (twitterCarousel.length) {
		eael.hooks.doAction("twitterCarousel.reinit");
	}
});

let ea_swiper_slider_init_inside_template = (content) => {

	/*
	* If you want to prevent calling the resize event use this code.
	* window.eaelPreventResizeOnClick = true;
	*/
	if ( window.eaelPreventResizeOnClick === undefined ) {
		window.dispatchEvent(new Event('resize'));
	}

	content = typeof content === 'object' ? content : jQuery(content);
	content.find('.swiper-wrapper').each(function () {
		let transform = jQuery(this).css('transform');
		jQuery(this).css('transform', transform);
	});
}

eael.hooks.addAction("ea-advanced-tabs-triggered", "ea", ea_swiper_slider_init_inside_template);
eael.hooks.addAction("ea-advanced-accordion-triggered", "ea", ea_swiper_slider_init_inside_template);

jQuery(window).on("elementor/frontend/init", function () {
	window.isEditMode = elementorFrontend.isEditMode();
	window.eael.isEditMode = elementorFrontend.isEditMode();

	// hooks
	eael.hooks.doAction("init");

	// init edit mode hook
	if (eael.isEditMode) {
		eael.hooks.doAction("editMode.init");
	}
});

(function ($) {
	/*
	 * The 'essential-addons-elementor' nonce is fetched when a widget first
	 * needs it, not printed into the page. A nonce in the HTML makes page
	 * caches keep the page off their static path, and a cached copy older
	 * than the nonce's life sends a dead token, so every EA AJAX request on
	 * it fails. (#1073)
	 *
	 * One request serves every caller on the page. A failed request, or one
	 * that takes more than 15 seconds, is not cached, so the next action
	 * tries again. The promise never rejects: on
	 * failure it resolves to whatever nonce the page still carries (logged-in
	 * users and older Pro builds get one printed), so the AJAX call is still
	 * made and the endpoint answers as it did before.
	 */
	let eaelNoncePromise = null;

	eael.getNonce = () => {
		if (eael.noncegenerated && localize.nonce) {
			return Promise.resolve(localize.nonce);
		}

		if (!eaelNoncePromise) {
			eaelNoncePromise = new Promise((resolve) => {
				$.ajax({
					url: localize.ajaxurl,
					type: "post",
					data: {
						action: "eael_get_token",
					},
					// Callers wait for this before their own request (a login
					// form holds its submit), so never wait on a stalled server
					// for long: fall back to the printed nonce instead.
					timeout: 15000,
				})
					.done((response) => {
						if (response && response.success && response.data && response.data.nonce) {
							localize.nonce = response.data.nonce;
							eael.noncegenerated = true;
							// Let code that keeps the token in the page (such
							// as the login form fields) update it, whoever
							// asked for it. A listener that throws must not
							// stop .always() below, or every caller waits
							// forever.
							try {
								eael.hooks.doAction("nonce.refreshed", localize.nonce);
							} catch (error) {
								console.error(error);
							}
						}
					})
					.always(() => {
						if (!eael.noncegenerated) {
							eaelNoncePromise = null;
						}
						resolve(localize.nonce || "");
					});
			});
		}

		return eaelNoncePromise;
	};

	// Kept for older Pro builds, which call it on init and then read
	// localize.nonce directly.
	eael.getToken = () => {
		eael.getNonce();
	};
	eael.sanitizeURL = function (url) {
		if (url.startsWith('/') || url.startsWith('#')) {
			return url;
		}

		try {
			const urlObject = new URL(url);

			// Check if the protocol is valid (allowing only 'http' and 'https')
			if (!['http:', 'https:', 'ftp:', 'ftps:', 'mailto:', 'news:', 'irc:', 'irc6:', 'ircs:', 'gopher:', 'nntp:', 'feed:', 'telnet:', 'mms:', 'rtsp:', 'sms:', 'svn:', 'tel:', 'fax:', 'xmpp:', 'webcal:', 'urn:'].includes(urlObject.protocol)) {
				throw new Error('Invalid protocol');
			}

			// If all checks pass, return the sanitized URL
			return urlObject.toString();
		} catch (error) {
			console.error('Error sanitizing URL:', error.message);
			return '#';
		}
	}

	/**
	 * Click the element carrying the given id, where the id is untrusted input
	 * (a URL fragment, a query parameter, …).
	 *
	 * Never build `$('#' + id)` from such input. A URL fragment may legally carry
	 * `,` and `*` unencoded, so `#x,*` turns a single id lookup into a selector
	 * list matching the whole document, and jQuery's .trigger('click') also
	 * invokes the native method — anchors navigate and buttons submit. Looking
	 * the id up with getElementById treats it as a literal id instead of a
	 * selector, so widening is structurally impossible; it also accepts every
	 * id HTML5 permits (leading digits, unicode) that an allowlist pattern would
	 * wrongly reject, and returns null instead of throwing on malformed input.
	 *
	 * @param {string} id Untrusted element id.
	 * @return {boolean} Whether a matching element was found and clicked.
	 */
	eael.triggerClickById = function (id) {
		if (typeof id !== 'string' || id === '' || id === 'undefined') {
			return false;
		}

		const element = document.getElementById(id);

		if (!element) {
			return false;
		}

		$(element).trigger('click');

		return true;
	};

	/**
	 * Whether an untrusted CSS selector is narrow enough to click.
	 *
	 * Only used for selectors that address a single configured trigger element.
	 * Every descendant step must be a chain of `.class` / `#id` tokens, so bare
	 * type selectors (`button`, `a`, `li`), `*`, attribute selectors and pseudo
	 * classes cannot be used to widen the match to unrelated page elements.
	 *
	 * @param {string} selector Untrusted CSS selector.
	 * @return {boolean} Whether the selector is safe to act on.
	 */
	eael.isSafeTriggerSelector = function (selector) {
		if (typeof selector !== 'string' || !selector.length || selector.length > 200) {
			return false;
		}

		return selector.trim().split(/\s+/).every(function (step) {
			return /^(?:[.#][A-Za-z0-9_-]+)+$/.test(step);
		});
	};

	//Add hashchange code from advanced-accordion
	let isTriggerOnHashchange = true;
	window.addEventListener('hashchange', function () {
		if (!isTriggerOnHashchange) {
			return;
		}
		let hashTag = window.location.hash.substr(1);
		hashTag = hashTag === 'safari' ? 'eael-safari' : hashTag;
		eael.triggerClickById(hashTag);
	});

	$('a').on('click', function (e) {
		var hashURL = $(this).attr('href'),
			isStartWithHash;

		hashURL = hashURL === undefined ? '' : hashURL;
		isStartWithHash = hashURL.startsWith('#');

		if (!isStartWithHash) {
			hashURL = hashURL.replace(localize.page_permalink, '');
			isStartWithHash = hashURL.startsWith('#');
		}

		if( isStartWithHash ) {
			isTriggerOnHashchange = false;
			setTimeout( () => {
				isTriggerOnHashchange = true;
			}, 100 );
		}

		// we will try and catch the error but not show anything just do it if possible
		try {
			if( hashURL.startsWith( '#!' ) ){
				var replace_with_hash = hashURL.replace( '#!', '#' );
				$( replace_with_hash ).trigger( 'click' );
			} else {
				if (isStartWithHash && ($(hashURL).hasClass('eael-tab-item-trigger') || $(hashURL).hasClass('eael-accordion-header'))) {
					$(hashURL).trigger('click');
	
					if (typeof hashURL !== 'undefined' && hashURL) {
						let tabs = $(hashURL).closest('.eael-advance-tabs');
						if( tabs.length > 0 ){
							let idOffset = tabs.data('custom-id-offset');
							idOffset = idOffset ? parseFloat(idOffset) : 0;
							$('html, body').animate({
								scrollTop: $(hashURL).offset().top - idOffset,
							}, 300);
						}
					}
				}
			}
		} catch (err) {
			// nothing to do
		}
	});

	$(document).on('click', '.e-n-tab-title', function () {
		/*
		 * The resize below exists so EA widgets that measure themselves relayout when a
		 * previously hidden tab panel is revealed. Elementor also listens on resize and
		 * re-runs setHorizontalScrollAlignment(), which calls initialScrollPosition() and
		 * sets the tab bar's scrollLeft back to 0 - so with Horizontal Scroll enabled and
		 * overflowing titles, every tab click snapped the bar back to the start.
		 *
		 * Read the position immediately before the dispatch, not at click time, so any
		 * scrolling Elementor does while activating the tab is kept; then put it back.
		 * Elementor's resize handlers are bound directly with no debounce, so they have
		 * already run by the time dispatchEvent() returns.
		 */
		var heading = this.closest('.e-n-tabs-heading');

		setTimeout(function () {
			var scrollLeft = heading ? heading.scrollLeft : null;

			window.dispatchEvent(new Event('resize'));

			if (heading && null !== scrollLeft) {
				heading.scrollLeft = scrollLeft;
			}
		}, 100);
	});
})(jQuery);

(function ($) {
	$(document).on('click', '.theme-savoy .eael-product-popup .nm-qty-minus, .theme-savoy .eael-product-popup .nm-qty-plus', function(e) {
		// Get elements and values
		var $this		= $(this),
			$qty		= $this.closest('.quantity').find('.qty'),
			currentVal	= parseFloat($qty.val()),
			max			= parseFloat($qty.attr('max')),
			min			= parseFloat($qty.attr('min')),
			step		= $qty.attr('step');

		// Format values
		if (!currentVal || currentVal === '' || currentVal === 'NaN') currentVal = 0;
		if (max === '' || max === 'NaN') max = '';
		if (min === '' || min === 'NaN') min = 0;
		if (step === 'any' || step === '' || step === undefined || parseFloat(step) === 'NaN') step = 1;
	          
		// Change the value
		if ($this.hasClass('nm-qty-plus')) {
			if (max && (max == currentVal || currentVal > max)) {
				$qty.val(max);
			} else {
				$qty.val(currentVal + parseFloat(step));
			}
		} 
		else {
			if (min && (min == currentVal || currentVal < min)) {
				$qty.val(min);
			} else if (currentVal > 0) {
				$qty.val(currentVal - parseFloat(step));
			}
		}
	});
})(jQuery);

(function ($) {
	$.fn.isInViewport = function( offset = 2 ) {
		
		if ($(this).length < 1 ) return false;
		var elementTop = $(this).offset().top;
		var elementBottom = elementTop + $(this).outerHeight() / offset;
		var viewportTop = $(window).scrollTop();
		var viewportHalf = viewportTop + $(window).height() / offset;
		return elementBottom > viewportTop && elementTop < viewportHalf;
	};

	$(document).ready(function () {
		let resetPasswordParams = new URLSearchParams(location.search);

		if (resetPasswordParams.has('popup-selector') && (resetPasswordParams.has('eael-lostpassword') || resetPasswordParams.has('eael-resetpassword'))) {
			// NOTE: this selector arrives in the URL, so it is attacker-controlled even
			// though the widget setting behind it is not. Validate the string that is
			// actually executed — after the underscore/space swap — and only accept the
			// class/id form the control documents ("Popup Button Selector", e.g.
			// `.parent .child`). The previous pattern still allowed bare type selectors,
			// so `?popup-selector=button` clicked every button on the page.
			const popupSelector = resetPasswordParams.get('popup-selector').replace(/_/g, " ");

			if (eael.isSafeTriggerSelector(popupSelector)) {
				setTimeout(function () {
					jQuery(popupSelector).trigger('click');
				}, 300);
			}
		}
	});

	$(document).on('click', '.eael-onpage-edit-template', function () {
		let $this = $(this),
			templateID = $this.data('eael-template-id'),
			pageID = $this.data('page-id'),
			mode = $this.data('mode');

		if (mode === 'edit') {
			parent.window.$e.internal('panel/state-loading');
			parent.window.$e.run('editor/documents/switch', {
				id: parseInt(templateID)  // Switch back to the original document
			}).then(function () {
				$this.data('mode', 'save');
				$this.find('span').text('Save & Back');
				$this.find('i').addClass('eicon-arrow-left').removeClass('eicon-edit');
				$this.closest('.eael-onpage-edit-template-wrapper').addClass('eael-onpage-edit-activate').parent().addClass('eael-widget-otea-active');
				parent.window.$e.internal('panel/state-ready');
			});
		} else if (mode === 'save') {
			parent.window.$e.internal('panel/state-loading');
			parent.window.$e.run('editor/documents/switch', {
				id: parseInt(pageID),  // Switch back to the original document
				mode: 'save',  // You can use 'edit' mode here if you want to continue editing the original document
				shouldScroll: false
			}).then(function () {
				parent.window.$e.internal('panel/state-ready');
				$this.data('mode', 'edit');
			});
		}
	});
})(jQuery);
