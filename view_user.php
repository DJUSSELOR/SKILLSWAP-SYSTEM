<?php
include 'config.php';
if (!isset($_GET['user_id'])) {
    header("Location: search.php");
    exit;
}

$user_id = $_GET['user_id'];
$sql = "SELECT username FROM users WHERE id = ?";
$stmt = $conn->prepare($sql);
$username = '';
if ($stmt) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $username = $row['username'];
    }
    $stmt->close();
}

// Handle rating submission
session_start();
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_rating']) && isset($_SESSION['user_id'])) {
    $rater_id = $_SESSION['user_id'];
    $exchange_id = $_POST['exchange_id'];
    $rating = $_POST['rating'];
    $review = $_POST['review'];
    $sql = "INSERT INTO ratings (exchange_id, rater_id, rated_user_id, rating, review) VALUES (?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param("iiiii", $exchange_id, $rater_id, $user_id, $rating, $review);
        $stmt->execute();
        $stmt->close();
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

// Fetch ratings for this user
$ratings = [];
$sql = "SELECT r.rating, r.review, r.created_at, u.username, e.id AS exchange_id,
        rs.skill_name AS requester_skill, ts.skill_name AS recipient_skill
        FROM ratings r
        JOIN users u ON r.rater_id = u.id
        JOIN exchanges e ON r.exchange_id = e.id
        JOIN skills rs ON e.requester_skill_id = rs.id
        JOIN skills ts ON e.recipient_skill_id = ts.id
        WHERE r.rated_user_id = ?";
$stmt = $conn->prepare($sql);
if ($stmt) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $ratings[] = $row;
    }
    $stmt->close();
}

// Fetch accepted exchanges for rating (if logged in)
$accepted_exchanges = [];
if (isset($_SESSION['user_id']) && $_SESSION['user_id'] != $user_id) {
    $sql = "SELECT e.id, rs.skill_name AS requester_skill, ts.skill_name AS recipient_skill
            FROM exchanges e
            JOIN skills rs ON e.requester_skill_id = rs.id
            JOIN skills ts ON e.recipient_skill_id = ts.id
            WHERE e.status = 'accepted' AND 
                  ((e.requester_id = ? AND e.recipient_id = ?) OR (e.requester_id = ? AND e.recipient_id = ?))
            AND NOT EXISTS (
                SELECT 1 FROM ratings WHERE exchange_id = e.id AND rater_id = ?
            )";
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param("iiiii", $_SESSION['user_id'], $user_id, $user_id, $_SESSION['user_id'], $_SESSION['user_id']);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $accepted_exchanges[] = $row;
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>User Profile</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">
    <div class="container mx-auto p-4">
        <h2 class="text-2xl font-bold mb-4"><?php echo htmlspecialchars($username); ?>'s Profile</h2>
        <a href="search.php" class="text-blue-600 mb-4 inline-block">Back to Search</a>
        
        <h3 class="text-xl mt-4">Skills They Teach</h3>
        <ul class="space-y-4">
            <?php if ($teach_results): ?>
                <?php while($row = $teach_results->fetch_assoc()): ?>
                    <li class="bg-white p-4 rounded shadow">
                        <p><strong><?php echo htmlspecialchars($row['skill_name']); ?></strong>: <?php echo htmlspecialchars($row['description']); ?></p>
                    </li>
                <?php endwhile; ?>
            <?php else: ?>
                <li>No teach skills found.</li>
            <?php endif; ?>
        </ul>
        
        <h3 class="text-xl mt-6">Skills They Want to Learn</h3>
        <ul class="space-y-4">
            <?php if ($learn_results): ?>
                <?php while($row = $learn_results->fetch_assoc()): ?>
                    <li class="bg-white p-4 rounded shadow">
                        <p><strong><?php echo htmlspecialchars($row['skill_name']); ?></strong>: <?php echo htmlspecialchars($row['description']); ?></p>
                    </li>
                <?php endwhile; ?>
            <?php else: ?>
                <li>No learn skills found.</li>
            <?php endif; ?>
        </ul>
        
        <h3 class="text-xl mt-6">Ratings & Reviews</h3>
        <?php if (empty($ratings)): ?>
            <p>No ratings yet.</p>
        <?php else: ?>
            <ul class="space-y-4">
                <?php foreach ($ratings as $rating): ?>
                    <li class="bg-white p-4 rounded shadow">
                        <p><strong><?php echo htmlspecialchars($rating['username']); ?></strong> rated 
                           <?php echo $rating['rating']; ?>/5 for exchange: 
                           <?php echo htmlspecialchars($rating['requester_skill']); ?> ↔ 
                           <?php echo htmlspecialchars($rating['recipient_skill']); ?></p>
                        <p>Review: <?php echo htmlspecialchars($rating['review'] ?: 'No review provided'); ?></p>
                        <p class="text-sm text-gray-600"><?php echo $rating['created_at']; ?></p>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
        
        <?php if (!empty($accepted_exchanges) && isset($_SESSION['user_id'])): ?>
            <h3 class="text-xl mt-6">Rate This User</h3>
            <form method="POST" class="space-y-4 max-w-md">
                <select name="exchange_id" required class="w-full p-2 border">
                    <option value="">Select an exchange</option>
                    <?php foreach ($accepted_exchanges as $exchange): ?>
                        <option value="<?php echo $exchange['id']; ?>">
                            <?php echo htmlspecialchars($exchange['requester_skill']); ?> ↔ 
                            <?php echo htmlspecialchars($exchange['recipient_skill']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <select name="rating" required class="w-full p-2 border">
                    <option value="">Select rating</option>
                    <option value="1">1</option>
                    <option value="2">2</option>
                    <option value="3">3</option>
                    <option value="4">4</option>
                    <option value="5">5</option>
                </select>
                <textarea name="review" placeholder="Optional review..." class="w-full p-2 border"></textarea>
                <button type="submit" name="submit_rating" class="bg-blue-600 text-white p-2 w-full">Submit Rating</button>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>
<?php
if ($stmt_teach) $stmt_teach->close();
if ($stmt_learn) $stmt_learn->close();
$conn->close();
?>