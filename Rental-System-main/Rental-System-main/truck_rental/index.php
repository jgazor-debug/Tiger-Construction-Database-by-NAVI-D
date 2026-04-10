<?php
// index.php - CUSTOMER CONTROLLER
session_start();
require 'db.php';

// checks if the user is logged in
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

$rental_message = "";
$rental_msg_type = "";

// rent button - process rental form
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['rent_asset'])) {
    
    $asset_id = intval($_POST['asset_id']);
    $customer_id = intval($_SESSION['customer_id']);
    $renter_name = trim($_POST['renter_name']);
    $renter_address = trim($_POST['renter_address']);
    $renter_contact = trim($_POST['renter_contact']);
    $payment_mode = trim($_POST['payment_mode']);

    // Validate inputs
    if (empty($renter_name) || empty($renter_address) || empty($renter_contact) || empty($payment_mode)) {
        $rental_message = "All fields are required.";
        $rental_msg_type = "error";
    } else {
        // Check if asset is still available
        $check_sql = "SELECT STATUS FROM ASSETS WHERE ASSET_ID = :id";
        $check_stid = oci_parse($conn, $check_sql);
        oci_bind_by_name($check_stid, ":id", $asset_id);
        oci_execute($check_stid);
        $check_row = oci_fetch_assoc($check_stid);
        oci_free_statement($check_stid);

        if (!$check_row || $check_row['STATUS'] != 'available') {
            $rental_message = "This asset is no longer available.";
            $rental_msg_type = "error";
        } else {
            // Insert rental record
            $rent_sql = "INSERT INTO RENTALS (asset_id, customer_id, renter_name, renter_address, renter_contact, payment_mode) 
                         VALUES (:asset_id, :cust_id, :name, :addr, :contact, :payment)";
            $rent_stid = oci_parse($conn, $rent_sql);
            oci_bind_by_name($rent_stid, ":asset_id", $asset_id);
            oci_bind_by_name($rent_stid, ":cust_id", $customer_id);
            oci_bind_by_name($rent_stid, ":name", $renter_name);
            oci_bind_by_name($rent_stid, ":addr", $renter_address);
            oci_bind_by_name($rent_stid, ":contact", $renter_contact);
            oci_bind_by_name($rent_stid, ":payment", $payment_mode);

            if (oci_execute($rent_stid, OCI_COMMIT_ON_SUCCESS)) {
                oci_free_statement($rent_stid);

                // Update asset status to rented
                $update_sql = "UPDATE ASSETS SET STATUS = 'rented' WHERE ASSET_ID = :id";
                $update_stid = oci_parse($conn, $update_sql);
                oci_bind_by_name($update_stid, ":id", $asset_id);
                oci_execute($update_stid, OCI_COMMIT_ON_SUCCESS);
                oci_free_statement($update_stid);

                // Redirect to prevent re-submit
                header("Location: index.php?msg=rented");
                exit();
            } else {
                $e = oci_error($rent_stid);
                $rental_message = "Rental failed: " . $e['message'];
                $rental_msg_type = "error";
                oci_free_statement($rent_stid);
            }
        }
    }
}

// Show success message after redirect
if (isset($_GET['msg']) && $_GET['msg'] == 'rented') {
    $rental_message = "Asset rented successfully!";
    $rental_msg_type = "success";
}

// select all trucks for customer view
$sql = "SELECT * FROM ASSETS ORDER BY ASSET_ID DESC";

// We use $assets_stid to match your index_view.php
$assets_stid = oci_parse($conn, $sql);
oci_execute($assets_stid);

// load view
include 'index_view.php';

?>
