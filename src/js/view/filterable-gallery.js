jQuery(window).on("elementor/frontend/init", function () {
   function getVideoId(url) {
      var vimeoMatch = url.match(
         /\/\/(?:player\.)?vimeo.com\/(?:video\/)?([0-9]+)/
      );
      if (vimeoMatch) {
         return vimeoMatch[1];
      }

      var youtubeMatch = url.match(
         /(?:https?:\/\/)?(?:www\.)?(?:youtube\.com\/(?:[^\/\n\s]+\/\S+\/|(?:v|e(?:mbed)?)\/|\S*?[?&]v=)|youtu\.be\/)([a-zA-Z0-9_-]{11})/
      );
      if (youtubeMatch) {
         return youtubeMatch[1];
      }

      return null;
   }

   function shuffleGalleryItems(items) {
      for (var i = 0; i < items.length - 1; i++) {
         var j = i + Math.floor(Math.random() * (items.length - i));

         var temp = items[j];
         items[j] = items[i];
         items[i] = temp;
      }

      return items;
   }

   var videoConsentInstances = 0;

   // Which consent a lightbox video needs before its player may load, in
   // Complianz terms (service + category), or null when it needs none.
   function getVideoConsentService(src) {
      var url;
      try {
         url = new URL(src, document.baseURI);
      } catch (error) {
         return null;
      }

      var host = url.hostname.toLowerCase();
      if (/(^|\.)(youtube\.com|youtube-nocookie\.com|youtu\.be)$/.test(host)) {
         return { service: "youtube", category: "marketing" };
      }
      if (/(^|\.)vimeo\.com$/.test(host)) {
         // Complianz lets Vimeo with Do Not Track through without consent.
         var dnt = url.searchParams.get("dnt");
         return dnt === "1" || dnt === "true"
            ? null
            : { service: "vimeo", category: "statistics" };
      }
      return null;
   }

   // A YouTube or Vimeo embed URL with only its first "?" kept, every later one
   // turned into "&". Other URLs are left as they are: "?" is valid in a query.
   function fixEmbedQuery(src) {
      if (typeof src !== "string" || !/^(https?:)?\/\/(www\.youtube\.com\/embed|player\.vimeo\.com\/video)\//.test(src)) {
         return src;
      }
      var start = src.indexOf("?");
      return start === -1 ? src : src.slice(0, start + 1) + src.slice(start + 1).replace(/\?/g, "&");
   }

   function hasComplianzConsent(consent) {
      if (typeof window.cmplz_has_service_consent === "function") {
         return window.cmplz_has_service_consent(consent.service, consent.category) === true;
      }
      if (typeof window.cmplz_has_consent === "function") {
         return window.cmplz_has_consent(consent.category) === true;
      }
      return false;
   }

   function manageNotFoundDiv($isotope_gallery, $scope, $) {
      let notFoundDiv = $("#eael-fg-no-items-found", $scope),
         minHeight = notFoundDiv.css("font-size");

      $(".eael-filter-gallery-container", $scope).css(
         "min-height",
         parseInt(minHeight) * 2 + "px"
      );

      if (!$isotope_gallery.data("isotope").filteredItems.length) {
         $("#eael-fg-no-items-found", $scope).show();
      } else {
         $("#eael-fg-no-items-found", $scope).hide();
      }
   }

   var filterableGalleryHandler = function ($scope, $) {
      var filterControls = $scope.find(".fg-layout-3-filter-controls").eq(0),
         filterTrigger = $scope.find("#fg-filter-trigger"),
         form = $scope.find(".fg-layout-3-search-box"),
         input = $scope.find("#fg-search-box-input"),
         searchRegex,
         buttonFilter,
         timer,
         fg_mfp_counter_text =
            localize?.eael_translate_text?.fg_mfp_counter_text;
      fg_mfp_counter_text = fg_mfp_counter_text
         ? "%curr% " + fg_mfp_counter_text + " %total%"
         : "%curr% of %total%";

      let $galleryWrap = $(".eael-filter-gallery-wrapper", $scope);
      var custom_default_control = $galleryWrap.data("custom_default_control");
      var default_control_key = $galleryWrap.data("default_control_key");
      custom_default_control =
         typeof custom_default_control !== "undefined"
            ? parseInt(custom_default_control)
            : 0;
      default_control_key =
         typeof default_control_key !== "undefined"
            ? parseInt(default_control_key)
            : 0;

      var scrollToTop = function () {
         if (
            $settings.mobile_scroll_to_top === "yes" &&
            window.innerWidth <= 767
         ) {
            var $container = $(".eael-filter-gallery-container", $scope);
            if ($container.length) {
               var offset =
                  typeof $settings.mobile_scroll_offset === "number"
                     ? $settings.mobile_scroll_offset
                     : 0;
               $("html, body").animate(
                  {
                     scrollTop: $container.offset().top - offset,
                  },
                  600
               );
            }
         }
      };

      if (form.length) {

         form.on("submit", function (e) {
            e.preventDefault();
         });
      }

      filterTrigger.on("click", function () {
         filterControls.toggleClass("open-filters");
      });

      filterTrigger.on("blur", function () {
         filterControls.removeClass("open-filters");
      });

      $scope.on(
         "click",
         ".video-popup.eael-magnific-video-link.playout-vertical",
         function () {
            setTimeout(function () {
               $(".mfp-iframe-holder").addClass("eael-gf-vertical-video-popup");
            }, 1);
         }
      );

      $(".eael-magnific-link", $scope).on("click", function () {
         setTimeout(function () {
            $(".mfp-wrap").addClass("eael-gf-mfp-popup");
         }, 1);
      });

      $(document).on(
         "click",
         ".mfp-arrow.mfp-arrow-left, .mfp-arrow.mfp-arrow-right",
         function () {
            setTimeout(function () {
               var container = $(".eael-gf-mfp-popup .mfp-container");
               if (container.hasClass("mfp-iframe-holder")) {
                  var src = $("iframe", container).length ? $("iframe", container).attr("src") : $("video", container).attr("src"),
                     plyBtn = $('a[href="' + src + '"]');

                  if (plyBtn.length < 1) {
                     var videoId = getVideoId(src),
                        plyBtn = $('a[href*="' + videoId + '"]');
                  }

                  if (plyBtn.hasClass("playout-vertical")) {
                     container.addClass("eael-gf-vertical-video-popup");
                  } else {
                     container.removeClass("eael-gf-vertical-video-popup");
                  }
               }
            }, 1);
         }
      );

      if (!isEditMode) {
         var $gallery = $(".eael-filter-gallery-container", $scope),
            $settings = $gallery.data("settings"),
            fg_items = JSON.parse(atob($gallery.data("gallery-items"))),
            $layout_mode =
               $settings.grid_style === "masonry" ? "masonry" : "fitRows",
            $gallery_enabled = $settings.gallery_enabled === "yes",
            $images_per_page = $gallery.data("images-per-page"),
            $init_show_setting = $gallery.data("init-show"),
            $is_randomize = $gallery.data("is-randomize");
         isRTL = $("body").hasClass("rtl");

         fg_items = fg_items.map((item) => DOMPurify.sanitize(item, { ADD_ATTR: ['target'] }));

         if ("yes" === $is_randomize) {
            fg_items = shuffleGalleryItems(fg_items);
            $gallery.empty();
            for (let i = 0; i < $init_show_setting; i++) {
               $gallery.append(fg_items[i]);
            }
         }
         fg_items.splice(0, $init_show_setting);

         // init isotope
         let gwrap = $(".eael-filter-gallery-wrapper");
         var layoutMode = gwrap.data("layout-mode");
         var $isotope_gallery = $gallery.isotope({
            itemSelector: ".eael-filterable-gallery-item-wrap",
            layoutMode: $layout_mode,
            percentPosition: true,
            stagger: 30,
            transitionDuration: $settings.duration + "ms",
            isOriginLeft: !isRTL,
            filter: function (itemElem) {
               // Isotope's vanilla API passes the item as the argument. Only jQuery
               // mode and EA's patched Isotope also bind it to `this`; another
               // Isotope build loaded after ours (e.g. Qi Blocks) does neither.
               var $this = $(itemElem && itemElem.nodeType === 1 ? itemElem : this);
               var searchHaystack = $this.text() + " " + ($this.attr("data-search-categories") || "");
               var $result = searchRegex
                  ? searchHaystack.match(searchRegex)
                  : true;
               if (buttonFilter === undefined) {
                  if (layoutMode !== "layout_3") {
                     buttonFilter = $scope
                        .find(".eael-filter-gallery-control ul li")
                        .first()
                        .data("filter");
                  } else {
                     buttonFilter = $scope
                        .find(".fg-layout-3-filter-controls li")
                        .first()
                        .data("filter");
                  }
               }
               var buttonResult = buttonFilter ? $this.is(buttonFilter) : true;
               return $result && buttonResult;
            },
         });

         var videoConsent = $settings.video_consent || {};

         // Blocked: the visitor has not given the consent this video needs.
         // Checked on every opening, never cached, so a later choice counts.
         function isVideoBlocked(src) {
            var consent = getVideoConsentService(src);
            var blocked = !!consent &&
               (videoConsent.required === true || typeof window.cmplz_has_consent === "function") &&
               !hasComplianzConsent(consent);
            if (typeof eael !== "undefined" && eael.hooks) {
               blocked = eael.hooks.applyFilters("eael.filterableGallery.videoBlocked", blocked, src, consent, $scope);
            }
            return !!blocked;
         }

         // One set of listeners per widget element, also when Elementor runs
         // the handler again on it.
         var consentNamespace = $scope.data("eaelVideoConsentNs");
         if (!consentNamespace) {
            consentNamespace = ".eaelFgConsent" + ++videoConsentInstances;
            $scope.data("eaelVideoConsentNs", consentNamespace);
         }
         $(document)
            .off(consentNamespace)
            .on(
               ["cmplz_status_change", "cmplz_status_change_service", "cmplz_revoke"]
                  .map(function (name) { return name + consentNamespace; })
                  .join(" "),
               function () {
                  // Consent withdrawn while a player of this gallery is open.
                  var popup = $.magnificPopup.instance;
                  var item = popup && popup.isOpen ? popup.currItem : null;
                  if (item && item.el && $.contains($scope[0], item.el[0]) &&
                     item.el.hasClass("video-popup") && isVideoBlocked(item.src)) {
                     popup.close();
                  }
               }
            );

         // Popup
         $($scope).magnificPopup({
            delegate:
               ".eael-filterable-gallery-item-wrap:not([style*='display: none']) .eael-magnific-link.active",
            type: "image",
            gallery: {
               enabled: $gallery_enabled,
               tCounter: fg_mfp_counter_text,
            },
            iframe: {
               markup: `<div class="mfp-iframe-scaler">
								<div class="mfp-close"></div>
								<iframe class="mfp-iframe eael-video-gallery-on" frameborder="0" allowfullscreen></iframe>
								<div class="eael-fg-consent" role="status"><p></p><button type="button"></button></div>
								<div class="eael-privacy-message"></div>
								<div class="mfp-bottom-bar">
									<div class="mfp-title"></div>
									<div class="mfp-counter"></div>
								</div>
							</div>`,
            },
            callbacks: {
               markupParse: function (template, values, item) {
                  if (item.el.attr("title") !== "") {
                     values.title = item.el.attr("title");
                  }
						
						if( item.el.hasClass('video-popup') ) {
							let privacyNotice = $scope.find('.eael-filter-gallery-container').attr('data-privacy-notice');
							if( privacyNotice ){
								setTimeout(() => {
									$('.eael-privacy-message').text(privacyNotice);
								}, 100);
							}
						}

                  var $player = template.find('.mfp-iframe');
                  if (!$player.length) {
                     return;
                  }

                  // iOS turns an iframe pointing at a video file into a standalone
                  // media page; closing its native fullscreen player then runs a
                  // history back and leaves the site. Self-hosted videos therefore
                  // always play in a <video> tag on iOS.
                  var useVideoTag = $scope.find('.eael-filter-gallery-container').attr('data-use-video-tag');
                  var isMobile = /iPhone|iPad|iPod|Android|webOS|BlackBerry|Windows Phone/i.test(navigator.userAgent);
                  var isIOS = /iPhone|iPad|iPod/i.test(navigator.userAgent) ||
                     (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
                  var isSelfHosted = !!(item.src && item.src.match(/\.(mp4|webm|ogg|mov|m4v)(\?.*)?$/i));
                  var wantVideo = isSelfHosted && (isIOS || (useVideoTag === 'yes' && isMobile));

                  // The popup reuses one template for every iframe item, so swap the
                  // player both ways: a YouTube or Vimeo item after a self-hosted one
                  // needs the iframe back.
                  if ($player.is('video')) {
                     $player[0].pause();
                  }
                  if (wantVideo && !$player.is('video')) {
                     $player.replaceWith(
                        $('<video autoplay controls playsinline style="position:absolute; top:0; left:0; width:100%; height:100%;"></video>')
                           .attr('class', $player.attr('class'))
                     );
                  } else if (!wantVideo && $player.is('video')) {
                     $player.replaceWith(
                        $('<iframe frameborder="0" allowfullscreen></iframe>').attr('class', $player.attr('class'))
                     );
                  }

                  // Magnific adds "?autoplay=1" to the video id it cuts from the
                  // link, so a Vimeo link with its own query (Privacy Mode adds
                  // dnt=1) became "?dnt=1?autoplay=1": Vimeo read dnt as
                  // "1?autoplay=1". Join the queries with "&".
                  if (item.el.hasClass("video-popup")) {
                     values.iframe_src = fixEmbedQuery(values.iframe_src);
                  }

                  // Magnific runs this before it sets the iframe src, on a click
                  // and on gallery navigation alike: a blocked video gets a blank
                  // iframe, so no request reaches YouTube or Vimeo. The check reads
                  // the URL the player loads, not the link.
                  var blocked = item.el.hasClass("video-popup") && isVideoBlocked(values.iframe_src);
                  template.toggleClass("eael-fg-consent-blocked", blocked);
                  if (blocked) {
                     values.iframe_src = "about:blank";
                     var canManage = typeof window.cmplz_set_banner_status === "function";
                     var $consent = template.find(".eael-fg-consent");
                     $consent.find("p").text(
                        canManage
                           ? videoConsent.notice || "This video is blocked until you accept the matching cookies. Accept them in the consent settings, then open the video again."
                           : videoConsent.unavailable || "Cookie preferences are still loading. Please close this window and try again."
                     );
                     $consent.find("button")
                        .text(videoConsent.button || "Manage consent")
                        .toggle(canManage)
                        .off("click.eaelFgConsent")
                        .on("click.eaelFgConsent", function () {
                           $.magnificPopup.close();
                           window.cmplz_set_banner_status("show");
                        });
                  }
               },
               close: function () {
                  // Magnific only blanks iframes on close; stop a <video> player too.
                  var $video = $.magnificPopup.instance.currTemplate.iframe;
                  $video = $video && $video.find ? $video.find('video.mfp-iframe') : $();
                  if ($video.length) {
                     $video[0].pause();
                     $video.removeAttr('src');
                     $video[0].load();
                  }
               },
               open: function () {
						let privacyNotice = $scope.find('.eael-filter-gallery-container').attr('data-privacy-notice');
						if( privacyNotice ){
							$('.eael-privacy-message').text(privacyNotice);
						}

                  setTimeout(() => {
                     $(".eael-privacy-message").remove();
                  }, 5000);

                  setTimeout(() => {
                     var el_lightbox = $(
                        ".dialog-type-lightbox.elementor-lightbox"
                     );
                     if (el_lightbox.length > 0) {
                        el_lightbox.remove();
                     }

                     //Fix Safari pop video width issue.
                     $(".e--ua-safari .eael-gf-mfp-popup iframe.mfp-iframe").on(
                        "load",
                        function () {
                           // Access the iframe's document
                           var iframeDoc =
                              this.contentDocument ||
                              this.contentWindow.document;
                           var $video = $(iframeDoc).find("video");
                           $video.removeClass("mac");
                        }
                     );
                  }, 100);
               },
            },
         });

         // filter
         $scope.on("click", ".control", function () {
            var $this = $(this);
            buttonFilter = $(this).attr("data-filter");
            let initData = $(
               ".eael-filter-gallery-container .eael-filterable-gallery-item-wrap" +
                  buttonFilter,
               $scope
            ).length;
            let $tspan = $scope.find("#fg-filter-trigger > span");
            if ($tspan.length) {
               $tspan.text($this.text());
            }
            const firstInit = parseInt($this.data("first-init"));

            if (!firstInit) {
               $this.data("first-init", 1);
               let item_found = initData;
               let index_list = ($items = []);

               if (typeof $images_per_page === "string") {
                  $images_per_page = $init_show_setting;
               }

               if (item_found < $images_per_page) {
                  for (const [index, item] of fg_items.entries()) {
                     if (buttonFilter !== "" && buttonFilter !== "*") {
                        let element = $($(item)[0]);
                        if (element.is(buttonFilter)) {
                           ++item_found;
                           $items.push($(item)[0]);
                           index_list.push(index);
                        }
                     }

                     if (item_found >= $images_per_page) {
                        break;
                     }
                  }
               }

               if ($items.length > 0) {
                  $items = $items.filter((item) => typeof item !== "number");
               }

               if (index_list.length > 0) {
                  fg_items = fg_items.filter(function (item, index) {
                     return !index_list.includes(index);
                  });
               }
            }

            const LoadMoreShow = $(this).data("load-more-status"),
               loadMore = $(".eael-gallery-load-more", $scope);

            //hide load more button if selected control have no item to show
            let replaceWithDot = buttonFilter.replace(".", "");
            let restOfItem = fg_items.filter((galleryItem) =>
               galleryItem.includes(replaceWithDot)
            ).length;

            if (restOfItem < 1 && $this.data("filter") === "*") {
               let renderdItmes = $(
                     ".eael-filter-gallery-container .eael-filterable-gallery-item-wrap",
                     $scope
                  ).length,
                  totalItems = $gallery.data("total-gallery-items");

               restOfItem = Number(totalItems) - Number(renderdItmes);
            }

            if (LoadMoreShow || restOfItem < 1) {
               loadMore.hide();
            } else {
               loadMore.show();
            }

            $this.siblings().removeClass("active");
            $this.addClass("active");

            if (!firstInit && $items.length > 0) {
               $isotope_gallery.isotope();
               $gallery.append($items);
               $isotope_gallery.isotope("appended", $items);
               $isotope_gallery.imagesLoaded().progress(function () {
                  $isotope_gallery.isotope("layout");
               });

               //Listen for custom event when new items are loaded Grid Flow/Harmonic Layout
               jQuery(document).trigger(
                  "eael:filterable-gallery:items-loaded",
                  [$scope.data("id")]
               );
            } else {
               $isotope_gallery.isotope();
            }

            if ($this.hasClass("all-control")) {
               //All items are active
               if (LoadMoreShow || fg_items.length <= 1) {
                  loadMore.hide();
               } else {
                  loadMore.show();
               }

               // $('.eael-filterable-gallery-item-wrap .eael-magnific-link-clone').removeClass('active').addClass('active');
            } else {
               // $('.eael-filterable-gallery-item-wrap .eael-magnific-link-clone').removeClass('active');
               $(buttonFilter + " .eael-magnific-link").addClass("active");
            }
            manageNotFoundDiv($isotope_gallery, $scope, $);
            scrollToTop();
         });

         //key board accesibilty
         $(".eael-filter-gallery-control li.control", $scope).keydown(function (
            e
         ) {
            if (e.key === "ArrowRight" || e.key === "ArrowLeft") {
               const tabs = $(
                  ".eael-filter-gallery-control li.control",
                  $scope
               );
               let currentIndex = $(
                  ".eael-filter-gallery-control li.control.active",
                  $scope
               );
               let index =
                  currentIndex < 0
                     ? tabs.index(this)
                     : tabs.index(currentIndex);

               if (e.key === "ArrowRight") index = (index + 1) % tabs.length;
               if (e.key === "ArrowLeft")
                  index = (index - 1 + tabs.length) % tabs.length;
               $(tabs[index]).focus().click();
            }
         });

         $(".eael-filter-gallery-control li.control", $scope).attr(
            "tabindex",
            "-1"
         );
         $(".eael-filter-gallery-control li.control.active", $scope).attr(
            "tabindex",
            "0"
         );

         //quick search
         var loaded_on_search = false;
         input.on("input", function () {
            var $this = $(this),
               $items = [];

            if (!loaded_on_search && $gallery.data("search-all") === "yes") {
               for (const [index, item] of fg_items.entries()) {
                  $items.push($(item)[0]);
               }
               $isotope_gallery.isotope();
               $gallery.append($items);
               $isotope_gallery.isotope("appended", $items);
               $isotope_gallery.imagesLoaded().progress(function () {
                  $isotope_gallery.isotope("layout");
               });
               // fg_items holds only what is still waiting to be rendered, so searching
               // the full gallery empties it: everything now lives in the DOM. Without
               // this, Load More and a control's first click would both serve these
               // items a second time and append duplicates.
               fg_items = [];
               $(".eael-gallery-load-more", $scope).hide();
               loaded_on_search = true;
            }

            clearTimeout(timer);
            timer = setTimeout(function () {
               searchRegex = new RegExp($this.val(), "gi");
               $isotope_gallery.isotope();
            }, 600);
         });

         // layout gal, while images are loading
         $isotope_gallery.imagesLoaded().progress(function () {
            $isotope_gallery.isotope("layout");
         });

         // layout gal, on click tabs
         $isotope_gallery.on("arrangeComplete", function () {
            manageNotFoundDiv($isotope_gallery, $scope, $);
         });

         // layout gal, after window loaded
         $(window).on("load", function () {
            $isotope_gallery.isotope("layout");
         });

         // Load more button
         $scope.on("click", ".eael-gallery-load-more", function (e) {
            e.preventDefault();

            var $this = $(this),
               // $init_show       = $(".eael-filter-gallery-container", $scope).children(".eael-filterable-gallery-item-wrap").length,
               // $total_items     = $gallery.data("total-gallery-items"),
               $nomore_text = $gallery.data("nomore-item-text"),
               filter_enable = $(".eael-filter-gallery-control", $scope).length,
               $items = [];
            var filter_name = $(
               ".eael-filter-gallery-control li.active",
               $scope
            ).data("filter");
            if (filterControls.length > 0) {
               filter_name = $(
                  ".fg-layout-3-filter-controls li.active",
                  $scope
               ).data("filter");
            }

            if (filter_name === undefined) {
               filter_name = "*";
            }

            let item_found = 0;
            let index_list = [];
            for (const [index, item] of fg_items.entries()) {
               let element = $($(item)[0]);
               if (element.is(filter_name)) {
                  ++item_found;
                  $items.push($(item)[0]);
                  index_list.push(index);
               }
               if (
                  filter_name !== "" &&
                  filter_name !== "*" &&
                  fg_items.length - 1 === index
               ) {
                  $(".eael-filter-gallery-control li.active", $scope).data(
                     "load-more-status",
                     1
                  );
                  $this.hide();
               }

               if (item_found === $images_per_page) {
                  break;
               }
            }

            if (index_list.length > 0) {
               fg_items = fg_items.filter(function (item, index) {
                  return !index_list.includes(index);
               });
            }

            if (fg_items.length < 1) {
               $this.html('<div class="no-more-items-text"></div>');
               $this.children(".no-more-items-text").text($nomore_text);
               setTimeout(function () {
                  $this.fadeOut("slow");
               }, 600);
            }

            // append items
            $gallery.append($items);
            $isotope_gallery.isotope("appended", $items);
            $isotope_gallery.imagesLoaded().progress(function () {
               $isotope_gallery.isotope("layout");
            });

            //Listen for custom event when new items are loaded Grid Flow/Harmonic Layout
            jQuery(document).trigger("eael:filterable-gallery:items-loaded", [
               $scope.data("id"),
            ]);

            manageNotFoundDiv($isotope_gallery, $scope, $);
         });

         // Fix issue on Safari: hide filter menu
         $(document).on("mouseup", function (e) {
            if (
               !filterTrigger.is(e.target) &&
               filterTrigger.has(e.target).length === 0
            ) {
               filterControls.removeClass("open-filters");
            }
         });

         $(document).ready(function () {
            // The fragment is untrusted and this runs on page load, so a plain link is
            // enough to reach it — resolve it as a literal id, never as a selector.
            // See eael.triggerClickById() in general.js.
            if (window.location.hash) {
               eael.triggerClickById(window.location.hash.substring(1));
            } else if (custom_default_control) {
               let increment = $settings.control_all_text ? 2 : 1;
               default_control_key = default_control_key + increment;
               jQuery(
                  `.eael-filter-gallery-control li:nth-child(${default_control_key})`
               ).trigger("click");
            }
         });

         var FilterableGallery = function (element) {
            $isotope_gallery.imagesLoaded().progress(function () {
               $isotope_gallery.isotope("layout");
            });
         };

         eael.hooks.addAction("ea-toggle-triggered", "ea", FilterableGallery);
         eael.hooks.addAction("ea-lightbox-triggered", "ea", FilterableGallery);
         eael.hooks.addAction(
            "ea-advanced-tabs-triggered",
            "ea",
            FilterableGallery
         );
         eael.hooks.addAction(
            "ea-advanced-accordion-triggered",
            "ea",
            FilterableGallery
         );
      } else {
         // Editor preview only. Elementor builds the widget's items in the
         // top-window realm and injects them into the preview iframe, so
         // `instanceof HTMLElement` fails inside isotope (which runs in the
         // iframe) and it cannot lay them out — the same cross-realm reason
         // the old inline render_editor_script never filtered. The editor
         // doesn't need masonry (CSS already lays the items out as a grid
         // here), so just show/hide items by their filter class to make the
         // controls visibly work. Full isotope layout, load-more and lightbox
         // run on the published page and in Preview. Plain jQuery css/filter
         // is used (not isotope) because it is realm-safe.
         var applyFilter = function (filter) {
            var $items = $scope.find(".eael-filterable-gallery-item-wrap");
            if (!filter || filter === "*") {
               $items.css("display", "");
            } else {
               $items.css("display", "none").filter(filter).css("display", "");
            }
         };

         // filter controls
         $scope.on("click", ".control", function () {
            var $this = $(this);
            $this.siblings().removeClass("active");
            $this.addClass("active");
            var $triggerLabel = $scope.find("#fg-filter-trigger > span");
            if ($triggerLabel.length) {
               $triggerLabel.text($this.text());
            }
            applyFilter($this.attr("data-filter"));
         });

         // quick search
         input.on("input", function () {
            var value = $(this).val();
            clearTimeout(timer);
            timer = setTimeout(function () {
               var rx = value ? new RegExp(value, "gi") : null;
               $scope
                  .find(".eael-filterable-gallery-item-wrap")
                  .each(function () {
                     var $item = $(this);
                     $item.css(
                        "display",
                        !rx || rx.test($item.text()) ? "" : "none"
                     );
                  });
            }, 600);
         });

         // reflect the control that is active on load (e.g. custom default)
         var $activeControl = $scope.find(".control.active").first();
         if ($activeControl.length) {
            applyFilter($activeControl.attr("data-filter"));
         }
      }
   };

   if (eael.elementStatusCheck("eaelFilterableGallery")) {
      return false;
   }

   elementorFrontend.hooks.addAction(
      "frontend/element_ready/eael-filterable-gallery.default",
      filterableGalleryHandler
   );
});
