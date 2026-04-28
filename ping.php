<?php
session_start();
require 'src/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['view_id'])) {
    $stmt = $pdo->prepare("UPDATE page_views SET duration = duration + 10 WHERE id = ?");
    $stmt->execute([$_POST['view_id']]);
}
?>