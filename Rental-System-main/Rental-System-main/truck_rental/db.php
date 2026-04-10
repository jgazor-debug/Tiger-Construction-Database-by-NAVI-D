<?php
// db.php
$username = "system";        //oracle username
$password = "oraclenigabo";  //oracle password
$connection_string = "localhost/XE"; //inside quotes

$conn = oci_connect($username, $password, $connection_string);

if (!$conn) {
    $e = oci_error();
    die("Connection failed: " . $e['message']);
}

?>
