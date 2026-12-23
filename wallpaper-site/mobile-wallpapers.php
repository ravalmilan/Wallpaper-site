<?php
include("includes/db.php");
include("includes/config.php");

$pageTitle = "Mobile Wallpapers - Free HD & 4K Wallpapers for Phone";
$pageDescription = "Download free HD and 4K mobile wallpapers for Android and iPhone. Explore AMOLED, anime, nature, cars, AI art, and more.";

// Filters
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$categorySlug = isset($_GET['category']) ? trim($_GET['category']) : '';
$sort = isset($_GET['sort']) ? trim($_GET['sort']) : 'latest';

$allowedSorts = ['latest', 'popular', 'downloads', 'views', 'title'];
if (!in_array($sort, $allowedSorts, true)) {
    $sort = 'latest';
}

include("includes/header.php");

// Pagination
$limit = 16;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$page = max($page, 1);
$offset = ($page - 1) * $limit;

// Fetch categories for filter dropdown
$categoryList = $conn->query("
    SELECT categories.name, categories.slug
    FROM categories
    INNER JOIN wallpapers ON wallpapers.category_id = categories.id
    WHERE wallpapers.status = 'published' AND wallpapers.device_type = 'mobile'
    GROUP BY categories.id, categories.name, categories.slug
    ORDER BY categories.name ASC
");

// Build WHERE clause
$where = " WHERE wallpapers.status = 'published' AND wallpapers.device_type = 'mobile' ";
$params = [];
$types = '';

if ($search !== '') {
    $where .= " AND (wallpapers.title LIKE ? OR wallpapers.alt_text LIKE ? OR categories.name LIKE ?) ";
    $searchLike = '%' . $search . '%';
    $params[] = $searchLike;
    $params[] = $searchLike;
    $params[] = $searchLike;
    $types .= 'sss';
}

if ($categorySlug !== '') {
    $where .= " AND categories.slug = ? ";
    $params[] = $categorySlug;
    $types .= 's';
}

// Sort
$orderBy = " ORDER BY wallpapers.id DESC ";
if ($sort === 'popular') {
    $orderBy = " ORDER BY wallpapers.views DESC, wallpapers.id DESC ";
} elseif ($sort === 'downloads') {
    $orderBy = " ORDER BY wallpapers.downloads DESC, wallpapers.id DESC ";
} elseif ($sort === 'views') {
    $orderBy = " ORDER BY wallpapers.views DESC, wallpapers.id DESC ";
} elseif ($sort === 'title') {
    $orderBy = " ORDER BY wallpapers.title ASC ";
}

// Total count query
$countSql = "
    SELECT COUNT(*) as total
    FROM wallpapers
    JOIN categories ON wallpapers.category_id = categories.id
    $where
";

$countStmt = $conn->prepare($countSql);
if (!empty($params)) {
    $countStmt->bind_param($types, ...$params);
}
$countStmt->execute();
$countResult = $countStmt->get_result();
$totalRow = $countResult->fetch_assoc();
$totalWallpapers = (int)($totalRow['total'] ?? 0);
$totalPages = max(1, (int)ceil($totalWallpapers / $limit));

// Main query
$sql = "
    SELECT 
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
    LIMIT ? OFFSET ?
";

$stmt = $conn->prepare($sql);

$mainParams = $params;
$mainTypes = $types . 'ii';
$mainParams[] = $limit;
$mainParams[] = $offset;

$stmt->bind_param($mainTypes, ...$mainParams);
$stmt->execute();
$result = $stmt->get_result();

// Query string helper for pagination
function buildPageUrl($pageNum)
{
    $params = $_GET;
    $params['page'] = $pageNum;
    return '?' . http_build_query($params);
}
?>

<style>
    .page-header {
        padding: 40px 0 14px;
    }

    .page-header h1 {
        margin: 0 0 10px;
        color: #fff;
        font-size: clamp(28px, 4vw, 42px);
    }

    .page-header p {
        color: #aaa;
        margin: 0;
        line-height: 1.7;
        max-width: 760px;
    }

    .filter-bar {
        margin: 24px 0 28px;
        background: linear-gradient(180deg, #18181b 0%, #141417 100%);
        border: 1px solid #27272a;
        border-radius: 20px;
        padding: 18px;
        display: grid;
        grid-template-columns: 1.4fr 1fr 1fr auto;
        gap: 14px;
        align-items: end;
    }

    .filter-group label {
        display: block;
        margin-bottom: 8px;
        color: #cfcfcf;
        font-size: 13px;
        font-weight: 600;
    }

    .filter-input,
    .filter-select {
        width: 100%;
        background: #111114;
        border: 1px solid #2a2a31;
        color: #fff;
        padding: 12px 14px;
        border-radius: 12px;
        font-size: 14px;
        outline: none;
    }

    .filter-input:focus,
    .filter-select:focus {
        border-color: #4f46e5;
    }

    .filter-actions {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
    }

    .filter-btn,
    .reset-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 12px 16px;
        border-radius: 12px;
        text-decoration: none;
        font-size: 14px;
        font-weight: 600;
        border: none;
        cursor: pointer;
        transition: 0.2s ease;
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
        background: #2e2e36;
    }

    .results-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 18px;
        flex-wrap: wrap;
    }

    .results-row h2 {
        margin: 0;
        color: #fff;
        font-size: 20px;
    }

    .results-count {
        color: #9ca3af;
        font-size: 14px;
    }

    .wallpaper-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(180px, 220px));
        gap: 20px;
    }

    .wallpaper-card {
        display: block;
        width: 100%;
        max-width: 220px;
        background: linear-gradient(180deg, #18181b 0%, #141417 100%);
        border: 1px solid #27272a;
        border-radius: 18px;
        overflow: hidden;
        text-decoration: none;
        color: #fff;
        transition: transform 0.22s ease, border-color 0.22s ease, box-shadow 0.22s ease;
        box-shadow: 0 10px 24px rgba(0, 0, 0, 0.12);
    }

    .wallpaper-card:hover {
        transform: translateY(-4px);
        border-color: #3f3f46;
        box-shadow: 0 16px 30px rgba(0, 0, 0, 0.2);
    }

    .wallpaper-card-image {
        aspect-ratio: 9 / 16;
        background: #111;
        overflow: hidden;
    }

    .wallpaper-card-image img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
        transition: transform 0.35s ease;
    }

    .wallpaper-card:hover .wallpaper-card-image img {
        transform: scale(1.04);
    }

    .wallpaper-card-body {
        padding: 12px;
    }

    .wallpaper-card-body h3 {
        margin: 0 0 8px;
        font-size: 15px;
        line-height: 1.5;
        color: #fff;
    }

    .wallpaper-card-body p {
        margin: 0;
        font-size: 13px;
        color: #aaa;
    }

    .meta-row {
        margin-top: 8px;
        font-size: 12px;
        color: #888;
        line-height: 1.5;
    }

    .pagination {
        display: flex;
        gap: 8px;
        margin-top: 34px;
        flex-wrap: wrap;
        justify-content: center;
    }

    .page-btn {
        padding: 9px 14px;
        background: #232329;
        color: #fff;
        text-decoration: none;
        border-radius: 10px;
        transition: 0.2s ease;
    }

    .page-btn:hover {
        background: #2d2d35;
    }

    .page-btn.active {
        background: #4f46e5;
    }

    .empty {
        background: linear-gradient(180deg, #18181b 0%, #141417 100%);
        border: 1px solid #27272a;
        border-radius: 16px;
        padding: 18px;
        color: #b3b3b3;
        line-height: 1.7;
    }

    @media (max-width: 900px) {
        .filter-bar {
            grid-template-columns: 1fr 1fr;
        }
    }

    @media (max-width: 768px) {
        .wallpaper-grid {
            grid-template-columns: repeat(auto-fit, minmax(160px, 190px));
            justify-content: center;
        }

        .wallpaper-card {
            max-width: 190px;
        }

        .filter-bar {
            grid-template-columns: 1fr;
        }

        .filter-actions {
            width: 100%;
        }

        .filter-btn,
        .reset-btn {
            flex: 1;
        }
    }
</style>

<div class="page-section">
    <div class="wrap">

        <div class="page-header">
            <h1>Mobile Wallpapers</h1>
            <p>
                Browse free HD and 4K mobile wallpapers for Android and iPhone. Use filters to explore anime,
                AMOLED, nature, cars, AI art, and other styles that look great on phone screens.
            </p>
        </div>

        <form class="filter-bar" method="GET" action="">
            <div class="filter-group">
                <label for="search">Search Wallpapers</label>
                <input
                    class="filter-input"
                    type="text"
                    id="search"
                    name="search"
                    placeholder="Search mobile wallpapers..."
                    value="<?php echo htmlspecialchars($search); ?>">
            </div>

            <div class="filter-group">
                <label for="category">Category</label>
                <select class="filter-select" name="category" id="category">
                    <option value="">All Categories</option>
                    <?php if ($categoryList && $categoryList->num_rows > 0): ?>
                        <?php while ($cat = $categoryList->fetch_assoc()): ?>
                            <option value="<?php echo htmlspecialchars($cat['slug']); ?>" <?php echo $categorySlug === $cat['slug'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['name']); ?>
                            </option>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </select>
            </div>

            <div class="filter-group">
                <label for="sort">Sort By</label>
                <select class="filter-select" name="sort" id="sort">
                    <option value="latest" <?php echo $sort === 'latest' ? 'selected' : ''; ?>>Latest</option>
                    <option value="popular" <?php echo $sort === 'popular' ? 'selected' : ''; ?>>Most Popular</option>
                    <option value="downloads" <?php echo $sort === 'downloads' ? 'selected' : ''; ?>>Most Downloaded</option>
                    <option value="views" <?php echo $sort === 'views' ? 'selected' : ''; ?>>Most Viewed</option>
                    <option value="title" <?php echo $sort === 'title' ? 'selected' : ''; ?>>Title A–Z</option>
                </select>
            </div>

            <div class="filter-actions">
                <button type="submit" class="filter-btn">Apply Filters</button>
                <a class="reset-btn" href="<?php echo BASE_URL; ?>mobile-wallpapers.php">Reset</a>
            </div>
        </form>

        <div class="results-row">
            <h2>Browse Wallpapers</h2>
            <div class="results-count">
                <?php if ($totalWallpapers > 0): ?>
                    Showing <?php echo $totalWallpapers; ?> mobile wallpapers
                <?php else: ?>
                    No mobile wallpapers matched your current filters
                <?php endif; ?>
            </div>
        </div>

        <?php if ($result && $result->num_rows > 0): ?>
            <div class="wallpaper-grid">
                <?php while ($row = $result->fetch_assoc()): ?>
                    <a class="wallpaper-card" href="<?php echo BASE_URL; ?>wallpapers/<?php echo rawurlencode($row['slug']); ?>">
                        <div class="wallpaper-card-image">
                            <img
                                src="<?php echo BASE_URL . htmlspecialchars(ltrim(!empty($row['thumb_path']) ? $row['thumb_path'] : $row['image_path'], '/')); ?>"
                                alt="<?php echo htmlspecialchars(!empty($row['alt_text']) ? $row['alt_text'] : $row['title'] . ' mobile wallpaper'); ?>"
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
                    <?php if ($page > 1): ?>
                        <a class="page-btn" href="<?php echo buildPageUrl($page - 1); ?>">Prev</a>
                    <?php endif; ?>

                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <a class="page-btn <?php echo $i == $page ? 'active' : ''; ?>" href="<?php echo buildPageUrl($i); ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor; ?>

                    <?php if ($page < $totalPages): ?>
                        <a class="page-btn" href="<?php echo buildPageUrl($page + 1); ?>">Next</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

        <?php else: ?>
            <div class="empty">
                No mobile wallpapers were found for the selected filters. Try a different keyword, category, or sorting option.
            </div>
        <?php endif; ?>

    </div>
</div>

<?php include("includes/footer.php"); ?>