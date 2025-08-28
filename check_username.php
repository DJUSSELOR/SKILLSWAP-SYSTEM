<?php
include 'config.php';
if (isset($_GET['username'])) {
    $username = $_GET['username'];
    $sql = "SELECT id FROM users WHERE username = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    echo $result->num_rows > 0 ? 'taken' : 'available';
    $stmt->close();
}
?>