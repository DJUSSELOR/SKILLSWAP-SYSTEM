77s dazxz
include 'config.php';
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Handle accept/reject
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action'])) {
    $exchange_id = $_POST['exchange_id'];
    $action = $_POST['action'];
    $status = ($action === 'accept') ? 'accepted' : 'rejected';
    $sql = "UPDATE exchanges SET status = ? WHERE id = ? AND recipient_id = ?";
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param("sii", $status, $exchange_id, $user_id);
        $stmt->execute();
        $stmt->close();
    }
}

// Fetch pending exchanges
$sql = "SELECT e.id, e.requester_id, e.requester_skill_id, e.recipient_skill_id, u.username, 
        rs.skill_name AS requester_skill, rs.description AS requester_skill_desc,
        ts.skill_name AS recipient_skill, ts.description AS recipient_skill_desc
        FROM exchanges e
        JOIN users u ON e.requester_id = u.id
        JOIN skills rs ON e.requester_skill_id = rs.id
        JOIN skills ts ON e.recipient_skill_id = ts.id
        WHERE e.recipient_id = ? AND e.status = 'pending'";
$stmt = $conn->prepare($sql);
$exchanges = [];
if ($stmt) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $exchanges[] = $row;
    }
    $stmt->close();
} else {
    echo "Error preparing exchanges query: " . $conn->error;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Exchange Requests - SkillSwap</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .fade-in { animation: fadeIn 1s ease-in; }
        @keyframes fadeIn {
            0% { opacity: 0; transform: translateY(20px); }
            100% { opacity: 1; transform: translateY(0); }
        }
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
            <h1 class="text-3xl md:text-4xl font-bold mb-2">Your Exchange Requests</h1>
            <p class="text-lg">Review and manage incoming skill swap requests</p>
        </div>
    </section>

    <!-- Main Content -->
    <div class="container mx-auto px-4 py-8">
        <?php if (empty($exchanges)): ?>
            <p class="text-center text-gray-600 bg-white p-6 rounded-lg shadow">No pending exchange requests. Start exploring skills to find matches!</p>
        <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php foreach ($exchanges as $exchange): ?>
                    <div class="bg-white p-6 rounded-lg shadow hover:shadow-lg transition duration-300">
                        <h3 class="text-xl font-semibold mb-2"><?php echo htmlspecialchars($exchange['username']); ?> wants to swap</h3>
                        <p class="text-gray-600 mb-1"><strong>They offer:</strong> <?php echo htmlspecialchars($exchange['requester_skill']); ?></p>
                        <p class="text-gray-500 text-sm mb-3"><?php echo htmlspecialchars($exchange['requester_skill_desc']); ?></p>
                        <p class="text-gray-600 mb-1"><strong>For your:</strong> <?php echo htmlspecialchars($exchange['recipient_skill']); ?></p>
                        <p class="text-gray-500 text-sm mb-4"><?php echo htmlspecialchars($exchange['recipient_skill_desc']); ?></p>
                        <form method="POST" class="flex space-x-2">
                            <input type="hidden" name="exchange_id" value="<?php echo $exchange['id']; ?>">
                            <button type="submit" name="action" value="accept" class="bg-green-600 text-white p-2 flex-1 rounded hover:bg-green-700 transition duration-300">Accept</button>
                            <button type="submit" name="action" value="reject" class="bg-red-600 text-white p-2 flex-1 rounded hover:bg-red-700 transition duration-300">Reject</button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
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
    </script>
</body>
</html>
<?php $conn->close(); ?>