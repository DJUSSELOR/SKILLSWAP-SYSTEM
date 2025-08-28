<?php
include 'config.php';
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Fetch username
$username_sql = "SELECT username FROM users WHERE id = ?";
$stmt_username = $conn->prepare($username_sql);
$stmt_username->bind_param("i", $user_id);
$stmt_username->execute();
$username_result = $stmt_username->get_result();
$username = $username_result->fetch_assoc()['username'] ?? 'User';
$stmt_username->close();

// Handle AJAX add skill
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['ajax_add_skill'])) {
    $type = $_POST['type'];
    $skill_name = $_POST['skill_name'];
    $description = $_POST['description'];
    $sql = "INSERT INTO skills (user_id, type, skill_name, description) VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param("isss", $user_id, $type, $skill_name, $description);
        $stmt->execute();
        $stmt->close();
        echo json_encode(['status' => 'success']);
    } else {
        echo json_encode(['status' => 'error', 'message' => $conn->error]);
    }
    exit;
}

// Edit skill
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['edit_skill'])) {
    $skill_id = $_POST['skill_id'];
    $skill_name = $_POST['skill_name'];
    $description = $_POST['description'];
    $sql = "UPDATE skills SET skill_name = ?, description = ? WHERE id = ? AND user_id = ?";
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param("ssii", $skill_name, $description, $skill_id, $user_id);
        $stmt->execute();
        $stmt->close();
    } else {
        echo "Error preparing edit skill query: " . $conn->error;
    }
}

// Delete skill
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['delete_skill'])) {
    $skill_id = $_POST['skill_id'];
    $sql = "DELETE FROM skills WHERE id = ? AND user_id = ?";
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param("ii", $skill_id, $user_id);
        $stmt->execute();
        $stmt->close();
    } else {
        echo "Error preparing delete skill query: " . $conn->error;
    }
}

// Fetch user's skills
$teach_sql = "SELECT * FROM skills WHERE user_id = ? AND type = 'teach'";
$learn_sql = "SELECT * FROM skills WHERE user_id = ? AND type = 'learn'";
$teach_results = false;
$learn_results = false;

$stmt_teach = $conn->prepare($teach_sql);
if ($stmt_teach) {
    $stmt_teach->bind_param("i", $user_id);
    $stmt_teach->execute();
    $teach_results = $stmt_teach->get_result();
} else {
    echo "Error preparing teach skills query: " . $conn->error;
}

