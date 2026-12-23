<?php
include("includes/db.php");

$q = isset($_GET['q']) ? trim($_GET['q']) : '';

if ($q === '') {
    exit;
}

$cleanQuery = strtolower($q);
$cleanQuery = preg_replace('/[^a-z0-9\s]/', ' ', $cleanQuery);
$cleanQuery = preg_replace('/\s+/', ' ', $cleanQuery);
$cleanQuery = trim($cleanQuery);

$words = explode(" ", $cleanQuery);
$stopWords = ['image', 'images', 'wallpaper', 'wallpapers', 'pic', 'pics', 'photo', 'photos', 'hd', '4k'];

$filteredWords = [];
foreach ($words as $word) {
    if (strlen($word) >= 2 && !in_array($word, $stopWords)) {
        $filteredWords[] = $word;
    }
}

if (empty($filteredWords)) {
    $filteredWords = $words;
}

$params = [];
$types = "";
$conditions = [];

foreach ($filteredWords as $word) {
    if ($word === '') continue;

    $like = "%" . $word . "%";

    $conditions[] = "(wallpapers.title LIKE ?
                    OR wallpapers.tags LIKE ?
                    OR wallpapers.short_desc LIKE ?
                    OR categories.name LIKE ?)";

    for ($i = 0; $i < 4; $i++) {
        $params[] = $like;
        $types .= "s";
    }
}

if (empty($conditions)) {
    exit;
}

$sql = "SELECT DISTINCT wallpapers.slug, wallpapers.title, categories.name AS category_name
        FROM wallpapers
        JOIN categories ON wallpapers.category_id = categories.id
        WHERE wallpapers.status = 'published'
        AND (" . implode(" OR ", $conditions) . ")
        ORDER BY wallpapers.featured DESC, wallpapers.id DESC
        LIMIT 5";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    echo '<a href="/wallpaper-site/wallpapers/' . urlencode($row['slug']) . '" class="search-suggestion-item">';
    echo '<strong>' . htmlspecialchars($row['title']) . '</strong>';
    echo '<small style="color:#aaa;">' . htmlspecialchars($row['category_name']) . '</small>';
    echo '</a>';
}
?>