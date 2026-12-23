<?php
include("includes/db.php");

$query = isset($_GET['q']) ? trim($_GET['q']) : '';

$pageTitle = !empty($query) ? "Search: " . $query : "Search Wallpapers";
$pageDescription = !empty($query)
    ? "Search results for " . $query . " wallpapers."
    : "Search high-quality wallpapers for mobile and desktop.";

include("includes/header.php");

$results = null;
$hasResults = false;

function buildSearchConditions($words, &$params, &$types)
{
    $conditions = [];

    foreach ($words as $word) {
        $word = trim($word);
        if ($word === '') {
            continue;
        }

        $like = "%" . $word . "%";

        $conditions[] = "(wallpapers.title LIKE ? 
                        OR wallpapers.tags LIKE ? 
                        OR wallpapers.short_desc LIKE ? 
                        OR wallpapers.meta_title LIKE ? 
                        OR wallpapers.meta_description LIKE ? 
                        OR categories.name LIKE ?)";

        for ($i = 0; $i < 6; $i++) {
            $params[] = $like;
            $types .= "s";
        }
    }

    return $conditions;
}

if (!empty($query)) {
    $cleanQuery = strtolower($query);
    $cleanQuery = preg_replace('/[^a-z0-9\s]/', ' ', $cleanQuery);
    $cleanQuery = preg_replace('/\s+/', ' ', $cleanQuery);
    $cleanQuery = trim($cleanQuery);

    $fullLike = "%" . $cleanQuery . "%";

    $stmt1 = $conn->prepare("SELECT wallpapers.*, categories.name AS category_name, categories.slug AS category_slug
                             FROM wallpapers
                             JOIN categories ON wallpapers.category_id = categories.id
                             WHERE wallpapers.status = 'published'
                             AND (
                                wallpapers.title LIKE ?
                                OR wallpapers.tags LIKE ?
                                OR wallpapers.short_desc LIKE ?
                                OR wallpapers.meta_title LIKE ?
                                OR wallpapers.meta_description LIKE ?
                                OR categories.name LIKE ?
                             )
                             ORDER BY wallpapers.featured DESC, wallpapers.id DESC");

    $stmt1->bind_param("ssssss", $fullLike, $fullLike, $fullLike, $fullLike, $fullLike, $fullLike);
    $stmt1->execute();
    $result1 = $stmt1->get_result();

    if ($result1 && $result1->num_rows > 0) {
        $results = $result1;
        $hasResults = true;
    } else {
        $words = explode(" ", $cleanQuery);
        $stopWords = ['image', 'images', 'wallpaper', 'wallpapers', 'pic', 'pics', 'photo', 'photos', 'hd', '4k'];

        $filteredWords = [];
        foreach ($words as $word) {
            if (strlen($word) >= 2 && !in_array($word, $stopWords)) {
                $filteredWords[] = $word;
            }
        }

        if (empty($filteredWords) && !empty($words)) {
            $filteredWords = $words;
        }

        if (!empty($filteredWords)) {
            $params = [];
            $types = "";
            $conditions = buildSearchConditions($filteredWords, $params, $types);

            if (!empty($conditions)) {
                $sql = "SELECT DISTINCT wallpapers.*, categories.name AS category_name, categories.slug AS category_slug
                        FROM wallpapers
                        JOIN categories ON wallpapers.category_id = categories.id
                        WHERE wallpapers.status = 'published'
                        AND (" . implode(" OR ", $conditions) . ")
                        ORDER BY wallpapers.featured DESC, wallpapers.id DESC";

                $stmt2 = $conn->prepare($sql);
                $stmt2->bind_param($types, ...$params);
                $stmt2->execute();
                $result2 = $stmt2->get_result();

                if ($result2 && $result2->num_rows > 0) {
                    $results = $result2;
                    $hasResults = true;
                }
            }
        }
    }
}
?>

<style>
    .search-layout {
        max-width: 1200px;
    }

    .search-header {
        margin-bottom: 18px;
    }

    .search-header .page-title {
        margin-bottom: 10px;
    }

    .search-header p {
        margin: 0;
        color: #a1a1aa;
        line-height: 1.8;
        max-width: 760px;
    }

    .search-box-wrap {
        background: #18181b;
        border: 1px solid #27272a;
        border-radius: 18px;
        padding: 18px;
        margin-bottom: 24px;
    }

    .search-form {
        display: grid;
        grid-template-columns: 1fr auto;
        gap: 12px;
    }

    .search-input {
        width: 100%;
        padding: 14px 16px;
        border-radius: 12px;
        border: 1px solid #2f2f35;
        background: #111114;
        color: #fff;
        outline: none;
        font-size: 14px;
    }

    .search-input::placeholder {
        color: #8f8f97;
    }

    .search-input:focus {
        border-color: #4f46e5;
    }

    .search-btn {
        background: #4f46e5;
        color: #fff;
        border: none;
        padding: 14px 18px;
        border-radius: 12px;
        cursor: pointer;
        font-weight: 600;
        transition: 0.2s ease;
    }

    .search-btn:hover {
        background: #4338ca;
    }

    .search-subtext {
        color: #9ca3af;
        margin-top: 12px;
        line-height: 1.7;
        font-size: 14px;
    }

    .result-count {
        color: #9ca3af;
        font-size: 14px;
        margin-bottom: 18px;
    }

    .search-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
        gap: 20px;
    }

    .search-card {
        display: block;
        text-decoration: none;
        color: inherit;
        background: #18181b;
        border: 1px solid #27272a;
        border-radius: 18px;
        overflow: hidden;
        transition: 0.22s ease;
    }

    .search-card:hover {
        transform: translateY(-4px);
        border-color: #3f3f46;
        box-shadow: 0 18px 40px rgba(0, 0, 0, 0.22);
    }

    .search-card:hover .search-card-body h3 {
        color: #c7d2fe;
    }

    .search-card-image {
        aspect-ratio: 16 / 9;
        background: #111;
        overflow: hidden;
    }

    .search-card-image img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
        background: #111;
    }

    .search-card-body {
        padding: 14px;
    }

    .search-card-body h3 {
        margin: 0 0 8px;
        font-size: 16px;
        line-height: 1.45;
        color: #fff;
        transition: 0.2s ease;
    }

    .search-card-body p {
        margin: 0;
        color: #b3b3b3;
        font-size: 13px;
    }

    .empty {
        background: #18181b;
        border: 1px solid #27272a;
        border-radius: 16px;
        padding: 18px;
        color: #b3b3b3;
        line-height: 1.7;
    }

    @media (max-width: 700px) {
        .search-form {
            grid-template-columns: 1fr;
        }

        .search-card-image {
            aspect-ratio: 16 / 10;
        }
    }
