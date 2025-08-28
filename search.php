<?php
include 'config.php';
session_start();
$search_term = isset($_GET['q']) ? $_GET['q'] : '';
$results = [];

if ($search_term) {
    $sql = "SELECT u.username, s.skill_name, s.description, s.type, s.id as skill_id, u.id as user_id 
            FROM skills s JOIN users u ON s.user_id = u.id 
            WHERE (s.skill_name LIKE ? OR s.description LIKE ?)";
    if (!empty($_GET['type'])) {
        $sql .= " AND s.type = ?";
    }
    $stmt = $conn->prepare($sql);
    $search_like = "%$search_term%";
    if (!empty($_GET['type'])) {
        $type = $_GET['type'];
        $stmt->bind_param("sss", $search_like, $search_like, $type);
    } else {
        $stmt->bind_param("ss", $search_like, $search_like);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $results[] = $row;
    }
    $stmt->close();
}

// Fetch user's teach skills for dropdown (if logged in)
$user_skills = [];
if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    $sql = "SELECT id, skill_name FROM skills WHERE user_id = ? AND type = 'teach'";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $user_skills[] = $row;
    }
    $stmt->close();
}

// Handle autocomplete AJAX
if (isset($_GET['term'])) {
    $term = "%{$_GET['term']}%";
    $sql = "SELECT DISTINCT skill_name FROM skills WHERE skill_name LIKE ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $term);
    $stmt->execute();
    $result = $stmt->get_result();
    $suggestions = [];
    while ($row = $result->fetch_assoc()) {
        $suggestions[] = $row['skill_name'];
    }
    $stmt->close();
    echo json_encode($suggestions);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Search Skills - SkillSwap</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://code.jquery.com/ui/1.12.1/jquery-ui.min.js"></script>
    <link rel="stylesheet" href="https://code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css">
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
            <h1 class="text-3xl md:text-4xl font-bold mb-2">Search for Skills</h1>
            <p class="text-lg">Find peers and start swapping knowledge</p>
        </div>
    </section>

    <!-- Search Form -->
    <div class="container mx-auto px-4 py-8">
        <form method="GET" class="mb-8 flex flex-col md:flex-row items-center space-y-4 md:space-y-0 md:space-x-4">
            <input type="text" id="searchInput" name="q" placeholder="Search skills..." value="<?php echo htmlspecialchars($search_term); ?>" class="w-full md:w-64 p-3 border rounded focus:outline-none focus:ring-2 focus:ring-blue-600">
            <select name="type" class="w-full md:w-auto p-3 border rounded focus:outline-none focus:ring-2 focus:ring-blue-600">
                <option value="">All Types</option>
                <option value="teach" <?php echo isset($_GET['type']) && $_GET['type'] == 'teach' ? 'selected' : ''; ?>>Teach</option>
                <option value="learn" <?php echo isset($_GET['type']) && $_GET['type'] == 'learn' ? 'selected' : ''; ?>>Learn</option>
            </select>
            <button type="submit" class="bg-blue-600 text-white p-3 w-full md:w-auto rounded hover:bg-blue-700 transition duration-300">Search</button>
        </form>
        
        <?php if (!empty($results)): ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php foreach ($results as $row): ?>
                    <div class="bg-white p-6 rounded-lg shadow hover:shadow-lg transition duration-300">
                        <a href="view_user.php?user_id=<?php echo $row['user_id']; ?>" class="text-blue-600 font-semibold hover:underline">
                            <?php echo htmlspecialchars($row['username']); ?>
                        </a>
                        <p class="text-gray-600 mb-1"><strong>Type:</strong> <?php echo htmlspecialchars(ucfirst($row['type'])); ?></p>
                        <p class="text-gray-600 mb-1"><strong>Skill:</strong> <?php echo htmlspecialchars($row['skill_name']); ?></p>
                        <p class="text-gray-500 text-sm mb-4"><?php echo htmlspecialchars($row['description']); ?></p>
                        <?php if (isset($_SESSION['user_id'])): ?>
                            <form method="POST" action="request_exchange.php" class="space-y-2">
                                <input type="hidden" name="recipient_id" value="<?php echo $row['user_id']; ?>">
                                <input type="hidden" name="recipient_skill_id" value="<?php echo $row['skill_id']; ?>">
                                <?php if (!empty($user_skills)): ?>
                                    <select name="requester_skill_id" required class="w-full p-2 border rounded focus:outline-none focus:ring-2 focus:ring-blue-600">
                                        <option value="">Select your skill to offer</option>
                                        <?php foreach ($user_skills as $skill): ?>
                                            <option value="<?php echo $skill['id']; ?>"><?php echo htmlspecialchars($skill['skill_name']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="bg-purple-600 text-white p-2 w-full rounded hover:bg-purple-700 transition duration-300">Request Exchange</button>
                                <?php else: ?>
                                    <p class="text-red-600 text-center">Add a teach skill to request an exchange.</p>
                                <?php endif; ?>
                            </form>
                        <?php else: ?>
                            <p class="text-red-600 text-center">Login to request an exchange.</p>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="text-center text-gray-600 bg-white p-6 rounded-lg shadow">No results found. Try a different search!</p>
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

        // Autocomplete
        $(document).ready(function() {
            $('#searchInput').autocomplete({
                source: 'search.php',
                minLength: 2
            });
        });
    </script>
</body>
</html>
<?php $conn->close(); ?>