<?php
include 'config.php';
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Handle sending message
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['send_message'])) {
    $exchange_id = $_POST['exchange_id'];
    $message = $_POST['message'];
    $sql = "INSERT INTO messages (exchange_id, sender_id, message) VALUES (?, ?, ?)";
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param("iis", $exchange_id, $user_id, $message);
        $stmt->execute();
        $stmt->close();
    } else {
        echo "Error preparing message query: " . $conn->error;
    }
}

// Fetch accepted exchanges for user (as requester or recipient)
$sql = "SELECT e.id, u1.username AS requester_username, u2.username AS recipient_username,
        rs.skill_name AS requester_skill, ts.skill_name AS recipient_skill,
        CASE WHEN e.requester_id = ? THEN u2.username ELSE u1.username END AS partner_username
        FROM exchanges e
        JOIN users u1 ON e.requester_id = u1.id
        JOIN users u2 ON e.recipient_id = u2.id
        JOIN skills rs ON e.requester_skill_id = rs.id
        JOIN skills ts ON e.recipient_skill_id = ts.id
        WHERE (e.requester_id = ? OR e.recipient_id = ?) AND e.status = 'accepted'";
$stmt = $conn->prepare($sql);
$exchanges = [];
if ($stmt) {
    $stmt->bind_param("iii", $user_id, $user_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $exchanges[] = $row;
    }
    $stmt->close();
}

