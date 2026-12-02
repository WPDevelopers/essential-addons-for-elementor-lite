// The slider options are read from the widget's data attributes. Rebuild them from the
// options the widget prints, each with the type it has there, so nothing else in the markup
// is handed to Swiper. Element options must be a single class selector, which is all the
// widget ever prints.
const eaelPiOptions = (() => {
	const isObject = (value) => value !== null && typeof value === "object" && !Array.isArray(value);
	const flag = (value) => (value === "yes" || value === true ? value : false);
	const number = (value) => {
		const parsed = typeof value === "string" && value.trim() !== "" ? Number(value) : value;
		return typeof parsed === "number" && Number.isFinite(parsed) && parsed >= 0 ? parsed : undefined;
	};
	const selector = (value) => (typeof value === "string" && /^\.[\w-]+$/.test(value) ? value : null);
	const choice = (value, allowed) => (allowed.includes(value) ? value : undefined);
	const text = (value) => (typeof value === "string" || typeof value === "number" ? String(value) : undefined);
	const compact = (object) => {
		Object.keys(object).forEach((key) => object[key] === undefined && delete object[key]);
		return object;
	};

	const keyboard = (value) => (isObject(value) ? { enabled: flag(value.enabled) } : undefined);
	const navigation = (value) =>
		isObject(value) ? { nextEl: selector(value.nextEl), prevEl: selector(value.prevEl) } : undefined;
	const autoplay = (value) =>
		isObject(value)
			? compact({ delay: number(value.delay), disableOnInteraction: value.disableOnInteraction === true })
			: undefined;
	const breakpoints = (value) => {
		if (!isObject(value)) return undefined;
		const result = {};
		Object.keys(value).forEach((width) => {
			if (/^\d+$/.test(width) && isObject(value[width])) {
				result[width] = compact({
					slidesPerView: number(value[width].slidesPerView),
					direction: choice(value[width].direction, ["horizontal", "vertical"]),
				});
			}
		});
		return result;
	};

	return {
		thumbs(raw) {
			const value = isObject(raw) ? raw : {};
			return compact({
				thumbnail: value.thumbnail === "yes" ? "yes" : "",
				mousewheel: flag(value.mousewheel),
				keyboard: keyboard(value.keyboard),
				loop: flag(value.loop),
				slidesPerView: number(value.slidesPerView),
				navigation: navigation(value.navigation),
				breakpoints: breakpoints(value.breakpoints),
				autoplay: autoplay(value.autoplay),
			});
		},
		images(raw) {
			const value = isObject(raw) ? raw : {};
			const zoom = isObject(value.zoomEffect) ? value.zoomEffect : null;
			return compact({
				effect: choice(value.effect, ["slide", "cards", "fade", "cube", "flip", "coverflow", "creative"]),
				slidesPerView: number(value.slidesPerView),
				loop: flag(value.loop),
				grabCursor: flag(value.grabCursor),
				mousewheel: flag(value.mousewheel),
				keyboard: keyboard(value.keyboard),
				variationImage: value.variationImage === "yes" ? "yes" : "",
				navigation: navigation(value.navigation),
				pagination: isObject(value.pagination)
					? {
							el: selector(value.pagination.el),
							dynamicBullets: value.pagination.dynamicBullets === true,
							clickable: value.pagination.clickable === true,
					  }
					: undefined,
				autoplay: autoplay(value.autoplay),
				zoomEffect: zoom
					? compact({
							enabled: zoom.enabled === "yes" ? "yes" : "",
							type: choice(zoom.type, ["lense", "magnify", "inside"]),
							lensBorderRadius: text(zoom.lensBorderRadius),
							lensBorder: text(zoom.lensBorder),
							lensSize: number(zoom.lensSize),
					  })
					: undefined,
			});
		},
	};
})();

