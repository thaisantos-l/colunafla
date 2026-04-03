(function () {
	"use strict";

	var config = window.CDFWidgetsConfig || {};
	var tableEndpoint = typeof config.tableEndpoint === "string" && config.tableEndpoint ? config.tableEndpoint : "/wp-json/cdf/v1/table";
	var matchesEndpoint = typeof config.matchesEndpoint === "string" && config.matchesEndpoint ? config.matchesEndpoint : "/wp-json/cdf/v1/matches";
	var scorersEndpoint = typeof config.scorersEndpoint === "string" && config.scorersEndpoint ? config.scorersEndpoint : "/wp-json/cdf/v1/scorers";
	var ajaxUrl = typeof config.ajaxUrl === "string" && config.ajaxUrl ? config.ajaxUrl : "/wp-admin/admin-ajax.php";
	var siteBase = typeof config.siteBase === "string" && config.siteBase ? config.siteBase : (window.location.origin + "/");
	var requestTimeout = Number(config.timeout || 8000);
	var observer = null;

	function escapeHtml(input) {
		return String(input || "")
			.replace(/&/g, "&amp;")
			.replace(/</g, "&lt;")
			.replace(/>/g, "&gt;")
			.replace(/\"/g, "&quot;")
			.replace(/'/g, "&#039;");
	}

	function setError(node, message) {
		node.classList.remove("is-loading");
		node.innerHTML = '<p class="cdf-br-widget__error">' + escapeHtml(message) + "</p>";
		node.dataset.cdfLoading = "0";
		node.dataset.cdfFetch = "0";
	}

	function normalizeBaseUrl(url) {
		if (!url) {
			return window.location.origin + "/";
		}

		try {
			var parsed = new URL(url, window.location.origin);
			return parsed.origin + parsed.pathname.replace(/[^/]*$/, "");
		} catch (error) {
			return window.location.origin + "/";
		}
	}

	function buildQueryRoute(baseUrl, restRoute, params) {
		var url = new URL(baseUrl, window.location.origin);
		var search = new URLSearchParams(url.search || "");
		search.set("rest_route", restRoute);
		params.forEach(function (value, key) {
			search.set(key, value);
		});
		url.search = search.toString();
		return url.toString();
	}

	function getRoutes(node) {
		var type = node.dataset.cdfWidget;
		var apiEndpoint = type === "table" ? tableEndpoint : (type === "scorers" ? scorersEndpoint : matchesEndpoint);
		var endpoint = node.dataset.endpoint || "";
		var restRoutePath = type === "table" ? "/cdf/v1/table" : (type === "scorers" ? "/cdf/v1/scorers" : "/cdf/v1/matches");
		var url;

		try {
			url = new URL(apiEndpoint, window.location.origin);
		} catch (error) {
			url = new URL(window.location.origin + "/wp-json/cdf/v1/" + type);
		}

		var params = new URLSearchParams(url.search || "");

		if (endpoint) {
			params.set("endpoint", endpoint);
		}

		if (type === "table") {
			params.set("max_teams", node.dataset.maxTeams || "24");
			params.set("show_crests", node.dataset.showCrests || "1");
		} else if (type === "scorers") {
			params.set("limit", node.dataset.limit || "10");
			params.set("show_crests", node.dataset.showCrests || "1");
		} else {
			params.set("limit", node.dataset.limit || "5");
		}

		url.search = params.toString();
		var candidates = [url.toString()];

		// Fallbacks for environments where /wp-json rewrite is unavailable.
		var baseFromEndpoint = normalizeBaseUrl(apiEndpoint);
		candidates.push(buildQueryRoute(siteBase, restRoutePath, params));
		candidates.push(buildQueryRoute(baseFromEndpoint, restRoutePath, params));
		candidates.push(buildQueryRoute(siteBase.replace(/\/+$/, "") + "/index.php", restRoutePath, params));

		// Ultimate fallback: admin-ajax, works even when REST is blocked.
		var ajaxParams = new URLSearchParams();
		if (type === "table") {
			ajaxParams.set("action", "cdf_widget_table");
		} else if (type === "scorers") {
			ajaxParams.set("action", "cdf_widget_scorers");
		} else {
			ajaxParams.set("action", "cdf_widget_matches");
		}
		params.forEach(function (value, key) {
			ajaxParams.set(key, value);
		});
		candidates.push(ajaxUrl + "?" + ajaxParams.toString());

		return Array.from(new Set(candidates));
	}

	function fetchJsonWithTimeout(url) {
		var controller = typeof AbortController !== "undefined" ? new AbortController() : null;
		var timeoutId = setTimeout(function () {
			if (controller) {
				controller.abort();
			}
		}, requestTimeout);

		return fetch(url, {
			method: "GET",
			credentials: "same-origin",
			headers: {
				"X-Requested-With": "XMLHttpRequest",
				"Accept": "application/json"
			},
			signal: controller ? controller.signal : undefined
		})
			.then(function (response) {
				if (!response.ok) {
					throw new Error("http_" + response.status);
				}
				return response.json();
			})
			.finally(function () {
				clearTimeout(timeoutId);
			});
	}

	function fetchMarkup(node) {
		if (!node || node.dataset.cdfFetch !== "1" || node.dataset.cdfLoading === "1") {
			return;
		}

		node.dataset.cdfLoading = "1";
		node.classList.add("is-loading");

		var routes = getRoutes(node);
		var routeIndex = 0;

		function tryNextRoute() {
			if (routeIndex >= routes.length) {
				setError(node, "Nao foi possivel carregar os dados neste momento.");
				return;
			}

			var currentRoute = routes[routeIndex];
			routeIndex += 1;

			fetchJsonWithTimeout(currentRoute)
				.then(function (payload) {
					var normalized = payload;

					if (payload && payload.data && typeof payload.data === "object") {
						normalized = {
							success: payload.success === true,
							html: payload.data.html,
							message: payload.data.message
						};
					}

					if (!normalized || normalized.success !== true || typeof normalized.html !== "string") {
						throw new Error("invalid_payload");
					}

					node.innerHTML = normalized.html;
					node.dataset.cdfFetch = "0";
					node.dataset.cdfLoaded = "1";
					node.dataset.cdfLoading = "0";
					node.classList.remove("is-loading");
				})
				.catch(function () {
					tryNextRoute();
				});
		}

		tryNextRoute();
	}

	function observeNode(node) {
		if (!node || node.dataset.cdfFetch !== "1") {
			return;
		}

		if (!observer) {
			fetchMarkup(node);
			return;
		}

		observer.observe(node);
	}

	function initAsyncWidgets() {
		var nodes = document.querySelectorAll(".cdf-br-widget__dynamic[data-cdf-widget]");

		if (!nodes.length) {
			return;
		}

		if ("IntersectionObserver" in window) {
			observer = new IntersectionObserver(
				function (entries) {
					entries.forEach(function (entry) {
						if (!entry.isIntersecting) {
							return;
						}

						observer.unobserve(entry.target);
						fetchMarkup(entry.target);
					});
				},
				{
					root: null,
					rootMargin: "280px 0px",
					threshold: 0.01
				}
			);
		}

		nodes.forEach(observeNode);
	}

	if (document.readyState === "loading") {
		document.addEventListener("DOMContentLoaded", initAsyncWidgets);
	} else {
		initAsyncWidgets();
	}
})();
