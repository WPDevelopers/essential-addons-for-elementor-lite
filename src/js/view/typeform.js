// The form address, if it is an http(s) address; otherwise null.
var eaelTypeformAddress = function (value) {
	if (typeof value !== "string" || value.trim() === "") {
		return null;
	}
	try {
		var url = new URL(value, window.location.href);
		return url.protocol === "http:" || url.protocol === "https:" ? url.href : null;
	} catch (e) {
		return null;
	}
};

var TypeFormHandler = function ($scope, $) {
	if (typeformEmbed) {
		var typeForm = $scope.find(".eael-typeform"),
			id = typeForm.attr("id"),
			data = typeForm.data('typeform');
		if (typeof id != 'undefined' && typeof data !=='undefined') {
			var el = document.getElementById(id),
				formUrl = data ? eaelTypeformAddress(data.url) : null;
			if(formUrl){
				typeformEmbed.makeWidget(el, formUrl, {
					hideFooter: data.hideFooter,
					hideHeaders: data.hideHeaders,
					opacity: data.opacity
				});
			}
		}
	}
};

jQuery(window).on("elementor/frontend/init", function() {
	elementorFrontend.hooks.addAction(
		"frontend/element_ready/eael-typeform.default",
		TypeFormHandler
	);
});
