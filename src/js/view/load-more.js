import { eaelGetNonce } from "../_shared/get-nonce";

(function ($) {
	"use strict";

	// After a failed request, Infinity Scroll waits this long (milliseconds)
	// before it asks again.
	const INFINITY_SCROLL_RETRY_DELAY = 30000;

	$(document).on("click", ".eael-load-more-button", function (e) {
		e.preventDefault();
		e.stopPropagation();
		e.stopImmediatePropagation();
		var $this = $(this),
			$LoaderSpan = $(".eael_load_more_text", $this),
			$text = $LoaderSpan.html(),
			$widget_id = $this.data("widget"),
			$page_id = $this.data("page-id"),
			$scope = $(".elementor-element-" + $widget_id),
			$class = $this.data("class"),
			$args = $this.data("args"),
			$layout = $this.data("layout"),
			$template_info = $this.data("template"),
			$page = parseInt($this.data("page")) + 1,
			$max_page = $this.data("max-page") != undefined ? parseInt($this.data("max-page")) : false,
			$exclude_ids = [],
			$active_term_id = 0,
			$active_taxonomy = '';

		$this.attr('disabled', true);

		if (typeof $widget_id == "undefined" || typeof $args == "undefined") {
			return;
		}

		var obj = {};
		var $data = {
			action: "load_more",
			class: $class,
			args: $args,
			page: $page,
			page_id: $page_id,
			widget_id: $widget_id,
			template_info: $template_info,
		};

		if ($data.class == "Essential_Addons_Elementor\\Elements\\Woo_Product_Gallery") {

			const $taxonomy = {
				taxonomy: $('.eael-cat-tab li a.active', $scope).data('taxonomy'),
				field: 'term_id',
				terms: $('.eael-cat-tab li a.active', $scope).data('id'),
				terms_tag: $('.eael-cat-tab li a.active', $scope).data('tagid'),
			};
			const eael_cat_tab = localStorage.getItem('eael-cat-tab');

			if (eael_cat_tab == 'true') {
				localStorage.removeItem('eael-cat-tab');
				var $gallery_page = 1 + 1;

			} else {
				let active_tab = $('.eael-cat-tab li a.active', $scope);
				var paging = parseInt(active_tab.data("page"));
				if( isNaN( paging ) ) {
					if ( active_tab.length > 0 ){
						paging = 1;
						active_tab.data("page", 1);
					} else {
						let load_more_btn = $('.eael-load-more-button', $scope);
						var paging = parseInt(load_more_btn.data("page"));
						if( isNaN( paging ) ){
							paging = 1;
						}
					}
				} 
				
				var $gallery_page = paging + 1;
			}

			$data.taxonomy = $taxonomy;
			$data.page = isNaN($gallery_page) ? $page : $gallery_page;
		}

		if ( $data.class === "Essential_Addons_Elementor\\Pro\\Elements\\Dynamic_Filterable_Gallery" ) {
			$('.dynamic-gallery-item-inner', $scope).each(function() {
				$exclude_ids.push($(this).data('itemid'));
			});
			
			$active_term_id = $(".elementor-element-" + $widget_id + ' .dynamic-gallery-category.active').data('termid');
			$active_taxonomy = $(".elementor-element-" + $widget_id + ' .dynamic-gallery-category.active').data('taxonomy');

			$data.page = 1; //page flag is not needed since we are using exclude ids
			$data.exclude_ids = JSON.stringify($exclude_ids);
			$data.active_term_id = typeof $active_term_id === 'undefined' ? 0 : $active_term_id;
			$data.active_taxonomy = typeof $active_taxonomy === 'undefined' ? '' : $active_taxonomy;
		}

		String($args)
			.split("&")
			.forEach(function (item, index) {
				var arr = String(item).split("=");
				obj[arr[0]] = arr[1];
			});

		if (obj.orderby == "rand") {
			var $printed = $(".eael-grid-post");

			if ($printed.length) {
				var $ids = [];
				$printed.each(function (index, item) {
					var $id = $(item).data("id");
					$ids.push($id);
				});

				$data.post__not_in = $ids;
			}
		}

		$this.addClass("button--loading");
		$LoaderSpan.html(localize.i18n.loading);

		var filterable_gallery_load_more_btn = ($this) => {
			let active_tab = $this.closest('.eael-filter-gallery-wrapper').find('.dynamic-gallery-category.active'),
				active_filter = active_tab.data('filter'),
				rest_filter = active_tab.siblings().not('.no-more-posts');

			$this.addClass('hide');
			active_tab.addClass('no-more-posts');

			if (rest_filter.length === 1 && rest_filter.data('filter') === '*') {
				rest_filter.addClass('no-more-posts')
			}

			if (active_filter === '*') {
				active_tab.siblings().addClass('no-more-posts');
			}
		}

		// Put the button back so the visitor can try again. If the token
		// request failed, the next click asks for a new one. With Infinity
		// Scroll the "click" comes from every scroll event, so make it wait
		// before it tries again: a request that keeps failing would
		// otherwise be sent again and again while the visitor scrolls.
		// (#1073)
		const resetButton = () => {
			$this.removeAttr("disabled").removeClass("button--loading");
			$LoaderSpan.html($text);
			$this.data("eael-retry-after", Date.now() + INFINITY_SCROLL_RETRY_DELAY);
		};

		eaelGetNonce().then((eaelNonce) => void $.ajax({
			url: localize.ajaxurl,
			type: "post",
			data: { ...$data, nonce: eaelNonce },
			success: function (response) {
				// A rejected request (missing or expired token, bad page ID)
				// answers with JSON, not markup.
				if (response && typeof response === "object" && response.success === false) {
					console.log(response);
					resetButton();
					return;
				}

				var $content = $(response);
				$this.removeAttr('disabled');

				if ( $content.hasClass("no-posts-found") || $content.length === 0 ) {
					
					if ($data.class == "Essential_Addons_Elementor\\Elements\\Woo_Product_Gallery") {
						$this.removeClass('button--loading').addClass('hide-load-more');
						$LoaderSpan.html($text);
						
						if( $this.parent().hasClass('eael-infinity-scroll') ){
							$this.parent().remove();
						}
					} else if ($data.class == "Essential_Addons_Elementor\\Pro\\Elements\\Dynamic_Filterable_Gallery") {
						$this.removeClass('button--loading');
						$LoaderSpan.html($text);

						filterable_gallery_load_more_btn($this);
					} else {
						$this.remove();
					}

				} else {
					if ( $data.class == "Essential_Addons_Elementor\\Elements\\Product_Grid" ) {
						$content = $content.filter("li");

						$(".eael-product-grid .products", $scope).append(
							$content
						);

						if ($layout == "masonry") {
							const dynamicID = "eael-product-" + Date.now();
							var $isotope = $(
								".eael-product-grid .products",
								$scope
							).isotope();

							$isotope
								.isotope("appended", $content)
								.isotope("layout");

							$isotope.imagesLoaded().progress(function () {
								$isotope.isotope("layout");
							});

							$content
								.find(".woocommerce-product-gallery")
								.addClass(dynamicID);
							$content
								.find(".woocommerce-product-gallery")
								.addClass("eael-new-product");

							$(
								".woocommerce-product-gallery." + dynamicID,
								$scope
							).each(function () {
								$(this).wc_product_gallery();
							});
						} else {
							const dynamicID = "eael-product-" + Date.now();
							$content.find('.woocommerce-product-gallery').addClass(dynamicID);
							$content.find('.woocommerce-product-gallery').addClass('eael-new-product');

							$(".woocommerce-product-gallery."+dynamicID, $scope).each(function() {
								$(this).wc_product_gallery();
							});
						}
						
						if( $page >= $max_page ){
							$this.remove();
						}
					} else {
						$(".eael-post-appender", $scope).append($content);
						var settings = $(".eael-post-appender", $scope).data('settings');
						
						if ($layout == "masonry" || settings?.has_filter) {
							var $isotope = $(
								".eael-post-appender",
								$scope
							).isotope();
							$isotope
								.isotope("appended", $content)
								.isotope("layout");

							$isotope.imagesLoaded().progress(function () {
								$isotope.isotope("layout");
							});
						}
					}

					$this.removeClass("button--loading");
					$LoaderSpan.html($text);

					if ($data.class == "Essential_Addons_Elementor\\Elements\\Woo_Product_Gallery" && $('.eael-cat-tab li a.active', $scope).length) {
						$('.eael-cat-tab li a.active', $scope).data("page", $gallery_page);
					} else {
						$this.data("page", $page);
					}

					if ($data.class == "Essential_Addons_Elementor\\Pro\\Elements\\Dynamic_Filterable_Gallery") {
						let found_posts = $($content[0]);

						if (found_posts.hasClass('found_posts') && found_posts.text() - obj.posts_per_page < 1) {
							filterable_gallery_load_more_btn($this);
						}
						found_posts.remove();

					}
				}

				if ( $max_page && $data.page >= $max_page ) {
					$this.remove();
				}

				// The new batch may still leave the page too short to scroll: check again.
				if ( $scope.find('.eael-infinity-scroll').length ) {
					scheduleInfinityScrollCheck();
					$content.find('img').one('load', scheduleInfinityScrollCheck);
				}
			},
			error: function (response) {
				console.log(response);
				resetButton();
			},
		}));
	});

	var isEditMode = function () {
		return $('body').hasClass('elementor-editor-active') ||
			( typeof elementorFrontend !== 'undefined' && typeof elementorFrontend.isEditMode === 'function' && elementorFrontend.isEditMode() );
	};

	var checkInfinityScroll = function () {
		var scrollElements = $('.eael-infinity-scroll');

		if ( scrollElements.length < 1 ) return false;

		$.each(scrollElements, function(index, element){
			var scrollElement = $(element);

			// A hidden wrap (inactive tab, closed popup) reports offset 0 and height 0,
			// which reads as "in view": skip it until it is shown.
			if ( ! scrollElement.is(':visible') ) return;

			var button = $(".eael-load-more-button", scrollElement);

			// The infinity button is always hidden by CSS, so test the "no more pages" classes
			// (.hide, .hide-load-more), not visibility: a finished button must not send more requests.
			if ( ! button.length || button.hasClass('hide') || button.hasClass('hide-load-more') ) return;

			// The last request failed a moment ago: wait before the next try. (#1073)
			if ( ( button.data('eael-retry-after') || 0 ) > Date.now() ) return;

			var offset        = parseFloat( scrollElement.data('offset') ) || 0;
			var elementTop    = scrollElement.offset().top;
			var elementBottom = elementTop + scrollElement.outerHeight() - ( offset );
			var viewportTop   = $(window).scrollTop();
			var viewportHalf  = viewportTop + $(window).height() - ( offset );
			var inView        = elementBottom > viewportTop && elementTop < viewportHalf;

			if( inView ){
				button.trigger('click');
			}
		});
	};

	var checkScheduled = false;

	// Checks without a scroll event (page load, resize, after a batch) run on the front end only,
	// so the editor preview does not fetch pages by itself.
	var scheduleInfinityScrollCheck = function () {
		if ( checkScheduled || isEditMode() ) return;

		checkScheduled = true;

		window.requestAnimationFrame(function () {
			checkScheduled = false;
			checkInfinityScroll();
		});
	};

	$(window).on('scroll', checkInfinityScroll);
	$(window).on('load resize', scheduleInfinityScrollCheck);
	$(scheduleInfinityScrollCheck);
})(jQuery);