</style>

<div class="page-section">
    <div class="wrap search-layout">

        <div class="search-header">
            <h1 class="page-title">Search Wallpapers</h1>
            <p>
                Search wallpapers by title, category, tags, or description to quickly find desktop and mobile backgrounds that match your style.
            </p>
        </div>

        <div class="search-box-wrap">
            <form method="GET" action="/wallpaper-site/search.php" class="search-form">
                <input
                    type="text"
                    name="q"
                    class="search-input"
                    placeholder="Search anime, cars, AI, nature wallpapers..."
                    value="<?php echo htmlspecialchars($query); ?>">
                <button type="submit" class="search-btn">Search</button>
            </form>

            <div class="search-subtext">
                Use specific keywords like anime, AMOLED, car, nature, or aesthetic wallpaper for better results.
            </div>
        </div>

        <?php if (!empty($query) && $hasResults): ?>
            <div class="result-count">
                Showing results for "<strong><?php echo htmlspecialchars($query); ?></strong>"
            </div>

            <div class="search-grid">
                <?php while ($row = $results->fetch_assoc()): ?>
                    <a class="search-card" href="/wallpaper-site/wallpapers/<?php echo urlencode($row['slug']); ?>">
                        <div class="search-card-image">
                            <img
                                src="/wallpaper-site/<?php echo htmlspecialchars(ltrim(!empty($row['thumb_path']) ? $row['thumb_path'] : $row['image_path'], '/')); ?>"
                                alt="<?php echo htmlspecialchars(!empty($row['alt_text']) ? $row['alt_text'] : $row['title'] . ' wallpaper'); ?>"
                                loading="lazy"
                                decoding="async">
                        </div>

                        <div class="search-card-body">
                            <h3><?php echo htmlspecialchars($row['title']); ?></h3>
                            <p><?php echo htmlspecialchars($row['category_name']); ?></p>
                        </div>
                    </a>
                <?php endwhile; ?>
            </div>

        <?php elseif (!empty($query)): ?>
            <div class="empty">
                No wallpapers were found for "<?php echo htmlspecialchars($query); ?>". Try a different keyword, category name, or shorter search phrase.
            </div>
        <?php else: ?>
            <div class="empty">
                Enter a keyword to search wallpapers for desktop and mobile.
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include("includes/footer.php"); ?>