<!--
  AI Contribution: 55%
  Independent Contribution: 45%

  AI-assisted sections:
  - Closes the admin page and loads the shared script.

  Independent thought and direction:
  - Toasts on admin pages were opening cut in half. This footer is where that notice sits, and it has to be fully on screen.
  - The same script runs the admin calendar and the save buttons. I kept sending cramped controls and a black menu hover back.
-->
</div>
<div class="toast" data-toast hidden></div>
<script>window.ASK_BASE = <?= json_encode(BASE_URL) ?>;</script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="<?= asset_url('js/app.js') ?>"></script>
</body>
</html>
<?php ask_forget_old(); ?>
