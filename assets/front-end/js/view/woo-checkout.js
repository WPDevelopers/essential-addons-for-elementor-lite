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
/******/ 	return __webpack_require__(__webpack_require__.s = "./src/js/view/woo-checkout.js");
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

/***/ "./src/js/view/woo-checkout.js":
/*!*************************************!*\
  !*** ./src/js/view/woo-checkout.js ***!
  \*************************************/
/*! no exports provided */
/***/ (function(module, __webpack_exports__, __webpack_require__) {

"use strict";
eval("__webpack_require__.r(__webpack_exports__);\n/* harmony import */ var _shared_get_nonce__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__(/*! ../_shared/get-nonce */ \"./src/js/_shared/get-nonce.js\");\n\nvar WooCheckout = function WooCheckout($scope, $) {\n  $.blockUI.defaults.overlayCSS.cursor = \"default\";\n\n  //We added this class in body\n  document.body.classList.add(\"eael-woo-checkout\");\n  function render_order_review_template() {\n    var wooCheckout = $(\".ea-woo-checkout\");\n    setTimeout(function () {\n      $(\".ea-checkout-review-order-table\").addClass(\"processing\").block({\n        message: null,\n        overlayCSS: {\n          background: \"#fff\",\n          opacity: 0.6\n        }\n      });\n      Object(_shared_get_nonce__WEBPACK_IMPORTED_MODULE_0__[\"eaelGetNonce\"])().then(function (eaelNonce) {\n        return void $.ajax({\n          type: \"POST\",\n          url: localize.ajaxurl,\n          data: {\n            action: \"woo_checkout_update_order_review\",\n            security: eaelNonce,\n            orderReviewData: wooCheckout.data(\"checkout\"),\n            shippingData: $(\".ea-woo-checkout-order-review #shipping_method input:checked\").val(),\n            post_data: $(\"form.checkout\").serialize()\n          },\n          success: function success(data) {\n            $(\".ea-checkout-review-order-table\").replaceWith(data.order_review);\n            setTimeout(function () {\n              $(\".ea-checkout-review-order-table\").removeClass(\"processing\").unblock();\n            }, 100000);\n          }\n        });\n      });\n    }, 200);\n  }\n  $(document).on(\"click\", \".woocommerce-remove-coupon\", function (e) {\n    render_order_review_template();\n  });\n  $(\"form.checkout_coupon\").submit(function (event) {\n    render_order_review_template();\n  });\n  var wooCheckout = $(\".ea-woo-checkout\");\n  wooCheckout.on(\"change\", 'select.shipping_method, input[name^=\"shipping_method\"], #ship-to-different-address input, .update_totals_on_change select, .update_totals_on_change input[type=\"radio\"], .update_totals_on_change input[type=\"checkbox\"]', function () {\n    $(document.body).trigger(\"update_checkout\");\n    render_order_review_template();\n  }); // eslint-disable-line max-len\n\n  $(document.body).on(\"update_checkout\", function () {\n    render_order_review_template();\n  });\n\n  //move coupon remove message to coupon box (multi step and split layout)\n  $(document.body).on(\"removed_coupon_in_checkout\", function () {\n    var message = $(\".ea-woo-checkout .ms-tabs-content > .woocommerce-message,.ea-woo-checkout .split-tabs-content > .woocommerce-message\").remove();\n    $(\".ea-woo-checkout .checkout_coupon.woocommerce-form-coupon\").before(message);\n  });\n  function eael_update_checkout() {\n    var cart_item_key = $(this).attr(\"name\").replace(/cart\\[([\\w]+)\\]\\[qty\\]/g, \"$1\");\n    var item_quantity = $(this).val();\n    var cart_table = $(\".ea-checkout-review-order-table\", $scope);\n    var currentVal = parseFloat(item_quantity);\n    cart_table.css(\"opacity\", \"0.7\");\n    $(\".eael-checkout-cart-qty-input\", cart_table).attr(\"disabled\", true);\n    Object(_shared_get_nonce__WEBPACK_IMPORTED_MODULE_0__[\"eaelGetNonce\"])().then(function (eaelNonce) {\n      return void $.ajax({\n        type: \"POST\",\n        url: localize.ajaxurl,\n        data: {\n          action: \"eael_checkout_cart_qty_update\",\n          nonce: eaelNonce,\n          cart_item_key: cart_item_key,\n          quantity: currentVal\n        },\n        // Refresh the order review from the cart whatever the result. On a\n        // failed update (item gone, network error) this also re-enables the\n        // quantity inputs, which stayed disabled before. (#1075)\n        complete: function complete() {\n          $(document.body).trigger(\"update_checkout\");\n        }\n      });\n    });\n  }\n  $(document).on(\"change\", \".eael-checkout-cart-qty-input\", ea.debounce(eael_update_checkout, 300));\n};\njQuery(window).on(\"elementor/frontend/init\", function () {\n  elementorFrontend.hooks.addAction(\"frontend/element_ready/eael-woo-checkout.default\", WooCheckout);\n});\nif (jQuery(\".ea-woo-checkout\").hasClass(\"checkout-reorder-enabled\")) {\n  jQuery(document.body).on(\"country_to_state_changing\", function (event, country, wrapper) {\n    var $ = jQuery,\n      checkout_keys = $(\".ea-woo-checkout\").data(\"checkout_ids\"),\n      field_wrapper = $(\".ea-woo-checkout .woocommerce-billing-fields__field-wrapper, .ea-woo-checkout .woocommerce-shipping-fields__field-wrapper\");\n    field_wrapper.addClass(\"eael-reordering\");\n    var reorder_fields = function reorder_fields(type, _wrapper) {\n      var $selector = $(\".eael-\".concat(type, \"-fields .woocommerce-\").concat(type, \"-fields__field-wrapper\"));\n      _wrapper = typeof _wrapper !== \"undefined\" ? _wrapper : wrapper;\n      $.each(checkout_keys[type], function (field_key, form_class) {\n        var $fieldHtml = _wrapper.find(\"#\".concat(field_key, \"_field\"));\n        if ($fieldHtml.length === 0) {\n          $fieldHtml = _wrapper.find(\"input[name='\".concat(field_key, \"']\")).closest(\"p\");\n        }\n        $fieldHtml.removeClass(\"form-row-first form-row-last form-row-wide\").addClass(form_class);\n        $(\"#eael-wc-\".concat(type, \"-reordered-fields .eael-woo-\").concat(type, \"-fields\")).append($fieldHtml);\n      });\n      $selector.replaceWith($(\"#eael-wc-\".concat(type, \"-reordered-fields\")).contents());\n      $(\".eael-woo-\".concat(type, \"-fields\")).toggleClass(\"eael-woo-\".concat(type, \"-fields woocommerce-\").concat(type, \"-fields__field-wrapper\"));\n      $(\"#eael-wc-\".concat(type, \"-reordered-fields\")).html(\"<div class=\\\"eael-woo-\".concat(type, \"-fields\\\"></div>\"));\n    };\n    setTimeout(function () {\n      if (wrapper.hasClass(\"eael-billing-fields\")) {\n        reorder_fields(\"billing\");\n        reorder_fields(\"shipping\", $(\".eael-shipping-fields\"));\n      }\n      if (wrapper.hasClass(\"eael-shipping-fields\")) {\n        reorder_fields(\"shipping\");\n        reorder_fields(\"billing\", $(\".eael-billing-fields\"));\n      }\n      field_wrapper.removeClass(\"eael-reordering\");\n    }, 500);\n  });\n}\nvar change_button_text = function change_button_text() {\n  var $ = jQuery,\n    button_texts = $(\".ea-woo-checkout\").data(\"button_texts\");\n  setTimeout(function () {\n    if (typeof button_texts !== 'undefined' && button_texts.place_order !== \"\") {\n      $(\"#place_order\").text(button_texts.place_order);\n    }\n  }, 500);\n};\njQuery(document.body).on(\"update_checkout payment_method_selected updated_checkout\", function (event) {\n  change_button_text();\n}).on(\"click\", \".woocommerce-checkout-payment li label\", function () {\n  change_button_text();\n});\n\n//# sourceURL=webpack:///./src/js/view/woo-checkout.js?");

/***/ })

/******/ });