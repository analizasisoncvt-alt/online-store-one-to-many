<?php
function logActivity($conn, $username, $action, $details) {
    $stmt = $conn->prepare("INSERT INTO activity_logs (username, action_done, details) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $username, $action, $details);
    $stmt->execute();
    $stmt->close();
}
?>