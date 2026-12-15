// Hell / Dunkel Schalter, Klasse mc5-modus
(function () {
  var wurzel = document.documentElement;
  var start = window.mc5Modus || 'auto';
  var gemerkt = null;
  try { gemerkt = localStorage.getItem('mc5-modus'); } catch (e) {} // privates Fenster

  // Zustand für Vorleseprogramme
  function ansage() {
    var an = String(wurzel.getAttribute('data-mc5') === 'dunkel');
    document.querySelectorAll('.mc5-modus').forEach(function (k) { k.setAttribute('aria-pressed', an); });
  }
  function setze(m) { wurzel.setAttribute('data-mc5', m); ansage(); }
  function passt(m) { return m === 'hell' || m === 'dunkel'; }

  if (passt(gemerkt)) setze(gemerkt);
  else if (passt(start)) setze(start);
  else setze(window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dunkel' : 'hell');

  document.addEventListener('DOMContentLoaded', ansage); // Script sitzt im Kopf

  document.addEventListener('click', function (e) {
    var knopf = e.target.closest ? e.target.closest('.mc5-modus') : null;
    if (!knopf) return;
    e.preventDefault();
    var neu = wurzel.getAttribute('data-mc5') === 'dunkel' ? 'hell' : 'dunkel';
    setze(neu);
    try { localStorage.setItem('mc5-modus', neu); } catch (e) {}
  });
})();
