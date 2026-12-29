<!-- footer scripts -->
<?php foreach (['live.js', 'app.js', 'mqtt-client.js'] as $js): ?>
<script src="assets/js/<?= $js ?>?v=<?= filemtime(__DIR__ . '/../assets/js/' . $js) ?>"></script>
<?php endforeach; ?>
<script>
  (function () {
    const params = new URLSearchParams(window.location.search);
    const modal = { eleves: 'modal-eleve', chauffeurs: 'modal-chauffeur', bus: 'modal-bus' }[params.get('page')];
    if (params.get('edit') && modal) document.getElementById(modal)?.classList.add('show');
  })();
</script>
