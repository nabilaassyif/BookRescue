<?php
$id = isset($_GET['id']) ? (int)$_GET['id'] : 1;
header('Location: ../pages/detail-transaksi.php?id=' . $id);
exit;
