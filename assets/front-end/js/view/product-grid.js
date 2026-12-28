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
/******/ 	return __webpack_require__(__webpack_require__.s = "./src/js/view/product-grid.js");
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

/***/ "./src/js/view/product-grid.js":
/*!*************************************!*\
  !*** ./src/js/view/product-grid.js ***!
  \*************************************/
/*! no exports provided */
/***/ (function(module, __webpack_exports__, __webpack_require__) {

"use strict";
eval("__webpack_require__.r(__webpack_exports__);\n/* harmony import */ var _shared_get_nonce__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__(/*! ../_shared/get-nonce */ \"./src/js/_shared/get-nonce.js\");\n\neael.hooks.addAction(\"init\", \"ea\", function () {\n  var productGrid = function productGrid($scope, $) {\n    eael.hooks.doAction(\"quickViewAddMarkup\", $scope, $);\n    var $wrap = $scope.find(\"#eael-product-grid\"); // cache wrapper\n    var widgetId = $wrap.data(\"widget-id\");\n    var pageId = $wrap.data(\"page-id\");\n    var nonce = $wrap.data(\"nonce\");\n    var overlay = document.createElement(\"div\");\n    overlay.classList.add(\"wcpc-overlay\");\n    overlay.setAttribute(\"id\", \"wcpc-overlay\");\n    var body = document.getElementsByTagName(\"body\")[0];\n    body.appendChild(overlay);\n    var overlayNode = document.getElementById(\"wcpc-overlay\");\n    var $doc = $(document);\n    var loader = false;\n    var compareBtn = false;\n    var hasCompareIcon = false;\n    var compareBtnSpan = false;\n    var requestType = false; // compare | remove\n    var iconBeforeCompare = '<i class=\"fas fa-exchange-alt\"></i>';\n    var iconAfterCompare = '<i class=\"fas fa-check-circle\"></i>';\n    var modalTemplate = \"\\n        <div class=\\\"eael-wcpc-modal\\\">\\n            <i title=\\\"Close\\\" class=\\\"close-modal far fa-times-circle\\\"></i>\\n            <div class=\\\"modal__content\\\" id=\\\"eael_modal_content\\\">\\n            </div>\\n        </div>\\n        \";\n    $(body).append(modalTemplate);\n    var $modalContentWraper = $(\"#eael_modal_content\");\n    var modal = document.getElementsByClassName(\"eael-wcpc-modal\")[0];\n    var ajaxData = [{\n      name: \"action\",\n      value: \"eael_product_grid\"\n    }, {\n      name: \"widget_id\",\n      value: widgetId\n    }, {\n      name: \"page_id\",\n      value: pageId\n    }, {\n      name: \"nonce\",\n      value: nonce\n    }];\n    var sendData = function sendData(ajaxData, successCb, errorCb, beforeCb, completeCb) {\n      $.ajax({\n        url: localize.ajaxurl,\n        type: \"POST\",\n        dataType: \"json\",\n        data: ajaxData,\n        beforeSend: beforeCb,\n        success: successCb,\n        error: errorCb,\n        complete: completeCb\n      });\n    };\n    if ($wrap.hasClass('masonry')) {\n      $doc.ajaxComplete(function () {\n        $(window).trigger('resize');\n      });\n    }\n    $doc.on(\"click\", \".eael-wc-compare\", function (e) {\n      e.preventDefault();\n      e.stopImmediatePropagation();\n      requestType = \"compare\";\n      compareBtn = $(this);\n      compareBtnSpan = compareBtn.find(\".eael-wc-compare-text\");\n      if (!compareBtnSpan.length) {\n        hasCompareIcon = compareBtn.hasClass(\"eael-wc-compare-icon\");\n      }\n      if (!hasCompareIcon) {\n        loader = compareBtn.find(\".eael-wc-compare-loader\");\n        loader.show();\n      }\n      var product_id = compareBtn.data(\"product-id\");\n      var oldProductIds = localStorage.getItem('productIds');\n      if (oldProductIds) {\n        oldProductIds = JSON.parse(oldProductIds);\n        oldProductIds.push(product_id);\n      } else {\n        oldProductIds = [product_id];\n      }\n      ajaxData.push({\n        name: \"product_id\",\n        value: compareBtn.data(\"product-id\")\n      });\n      ajaxData.push({\n        name: \"product_ids\",\n        value: JSON.stringify(oldProductIds)\n      });\n      sendData(ajaxData, handleSuccess, handleError);\n    });\n    $doc.on(\"click\", \".close-modal\", function (e) {\n      modal.style.visibility = \"hidden\";\n      modal.style.opacity = \"0\";\n      overlayNode.style.visibility = \"hidden\";\n      overlayNode.style.opacity = \"0\";\n    });\n    $doc.on(\"click\", \".eael-wc-remove\", function (e) {\n      e.preventDefault();\n      e.stopImmediatePropagation();\n      var $rBtn = $(this);\n      var productId = $rBtn.data(\"product-id\");\n      $rBtn.addClass(\"disable\");\n      $rBtn.prop(\"disabled\", true); // prevent additional ajax request\n      var oldProductIds = localStorage.getItem('productIds');\n      if (oldProductIds) {\n        oldProductIds = JSON.parse(oldProductIds);\n        oldProductIds.push(productId);\n      } else {\n        oldProductIds = [productId];\n      }\n      var rmData = Array.from(ajaxData);\n      rmData.push({\n        name: \"product_id\",\n        value: productId\n      });\n      rmData.push({\n        name: \"remove_product\",\n        value: 1\n      });\n      rmData.push({\n        name: \"product_ids\",\n        value: JSON.stringify(oldProductIds)\n      });\n      requestType = \"remove\";\n      var compareBtn = $('button[data-product-id=\"' + productId + '\"]');\n      compareBtnSpan = compareBtn.find(\".eael-wc-compare-text\");\n      if (!compareBtnSpan.length) {\n        hasCompareIcon = compareBtn.hasClass(\"eael-wc-compare-icon\");\n      }\n      sendData(rmData, handleSuccess, handleError);\n    });\n    function handleSuccess(data) {\n      var success = data && data.success;\n      if (success) {\n        $modalContentWraper.html(data.data.compare_table);\n        modal.style.visibility = \"visible\";\n        modal.style.opacity = \"1\";\n        overlayNode.style.visibility = \"visible\";\n        overlayNode.style.opacity = \"1\";\n        localStorage.setItem('productIds', JSON.stringify(data.data.product_ids));\n      }\n      if (loader) {\n        loader.hide();\n      }\n      if (\"compare\" === requestType) {\n        if (compareBtnSpan && compareBtnSpan.length) {\n          compareBtnSpan.text(localize.i18n.added);\n        } else if (hasCompareIcon) {\n          compareBtn.html(iconAfterCompare);\n        }\n      }\n      if (\"remove\" === requestType) {\n        if (compareBtnSpan && compareBtnSpan.length) {\n          compareBtnSpan.text(localize.i18n.compare);\n        } else if (hasCompareIcon) {\n          compareBtn.html(iconBeforeCompare);\n        }\n      }\n    }\n    function handleError(xhr, err) {\n      console.log(err.toString());\n    }\n\n    // pagination\n    $(\".eael-woo-pagination\", $scope).on(\"click\", \"a\", function (e) {\n      e.preventDefault();\n      var $this = $(this),\n        navClass = $this.closest(\".eael-woo-pagination\"),\n        nth = $this.data(\"pnumber\"),\n        lmt = navClass.data(\"plimit\"),\n        ajax_url = localize.ajaxurl,\n        args = navClass.data(\"args\"),\n        widgetid = navClass.data(\"widgetid\"),\n        pageid = navClass.data(\"pageid\"),\n        widgetclass = \".elementor-element-\" + widgetid,\n        template_info = navClass.data(\"template\");\n\n      // A page change is already loading: ignore repeat clicks.\n      if ($(widgetclass).hasClass(\"eael-product-loader\")) {\n        return;\n      }\n\n      // Show the loader now, not when the request starts: on a cached\n      // page the first click waits for a fresh token first. (#1073)\n      $(widgetclass).addClass(\"eael-product-loader\");\n      Object(_shared_get_nonce__WEBPACK_IMPORTED_MODULE_0__[\"eaelGetNonce\"])().then(function (eaelNonce) {\n        return void $.ajax({\n          url: ajax_url,\n          type: \"post\",\n          data: {\n            action: \"woo_product_pagination_product\",\n            number: nth,\n            limit: lmt,\n            args: args,\n            widget_id: widgetid,\n            page_id: pageid,\n            security: eaelNonce,\n            templateInfo: template_info\n          },\n          success: function success(response) {\n            $(widgetclass + \" .eael-product-grid .products\").html(response);\n            $(widgetclass + \" .woocommerce-product-gallery\").each(function () {\n              $(this).wc_product_gallery();\n            });\n            $('html, body').animate({\n              scrollTop: $(widgetclass + \" .eael-product-grid\").offset().top - 50\n            }, 500);\n          },\n          complete: function complete() {\n            $(widgetclass).removeClass(\"eael-product-loader\");\n          }\n        });\n      });\n      Object(_shared_get_nonce__WEBPACK_IMPORTED_MODULE_0__[\"eaelGetNonce\"])().then(function (eaelNonce) {\n        return void $.ajax({\n          url: ajax_url,\n          type: \"post\",\n          data: {\n            action: \"woo_product_pagination\",\n            number: nth,\n            limit: lmt,\n            args: args,\n            widget_id: widgetid,\n            page_id: pageid,\n            security: eaelNonce,\n            template_name: template_info.name\n          },\n          success: function success(response) {\n            $(widgetclass + \" .eael-product-grid .eael-woo-pagination\").html(response);\n            $('html, body').animate({\n              scrollTop: $(widgetclass + \" .eael-product-grid\").offset().top - 50\n            }, 500);\n          }\n        });\n      });\n    });\n    eael.hooks.doAction(\"quickViewPopupViewInit\", $scope, $);\n    if (isEditMode) {\n      $(\".eael-product-image-wrap .woocommerce-product-gallery\").css(\"opacity\", \"1\");\n    }\n    var eael_popup = $(document).find(\".eael-woocommerce-popup-view\");\n    if (eael_popup.length < 1) {\n      eael_add_popup();\n    }\n    function eael_add_popup() {\n      var markup = \"<div style=\\\"display: none\\\" class=\\\"eael-woocommerce-popup-view eael-product-popup eael-product-zoom-in woocommerce\\\">\\n                    <div class=\\\"eael-product-modal-bg\\\"></div>\\n                    <div class=\\\"eael-popup-details-render eael-woo-slider-popup\\\"><div class=\\\"eael-preloader\\\"></div></div>\\n                </div>\";\n      $(\"body\").append(markup);\n    }\n\n    // Secondary Image Hover functionality\n    var dataSrc = '',\n      dataSrcHover = '',\n      srcset = '',\n      srcsetHover = '';\n    $(document).on(\"mouseover\", \".eael-product-wrap\", function () {\n      var currentDevice = $('body').attr('data-elementor-device-mode');\n      var is_enabled = $scope.find(\".products.eael-post-appender\").attr('data-ssi-' + currentDevice);\n      if (\"yes\" !== is_enabled) return;\n      dataSrc = $(this).data(\"src\");\n      dataSrcHover = $(this).data(\"src-hover\");\n      srcset = $(this).find('img').attr('srcset');\n      if (dataSrcHover) {\n        $(this).find('img').attr('srcset-hover', srcset);\n        $(this).find('img').attr('src', dataSrcHover);\n        $(this).find('img').attr('srcset', dataSrcHover);\n      }\n    }).on(\"mouseout\", \".eael-product-wrap\", function () {\n      var currentDevice = $('body').attr('data-elementor-device-mode');\n      var is_enabled = $scope.find(\".products.eael-post-appender\").attr('data-ssi-' + currentDevice);\n      if (\"yes\" !== is_enabled) return;\n      dataSrc = $(this).data(\"src\");\n      dataSrcHover = $(this).data(\"src-hover\");\n      srcsetHover = $(this).find('img').attr('srcset-hover');\n      if (dataSrcHover) {\n        $(this).find('img').attr('src', dataSrc);\n        $(this).find('img').attr('srcset', srcsetHover);\n        $(this).find('img').attr('srcset-hover', '');\n      }\n    });\n  };\n  if (eael.elementStatusCheck('eaelProductGridLoad') && window.forceFullyRun === undefined) {\n    return;\n  }\n  elementorFrontend.hooks.addAction(\"frontend/element_ready/eicon-woocommerce.default\", productGrid);\n});\n\n//# sourceURL=webpack:///./src/js/view/product-grid.js?");

/***/ })

/******/ });