<?php
include("../includes/db.php");

if (!isset($_GET['slug']) || trim($_GET['slug']) === '') {
    http_response_code(404);
    die("Wallpaper not found.");
}

$slug = trim($_GET['slug']);

// Main wallpaper fetch
$stmt = $conn->prepare("SELECT wallpapers.*, categories.name AS category_name, categories.slug AS category_slug
                        FROM wallpapers
                        JOIN categories ON wallpapers.category_id = categories.id
                        WHERE wallpapers.slug = ? AND wallpapers.status = 'published'
                        LIMIT 1");
$stmt->bind_param("s", $slug);
$stmt->execute();
$result = $stmt->get_result();

if (!$result || $result->num_rows === 0) {
    http_response_code(404);
    die("Wallpaper not found.");
}

$wallpaper = $result->fetch_assoc();

// Device type
$deviceType = !empty($wallpaper['device_type']) ? $wallpaper['device_type'] : 'desktop';

// View count update
$viewStmt = $conn->prepare("UPDATE wallpapers SET views = views + 1 WHERE id = ?");
$viewStmt->bind_param("i", $wallpaper['id']);
$viewStmt->execute();

$wallpaper['views']++;

// Related wallpapers (same category + same device type)
$relatedStmt = $conn->prepare("SELECT wallpapers.*, categories.name AS category_name
                               FROM wallpapers
                               JOIN categories ON wallpapers.category_id = categories.id
                               WHERE wallpapers.category_id = ?
                               AND wallpapers.id != ?
                               AND wallpapers.status = 'published'
                               AND wallpapers.device_type = ?
                               ORDER BY wallpapers.featured DESC, wallpapers.views DESC, wallpapers.id DESC
                               LIMIT 6");

$relatedStmt->bind_param("iis", $wallpaper['category_id'], $wallpaper['id'], $deviceType);
$relatedStmt->execute();
$relatedResult = $relatedStmt->get_result();

// SEO
$pageTitle = !empty($wallpaper['meta_title'])
    ? $wallpaper['meta_title']
    : $wallpaper['title'] . " HD Wallpaper";

$pageDescription = !empty($wallpaper['meta_description'])
    ? $wallpaper['meta_description']
    : (!empty($wallpaper['short_desc'])
        ? $wallpaper['short_desc']
        : "Download " . $wallpaper['title'] . " wallpaper in high quality.");

include("../includes/header.php");
?>

<style>
    .wallpaper-layout {
        max-width: 1120px;
    }

    .breadcrumbs {
        font-size: 14px;
        color: #9ca3af;
        margin-bottom: 18px;
    }

    .breadcrumbs a {
        color: #9ca3af;
        text-decoration: none;
    }

    .breadcrumbs a:hover {
        color: #fff;
    }

    .detail-grid {
        display: grid;
        grid-template-columns: 1.7fr 0.9fr;
        gap: 28px;
        align-items: start;
    }

    .detail-main,
    .detail-sidebar {
        background: #151515;
        border: 1px solid #27272a;
        border-radius: 20px;
        padding: 24px;
    }

    .detail-sidebar {
        position: sticky;
        top: 20px;
    }

    .featured-badge {
        display: inline-block;
        margin-bottom: 14px;
        background: #312e81;
        color: #c7d2fe;
        padding: 6px 10px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 600;
    }

    .wallpaper-title {
        margin: 0 0 12px;
        font-size: clamp(26px, 4vw, 38px);
        line-height: 1.2;
        color: #fff;
    }

    .meta-line {
        color: #b3b3b3;
        margin-bottom: 10px;
        line-height: 1.7;
        font-size: 14px;
    }

    .meta-line a {
        color: #ddd;
        text-decoration: none;
    }

    .meta-line a:hover {
        color: #fff;
    }

    .wallpaper-main-image {
        width: 100%;
        border-radius: 16px;
        display: block;
        margin: 20px 0;
        object-fit: cover;
        background: #111;
    }

    .wallpaper-main-image.desktop {
        aspect-ratio: 16 / 9;
    }

    .wallpaper-main-image.mobile {
        aspect-ratio: 9 / 16;
        max-width: 380px;
        margin: 20px auto;
    }

    .download-btn {
        display: inline-block;
        margin: 6px 0 18px;
        padding: 13px 20px;
        background: #4f46e5;
        color: #fff;
        border-radius: 12px;
        text-decoration: none;
        font-weight: 600;
        transition: 0.2s ease;
    }

    .download-btn:hover {
        background: #4338ca;
        transform: translateY(-1px);
    }

    .download-note {
        color: #8f8f97;
        font-size: 13px;
        line-height: 1.7;
        margin-bottom: 18px;
    }

    .detail-desc {
        color: #ddd;
        line-height: 1.9;
        font-size: 15px;
    }

    .detail-desc p {
        margin: 0 0 14px;
    }

    .sidebar-title {
        margin: 0 0 18px;
        font-size: 22px;
        color: #fff;
    }

    .info-list {
        display: grid;
        gap: 12px;
    }

    .info-item {
        background: #1c1c1c;
        border: 1px solid #2a2a2a;
        padding: 13px 14px;
        border-radius: 12px;
        color: #d4d4d8;
        line-height: 1.6;
        font-size: 14px;
    }

    .info-item strong {
        color: #fff;
    }

    .sidebar-note {
        margin-top: 18px;
        color: #a1a1aa;
        font-size: 13px;
        line-height: 1.7;
    }

    .related-section {
        margin-top: 40px;
    }

    .related-section h2 {
        margin: 0 0 10px;
        color: #fff;
    }

    .related-subtext {
        color: #9ca3af;
        margin: 0 0 20px;
        line-height: 1.7;
        font-size: 14px;
    }

    .related-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(180px, 220px));
        gap: 18px;
    }

    .related-link {
        display: block;
        text-decoration: none;
        color: inherit;
    }

    .related-card {
        background: #18181b;
        border: 1px solid #27272a;
        border-radius: 16px;
        overflow: hidden;
        transition: 0.22s ease;
    }

    .related-card:hover {
        transform: translateY(-4px);
        border-color: #3f3f46;
        box-shadow: 0 18px 40px rgba(0, 0, 0, 0.2);
    }

    .card-image.desktop {
        aspect-ratio: 16 / 9;
        background: #111;
        overflow: hidden;
    }

    .card-image.mobile {
        aspect-ratio: 9 / 16;
        background: #111;
        overflow: hidden;
        max-height: 260px;
    }

    .related-card img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }

    .card-content {
        padding: 12px;
    }

    .card-content h3 {
        margin: 0 0 8px;
        font-size: 15px;
        line-height: 1.45;
        color: #fff;
    }

    .card-content p {
        margin: 0;
        color: #aaa;
        font-size: 13px;
    }

    @media (max-width: 900px) {
        .detail-grid {
            grid-template-columns: 1fr;
        }

        .detail-sidebar {
            position: static;
        }
    }
