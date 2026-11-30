<?php
$id = isset($_GET['id']) ? (int)$_GET['id'] : 1;
header('Location: ../../pages/checkout.php?id=' . $id);
exit;
