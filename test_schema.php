<?php
require_once 'config.php';
$db = getDBConnection();
$stmt = $db->query("DESCRIBE appointments");
print_r($stmt->fetchAll(PDO::FETCH_COLUMN));
