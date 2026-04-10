<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Asset Rental</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body style="display: block; height: auto;">

    <nav class="navbar">
        <div style="display: flex; align-items: center; gap: 10px;">
            <h2 style="margin: 0;">Asset Rental System</h2>
        </div>
        <div style="display: flex; align-items: center; gap: 16px;">
            <span style="color: var(--text-secondary); font-size: 14px;">Hello, <?php echo htmlspecialchars($_SESSION['username']); ?>!</span>
            <a href="logout.php" style="text-decoration: none;">
                <button class="logout-btn" style="margin-top: 0;">Logout</button>
            </a>
        </div>
    </nav>

    <div style="text-align: center; padding: 40px 20px 10px;">
        <h1 style="color: var(--text-primary); font-weight: 700; font-size: 2rem; letter-spacing: -0.02em;">Available Assets</h1>
        <p style="color: var(--text-secondary); margin-top: 8px;">Browse our fleet of reliable equipment.</p>
    </div>

    <?php if (!empty($rental_message)): ?>
        <div style="max-width: 600px; margin: 0 auto 10px; padding: 0 20px;">
            <div class="<?php echo ($rental_msg_type == 'error') ? 'msg-error' : 'msg-success'; ?>" style="text-align: center;">
                <?php echo htmlspecialchars($rental_message); ?>
            </div>
        </div>
    <?php endif; ?>

    <div class="truck-grid">
        <?php
        $cardIndex = 0;
        // Loop through the ASSETS table
        while ($row = oci_fetch_assoc($assets_stid)) {
            $cardIndex++;
            
            $brand = isset($row['BRAND']) ? $row['BRAND'] : 'N/A';
            $model = isset($row['MODEL']) ? $row['MODEL'] : 'N/A';
            $type = isset($row['ASSET_TYPE']) ? $row['ASSET_TYPE'] : 'Generic';
            $operator = isset($row['OPERATOR_NAME']) ? $row['OPERATOR_NAME'] : 'None';
            $status = isset($row['STATUS']) ? $row['STATUS'] : 'available';
            $assetId = intval($row['ASSET_ID']);

            // Status styling
            $isAvailable = ($status == 'available');
            $statusColor = $isAvailable ? 'var(--accent-green)' : 'var(--accent-red)';
            $statusBg = $isAvailable ? 'rgba(52, 211, 153, 0.15)' : 'rgba(239, 68, 68, 0.15)';
            $assetLabel = htmlspecialchars($brand . " " . $model);
        ?>

        <div class="truck-card" style="padding: 0;">
            <div class="card-body" style="padding: 24px;">
                <div class="card-title" style="font-size: 1.3em; margin-bottom: 4px;">
                    <?php echo $assetLabel; ?>
                </div>
                
                <hr style="margin: 16px 0; border: 0; border-top: 1px solid var(--border-color);">

                <div class="card-text"><strong style="color: var(--text-secondary);">Type:</strong> <span style="color: var(--text-primary);"><?php echo htmlspecialchars($type); ?></span></div>
                <div class="card-text"><strong style="color: var(--text-secondary);">Operator:</strong> <span style="color: var(--text-primary);"><?php echo htmlspecialchars($operator); ?></span></div>

                <div style="margin-top: 16px; padding: 8px 14px; background-color: <?php echo $statusBg; ?>; color: <?php echo $statusColor; ?>; border-radius: 6px; text-align: center; font-weight: 700; font-size: 13px; letter-spacing: 0.05em;">
                    <?php echo strtoupper($status); ?>
                </div>

                <?php if ($isAvailable): ?>
                    <button type="button" class="rent-btn" onclick="openRentalModal(<?php echo $assetId; ?>, '<?php echo addslashes($assetLabel); ?>')">
                        Rent Now
                    </button>
                <?php else: ?>
                    <button class="rent-btn" disabled 
                            style="background-color: var(--bg-input); color: var(--text-muted); cursor: not-allowed; margin-top: 16px; opacity: 0.6;">
                        Already Rented
                    </button>
                <?php endif; ?>
            </div>
        </div>

        <?php } ?>
    </div>

    <!-- ========== RENTAL MODAL ========== -->
    <div class="modal-overlay" id="rentalModal">
        <div class="modal-content" style="max-width: 450px; text-align: left;">
            <span class="close-btn" onclick="closeRentalModal()">&times;</span>
            
            <h2 style="text-align: center; margin-bottom: 6px; font-size: 1.3rem;">Rent Asset</h2>
            <p id="modalAssetName" style="text-align: center; color: var(--accent-yellow); font-weight: 600; margin-bottom: 12px; font-size: 0.95rem;"></p>

            <div style="text-align: center; padding: 10px 16px; background: var(--bg-input); border: 1px solid var(--border-color); border-radius: var(--radius-sm); margin-bottom: 20px;">
                <span style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-muted); display: block; margin-bottom: 4px;">Office Contact Number</span>
                <span style="color: var(--text-primary); font-weight: 600; font-size: 15px; letter-spacing: 0.03em;">0961-848-2403</span>
            </div>

            <form method="post" action="index.php" id="rentalForm">
                <input type="hidden" name="asset_id" id="modalAssetId" value="">

                <label style="font-size: 12px; font-weight: 600; color: var(--text-secondary); text-transform: uppercase; letter-spacing: 0.04em; display: block; margin-bottom: 4px;">Full Name</label>
                <input type="text" name="renter_name" placeholder="e.g. Juan Dela Cruz" required style="margin-bottom: 12px;">

                <label style="font-size: 12px; font-weight: 600; color: var(--text-secondary); text-transform: uppercase; letter-spacing: 0.04em; display: block; margin-bottom: 4px;">Address</label>
                <input type="text" name="renter_address" placeholder="e.g. 123 Rizal St, Naga City" required style="margin-bottom: 12px;">

                <label style="font-size: 12px; font-weight: 600; color: var(--text-secondary); text-transform: uppercase; letter-spacing: 0.04em; display: block; margin-bottom: 4px;">Contact Number</label>
                <input type="text" name="renter_contact" placeholder="e.g. 09123456789" required maxlength="11" oninput="this.value = this.value.replace(/[^0-9]/g, '')" style="margin-bottom: 16px;">

                <label style="font-size: 12px; font-weight: 600; color: var(--text-secondary); text-transform: uppercase; letter-spacing: 0.04em; display: block; margin-bottom: 8px;">Mode of Payment</label>
                <div style="display: flex; gap: 10px; margin-bottom: 20px;">
                    <label class="payment-option">
                        <input type="radio" name="payment_mode" value="Cash" required>
                        <span class="payment-label">💵 Cash</span>
                    </label>
                    <label class="payment-option">
                        <input type="radio" name="payment_mode" value="E-Wallet">
                        <span class="payment-label">📱 E-Wallet</span>
                    </label>
                    <label class="payment-option">
                        <input type="radio" name="payment_mode" value="Card">
                        <span class="payment-label">💳 Card</span>
                    </label>
                </div>

                <button type="submit" name="rent_asset" class="rent-btn" style="margin-top: 0;">
                    Confirm Rental
                </button>
            </form>
        </div>
    </div>

    <style>
        /* Payment radio button cards */
        .payment-option {
            flex: 1;
            cursor: pointer;
        }
        .payment-option input[type="radio"] {
            display: none;
        }
        .payment-label {
            display: block;
            text-align: center;
            padding: 12px 8px;
            background-color: var(--bg-input);
            border: 2px solid var(--border-color);
            border-radius: var(--radius-sm);
            color: var(--text-secondary);
            font-size: 13px;
            font-weight: 600;
            transition: all 0.2s ease;
        }
        .payment-option input[type="radio"]:checked + .payment-label {
            border-color: var(--accent-yellow);
            background-color: rgba(240, 192, 64, 0.1);
            color: var(--accent-yellow);
        }
        .payment-label:hover {
            border-color: var(--border-hover);
            background-color: var(--bg-secondary);
        }

        /* Modal animation */
        .modal-overlay {
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.25s ease;
        }
        .modal-overlay.active {
            display: flex;
            opacity: 1;
            pointer-events: all;
        }
        .modal-overlay.active .modal-content {
            animation: modalSlideUp 0.3s ease-out;
        }
        @keyframes modalSlideUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>

    <script>
        function openRentalModal(assetId, assetName) {
            document.getElementById('modalAssetId').value = assetId;
            document.getElementById('modalAssetName').textContent = assetName;
            document.getElementById('rentalForm').reset();
            document.getElementById('modalAssetId').value = assetId; // re-set after reset

            var modal = document.getElementById('rentalModal');
            modal.style.display = 'flex';
            // Small delay for CSS transition
            setTimeout(function() {
                modal.classList.add('active');
            }, 10);
        }

        function closeRentalModal() {
            var modal = document.getElementById('rentalModal');
            modal.classList.remove('active');
            setTimeout(function() {
                modal.style.display = 'none';
            }, 250);
        }

        // Close modal when clicking outside
        document.getElementById('rentalModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeRentalModal();
            }
        });

        // Close modal on Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeRentalModal();
            }
        });
    </script>

</body>
</html>
