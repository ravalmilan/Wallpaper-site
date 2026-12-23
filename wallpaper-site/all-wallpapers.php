<?php
include("includes/db.php");
include("includes/config.php");

$pageTitle = "Desktop Wallpapers - Free HD & 4K Wallpapers for PC";
$pageDescription = "Browse free HD and 4K desktop wallpapers for PC and laptop. Explore anime, cars, nature, AMOLED, AI art, and more.";
include("includes/header.php");

// Pagination
$limit = 16;
$page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
$page = max($page, 1);
$offset = ($page - 1) * $limit;

// Filters
$search = isset($_GET['q']) ? trim($_GET['q']) : '';
$category = isset($_GET['category']) ? trim($_GET['category']) : '';
$sort = isset($_GET['sort']) ? trim($_GET['sort']) : 'latest';

// Categories for filter dropdown
$categories = $conn->query("SELECT id, name, slug FROM categories ORDER BY name ASC");

// Build WHERE clause
$where = "WHERE wallpapers.status = 'published' AND wallpapers.device_type = 'desktop'";
$params = [];
$types = "";

if ($search !== '') {
    $where .= " AND (wallpapers.title LIKE ? OR wallpapers.tags LIKE ? OR wallpapers.alt_text LIKE ?)";
    $searchTerm = "%" . $search . "%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $types .= "sss";
}

if ($category !== '') {
    $where .= " AND categories.slug = ?";
    $params[] = $category;
    $types .= "s";
}

// Sort options
$orderBy = "ORDER BY wallpapers.id DESC";
if ($sort === 'views') {
    $orderBy = "ORDER BY wallpapers.views DESC, wallpapers.id DESC";
} elseif ($sort === 'downloads') {
    $orderBy = "ORDER BY wallpapers.downloads DESC, wallpapers.id DESC";
}

// Total count query
$countSql = "SELECT COUNT(*) as total
             FROM wallpapers
             JOIN categories ON wallpapers.category_id = categories.id
             $where";

$countStmt = $conn->prepare($countSql);
if (!empty($params)) {
    $countStmt->bind_param($types, ...$params);
}
$countStmt->execute();
$totalResult = $countStmt->get_result();
$totalRow = $totalResult->fetch_assoc();
$totalWallpapers = (int) ($totalRow['total'] ?? 0);
$totalPages = max(1, (int) ceil($totalWallpapers / $limit));
$countStmt->close();

// Main query
$sql = "SELECT 
            wallpapers.id,
            wallpapers.title,
            wallpapers.slug,
            wallpapers.image_path,
            wallpapers.thumb_path,
            wallpapers.alt_text,
            wallpapers.downloads,
            wallpapers.views,
            wallpapers.device_type,
            categories.name AS category_name,
            categories.slug AS category_slug
        FROM wallpapers
        JOIN categories ON wallpapers.category_id = categories.id
        $where
        $orderBy
        LIMIT ? OFFSET ?";

$stmt = $conn->prepare($sql);

$bindTypes = $types . "ii";
$bindParams = $params;
$bindParams[] = $limit;
$bindParams[] = $offset;

$stmt->bind_param($bindTypes, ...$bindParams);
$stmt->execute();
$result = $stmt->get_result();
?>

<style>
    .page-header {
        padding: 40px 0 10px;
    }

    .page-header h1 {
        margin: 0 0 10px;
        color: #fff;
    }

    .page-header p {
        color: #aaa;
        margin: 0;
        line-height: 1.7;
        max-width: 760px;
    }

    .filter-bar {
        display: flex;
        flex-wrap: wrap;
        gap: 14px;
        align-items: end;
        margin: 24px 0 28px;
        padding: 18px;
        background: #18181b;
        border: 1px solid #27272a;
        border-radius: 16px;
    }

    .filter-group {
        min-width: 200px;
        flex: 1;
    }

    .filter-group label {
        display: block;
        font-size: 13px;
        color: #a1a1aa;
        margin-bottom: 8px;
    }

    .filter-group input,
    .filter-group select {
        width: 100%;
        padding: 11px 14px;
        border-radius: 12px;
        border: 1px solid #2f2f35;
        background: #111114;
        color: #fff;
        outline: none;
    }

    .filter-group input::placeholder {
        color: #8f8f97;
    }

    .filter-actions {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
    }

    .filter-btn,
    .reset-btn {
        display: inline-block;
        padding: 11px 16px;
        border-radius: 12px;
        text-decoration: none;
        font-size: 14px;
        border: none;
        cursor: pointer;
    }

    .filter-btn {
        background: #4f46e5;
        color: #fff;
    }

    .filter-btn:hover {
        background: #4338ca;
    }

    .reset-btn {
        background: #232329;
        color: #fff;
    }

    .reset-btn:hover {
        background: #2e2e35;
    }

    .results-line {
        color: #9ca3af;
        font-size: 14px;
        margin-bottom: 18px;
    }

    .wallpaper-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
        gap: 20px;
    }

    .wallpaper-card {
        display: block;
        background: #18181b;
        border: 1px solid #27272a;
        border-radius: 16px;
        overflow: hidden;
        text-decoration: none;
        color: #fff;
        transition: 0.22s ease;
    }

    .wallpaper-card:hover {
        transform: translateY(-4px);
        border-color: #3f3f46;
        box-shadow: 0 18px 40px rgba(0, 0, 0, 0.22);
    }

    .wallpaper-card:hover .wallpaper-card-body h3 {
        color: #c7d2fe;
    }

    .wallpaper-card-image {
        aspect-ratio: 16 / 9;
        background: #111;
        overflow: hidden;
    }

    .wallpaper-card-image img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
        background: #111;
    }

    .wallpaper-card-body {
        padding: 12px;
    }

    .wallpaper-card-body h3 {
        margin: 0 0 8px;
        font-size: 16px;
        line-height: 1.45;
        color: #fff;
        transition: 0.2s ease;
    }

    .wallpaper-card-body p {
        margin: 0;
        color: #b3b3b3;
        font-size: 13px;
    }

    .meta-row {
        margin-top: 8px;
        font-size: 12px;
        color: #999;
    }

    .pagination {
        display: flex;
        gap: 8px;
        margin-top: 30px;
        flex-wrap: wrap;
    }

    .page-btn {
        padding: 8px 14px;
        background: #232329;
        color: #fff;
        text-decoration: none;
        border-radius: 8px;
        transition: 0.2s ease;
    }

    .page-btn:hover {
        background: #2e2e35;
    }

    .page-btn.active {
        background: #4f46e5;
    }

    .empty {
        background: #18181b;
        border: 1px solid #27272a;
        border-radius: 16px;
        padding: 18px;
        color: #b3b3b3;
        line-height: 1.7;
    }

    @media (max-width: 768px) {
        .wallpaper-card-image {
            aspect-ratio: 16 / 10;
        }

        .filter-bar {
            flex-direction: column;
            align-items: stretch;
        }

        .filter-group {
            min-width: 100%;
        }
    }
