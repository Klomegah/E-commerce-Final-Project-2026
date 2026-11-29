</div>
<div class="toast" data-toast hidden></div>
<script>window.ASK_BASE = <?= json_encode(BASE_URL) ?>;</script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="<?= asset_url('js/app.js') ?>"></script>
</body>
</html>
<?php ask_forget_old(); ?>
