<?php
$fid = isset($_GET['forum_id']) ? (int)$_GET['forum_id'] : 1;
header('Location: ../pages/forum-chat.php?forum_id=' . $fid);
exit;