var WooProdectImage = function ($scope, $) {
	//Select key elements
	const $productGallery = $(".eael-single-product-images");
	const $sliderThumbsOptions = $(".product_image_slider__thumbs", $scope);
	const $sliderThumbs = eaelPiOptions.thumbs($sliderThumbsOptions.data("pi_thumb"));

	//Find initial images
	const $productGalleryImage = $(
		".swiper-wrapper .swiper-slide:first-child .image_slider__image > img",
		$productGallery
	);
	const $productThumbImage = $(
		".swiper-wrapper .swiper-slide:first-child .product_image_slider__thumbs__image > img",
		$productGallery
	);

	//Store original image attributes
	const originalImage = getImageAttributes($productGalleryImage);
	const originalThumbImage = getImageAttributes($productThumbImage);

	//Variation-image support: toggle read from widget data during init
	let updateOnVariation = false;

	//Helper function to get image attributes
	function getImageAttributes($image) {
		return {
			src: $image.attr("src"),
			srcset: $image.attr("srcset"),
			sizes: $image.attr("sizes"),
		};
	}

	// Listen for show variation event
	$(".variations_form").on("show_variation", handleShowVariation);

	//Event handler for showing variation
	function handleShowVariation(event, variation) {
		if (!updateOnVariation) return;
		if (variation?.image?.src) {
			updateProductImage(variation.image);
			stopSliders();
		}
	}

	//Stop sliders
	function stopSliders() {
		if ($sliderThumbs.autoplay !== undefined) {
			toggleSliderAutoplay("stop");
		}
	}

	//Toggle slider autoplay
	function toggleSliderAutoplay(action) {
		const $sliders = $(".swiper-container", $scope);
		$sliders.each((index, sliderEl) => {
			const swiperInstance = sliderEl.swiper;
			if (swiperInstance && !swiperInstance.destroyed) {
				if (swiperInstance.autoplay && typeof swiperInstance.autoplay[action] === "function") {
					swiperInstance.autoplay[action]();
				}

				if (typeof swiperInstance.slideTo === "function") {
					try {
						if (swiperInstance.params && swiperInstance.params.loop) {
							swiperInstance.slideToLoop(0);
						} else {
							swiperInstance.slideTo(0);
						}
					} catch (e) {
						// Fallback or silent fail if slideTo fails
						console.warn("Swiper slideTo failed:", e);
					}
				}
			}
		});
	}

	//Update product iamges with variation images
	function updateProductImage(variationImage) {
		setImageAttributes($productGalleryImage, variationImage);
		setThumbImageAttributes($productThumbImage, variationImage);

		// Recalculate swiper dimensions so the swapped image renders correctly
		refreshSwiper();

		// Re-initialize zoom lens for the updated image
		setTimeout(() => {
			initializeZoomLens($productGalleryImage);
		}, 100); // Small delay to ensure image attributes are updated
	}

	//Recalculate main/thumb swiper dimensions after an image swap
	function refreshSwiper() {
		$(".swiper-container", $scope).each((index, sliderEl) => {
			const swiperInstance = sliderEl.swiper;
			if (swiperInstance && !swiperInstance.destroyed && typeof swiperInstance.update === "function") {
				// Wait for the new image to load before measuring
				const $img = $(sliderEl).find(".swiper-slide-active .image_slider__image > img");
				if ($img.length && !$img[0].complete) {
					$img.one("load", () => swiperInstance.update());
				}
				swiperInstance.update();
			}
		});
	}

	//Set image attributes
	function setImageAttributes($image, imageAttributes) {
		$image
			.attr("src", imageAttributes.src)
			.attr("srcset", imageAttributes.srcset)
			.attr("sizes", imageAttributes.sizes)
			.attr("data-src", imageAttributes.src)
			.attr("data-large_image", imageAttributes.full_src);
	}

	//Set thumb image attributes
	function setThumbImageAttributes($image, imageAttributes) {
		$image
			.attr("src", imageAttributes.gallery_thumbnail_src)
			.attr("srcset", imageAttributes.gallery_thumbnail_src)
			.attr("sizes", imageAttributes.gallery_thumbnail_src_h);
	}

	// Listen for hide variation or reset image event
	$(".variations_form").on("hide_variation reset_image", handleResetVariation);

	//Event handler for reseting variation
	function handleResetVariation() {
		if (!updateOnVariation) return;
		resetProductImages();
		resumeSliders();
		refreshSwiper();
	}

	//Resume sliders
	function resumeSliders() {
		if ($sliderThumbs.autoplay !== undefined) {
			toggleSliderAutoplay("start");
		}
	}

	//Reset product image to original state
	function resetProductImages() {
		resetProductImage($productGalleryImage, originalImage);
		resetProductImage($productThumbImage, originalThumbImage);
	}

	//Reset a single image with fade effect
	function resetProductImage($image, originalAttributes) {
		$image.fadeOut(100, function () {
			$image
				.attr("src", originalAttributes.src)
				.attr("srcset", originalAttributes.srcset)
				.attr("sizes", originalAttributes.sizes)
				.removeAttr("data-src")
				.removeAttr("data-large_image");
			$image.fadeIn(100, function () {
				// Re-initialize zoom lens after image is reset and visible
				if ($image.hasClass("image_slider__image")) {
					setTimeout(() => {
						initializeZoomLens($image);
					}, 50);
				}
			});
		});
	}

	const swiperLoader = (swiperElement, swiperConfig) => {
		if ("undefined" === typeof Swiper || "function" === typeof Swiper) {
			const asyncSwiper = elementorFrontend.utils.swiper;
			return new asyncSwiper(swiperElement, swiperConfig).then((newSwiperInstance) => {
				return newSwiperInstance;
			});
		} else {
			return swiperPromise(swiperElement, swiperConfig);
		}
	};

	const swiperPromise = (swiperElement, swiperConfig) => {
		return new Promise((resolve, reject) => {
			const swiperInstance = new Swiper(swiperElement, swiperConfig);
			resolve(swiperInstance);
		});
	};

	// Get unique ID for the slider
	const sliderId = $scope.data("id"); // Ensure your Elementor widget has a unique data attribute like data-id
	const sliderThumbSelector = `#slider-container-${sliderId} .product_image_slider__thumbs .swiper-container`;
	const sliderImageSelector = `#slider-container-${sliderId} .product_image_slider__container .swiper-container`;

	// Thumb slider options
	// let $sliderThumbsOptions = $(".product_image_slider__thumbs", $scope);
	// let $sliderThumbs = $sliderThumbsOptions.data("pi_thumb");
	let $height_for_mobile = $sliderThumbsOptions.data("for_mobile");

	// console.log("Item", $sliderThumbs);

	// Image slider options
	let $sliderImagesOptions = $(".product_image_slider__container", $scope);
	let $sliderImagesData = eaelPiOptions.images($sliderImagesOptions.data("pi_image"));
	const zoomEffect = $sliderImagesData.zoomEffect;
	updateOnVariation = $sliderImagesData.variationImage === "yes";

	const zoomOptions = {
		lensWidth: zoomEffect?.lensSize || 100,
		lensHeight: zoomEffect?.lensSize || 100,
		borderRadius: zoomEffect?.lensBorderRadius || "8px",
		lensBorder: zoomEffect?.lensBorder,
		autoResize: true,
	};

	// Initialize zoom lens for image(s)
	function initializeZoomLens($images) {
		if (zoomEffect?.enabled !== "yes" || zoomEffect?.type !== "lense") {
			return;
		}

		if (!$images) {
			$images = $(".image_slider__image img", $scope);
		}

		$images.each(function () {
			const $img = $(this);

			// Clean up existing zoom lens
			$img.off(".zoom");
			$(".eael-lens-zoom, .eael-result-zoom").remove();

			// Initialize when image is ready
			if (this.complete && this.naturalHeight !== 0) {
				$img.eaelZoomLense(zoomOptions);
			} else {
				$img.on("load.zoom", function () {
					$(this).eaelZoomLense(zoomOptions);
				});
			}
		});
	}

	// Hide the loading indicator once the slider is initialized and the visible
	// image has finished decoding.
	function hideLoader() {
		const $loader = $(".eael-pi-loader", $scope);
		if (!$loader.length) {
			return;
		}

		const images = $(".image_slider__image img", $scope).toArray();
		const pending = images.filter((img) => !(img.complete && img.naturalHeight !== 0));

		if (!pending.length) {
			$loader.remove();
			return;
		}

		let remaining = pending.length;
		pending.forEach((img) => {
			$(img).one("load.eaelPiLoader error.eaelPiLoader", function () {
				if (--remaining <= 0) {
					$loader.remove();
				}
			});
		});

		// Failsafe: never keep the overlay if an image never fires load/error.
		setTimeout(() => $loader.remove(), 8000);
	}

	// Set slider height dynamically
	function setSliderHeight() {
		// Check if the screen width is less than or equal to 767px
		if (window.matchMedia("(max-width: 767px)").matches) {
			// For small screens
			let getImageHeight = $(".image_slider__image", $scope).height();
			let newThumbHeight = $sliderThumbs.slidesPerView * $height_for_mobile;
			let compareHeight = Math.min(newThumbHeight, getImageHeight);

			$(
				".eael-pi-thumb-left .product_image_slider .product_image_slider__thumbs, .eael-pi-thumb-right .product_image_slider .product_image_slider__thumbs",
				$scope
			).css("height", compareHeight);

			$scope
				.find(".eael-pi-thumb-bottom .product_image_slider .product_image_slider__thumbs")
				.css("width", compareHeight);
		} else {
			// For larger screens
			let getImageHeight = $(".image_slider__image", $scope).height();
			let newThumbHeight = $sliderThumbs.slidesPerView * 100;
			let compareHeight = Math.min(newThumbHeight, getImageHeight);

			$(
				".eael-pi-thumb-left .product_image_slider .product_image_slider__thumbs, .eael-pi-thumb-right .product_image_slider .product_image_slider__thumbs",
				$scope
			).css("height", compareHeight);
		}
	}

	// element_ready can fire after window load, in which case the handler would
	// never run — call it directly when the page is already loaded.
	if (document.readyState === "complete") {
		setSliderHeight();
	} else {
		$(window).on("load", setSliderHeight);
	}

	// Load the thumbs Swiper first
	let sliderThumbsObj = swiperLoader($(sliderThumbSelector), $sliderThumbs);

	sliderThumbsObj
		.then((swiperInstance) => {
			let $sliderImages = {
				...$sliderImagesData,
				...($sliderThumbs.thumbnail === "yes" && {
					thumbs: {
						swiper: swiperInstance,
					},
				}),
			};

			// Initialize the main slider after setting the thumbs swiper
			swiperLoader($(sliderImageSelector), $sliderImages)
				.then((mainSwiperInstance) => {
					// Initialize zoom lens for the active slide when swiper changes
					if (mainSwiperInstance) {
						mainSwiperInstance.on("slideChange", function () {
							setTimeout(() => {
								const $activeSlide = $(mainSwiperInstance.slides[mainSwiperInstance.activeIndex]);
								const $activeImg = $activeSlide.find(".image_slider__image img");
								if ($activeImg.length) {
									initializeZoomLens($activeImg);
								}
							}, 100);
						});
					}

					hideLoader();
				})
				.catch((error) => {
					console.log("Error initializing main Swiper:", error);
					hideLoader();
				});
		})
		.catch((error) => {
			console.log("Error initializing Swiper thumbs:", error);
			hideLoader();
		});

	// Magnific Popup for the specific slider
	$(".product_image_slider__trigger a", $scope).on("click", function (e) {
		e.preventDefault();
		var items = [];
		$scope.find(".swiper-slide .image_slider__image img").each(function (index) {
			items.push({
				src: $(this).attr("src"),
			});
		});

		$.magnificPopup.open({
			items: items,
			mainClass: "eael-pi",
			gallery: {
				enabled: true,
			},
			type: "image",
		});
	});

	function zoomLenseEffect() {
		// Initialize zoom lens with multiple fallbacks
		function setupZoomLens() {
			// Try immediate initialization
			initializeZoomLens();

			// Fallback for window load
			$(window).on("load", function () {
				initializeZoomLens();
			});

			// Use imagesLoaded if available
			if (typeof $.fn.imagesLoaded === "function") {
				$(".image_slider__image img", $scope).imagesLoaded(function () {
					initializeZoomLens();
				});
			}
		}

		// Setup zoom lens
		setupZoomLens();
	}

	function magnifyEffect() {
		$(".image_slider__image img", $scope).eaelMagnify({
			lensSize: zoomEffect?.lensSize || 200,
			lensBorder: zoomEffect?.lensBorder,
		});
	}

	function zoomInsideEffect() {}

	if (window.isEditMode) {
		$(".eael-magnify-lens").remove();
	}
	if (zoomEffect?.enabled === "yes") {
		// Image Zoom Lens Configuration
		if ("lense" === zoomEffect?.type) {
			zoomLenseEffect();
		} else if ("magnify" === zoomEffect?.type) {
			magnifyEffect();
		} else if ("inside" === zoomEffect?.type) {
			zoomInsideEffect();
		}
	}
};

jQuery(window).on("elementor/frontend/init", function () {
	elementorFrontend.hooks.addAction("frontend/element_ready/eael-woo-product-images.default", WooProdectImage);
});
