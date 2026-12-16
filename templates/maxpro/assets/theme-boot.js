(function () {
  var mode = null;
  try { mode = localStorage.getItem('litebbs-default-color-scheme'); } catch (e) {}
  var dark = mode === 'dark' || (mode !== 'light' && window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches);
  document.documentElement.dataset.theme = dark ? 'dark' : 'light';
})();
