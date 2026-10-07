/* SIFORA nav helper: menu hamburger untuk layar kecil + menutup dropdown saat klik di luar.
   Hanya menyalin tautan yang sudah ada; tidak mengubah tujuan atau fitur apa pun. */
(function () {
  function init() {
    var header = document.querySelector("header.fixed");
    var nav = header && header.querySelector("nav");
    if (nav && !header.querySelector(".sf-burger")) {
      var right = header.querySelector("div.flex-shrink-0:last-child, div.shrink-0:last-child");
      if (right) {
        var d = document.createElement("details");
        d.className = "sf-burger";
        var sm = document.createElement("summary");
        sm.setAttribute("aria-label", "Menu");
        sm.innerHTML = '<span class="material-symbols-outlined">menu</span>';
        var panel = document.createElement("div");
        panel.className = "sf-burger-panel";
        function add(a) {
          var c = a.cloneNode(true);
          c.className = "sf-burger-link" + (a.getAttribute("aria-current") === "page" ? " is-active" : "");
          panel.appendChild(c);
        }
        Array.prototype.forEach.call(nav.querySelectorAll("a"), add);
        var help = header.querySelectorAll(".sf-drop-panel a");
        if (help.length) {
          var sep = document.createElement("div"); sep.className = "sf-burger-sep"; panel.appendChild(sep);
          Array.prototype.forEach.call(help, add);
        }
        d.appendChild(sm); d.appendChild(panel);
        right.appendChild(d);
      }
    }
    document.addEventListener("click", function (e) {
      var all = document.querySelectorAll("details.sf-drop[open], details.sf-burger[open]");
      Array.prototype.forEach.call(all, function (d) { if (!d.contains(e.target)) d.removeAttribute("open"); });
    });
    document.addEventListener("keydown", function (e) {
      if (e.key === "Escape") {
        var all = document.querySelectorAll("details.sf-drop[open], details.sf-burger[open]");
        Array.prototype.forEach.call(all, function (d) { d.removeAttribute("open"); });
      }
    });
  }
  if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", init); else init();
})();
