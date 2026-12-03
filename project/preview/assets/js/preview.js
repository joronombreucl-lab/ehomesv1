// Preview helper: injects shared header/footer so the static mockups stay in sync.
// The real PHP site uses includes/header.php and includes/footer.php instead.
(function () {
  function inject(id, url, swapLinks) {
    var el = document.getElementById(id);
    if (!el) return Promise.resolve();
    return fetch(url)
      .then(function (r) { return r.text(); })
      .then(function (html) {
        if (swapLinks) {
          html = html.replace(/(href|src)="(?!https?:|#|mailto:)([^"]*)"/g, function (m, attr, path) {
            var depth = (location.pathname.split("/").length - 2);
            return attr + '="' + "../".repeat(depth) + path + '"';
          });
        }
        el.outerHTML = html;
      })
      .catch(function () { /* keep placeholder if fetch fails (file:// protocol) */ });
  }

  var p = inject("site-header", "partials/header.html");
  inject("site-footer", "partials/footer.html");

  // Highlight current page in nav once header is injected
  p.then(function () {
    var here = location.pathname.split("/").pop() || "index.html";
    document.querySelectorAll(".main-nav a").forEach(function (a) {
      a.classList.toggle("active", a.getAttribute("href") === here);
    });
  });
})();
