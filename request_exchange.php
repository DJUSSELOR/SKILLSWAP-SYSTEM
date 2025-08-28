<?php
include 'config.php';
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $requester_id = $_SESSION['user_id'];
    $recipient_id = $_POST['recipient_id'];
    $requester_skill_id = $_POST['requester_skill_id'];
    $recipient_skill_id = $_POST['recipient_skill_id'];
    
    // Insert exchange
    $sql = "INSERT INTO exchanges (requester_id, recipient_id, requester_skill_id, recipient_skill_id) 
            VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param("iiii", $requester_id, $recipient_id, $requester_skill_id, $recipient_skill_id);
        $stmt->execute();
        $stmt->close();
        
        // Fetch email and skill details for notification
        $sql = "SELECT u.email, u.username, rs.skill_name AS requester_skill, ts.skill_name AS recipient_skill
                FROM users u
                JOIN skills rs ON rs.id = ?
                JOIN skills ts ON ts.id = ?
                WHERE u.id = ?";
        $stmt = $conn->prepare($sql);
        if ($stmt) {
            $stmt->bind_param("iii", $requester_skill_id, $recipient_skill_id, $recipient_id);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $to = $row['email'];
                $subject = "New SkillSwap Exchange Request";
                $message = "Hello,\n\nUser {$row['username']} has requested to exchange their skill '{$row['requester_skill']}' for your skill '{$row['recipient_skill']}'. Please check your exchanges page to accept or reject.\n\nBest,\nSkillSwap Team";
                $headers = "From: no-reply@skillswap.local";
                mail($to, $subject, $message, $headers);
            }
            $stmt->close();
        }
    } else {
        echo "Error: " . $conn->error;
    }
    header("Location: search.php");
}
?>