<?php
$height = in_array($height ?? 'm', ['s', 'm', 'l'], true) ? $height : 'm';
?>
<div class="block-spacer block-spacer-<?= $height ?>" aria-hidden="true"></div>
