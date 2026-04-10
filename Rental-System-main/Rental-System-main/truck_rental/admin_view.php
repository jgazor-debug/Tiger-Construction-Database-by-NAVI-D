<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body style="display: block; height: auto;">

    <div class="admin-container">
        <div class="admin-header">
            <h2>Admin Dashboard — Asset Management</h2>
            <a href="logout.php"><button class="logout-btn">Logout</button></a>
        </div>

        <?php if (!empty($message)): ?>
            <div class="<?php echo ($msg_type == 'error') ? 'msg-error' : 'msg-success'; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <div style="background: var(--bg-secondary); padding: 20px; border-radius: var(--radius-sm); margin-bottom: 24px; border: 1px solid var(--border-color);">
            <h3 style="margin-bottom: 14px;">+ Add New Asset</h3>
            <form method="post" action="admin.php" style="display: flex; gap: 10px; flex-wrap: wrap; align-items: flex-end;">
                
                <input type="text" name="brand" placeholder="Brand (e.g. Caterpillar)" required style="flex: 2; margin: 0;">

                <input type="text" name="model" placeholder="Model (e.g. 320 GC)" required style="flex: 2; margin: 0;">
                
                <input type="text" name="type" placeholder="Type (e.g. Excavator)" required style="flex: 1; margin: 0;">
                
                <input type="text" name="operator" placeholder="Operator Name" required style="flex: 1; margin: 0;">

                <button type="submit" name="add_asset" style="width: auto; margin: 0; padding: 12px 24px;">Add Asset</button>
            </form>
        </div>

        <h3>Current Fleet</h3>
        <table>
            <thead>
                <tr>
                    <th>Brand</th>
                    <th>Model</th>
                    <th>Type</th>
                    <th>Operator</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php
                while ($row = oci_fetch_assoc($trucks_stid)) {
                    $id = $row['ASSET_ID'];
                    
                    $brand = isset($row['BRAND']) ? $row['BRAND'] : 'N/A';
                    $model = isset($row['MODEL']) ? $row['MODEL'] : 'N/A';
                    $type = isset($row['ASSET_TYPE']) ? $row['ASSET_TYPE'] : 'N/A';
                    $operator = isset($row['OPERATOR_NAME']) ? $row['OPERATOR_NAME'] : 'None';
                    $status = isset($row['STATUS']) ? $row['STATUS'] : 'available';
                    
                    $statusClass = ($status == 'available') ? 'status-available' : 'status-rented';

                    // Check if there's rental info for this asset
                    $hasRental = isset($rentals[$id]);
                ?>
                    <tr>
                        <td><?php echo htmlspecialchars($brand); ?></td>
                        <td><?php echo htmlspecialchars($model); ?></td>
                        <td><?php echo htmlspecialchars($type); ?></td>
                        <td><?php echo htmlspecialchars($operator); ?></td>
                        
                        <td class="<?php echo $statusClass; ?>">
                            <?php echo strtoupper($status); ?>
                        </td>
                        
                        <td style="display: flex; gap: 6px;">
                            <?php if ($status == 'rented' && $hasRental): ?>
                                <button type="button" class="action-btn"
                                        style="background: var(--accent-yellow); color: #000; border: none; padding: 6px 14px; border-radius: var(--radius-sm); font-size: 12px; font-weight: 600; cursor: pointer;"
                                        onclick="viewRentalInfo(<?php echo intval($id); ?>)">
                                    View Info
                                </button>
                            <?php endif; ?>
                            <?php if ($status == 'rented'): ?>
                                <form method="post" action="admin.php" style="display:inline;" 
                                      onsubmit="return confirm('Reset this asset to available?');">
                                    <input type="hidden" name="asset_id" value="<?php echo intval($id); ?>">
                                    <button type="submit" name="reset_asset" class="action-btn" 
                                            style="background: var(--accent-green); color: #000; border: none; padding: 6px 14px; border-radius: var(--radius-sm); font-size: 12px; font-weight: 600; cursor: pointer;">
                                        Reset
                                    </button>
                                </form>
                            <?php endif; ?>
                            <form method="post" action="admin.php" style="display:inline;" 
                                  onsubmit="return confirm('Are you sure you want to delete this asset?');">
                                <input type="hidden" name="asset_id" value="<?php echo intval($id); ?>">
                                <button type="submit" name="delete_asset" class="delete-btn">
                                    Delete
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>

    <!-- ========== RENTAL INFO MODAL ========== -->
    <div class="modal-overlay" id="rentalInfoModal">
        <div class="modal-content" style="max-width: 450px; text-align: left;">
            <span class="close-btn" onclick="closeRentalInfoModal()">&times;</span>
            
            <h2 style="text-align: center; margin-bottom: 20px; font-size: 1.3rem;">Rental Details</h2>

            <div id="rentalInfoContent">
                <!-- Filled by JavaScript -->
            </div>
        </div>
    </div>

    <style>
        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid var(--border-color);
        }
        .info-row:last-child {
            border-bottom: none;
        }
        .info-label {
            font-size: 12px;
            font-weight: 600;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }
        .info-value {
            font-weight: 600;
            color: var(--text-primary);
            text-align: right;
            max-width: 60%;
        }

        /* Modal animation */
        #rentalInfoModal {
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.25s ease;
        }
        #rentalInfoModal.active {
            display: flex;
            opacity: 1;
            pointer-events: all;
        }
        #rentalInfoModal.active .modal-content {
            animation: modalSlideUp 0.3s ease-out;
        }
        @keyframes modalSlideUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>

    <script>
        // Store rental data from PHP into JavaScript
        var rentalData = <?php echo json_encode($rentals); ?>;

        function viewRentalInfo(assetId) {
            var rental = rentalData[assetId];
            if (!rental) return;

            var html = '';
            html += '<div class="info-row"><span class="info-label">Renter Name</span><span class="info-value">' + escapeHtml(rental.RENTER_NAME) + '</span></div>';
            html += '<div class="info-row"><span class="info-label">Address</span><span class="info-value">' + escapeHtml(rental.RENTER_ADDRESS) + '</span></div>';
            html += '<div class="info-row"><span class="info-label">Contact Number</span><span class="info-value">' + escapeHtml(rental.RENTER_CONTACT) + '</span></div>';
            html += '<div class="info-row"><span class="info-label">Payment Mode</span><span class="info-value">' + escapeHtml(rental.PAYMENT_MODE) + '</span></div>';
            html += '<div class="info-row"><span class="info-label">User Account</span><span class="info-value">' + escapeHtml(rental.USERNAME) + '</span></div>';
            html += '<div class="info-row"><span class="info-label">Rental Date</span><span class="info-value">' + escapeHtml(rental.RENTAL_DATE) + '</span></div>';

            document.getElementById('rentalInfoContent').innerHTML = html;

            var modal = document.getElementById('rentalInfoModal');
            modal.style.display = 'flex';
            setTimeout(function() { modal.classList.add('active'); }, 10);
        }

        function closeRentalInfoModal() {
            var modal = document.getElementById('rentalInfoModal');
            modal.classList.remove('active');
            setTimeout(function() { modal.style.display = 'none'; }, 250);
        }

        // Close on outside click
        document.getElementById('rentalInfoModal').addEventListener('click', function(e) {
            if (e.target === this) closeRentalInfoModal();
        });

        // Close on Escape
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') closeRentalInfoModal();
        });

        function escapeHtml(text) {
            if (!text) return 'N/A';
            var div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
    </script>

</body>
</html>