<?php
include 'config.php';
session_start();
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'];
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    
    $sql = "INSERT INTO users (username, email, password) VALUES (?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sss", $username, $email, $password);
    if ($stmt->execute()) {
        $_SESSION['user_id'] = $conn->insert_id;
        header("Location: profile.php");
    } else {
        echo "Error: " . $stmt->error;
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Register</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">
    <div class="container mx-auto p-4 max-w-md">
        <h2 class="text-2xl font-bold mb-4">Register</h2>
        <form method="POST" id="registerForm" class="space-y-4">
            <div>
                <input type="text" name="username" id="username" placeholder="Username" required class="w-full p-2 border">
                <p id="usernameFeedback" class="text-sm text-red-600 hidden"></p>
            </div>
            <div>
                <input type="email" name="email" id="email" placeholder="Email" required class="w-full p-2 border">
            </div>
            <div>
                <input type="password" name="password" id="password" placeholder="Password" required class="w-full p-2 border">
                <p id="passwordFeedback" class="text-sm text-red-600 hidden"></p>
            </div>
            <button type="submit" class="bg-blue-600 text-white p-2 w-full">Register</button>
        </form>
    </div>
    <script>
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            const username = document.getElementById('username').value;
            const email = document.getElementById('email').value;
            const password = document.getElementById('password').value;
            const passwordFeedback = document.getElementById('passwordFeedback');

            if (username.trim() === '' || email.trim() === '' || password.trim() === '') {
                e.preventDefault();
                alert('All fields are required.');
                return;
            }
            if (password.length < 6) {
                e.preventDefault();
                passwordFeedback.textContent = 'Password must be at least 6 characters.';
                passwordFeedback.classList.remove('hidden');
                return;
            }
        });

        document.getElementById('username').addEventListener('blur', function() {
            const username = this.value;
            const feedback = document.getElementById('usernameFeedback');
            if (username.trim() === '') return;

            fetch(`check_username.php?username=${encodeURIComponent(username)}`)
                .then(response => response.text())
                .then(data => {
                    if (data === 'taken') {
                        feedback.textContent = 'Username is already taken.';
                        feedback.classList.remove('hidden');
                    } else {
                        feedback.classList.add('hidden');
                    }
                });
        });
    </script>
</body>
</html>