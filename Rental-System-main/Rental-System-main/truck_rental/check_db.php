<?php
require 'db.php';

echo "Connected as user: ";
$s = oci_parse($conn, "SELECT USER FROM dual");
oci_execute($s);
$r = oci_fetch_assoc($s);
echo $r['USER'] . "\n";

echo "\nAssets in database:\n";
$s2 = oci_parse($conn, "SELECT asset_id, brand, model, status FROM assets ORDER BY asset_id");
oci_execute($s2);
while ($row = oci_fetch_assoc($s2)) {
    echo "  ID=" . $row['ASSET_ID'] . " | " . $row['BRAND'] . " " . $row['MODEL'] . " | " . $row['STATUS'] . "\n";
}

echo "\nTotal: ";
$s3 = oci_parse($conn, "SELECT COUNT(*) AS cnt FROM assets");
oci_execute($s3);
$r3 = oci_fetch_assoc($s3);
echo $r3['CNT'] . " assets\n";
?>
