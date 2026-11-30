<?php
$id = isset($_GET['id']) ? (int)$_GET['id'] : 1;
header('Location: ../../pages/beli-bukusatuan.php?id=' . $id);
exit;