// Fetch messages for selected exchange
$messages = [];
$selected_exchange_id = isset($_GET['exchange_id']) ? (int)$_GET['exchange_id'] : 0;
$partner_username = '';
if ($selected_exchange_id) {
    $sql = "SELECT m.message, m.sent_at, u.username, m.sender_id
            FROM messages m
            JOIN users u ON m.sender_id = u.id
            WHERE m.exchange_id = ? AND m.exchange_id IN (
                SELECT id FROM exchanges WHERE (requester_id = ? OR recipient_id = ?) AND status = 'accepted'
            ) ORDER BY m.sent_at ASC";
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param("iii", $selected_exchange_id, $user_id, $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $messages[] = $row;
        }
        $stmt->close();
    }

    // Fetch partner username for header
    foreach ($exchanges as $exchange) {
        if ($exchange['id'] == $selected_exchange_id) {
            $partner_username = $exchange['partner_username'];
            break;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Messages - SkillSwap</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .fade-in { animation: fadeIn 1s ease-in; }
        @keyframes fadeIn {
            0% { opacity: 0; transform: translateY(20px); }
            100% { opacity: 1; transform: translateY(0); }
        }
        .chat-container { height: 400px; overflow-y: auto; background: #f9fafb; border-radius: 8px; padding: 16px; }
        .message { margin-bottom: 12px; padding: 12px; border-radius: 20px; max-width: 70%; }
        .message.sent { background: #3b82f6; color: white; margin-left: auto; }
        .message.received { background: #e5e7eb; color: #1f2937; margin-right: auto; }
        .message time { display: block; font-size: 0.75rem; margin-top: 4px; opacity: 0.8; }
    </style>
</head>
<body class="bg-gray-50 font-sans">
    <!-- Navbar -->
    <header class="bg-white shadow sticky top-0 z-50">
        <nav class="container mx-auto px-4 py-3 flex justify-between items-center">
            <div class="text-2xl font-bold text-blue-600">SkillSwap</div>
            <div class="hidden md:flex space-x-6">
                <a href="index.html" class="text-gray-600 hover:text-blue-600 transition duration-300">Home</a>
                <a href="search.php" class="text-gray-600 hover:text-blue-600 transition duration-300">Explore Skills</a>
                <a href="exchanges.php" class="text-gray-600 hover:text-blue-600 transition duration-300">Exchanges</a>
                <a href="messages.php" class="text-gray-600 hover:text-blue-600 transition duration-300">Messages</a>
                <a href="logout.php" class="text-red-600 hover:text-red-700 transition duration-300">Logout</a>
            </div>
            <!-- Mobile Menu Button -->
            <button id="menuToggle" class="md:hidden text-gray-600 focus:outline-none">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16m-7 6h7" />
                </svg>
            </button>
        </nav>
        <!-- Mobile Menu -->
        <div id="mobileMenu" class="hidden md:hidden bg-white shadow">
            <div class="container mx-auto px-4 py-2 space-y-2">
                <a href="index.html" class="block text-gray-600 hover:text-blue-600">Home</a>
                <a href="search.php" class="block text-gray-600 hover:text-blue-600">Explore Skills</a>
                <a href="exchanges.php" class="block text-gray-600 hover:text-blue-600">Exchanges</a>
                <a href="messages.php" class="block text-gray-600 hover:text-blue-600">Messages</a>
                <a href="logout.php" class="block text-red-600 hover:text-red-700">Logout</a>
            </div>
        </div>
    </header>

    <!-- Header Section -->
    <section class="bg-blue-600 text-white py-12">
        <div class="container mx-auto px-4 text-center fade-in">
            <h1 class="text-3xl md:text-4xl font-bold mb-2">Your Messages</h1>
            <p class="text-lg">Chat with peers about your skill swaps</p>
        </div>
    </section>

    <!-- Main Content -->
    <div class="container mx-auto px-4 py-8 flex flex-col md:flex-row gap-8">
        <!-- Exchanges List (Sidebar) -->
        <div class="w-full md:w-1/3 bg-white p-6 rounded-lg shadow">
            <h3 class="text-xl font-bold mb-4">Accepted Exchanges</h3>
            <?php if (empty($exchanges)): ?>
                <p class="text-gray-600">No accepted exchanges. Accept a request to start chatting!</p>
            <?php else: ?>
                <ul class="space-y-4">
                    <?php foreach ($exchanges as $exchange): ?>
                        <li>
                            <a href="messages.php?exchange_id=<?php echo $exchange['id']; ?>" class="block p-4 rounded-lg hover:bg-gray-100 transition duration-300 <?php echo $selected_exchange_id == $exchange['id'] ? 'bg-blue-100' : ''; ?>">
                                <strong><?php echo htmlspecialchars($exchange['partner_username']); ?></strong>
                                <p class="text-sm text-gray-600"><?php echo htmlspecialchars($exchange['requester_skill']); ?> ↔ <?php echo htmlspecialchars($exchange['recipient_skill']); ?></p>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>

        <!-- Chat Area -->
        <div class="w-full md:w-2/3 bg-white p-6 rounded-lg shadow">
            <?php if ($selected_exchange_id): ?>
                <h3 class="text-xl font-bold mb-4">Chat with <?php echo htmlspecialchars($partner_username); ?></h3>
                <div class="chat-container mb-4">
                    <?php if (empty($messages)): ?>
                        <p class="text-center text-gray-600">No messages yet. Start the conversation!</p>
                    <?php else: ?>
                        <?php foreach ($messages as $message): ?>
                            <div class="message <?php echo $message['sender_id'] == $user_id ? 'sent' : 'received'; ?>">
                                <p><?php echo htmlspecialchars($message['message']); ?></p>
                                <time><?php echo date('H:i, d M Y', strtotime($message['sent_at'])); ?></time>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <form method="POST" class="flex space-x-2">
                    <input type="hidden" name="exchange_id" value="<?php echo $selected_exchange_id; ?>">
                    <textarea name="message" placeholder="Type your message..." required class="flex-1 p-3 border rounded focus:outline-none focus:ring-2 focus:ring-blue-600"></textarea>
                    <button type="submit" name="send_message" class="bg-blue-600 text-white p-3 rounded hover:bg-blue-700 transition duration-300">Send</button>
                </form>
            <?php else: ?>
                <p class="text-center text-gray-600">Select an exchange to start chatting.</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-blue-600 text-white py-6">
        <div class="container mx-auto px-4 text-center">
            <p class="mb-2">© 2025 SkillSwap. All rights reserved.</p>
            <div class="space-x-4">
                <a href="index.html" class="hover:text-gray-200">Home</a>
                <a href="search.php" class="hover:text-gray-200">Explore</a>
                <a href="exchanges.php" class="hover:text-gray-200">Exchanges</a>
                <a href="messages.php" class="hover:text-gray-200">Messages</a>
            </div>
        </div>
    </footer>

    <script>
        // Mobile menu toggle
        const menuToggle = document.getElementById('menuToggle');
        const mobileMenu = document.getElementById('mobileMenu');
        menuToggle.addEventListener('click', () => {
            mobileMenu.classList.toggle('hidden');
        });

        // Auto-scroll chat to bottom
        const chatContainer = document.querySelector('.chat-container');
        if (chatContainer) {
            chatContainer.scrollTop = chatContainer.scrollHeight;
        }
    </script>
</body>
</html>
<?php $conn->close(); ?>