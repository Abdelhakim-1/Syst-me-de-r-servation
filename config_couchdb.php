<?php

require_once __DIR__ . '/CouchDBClient.php';

define('COUCHDB_HOST', 'http://localhost');
define('COUCHDB_PORT', 5984);
define('COUCHDB_USERNAME', 'admin');
define('COUCHDB_PASSWORD', 'Anayouhir1');
define('COUCHDB_DB_NAME', 'reservation_system');

return new CouchDBClient(
    COUCHDB_HOST,
    COUCHDB_PORT,
    COUCHDB_USERNAME,
    COUCHDB_PASSWORD,
    COUCHDB_DB_NAME
);