$stmt_learn = $conn->prepare($learn_sql);
if ($stmt_learn) {
    $stmt_learn->bind_param("i", $user_id);
    $stmt_learn->execute();
    $learn_results = $stmt_learn->get_result();
} else {
    echo "Error preparing learn skills query: " . $conn->error;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Profile - SkillSwap</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); }
        .modal-content { background: white; margin: 15% auto; padding: 20px; max-width: 500px; border-radius: 8px; }
        .fade-in { animation: fadeIn 1s ease-in; }
        @keyframes fadeIn {
            0% { opacity: 0; transform: translateY(20px); }
            100% { opacity: 1; transform: translateY(0); }
        }
        /* Customize background image here */
        .main-content {
            /* Replace the URL below with your background image URL (e.g., from Unsplash) */
            background-image: url(img/home1.jpg);
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            background-attachment: fixed;
            /* Add overlay for better text readability */
            background-color: rgba(255, 255, 255, 0.44);
            background-blend-mode: overlay;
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

    <!-- Profile Header -->
    <section class="bg-blue-600 text-white py-12">
        <div class="container mx-auto px-4 text-center fade-in">
            <h1 class="text-3xl md:text-4xl font-bold mb-2">Welcome, <?php echo htmlspecialchars($username); ?></h1>
            <p class="text-lg">Manage your skills and start swapping today!</p>
        </div>
    </section>

    <!-- Main Content -->
    <div class="main-content container mx-auto px-4 py-8">
        <!-- Add Skill -->
        <div class="mb-8 text-center">
            <button id="openModal" class="bg-green-600 text-white px-6 py-3 rounded-full font-semibold hover:bg-green-700 transition duration-300">Add New Skill</button>
            <div id="addSkillModal" class="modal">
                <div class="modal-content">
                    <h3 class="text-xl font-bold mb-4">Add Skill</h3>
                    <form id="addSkillForm" class="space-y-4">
                        <select name="type" class="w-full p-2 border rounded focus:outline-none focus:ring-2 focus:ring-blue-600">
                            <option value="teach">I can teach</option>
                            <option value="learn">I want to learn</option>
                        </select>
                        <input type="text" name="skill_name" placeholder="Skill Name" required class="w-full p-2 border rounded focus:outline-none focus:ring-2 focus:ring-blue-600">
                        <textarea name="description" placeholder="Description" class="w-full p-2 border rounded focus:outline-none focus:ring-2 focus:ring-blue-600"></textarea>
                        <button type="submit" class="bg-green-600 text-white p-2 w-full rounded hover:bg-green-700 transition duration-300">Add</button>
                        <button type="button" id="closeModal" class="bg-gray-600 text-white p-2 w-full rounded hover:bg-gray-700 transition duration-300">Cancel</button>
                        <p id="addSkillFeedback" class="text-sm text-green-600 hidden"></p>
                    </form>
                </div>
            </div>
        </div>

        <!-- Skills I Teach -->
        <h3 class="text-2xl font-bold mb-4 text-center">Skills I Teach</h3>
        <div class="flex flex-wrap justify-center gap-6 mb-12">
            <?php if ($teach_results && $teach_results->num_rows > 0): ?>
                <?php while($row = $teach_results->fetch_assoc()): ?>
                    <div class="bg-white p-6 rounded-lg shadow hover:shadow-lg transition duration-300 w-full sm:w-80">
                        <form method="POST" class="space-y-4">
                            <input type="hidden" name="skill_id" value="<?php echo $row['id']; ?>">
                            <input type="text" name="skill_name" value="<?php echo htmlspecialchars($row['skill_name']); ?>" required class="w-full p-2 border rounded focus:outline-none focus:ring-2 focus:ring-blue-600">
                            <textarea name="description" class="w-full p-2 border rounded focus:outline-none focus:ring-2 focus:ring-blue-600"><?php echo htmlspecialchars($row['description']); ?></textarea>
                            <div class="flex space-x-2">
                                <button type="submit" name="edit_skill" class="bg-blue-600 text-white p-2 flex-1 rounded hover:bg-blue-700 transition duration-300">Update</button>
                                <button type="submit" name="delete_skill" class="bg-red-600 text-white p-2 flex-1 rounded hover:bg-red-700 transition duration-300">Delete</button>
                            </div>
                        </form>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p class="bg-white p-6 rounded-lg shadow text-center text-gray-600 w-full sm:w-80">No teach skills found. Add one to get started!</p>
            <?php endif; ?>
        </div>

        <!-- Skills I Want to Learn -->
        <h3 class="text-2xl font-bold mb-4 text-center">Skills I Want to Learn</h3>
        <div class="flex flex-wrap justify-center gap-6">
            <?php if ($learn_results && $learn_results->num_rows > 0): ?>
                <?php while($row = $learn_results->fetch_assoc()): ?>
                    <div class="bg-white p-6 rounded-lg shadow hover:shadow-lg transition duration-300 w-full sm:w-80">
                        <form method="POST" class="space-y-4">
                            <input type="hidden" name="skill_id" value="<?php echo $row['id']; ?>">
                            <input type="text" name="skill_name" value="<?php echo htmlspecialchars($row['skill_name']); ?>" required class="w-full p-2 border rounded focus:outline-none focus:ring-2 focus:ring-blue-600">
                            <textarea name="description" class="w-full p-2 border rounded focus:outline-none focus:ring-2 focus:ring-blue-600"><?php echo htmlspecialchars($row['description']); ?></textarea>
                            <div class="flex space-x-2">
                                <button type="submit" name="edit_skill" class="bg-blue-600 text-white p-2 flex-1 rounded hover:bg-blue-700 transition duration-300">Update</button>
                                <button type="submit" name="delete_skill" class="bg-red-600 text-white p-2 flex-1 rounded hover:bg-red-700 transition duration-300">Delete</button>
                            </div>
                        </form>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p class="bg-white p-6 rounded-lg shadow text-center text-gray-600 w-full sm:w-80">No learn skills found. Add one to get started!</p>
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

        // Modal and AJAX
        const modal = document.getElementById('addSkillModal');
        const openModalBtn = document.getElementById('openModal');
        const closeModalBtn = document.getElementById('closeModal');
        
        openModalBtn.addEventListener('click', () => {
            modal.style.display = 'block';
        });
        
        closeModalBtn.addEventListener('click', () => {
            modal.style.display = 'none';
        });
        
        window.addEventListener('click', (e) => {
            if (e.target === modal) {
                modal.style.display = 'none';
            }
        });
        
        document.getElementById('addSkillForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            formData.append('ajax_add_skill', '1');
            
            fetch('profile.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                const feedback = document.getElementById('addSkillFeedback');
                if (data.status === 'success') {
                    feedback.textContent = 'Skill added successfully!';
                    feedback.classList.remove('text-red-600', 'hidden');
                    feedback.classList.add('text-green-600');
                    window.location.reload();
                } else {
                    feedback.textContent = 'Error adding skill: ' + data.message;
                    feedback.classList.remove('text-green-600', 'hidden');
                    feedback.classList.add('text-red-600');
                }
            });
        });
        
        document.querySelectorAll('form').forEach(form => {
            if (!form.id) {
                form.addEventListener('submit', function(e) {
                    const skillName = this.querySelector('input[name="skill_name"]');
                    if (skillName && skillName.value.trim() === '') {
                        e.preventDefault();
                        alert('Skill name is required.');
                    }
                });
            }
        });
    </script>
</body>
</html>
<?php
if ($stmt_teach) $stmt_teach->close();
if ($stmt_learn) $stmt_learn->close();
$conn->close();
?>