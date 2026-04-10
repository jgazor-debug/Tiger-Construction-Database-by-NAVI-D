<?php
require 'db.php';
$sql = "SELECT * FROM ASSETS";
$stid = oci_parse($conn, $sql);
oci_execute($stid);

$count = 0;
while ($row = oci_fetch_assoc($stid)) {
    echo "Asset ID: " . $row['ASSET_ID'] . " - Brand: " . $row['BRAND'] . " - Model: " . $row['MODEL'] . "\n";
    $count++;
}
echo "Total assets found: $count\n";
?>