</style>

<div class="page-section">
    <div class="wrap wallpaper-layout">

        <div class="breadcrumbs">
            <a href="/wallpaper-site/">Home</a> /
            <a href="/wallpaper-site/category/<?php echo urlencode($wallpaper['category_slug']); ?>">
                <?php echo htmlspecialchars($wallpaper['category_name']); ?>
            </a> /
            <span><?php echo htmlspecialchars($wallpaper['title']); ?></span>
        </div>

        <div class="detail-grid">

            <div class="detail-main">

                <?php if ((int)$wallpaper['featured'] === 1): ?>
                    <div class="featured-badge">Featured Wallpaper</div>
                <?php endif; ?>

                <h1 class="wallpaper-title"><?php echo htmlspecialchars($wallpaper['title']); ?></h1>

                <div class="meta-line">
                    Category:
                    <a href="/wallpaper-site/category/<?php echo urlencode($wallpaper['category_slug']); ?>">
                        <?php echo htmlspecialchars($wallpaper['category_name']); ?>
                    </a>
                </div>

                <div class="meta-line">
                    Format: <?php echo ucfirst($deviceType); ?> Wallpaper
                </div>

                <img
                    src="/wallpaper-site/<?php echo htmlspecialchars($wallpaper['image_path']); ?>"
                    class="wallpaper-main-image <?php echo $deviceType; ?>"
                    alt="<?php echo htmlspecialchars(!empty($wallpaper['alt_text']) ? $wallpaper['alt_text'] : $wallpaper['title'] . ' ' . $deviceType . ' wallpaper'); ?>"
                    loading="lazy"
                    decoding="async">

                <a class="download-btn" href="/wallpaper-site/download.php?id=<?php echo (int)$wallpaper['id']; ?>">
                    Download <?php echo ucfirst($deviceType); ?> Wallpaper
                </a>

                <div class="download-note">
                    Free download available in high quality for your <?php echo htmlspecialchars($deviceType === 'mobile' ? 'phone screen' : 'desktop setup'); ?>.
                </div>

                <?php if (!empty($wallpaper['short_desc'])): ?>
                    <div class="detail-desc">
                        <p><?php echo nl2br(htmlspecialchars($wallpaper['short_desc'])); ?></p>
                    </div>
                <?php endif; ?>

                <?php if ($relatedResult && $relatedResult->num_rows > 0): ?>
                    <div class="related-section">
                        <h2>Related Wallpapers</h2>
                        <p class="related-subtext">
                            Explore more wallpapers from the same category and device type.
                        </p>

                        <div class="related-grid">
                            <?php while ($row = $relatedResult->fetch_assoc()):
                                $relType = !empty($row['device_type']) ? $row['device_type'] : 'desktop';
                            ?>
                                <a class="related-link" href="/wallpaper-site/wallpapers/<?php echo urlencode($row['slug']); ?>">
                                    <div class="related-card">
                                        <div class="card-image related-thumb">
                                            <img
                                                src="/wallpaper-site/<?php echo htmlspecialchars(!empty($row['thumb_path']) ? $row['thumb_path'] : $row['image_path']); ?>"
                                                alt="<?php echo htmlspecialchars(!empty($row['alt_text']) ? $row['alt_text'] : $row['title'] . ' wallpaper'); ?>"
                                                loading="lazy"
                                                decoding="async">
                                        </div>

                                        <div class="card-content">
                                            <h3><?php echo htmlspecialchars($row['title']); ?></h3>
                                            <p><?php echo htmlspecialchars($row['category_name']); ?></p>
                                        </div>
                                    </div>
                                </a>
                            <?php endwhile; ?>
                        </div>
                    </div>
                <?php endif; ?>

            </div>

            <aside class="detail-sidebar">

                <h2 class="sidebar-title">Wallpaper Details</h2>

                <div class="info-list">

                    <?php if (!empty($wallpaper['resolution'])): ?>
                        <div class="info-item">
                            <strong>Resolution:</strong><br>
                            <?php echo htmlspecialchars($wallpaper['resolution']); ?>
                        </div>
                    <?php endif; ?>

                    <div class="info-item">
                        <strong>Device Type:</strong><br>
                        <?php echo htmlspecialchars(ucfirst($deviceType)); ?>
                    </div>

                    <?php if (!empty($wallpaper['tags'])): ?>
                        <div class="info-item">
                            <strong>Tags:</strong><br>
                            <?php echo htmlspecialchars($wallpaper['tags']); ?>
                        </div>
                    <?php endif; ?>

                    <div class="info-item">
                        <strong>Views:</strong><br>
                        <?php echo (int)$wallpaper['views']; ?>
                    </div>

                    <div class="info-item">
                        <strong>Downloads:</strong><br>
                        <?php echo (int)$wallpaper['downloads']; ?>
                    </div>

                    <div class="info-item">
                        <strong>Availability:</strong><br>
                        <?php echo ucfirst(htmlspecialchars($wallpaper['status'])); ?>
                    </div>

                </div>

                <div class="sidebar-note">
                    Browse more wallpapers from this category or use search to discover similar styles and themes.
                </div>

            </aside>

        </div>
    </div>
</div>

<?php include("../includes/footer.php"); ?>