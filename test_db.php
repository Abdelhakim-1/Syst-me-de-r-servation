<?php
require_once 'config_couchdb.php';

$connectionTest = $couchdb->testConnection();
echo json_encode($connectionTest, JSON_PRETTY_PRINT);
?>