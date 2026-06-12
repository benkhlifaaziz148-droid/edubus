<!-- footer scripts -->
<?php // append timestamp to break browser cache after edits ?>
<script src="assets/js/app.js?v=<?php echo filemtime(__DIR__ . '/../assets/js/app.js'); ?>"></script>
<script src="assets/js/mqtt-client.js?v=<?php echo filemtime(__DIR__ . '/../assets/js/mqtt-client.js'); ?>"></script>
<!-- auto-show edit modals -->
<script>
  const params = new URLSearchParams(window.location.search);
  if (params.get('edit') && params.get('page') === 'eleves') {
    document.getElementById('modal-eleve')?.classList.add('show');
  } else if (params.get('edit') && params.get('page') === 'chauffeurs') {
    document.getElementById('modal-chauffeur')?.classList.add('show');
  } else if (params.get('edit') && params.get('page') === 'bus') {
    document.getElementById('modal-bus')?.classList.add('show');
  }
</script>
<!-- additional per–page scripts could be included here -->
