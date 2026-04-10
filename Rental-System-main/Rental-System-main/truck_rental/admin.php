<?php
session_start();
require 'db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit();
}

$message = "";
$msg_type = "success"; // 'success' or 'error'

// --- ADD ASSET (POST) ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_asset'])) {
    
    $brand = trim($_POST['brand']);   
    $model = trim($_POST['model']);    
    $type = trim($_POST['type']);      
    $operator = trim($_POST['operator']); 

    // Check for duplicate asset (same brand + model + operator)
    $check_sql = "SELECT COUNT(*) AS cnt FROM assets 
                  WHERE UPPER(brand) = UPPER(:br) 
                  AND UPPER(model) = UPPER(:md) 
                  AND UPPER(operator_name) = UPPER(:op)";
    $check_stid = oci_parse($conn, $check_sql);
    oci_bind_by_name($check_stid, ":br", $brand);
    oci_bind_by_name($check_stid, ":md", $model);
    oci_bind_by_name($check_stid, ":op", $operator);
    oci_execute($check_stid);
    $check_row = oci_fetch_assoc($check_stid);
    oci_free_statement($check_stid);

    if ($check_row && $check_row['CNT'] > 0) {
        $message = "Duplicate asset! An asset with the same Brand, Model, and Operator already exists.";
        $msg_type = "error";
    } else {
        $sql = "INSERT INTO assets (brand, model, asset_type, operator_name, status) 
                VALUES (:br, :md, :tp, :op, 'available')";
                
        $stid = oci_parse($conn, $sql);
        
        oci_bind_by_name($stid, ":br", $brand);
        oci_bind_by_name($stid, ":md", $model);
        oci_bind_by_name($stid, ":tp", $type);
        oci_bind_by_name($stid, ":op", $operator);
        
        if (oci_execute($stid, OCI_COMMIT_ON_SUCCESS)) {
            $message = "Asset added successfully!";
            $msg_type = "success";
        } else {
            $e = oci_error($stid);
            $message = "Error: " . $e['message'];
            $msg_type = "error";
        }
        oci_free_statement($stid);
    }
}

// --- DELETE ASSET (POST) ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['delete_asset'])) {
    $id = intval($_POST['asset_id']); // cast to integer for safety
    
    $del_sql = "DELETE FROM assets WHERE asset_id = :id";
    $del_stid = oci_parse($conn, $del_sql);
    oci_bind_by_name($del_stid, ":id", $id);
    
    if (oci_execute($del_stid, OCI_COMMIT_ON_SUCCESS)) {
        oci_free_statement($del_stid);
        // Redirect to prevent re-submit on refresh (POST-Redirect-GET pattern)
        header("Location: admin.php?msg=deleted");
        exit();
    } else {
        $e = oci_error($del_stid);
        $message = "Delete failed: " . $e['message'];
        $msg_type = "error";
        oci_free_statement($del_stid);
    }
}

// --- RESET ASSET STATUS (POST) ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['reset_asset'])) {
    $id = intval($_POST['asset_id']);
    
    // Delete rental record for this asset
    $del_rental_sql = "DELETE FROM rentals WHERE asset_id = :id";
    $del_rental_stid = oci_parse($conn, $del_rental_sql);
    oci_bind_by_name($del_rental_stid, ":id", $id);
    oci_execute($del_rental_stid, OCI_COMMIT_ON_SUCCESS);
    oci_free_statement($del_rental_stid);
    
    // Set asset back to available
    $reset_sql = "UPDATE assets SET status = 'available' WHERE asset_id = :id";
    $reset_stid = oci_parse($conn, $reset_sql);
    oci_bind_by_name($reset_stid, ":id", $id);
    
    if (oci_execute($reset_stid, OCI_COMMIT_ON_SUCCESS)) {
        oci_free_statement($reset_stid);
        header("Location: admin.php?msg=reset");
        exit();
    } else {
        $e = oci_error($reset_stid);
        $message = "Reset failed: " . $e['message'];
        $msg_type = "error";
        oci_free_statement($reset_stid);
    }
}

// Show success message after redirect
if (isset($_GET['msg'])) {
    if ($_GET['msg'] == 'deleted') {
        $message = "Asset deleted successfully!";
        $msg_type = "success";
    } elseif ($_GET['msg'] == 'reset') {
        $message = "Asset is now available again!";
        $msg_type = "success";
    }
}

// --- FETCH ALL ASSETS ---
$sql = "SELECT * FROM assets ORDER BY asset_id DESC";
$trucks_stid = oci_parse($conn, $sql);
oci_execute($trucks_stid);

// --- FETCH ALL RENTALS (keyed by asset_id for quick lookup) ---
$rentals = array();
$rent_sql = "SELECT r.*, c.USERNAME FROM rentals r 
             JOIN customers c ON r.customer_id = c.customer_id 
             ORDER BY r.rental_date DESC";
$rent_stid = oci_parse($conn, $rent_sql);
oci_execute($rent_stid);
while ($rent_row = oci_fetch_assoc($rent_stid)) {
    $rentals[$rent_row['ASSET_ID']] = $rent_row;
}
oci_free_statement($rent_stid);

include 'admin_view.php';
?>