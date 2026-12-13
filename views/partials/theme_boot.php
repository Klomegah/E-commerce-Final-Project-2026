<!--
  AI Contribution: 55%
  Independent Contribution: 45%

  AI-assisted sections:
  - Applies the saved theme before the page is painted.

  Independent thought and direction:
  - I keep two themes. This runs first so a light-mode page does not flash the dark ground.
  - I sent the homepage theme change back when it felt harsher than the change on the other pages.
-->
<script>
(function () {
    var theme = 'dark';
    try {
        var saved = localStorage.getItem('ask-theme');
        if (saved === 'light' || saved === 'dark') theme = saved;
    } catch (e) {}
    document.documentElement.setAttribute('data-theme', theme);
    var meta = document.querySelector('meta[name="theme-color"]');
    if (meta) meta.setAttribute('content', theme === 'light' ? '#F4F1EB' : '#1E1E1E');
})();
</script>
