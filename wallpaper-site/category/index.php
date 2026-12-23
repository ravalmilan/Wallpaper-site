<?php
include("../includes/db.php");
include("../includes/config.php");

// SINGLE CATEGORY PAGE
if (isset($_GET['slug']) && trim($_GET['slug']) !== '') {
    $slug = trim($_GET['slug']);
    $type = isset($_GET['type']) ? trim($_GET['type']) : 'desktop';

    if (!in_array($type, ['desktop', 'mobile'], true)) {
        $type = 'desktop';
    }

    $stmt = $conn->prepare("SELECT * FROM categories WHERE slug = ? LIMIT 1");
    $stmt->bind_param("s", $slug);
    $stmt->execute();
    $categoryResult = $stmt->get_result();

    if (!$categoryResult || $categoryResult->num_rows === 0) {
        http_response_code(404);
        die("Category not found.");
    }

    $category = $categoryResult->fetch_assoc();

    $typeLabel = $type === 'mobile' ? 'Mobile' : 'Desktop';

    $pageTitle = $category['name'] . " " . $typeLabel . " Wallpapers";
    $pageDescription = !empty($category['description'])
        ? $category['description']
        : "Browse high-quality " . $category['name'] . " wallpapers for " . strtolower($typeLabel) . ".";

    include("../includes/header.php");

    $wallSql = "SELECT * FROM wallpapers WHERE category_id = ? AND status = 'published' AND device_type = ? ORDER BY featured DESC, id DESC";
    $wallStmt = $conn->prepare($wallSql);
    $wallStmt->bind_param("is", $category['id'], $type);
    $wallStmt->execute();
    $wallpapers = $wallStmt->get_result();
?>

    <style>
        .category-layout {
            max-width: 1240px;
        }

        .breadcrumbs {
            font-size: 14px;
            color: #9ca3af;
            margin-bottom: 16px;
        }

        .breadcrumbs a {
            color: #9ca3af;
            text-decoration: none;
            transition: 0.2s ease;
        }

        .breadcrumbs a:hover {
            color: #fff;
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 18px;
            color: #b3b3b3;
            text-decoration: none;
            font-size: 14px;
            transition: 0.2s ease;
        }

        .back-link:hover {
            color: #fff;
        }

        .category-header {
            margin-bottom: 30px;
        }

        .category-top-card {
            background: linear-gradient(180deg, #18181b 0%, #131316 100%);
            border: 1px solid #27272a;
            border-radius: 22px;
            padding: 24px;
            box-shadow: 0 10px 35px rgba(0, 0, 0, 0.18);
        }

        .category-title-row {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 18px;
            flex-wrap: wrap;
        }

        .page-title {
            margin: 0;
        }

        .category-badge {
            display: inline-block;
            padding: 8px 14px;
            border-radius: 999px;
            background: rgba(79, 70, 229, 0.14);
            border: 1px solid rgba(99, 102, 241, 0.28);
            color: #c7d2fe;
            font-size: 13px;
            font-weight: 600;
            white-space: nowrap;
        }

        .category-meta {
            margin-top: 12px;
            color: #a1a1aa;
            font-size: 15px;
            line-height: 1.8;
            max-width: 100%;
        }

        .category-intro {
            width: 100%;
            max-width: 100%;
            color: #d4d4d8;
            line-height: 1.9;
            font-size: 15px;
            background: linear-gradient(180deg, #101014 0%, #0d0d12 100%);
            border: 1px solid #232329;
            border-radius: 16px;
            padding: 20px 22px;
            margin-top: 18px;
            box-sizing: border-box;
        }

        .type-filter {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 22px;
        }

        .type-pill {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 11px 16px;
            border-radius: 999px;
            background: #1b1b20;
            border: 1px solid #2c2c33;
            color: #d4d4d8;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: 0.2s ease;
        }

        .type-pill:hover {
            background: #25252d;
            color: #fff;
            border-color: #3a3a44;
        }

        .type-pill.active {
            background: #4f46e5;
            border-color: #4f46e5;
            color: #fff;
            box-shadow: 0 8px 18px rgba(79, 70, 229, 0.28);
        }

        .results-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 18px;
            flex-wrap: wrap;
        }

        .results-title {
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
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 22px;
        }

        .wallpaper-card {
            display: block;
            text-decoration: none;
            color: inherit;
            background: linear-gradient(180deg, #18181b 0%, #141417 100%);
            border: 1px solid #27272a;
            border-radius: 20px;
            overflow: hidden;
            transition: transform 0.22s ease, border-color 0.22s ease, box-shadow 0.22s ease;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.14);
        }

        .wallpaper-card:hover {
            transform: translateY(-5px);
            border-color: #3f3f46;
            box-shadow: 0 18px 36px rgba(0, 0, 0, 0.24);
        }

        .wallpaper-card-image {
            background: #111;
            overflow: hidden;
            position: relative;
        }

        .wallpaper-card-image.desktop {
            aspect-ratio: 16 / 9;
        }

        .wallpaper-card-image.mobile {
            height: 420px;
        }

        .wallpaper-card-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
            background: #111;
            transition: transform 0.35s ease;
        }

        .wallpaper-card:hover .wallpaper-card-image img {
            transform: scale(1.04);
        }

        .wallpaper-card-body {
            padding: 16px;
        }

        .wallpaper-card-body h3 {
            margin: 0 0 8px;
            font-size: 17px;
            line-height: 1.45;
            color: #fff;
        }

        .wallpaper-card-body p {
            margin: 0;
            color: #b3b3b3;
            font-size: 13px;
            line-height: 1.6;
        }

        .wallpaper-grid.mobile-grid {
            grid-template-columns: repeat(auto-fit, minmax(220px, 260px));
            justify-content: start;
        }

        .wallpaper-card.mobile-card {
            max-width: 260px;
        }

        .wallpaper-card-image.mobile {
            height: 360px;
        }

        .meta-row {
            margin-top: 10px;
            color: #8f8f97;
            font-size: 12px;
        }

        .empty-state {
            background: linear-gradient(180deg, #18181b 0%, #141417 100%);
            border: 1px solid #27272a;
            border-radius: 18px;
            padding: 24px;
            color: #a1a1aa;
        }

        .category-box {
            display: block;
            text-decoration: none;
            color: inherit;
            background: linear-gradient(180deg, #18181b 0%, #141417 100%);
            border: 1px solid #27272a;
            border-radius: 18px;
            padding: 22px;
            transition: transform 0.22s ease, border-color 0.22s ease, box-shadow 0.22s ease;
            box-shadow: 0 10px 24px rgba(0, 0, 0, 0.12);
        }

        .category-box:hover {
            transform: translateY(-4px);
            border-color: #3f3f46;
            box-shadow: 0 16px 28px rgba(0, 0, 0, 0.2);
        }

        .category-box h2 {
            margin: 0 0 10px;
            font-size: 22px;
            color: #fff;
            line-height: 1.35;
        }

        .category-box p {
            margin: 0 0 14px;
            color: #b3b3b3;
            line-height: 1.75;
            font-size: 14px;
        }

        .category-box .count {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 999px;
            background: #232329;
            color: #cfcfd4;
            font-size: 12px;
        }

        .categories-layout {
            max-width: 1200px;
        }

        .categories-intro {
            max-width: 860px;
            color: #cfcfcf;
            line-height: 1.85;
            font-size: 15px;
            margin-bottom: 26px;
        }

        .categories-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 20px;
        }

        @media (max-width: 768px) {
            .category-top-card {
                padding: 18px;
            }

            .wallpaper-grid {
                grid-template-columns: 1fr;
            }

            .wallpaper-card-image.mobile {
                height: 340px;
            }

            .results-title {
                font-size: 18px;
            }
        }
    </style>

    <div class="page-section">
        <div class="wrap category-layout">

            <div class="breadcrumbs">
                <a href="<?php echo BASE_URL; ?>">Home</a> /
                <a href="<?php echo BASE_URL; ?>category/">Categories</a> /
                <span><?php echo htmlspecialchars($category['name']); ?></span>
            </div>

            <a class="back-link" href="<?php echo BASE_URL; ?>category/">← Back to Categories</a>

            <div class="category-header">
                <div class="category-top-card">
                    <div class="category-title-row">
                        <h1 class="page-title"><?php echo htmlspecialchars($category['name']); ?> Wallpapers</h1>
                        <span class="category-badge"><?php echo htmlspecialchars($typeLabel); ?> Collection</span>
                    </div>

                    <div class="category-meta">
                        <?php if ($type === 'desktop'): ?>
                            Explore premium <?php echo htmlspecialchars($category['name']); ?> wallpapers for desktop, laptop, and PC screens.
                        <?php else: ?>
                            Explore premium <?php echo htmlspecialchars($category['name']); ?> wallpapers for mobile and smartphone screens.
                        <?php endif; ?>
                    </div>

                    <?php if (!empty($category['description'])): ?>
                        <div class="category-intro">
                            <?php echo nl2br(htmlspecialchars($category['description'])); ?>
                        </div>
                    <?php endif; ?>

                    <div class="type-filter">
                        <a class="type-pill <?php echo $type === 'desktop' ? 'active' : ''; ?>"
                            href="<?php echo BASE_URL; ?>category/?slug=<?php echo urlencode($category['slug']); ?>&type=desktop">Desktop</a>

                        <a class="type-pill <?php echo $type === 'mobile' ? 'active' : ''; ?>"
                            href="<?php echo BASE_URL; ?>category/?slug=<?php echo urlencode($category['slug']); ?>&type=mobile">Mobile</a>
                    </div>
                </div>
            </div>

            <div class="results-head">
                <h2 class="results-title"><?php echo htmlspecialchars($typeLabel); ?> Wallpapers</h2>
                <div class="results-count"><?php echo $wallpapers ? (int)$wallpapers->num_rows : 0; ?> wallpapers found</div>
            </div>

            <?php if ($wallpapers && $wallpapers->num_rows > 0): ?>
                <?php if ($wallpapers && $wallpapers->num_rows > 0): ?>
                    <div class="wallpaper-grid <?php echo $type === 'mobile' ? 'mobile-grid' : ''; ?>">
                        <?php while ($row = $wallpapers->fetch_assoc()): ?>
                            <?php $deviceType = !empty($row['device_type']) ? $row['device_type'] : 'desktop'; ?>
                            <a class="wallpaper-card <?php echo $deviceType === 'mobile' ? 'mobile-card' : ''; ?>" href="<?php echo BASE_URL; ?>wallpapers/<?php echo urlencode($row['slug']); ?>">
                                <div class="wallpaper-card-image <?php echo $deviceType === 'mobile' ? 'mobile' : 'desktop'; ?>">
                                    <img
                                        src="<?php echo BASE_URL . htmlspecialchars(ltrim($row['image_path'], '/')); ?>"
                                        alt="<?php echo htmlspecialchars(!empty($row['alt_text']) ? $row['alt_text'] : $row['title'] . ' wallpaper'); ?>"
                                        loading="lazy">
                                </div>
                                <div class="wallpaper-card-body">
                                    <h3><?php echo htmlspecialchars($row['title']); ?></h3>
                                    <p><?php echo htmlspecialchars($category['name']); ?></p>
                                    <div class="meta-row">
                                        <?php echo ucfirst($deviceType); ?> • <?php echo (int)$row['downloads']; ?> downloads
                                    </div>
                                </div>
                            </a>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">No wallpapers found in this category for the selected type.</div>
                <?php endif; ?>
            <?php else: ?>
                <div class="empty-state">No wallpapers found in this category for the selected type.</div>
            <?php endif; ?>
        </div>
    </div>

<?php
    include("../includes/footer.php");
    exit;
}

// ALL CATEGORIES PAGE
$pageTitle = "Wallpaper Categories";
$pageDescription = "Browse all wallpaper categories including anime, AI, cars, nature, AMOLED, and more.";
include("../includes/header.php");

$categoryList = $conn->query("SELECT categories.id, categories.name, categories.slug, categories.description, COUNT(wallpapers.id) AS total_wallpapers
                              FROM categories
                              LEFT JOIN wallpapers 
                                ON wallpapers.category_id = categories.id 
                                AND wallpapers.status = 'published'
                              GROUP BY categories.id, categories.name, categories.slug, categories.description
                              HAVING total_wallpapers > 0
                              ORDER BY total_wallpapers DESC, categories.name ASC");
?>

<style>
    .categories-layout {
        max-width: 1200px;
    }

    .category-intro {
        width: 100%;
        max-width: 100%;
        color: #d4d4d8;
        line-height: 1.9;
        font-size: 15px;
        background: linear-gradient(180deg, #101014 0%, #0d0d12 100%);
        border: 1px solid #232329;
        border-radius: 16px;
        padding: 20px 22px;
        margin-top: 18px;
        box-sizing: border-box;
    }

    .categories-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
        gap: 20px;
    }

    .category-box {
        display: block;
        text-decoration: none;
        color: inherit;
        background: linear-gradient(180deg, #18181b 0%, #141417 100%);
        border: 1px solid #27272a;
        border-radius: 18px;
        padding: 22px;
        transition: transform 0.22s ease, border-color 0.22s ease, box-shadow 0.22s ease;
        box-shadow: 0 10px 24px rgba(0, 0, 0, 0.12);
    }

    .category-box:hover {
        transform: translateY(-4px);
        border-color: #3f3f46;
        box-shadow: 0 16px 28px rgba(0, 0, 0, 0.2);
    }

    .category-box h2 {
        margin: 0 0 10px;
        font-size: 22px;
        color: #fff;
        line-height: 1.35;
    }

    .category-box p {
        margin: 0 0 14px;
        color: #b3b3b3;
        line-height: 1.75;
        font-size: 14px;
    }

    .category-box .count {
        display: inline-block;
        padding: 6px 10px;
        border-radius: 999px;
        background: #232329;
        color: #cfcfd4;
        font-size: 12px;
    }
</style>

<div class="page-section">
    <div class="wrap categories-layout">
        <h1 class="page-title">Wallpaper Categories</h1>

        <div class="categories-intro">
            Explore wallpapers by category and discover high-quality backgrounds for mobile and desktop.
            Browse anime, AI art, cars, nature, AMOLED wallpapers, and more.
        </div>

        <?php if ($categoryList && $categoryList->num_rows > 0): ?>
            <div class="categories-grid">
                <?php while ($cat = $categoryList->fetch_assoc()): ?>
                    <a class="category-box" href="<?php echo BASE_URL; ?>category/?slug=<?php echo urlencode($cat['slug']); ?>&type=desktop">
                        <h2><?php echo htmlspecialchars($cat['name']); ?></h2>

                        <p>
                            <?php
                            echo !empty($cat['description'])
                                ? htmlspecialchars(mb_strimwidth($cat['description'], 0, 140, '...'))
                                : "Browse " . htmlspecialchars($cat['name']) . " wallpapers for desktop and mobile devices.";
                            ?>
                        </p>

                        <span class="count"><?php echo (int)$cat['total_wallpapers']; ?> wallpapers</span>
                    </a>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">No categories available right now.</div>
        <?php endif; ?>
    </div>
</div>

<?php include("../includes/footer.php"); ?>