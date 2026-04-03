(function () {
	"use strict";

	var config = window.CDFWidgetizedAdmin || {};
	var templateFile = config.templateFile || "page-templates/template-widgetized.php";
	var templateBasename = config.templateBasename || "template-widgetized.php";

	function isWidgetizedTemplate(value) {
		if (!value) {
			return false;
		}

		return value === templateFile || value.slice(-templateBasename.length) === templateBasename;
	}

	function setPanelVisibility() {
		var templateField = document.getElementById("page_template");
		if (!templateField) {
			return;
		}

		var panels = document.querySelectorAll("[data-cdf-widgetized-wrap='1']");
		if (!panels.length) {
			return;
		}

		var isWidgetized = isWidgetizedTemplate(templateField.value);

		panels.forEach(function (panel) {
			panel.classList.toggle("is-hidden", !isWidgetized);
			panel.classList.toggle("is-visible", isWidgetized);
		});
	}

	function init() {
		var templateField = document.getElementById("page_template");
		if (!templateField) {
			return;
		}

		setPanelVisibility();
		templateField.addEventListener("change", setPanelVisibility);
	}

	if (document.readyState === "loading") {
		document.addEventListener("DOMContentLoaded", init);
	} else {
		init();
	}
})();
