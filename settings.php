<?php
$host = "localhost";
$user = "root";
$pwd  = "";
$sql_db = "smartcity_db";


// Auto create the database and tables  if they do not exist yet
require_once __DIR__ . '/common/db_setup.inc';
pa_ensure_database($host, $user, $pwd, $sql_db);
?>
