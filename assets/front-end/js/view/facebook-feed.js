/******/ (function(modules) { // webpackBootstrap
/******/ 	// The module cache
/******/ 	var installedModules = {};
/******/
/******/ 	// The require function
/******/ 	function __webpack_require__(moduleId) {
/******/
/******/ 		// Check if module is in cache
/******/ 		if(installedModules[moduleId]) {
/******/ 			return installedModules[moduleId].exports;
/******/ 		}
/******/ 		// Create a new module (and put it into the cache)
/******/ 		var module = installedModules[moduleId] = {
/******/ 			i: moduleId,
/******/ 			l: false,
/******/ 			exports: {}
/******/ 		};
/******/
/******/ 		// Execute the module function
/******/ 		modules[moduleId].call(module.exports, module, module.exports, __webpack_require__);
/******/
/******/ 		// Flag the module as loaded
/******/ 		module.l = true;
/******/
/******/ 		// Return the exports of the module
/******/ 		return module.exports;
/******/ 	}
/******/
/******/
/******/ 	// expose the modules object (__webpack_modules__)
/******/ 	__webpack_require__.m = modules;
/******/
/******/ 	// expose the module cache
/******/ 	__webpack_require__.c = installedModules;
/******/
/******/ 	// define getter function for harmony exports
/******/ 	__webpack_require__.d = function(exports, name, getter) {
/******/ 		if(!__webpack_require__.o(exports, name)) {
/******/ 			Object.defineProperty(exports, name, { enumerable: true, get: getter });
/******/ 		}
/******/ 	};
/******/
/******/ 	// define __esModule on exports
/******/ 	__webpack_require__.r = function(exports) {
/******/ 		if(typeof Symbol !== 'undefined' && Symbol.toStringTag) {
/******/ 			Object.defineProperty(exports, Symbol.toStringTag, { value: 'Module' });
/******/ 		}
/******/ 		Object.defineProperty(exports, '__esModule', { value: true });
/******/ 	};
/******/
/******/ 	// create a fake namespace object
/******/ 	// mode & 1: value is a module id, require it
/******/ 	// mode & 2: merge all properties of value into the ns
/******/ 	// mode & 4: return value when already ns object
/******/ 	// mode & 8|1: behave like require
/******/ 	__webpack_require__.t = function(value, mode) {
/******/ 		if(mode & 1) value = __webpack_require__(value);
/******/ 		if(mode & 8) return value;
/******/ 		if((mode & 4) && typeof value === 'object' && value && value.__esModule) return value;
/******/ 		var ns = Object.create(null);
/******/ 		__webpack_require__.r(ns);
/******/ 		Object.defineProperty(ns, 'default', { enumerable: true, value: value });
/******/ 		if(mode & 2 && typeof value != 'string') for(var key in value) __webpack_require__.d(ns, key, function(key) { return value[key]; }.bind(null, key));
/******/ 		return ns;
/******/ 	};
/******/
/******/ 	// getDefaultExport function for compatibility with non-harmony modules
/******/ 	__webpack_require__.n = function(module) {
/******/ 		var getter = module && module.__esModule ?
/******/ 			function getDefault() { return module['default']; } :
/******/ 			function getModuleExports() { return module; };
/******/ 		__webpack_require__.d(getter, 'a', getter);
/******/ 		return getter;
/******/ 	};
/******/
/******/ 	// Object.prototype.hasOwnProperty.call
/******/ 	__webpack_require__.o = function(object, property) { return Object.prototype.hasOwnProperty.call(object, property); };
/******/
/******/ 	// __webpack_public_path__
/******/ 	__webpack_require__.p = "";
/******/
/******/
/******/ 	// Load entry module and return exports
/******/ 	return __webpack_require__(__webpack_require__.s = "./src/js/view/facebook-feed.js");
/******/ })
/************************************************************************/
/******/ ({

/***/ "./src/js/_shared/get-nonce.js":
/*!*************************************!*\
  !*** ./src/js/_shared/get-nonce.js ***!
  \*************************************/
/*! exports provided: eaelGetNonce */
/***/ (function(module, __webpack_exports__, __webpack_require__) {

"use strict";
eval("__webpack_require__.r(__webpack_exports__);\n/* harmony export (binding) */ __webpack_require__.d(__webpack_exports__, \"eaelGetNonce\", function() { return eaelGetNonce; });\n/**\n * The 'essential-addons-elementor' nonce for a widget's AJAX request.\n *\n * Widget scripts call this rather than eael.getNonce() directly. Their code\n * ships in the generated eael-{post_id}.js file, which can meet a general.js\n * from another version: a page cache serving HTML from before an update\n * whose browser or CDN still holds the old general.min.js, or a rollback\n * that keeps a file written by this version. That general.js has no\n * eael.getNonce(), but its pages still carry the nonce in `localize`, so\n * fall back to it. (#1073)\n *\n * Callers write `.then((nonce) => void $.ajax(...))`: a failed or aborted\n * request rejects the jqXHR, and returning it would turn every server error\n * into an \"Uncaught (in promise)\" console error. The widget's own error\n * callback already handles the failure.\n *\n * @return {Promise<string>} The nonce, or \"\" if none is available.\n */\nvar eaelGetNonce = function eaelGetNonce() {\n  if (window.eael && typeof eael.getNonce === \"function\") {\n    return eael.getNonce();\n  }\n  return Promise.resolve(window.localize && localize.nonce || \"\");\n};\n\n//# sourceURL=webpack:///./src/js/_shared/get-nonce.js?");

/***/ }),

/***/ "./src/js/view/facebook-feed.js":
/*!**************************************!*\
  !*** ./src/js/view/facebook-feed.js ***!
  \**************************************/
/*! no exports provided */
/***/ (function(module, __webpack_exports__, __webpack_require__) {

"use strict";
eval("__webpack_require__.r(__webpack_exports__);\n/* harmony import */ var _shared_get_nonce__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__(/*! ../_shared/get-nonce */ \"./src/js/_shared/get-nonce.js\");\n\njQuery(window).on(\"elementor/frontend/init\", function () {\n  var FacebookFeed = function FacebookFeed($scope, $) {\n    if (!isEditMode) {\n      var $facebook_gallery = $(\".eael-facebook-feed\", $scope).isotope({\n        itemSelector: \".eael-facebook-feed-item\",\n        percentPosition: true,\n        columnWidth: \".eael-facebook-feed-item\"\n      });\n      $facebook_gallery.imagesLoaded().progress(function () {\n        $facebook_gallery.isotope(\"layout\");\n      });\n    }\n\n    // ajax load more\n    $(\".eael-load-more-button\", $scope).on(\"click\", function (e) {\n      e.preventDefault();\n      e.stopImmediatePropagation();\n      var $this = $(this),\n        $LoaderSpan = $(\".eael_fb_load_more_text\", $this),\n        $text = $LoaderSpan.html(),\n        $widget_id = $this.data(\"widget-id\"),\n        $post_id = $this.data(\"post-id\"),\n        $page = $this.data(\"page\");\n      // update load more button\n      $this.addClass(\"button--loading\");\n      $LoaderSpan.html(localize.i18n.loading);\n      Object(_shared_get_nonce__WEBPACK_IMPORTED_MODULE_0__[\"eaelGetNonce\"])().then(function (eaelNonce) {\n        return void $.ajax({\n          url: localize.ajaxurl,\n          type: \"post\",\n          data: {\n            action: \"facebook_feed_load_more\",\n            security: eaelNonce,\n            page: $page,\n            post_id: $post_id,\n            widget_id: $widget_id\n          },\n          success: function success(response) {\n            // A rejected request answers with { success: false }.\n            // Keep the button so the visitor can try again. (#1073)\n            if (!response || response.success === false) {\n              $this.removeClass(\"button--loading\");\n              $LoaderSpan.html($text);\n              return;\n            }\n            var $html = $(response.html);\n\n            // append items\n            var $facebook_gallery = $(\".eael-facebook-feed\", $scope).isotope();\n            $(\".eael-facebook-feed\", $scope).append($html);\n            $facebook_gallery.isotope(\"appended\", $html);\n            $facebook_gallery.imagesLoaded().progress(function () {\n              $facebook_gallery.isotope(\"layout\");\n            });\n\n            // update load more button\n            if (response.num_pages > $page) {\n              $page++;\n              $this.data(\"page\", $page);\n              $this.removeClass(\"button--loading\");\n              $LoaderSpan.html($text);\n            } else {\n              $this.remove();\n            }\n          },\n          error: function error() {\n            $this.removeClass(\"button--loading\");\n            $LoaderSpan.html($text);\n          }\n        });\n      });\n    });\n    var FacebookGallery = function FacebookGallery($src) {\n      $facebook_gallery.imagesLoaded().progress(function () {\n        $facebook_gallery.isotope(\"layout\");\n      });\n    };\n    eael.hooks.addAction(\"ea-lightbox-triggered\", \"ea\", FacebookGallery);\n    eael.hooks.addAction(\"ea-advanced-tabs-triggered\", \"ea\", FacebookGallery);\n    eael.hooks.addAction(\"ea-advanced-accordion-triggered\", \"ea\", FacebookGallery);\n    eael.hooks.addAction(\"ea-toggle-triggered\", \"ea\", FacebookGallery);\n  };\n  elementorFrontend.hooks.addAction(\"frontend/element_ready/eael-facebook-feed.default\", FacebookFeed);\n});\n\n//# sourceURL=webpack:///./src/js/view/facebook-feed.js?");

/***/ })

/******/ });