</style>

<div class="page-section">
    <div class="wrap">

        <div class="page-header">
            <h1>Desktop Wallpapers</h1>
            <p>
                Browse free HD and 4K desktop wallpapers for PC and laptop. Use the search, category filter,
                and sorting options to quickly find the wallpapers that match your style.
            </p>
        </div>

        <form method="GET" class="filter-bar">
            <div class="filter-group">
                <label>Search Wallpapers</label>
                <input
                    type="text"
                    name="q"
                    value="<?php echo htmlspecialchars($search); ?>"
                    placeholder="Search desktop wallpapers...">
            </div>

            <div class="filter-group">
                <label>Category</label>
                <select name="category">
                    <option value="">All Categories</option>
                    <?php if ($categories && $categories->num_rows > 0): ?>
                        <?php while ($cat = $categories->fetch_assoc()): ?>
                            <option value="<?php echo htmlspecialchars($cat['slug']); ?>" <?php echo $category === $cat['slug'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['name']); ?>
                            </option>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </select>
            </div>

            <div class="filter-group">
                <label>Sort By</label>
                <select name="sort">
                    <option value="latest" <?php echo $sort === 'latest' ? 'selected' : ''; ?>>Latest</option>
                    <option value="views" <?php echo $sort === 'views' ? 'selected' : ''; ?>>Most Viewed</option>
                    <option value="downloads" <?php echo $sort === 'downloads' ? 'selected' : ''; ?>>Most Downloaded</option>
                </select>
            </div>

            <div class="filter-actions">
                <button type="submit" class="filter-btn">Apply Filters</button>
                <a class="reset-btn" href="<?php echo BASE_URL; ?>all-wallpapers.php">Reset</a>
            </div>
        </form>

        <div class="results-line">
            <?php if ($totalWallpapers > 0): ?>
                Showing <?php echo $totalWallpapers; ?> desktop wallpapers
            <?php else: ?>
                No desktop wallpapers matched your current filters
            <?php endif; ?>
        </div>

        <?php if ($result && $result->num_rows > 0): ?>
            <div class="wallpaper-grid">
                <?php while ($row = $result->fetch_assoc()): ?>
                    <a class="wallpaper-card" href="<?php echo BASE_URL; ?>wallpapers/<?php echo rawurlencode($row['slug']); ?>">
                        <div class="wallpaper-card-image">
                            <img
                                src="<?php echo BASE_URL . htmlspecialchars(ltrim(!empty($row['thumb_path']) ? $row['thumb_path'] : $row['image_path'], '/')); ?>"
                                alt="<?php echo htmlspecialchars(!empty($row['alt_text']) ? $row['alt_text'] : $row['title'] . ' desktop wallpaper'); ?>"
                                loading="lazy"
                                decoding="async">
                        </div>

                        <div class="wallpaper-card-body">
                            <h3><?php echo htmlspecialchars($row['title']); ?></h3>
                            <p><?php echo htmlspecialchars($row['category_name']); ?></p>
                            <div class="meta-row">
                                <?php echo (int)$row['views']; ?> views • <?php echo (int)$row['downloads']; ?> downloads
                            </div>
                        </div>
                    </a>
                <?php endwhile; ?>
            </div>

            <?php if ($totalPages > 1): ?>
                <div class="pagination">
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <?php
                        $query = http_build_query([
                            'q' => $search,
                            'category' => $category,
                            'sort' => $sort,
                            'page' => $i
                        ]);
                        ?>
                        <a class="page-btn <?php echo $i == $page ? 'active' : ''; ?>"
                           href="?<?php echo $query; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor; ?>
                </div>
            <?php endif; ?>

        <?php else: ?>
            <div class="empty">
                No desktop wallpapers were found for the selected filters. Try a different keyword, category, or sorting option.
            </div>
        <?php endif; ?>

    </div>
</div>

<?php
$stmt->close();
include("includes/footer.php");
?>