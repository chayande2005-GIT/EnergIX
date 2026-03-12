<?php
/**
 * Energy Chat Widget Include
 * Add this to dashboard.php to enable the AI chat feature
 */

// Verify user is logged in
if (!isset($_SESSION['user_id'])) {
    exit;
}

?>
<!-- Energy Chat CSS -->
<link rel="stylesheet" href="style/energy_chat.css">

<!-- Energy Chat JavaScript -->
<script src="js/energy_chat.js"></script>
