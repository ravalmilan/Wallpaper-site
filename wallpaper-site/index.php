<?php
include("includes/db.php");
include("includes/config.php");

$pageTitle = "Free HD & 4K Desktop Wallpapers for PC";
$pageDescription = "Download free HD and 4K desktop wallpapers for PC and laptop. Explore anime, cars, nature, AMOLED, AI art, gaming, and more with the latest and most popular wallpapers.";

include("includes/header.php");

// Site stats
$statsQuery = $conn->query("SELECT 
    COUNT(*) AS total_wallpapers,
    SUM(CASE WHEN featured = 1 THEN 1 ELSE 0 END) AS total_featured,
    SUM(downloads) AS total_downloads
    FROM wallpapers
    WHERE status = 'published' AND device_type = 'desktop'");
$stats = $statsQuery ? $statsQuery->fetch_assoc() : null;

// Latest desktop wallpapers
$result = $conn->query("SELECT 
    wallpapers.id,
    wallpapers.title,
    wallpapers.slug,
    wallpapers.image_path,
    wallpapers.thumb_path,
    wallpapers.alt_text,
    wallpapers.downloads,
    wallpapers.device_type,
    categories.name AS category_name,
    categories.slug AS category_slug
    FROM wallpapers 
    JOIN categories ON wallpapers.category_id = categories.id
    WHERE wallpapers.status = 'published'
    AND wallpapers.device_type = 'desktop'
    ORDER BY wallpapers.id DESC
    LIMIT 8");

// Popular desktop wallpapers
$popularResult = $conn->query("SELECT 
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
    WHERE wallpapers.status = 'published'
    AND wallpapers.device_type = 'desktop'
    ORDER BY wallpapers.views DESC, wallpapers.downloads DESC, wallpapers.id DESC
    LIMIT 4");

// Dynamic categories
$categoryResult = $conn->query("SELECT 
    categories.id,
    categories.name,
    categories.slug,
    COUNT(wallpapers.id) AS total_wallpapers
    FROM categories
    LEFT JOIN wallpapers 
        ON wallpapers.category_id = categories.id 
        AND wallpapers.status = 'published'
        AND wallpapers.device_type = 'desktop'
    GROUP BY categories.id, categories.name, categories.slug
    HAVING total_wallpapers > 0
    ORDER BY categories.name ASC");

function getCategoryIcon($name)
{
    $name = strtolower(trim($name));

    if ($name === 'anime') return '🎌';
    if ($name === 'cars') return '🚗';
    if ($name === 'nature') return '🌿';
    if ($name === 'amoled') return '🌑';
    if ($name === 'ai art' || $name === 'ai') return '✨';
    if ($name === 'gaming') return '🎮';
    if ($name === 'abstract') return '🌀';
    if ($name === 'dark') return '🌙';
    if ($name === 'superheroes') return '🦸';
    if ($name === 'space') return '🚀';
    if ($name === 'minimal') return '🖤';

    return '📁';
}
?>

<style>
    .home-hero {
        padding: 56px 0 28px;
        background:
            radial-gradient(circle at top center, rgba(79, 70, 229, 0.18), transparent 35%),
            linear-gradient(180deg, rgba(79, 70, 229, 0.08) 0%, rgba(17, 17, 17, 0) 100%);
    }

    .home-hero-box {
        background: linear-gradient(135deg, #18181b 0%, #0f172a 100%);
        border: 1px solid #27272a;
        border-radius: 28px;
        padding: 40px;
        box-shadow: 0 24px 70px rgba(0, 0, 0, 0.35);
        position: relative;
        overflow: hidden;
    }

    .home-hero-box::before {
        content: "";
        position: absolute;
        inset: 0;
        background: linear-gradient(90deg, rgba(255, 255, 255, 0.03), transparent 40%);
        pointer-events: none;
    }

    .home-hero-box::after {
        content: "";
        position: absolute;
        top: -60px;
        right: -60px;
        width: 220px;
        height: 220px;
        background: rgba(79, 70, 229, 0.18);
        border-radius: 50%;
        filter: blur(30px);
    }

    .hero-badge {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 8px 12px;
        border-radius: 999px;
        background: rgba(79, 70, 229, 0.14);
        border: 1px solid rgba(99, 102, 241, 0.22);
        color: #c7d2fe;
        font-size: 13px;
        margin-bottom: 16px;
        position: relative;
        z-index: 2;
    }

    .home-hero-box h1 {
        margin: 0 0 14px;
        font-size: 44px;
        line-height: 1.12;
        max-width: 760px;
        position: relative;
        z-index: 2;
        color: #fff;
    }

    .home-hero-box p {
        margin: 0 0 26px;
        max-width: 820px;
        color: #b3b3b3;
        line-height: 1.85;
        font-size: 16px;
        position: relative;
        z-index: 2;
    }

    .hero-actions {
        display: flex;
        gap: 12px;
        flex-wrap: wrap;
        position: relative;
        z-index: 2;
        margin-bottom: 22px;
    }

    .hero-btn {
        display: inline-block;
        padding: 12px 18px;
        border-radius: 12px;
        text-decoration: none;
        font-weight: 600;
        transition: 0.2s ease;
    }

    .hero-btn.primary {
        background: #4f46e5;
        color: #fff;
    }

    .hero-btn.primary:hover {
        background: #4338ca;
        transform: translateY(-2px);
    }

    .hero-btn.secondary {
        background: #232329;
        color: #fff;
        border: 1px solid #2f2f35;
    }

    .hero-btn.secondary:hover {
        background: #2f2f35;
        transform: translateY(-2px);
    }

    .hero-stats {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 14px;
        position: relative;
        z-index: 2;
    }

    .hero-stat {
        background: rgba(24, 24, 27, 0.78);
        border: 1px solid #2a2a30;
        border-radius: 16px;
        padding: 16px 18px;
    }

    .hero-stat strong {
        display: block;
        font-size: 22px;
        color: #fff;
        margin-bottom: 6px;
    }

    .hero-stat span {
        color: #a1a1aa;
        font-size: 13px;
    }

    .section-subtext {
        color: #9ca3af;
        margin-top: -6px;
        margin-bottom: 18px;
        line-height: 1.7;
    }

    .section-header {
        display: flex;
        justify-content: space-between;
        align-items: end;
        gap: 16px;
        margin-bottom: 18px;
    }

    .section-header .page-title {
        margin-bottom: 0;
    }

    .section-link {
        color: #a5b4fc;
        text-decoration: none;
        font-size: 14px;
        white-space: nowrap;
        transition: 0.2s ease;
    }

    .section-link:hover {
        color: #c7d2fe;
    }

    .category-slider-wrap {
        position: relative;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        width: 100%;
    }

    .category-slider-btn {
        width: 42px;
        height: 42px;
        flex: 0 0 42px;
        border-radius: 999px;
        border: 1px solid #2f2f35;
        background: #18181b;
        color: #fff;
        cursor: pointer;
        transition: 0.2s ease;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
    }

    .category-slider-btn:hover {
        background: #232329;
        border-color: #4f46e5;
    }

    .category-slider-btn:disabled {
        opacity: 0.4;
        cursor: not-allowed;
    }

    .category-filter-wrap {
        display: flex;
        gap: 12px;
        overflow-x: auto;
        overflow-y: hidden;
        flex-wrap: nowrap;
        scroll-behavior: smooth;
        scrollbar-width: none;
        -ms-overflow-style: none;
        width: 100%;
        padding-bottom: 4px;
    }

    .category-filter-wrap::-webkit-scrollbar {
        display: none;
    }

    .category-pill {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        padding: 12px 16px;
        border-radius: 999px;
        background: #18181b;
        border: 1px solid #2a2a2a;
        text-decoration: none;
        color: #fff;
        transition: 0.2s ease;
        font-size: 14px;
        line-height: 1;
        white-space: nowrap;
        flex: 0 0 auto;
    }

    .category-pill:hover {
        transform: translateY(-2px);
        border-color: #4f46e5;
        background: #1d1d22;
    }

    .category-pill-icon {
        font-size: 16px;
        line-height: 1;
    }

    .category-pill-name {
        font-weight: 600;
    }

    .category-pill-count {
        font-size: 12px;
        color: #a1a1aa;
        background: #232329;
        padding: 5px 8px;
        border-radius: 999px;
    }

    .wallpaper-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
        gap: 20px;
    }

    .wallpaper-card {
        display: block;
        text-decoration: none;
        color: inherit;
        background: #18181b;
        border: 1px solid #27272a;
        border-radius: 18px;
        overflow: hidden;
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
        padding: 14px;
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
        color: #8f8f97;
        font-size: 12px;
    }

    .home-info-block {
        background: #18181b;
        border: 1px solid #27272a;
        border-radius: 20px;
        padding: 24px;
        color: #cfcfcf;
        line-height: 1.85;
    }

    .home-info-block h2 {
        margin-top: 0;
        margin-bottom: 10px;
        color: #fff;
    }

    .empty {
        background: #18181b;
        border: 1px solid #27272a;
        border-radius: 16px;
        padding: 18px;
        color: #b3b3b3;
    }

    .home-divider {
        height: 1px;
        background: linear-gradient(90deg, transparent, #27272a, transparent);
        margin: 6px 0 0;
    }

    .quick-links {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin-top: 14px;
    }

    .quick-link {
        display: inline-block;
        padding: 9px 14px;
        background: #232329;
        color: #d4d4d8;
        border-radius: 999px;
        text-decoration: none;
        font-size: 13px;
        transition: 0.2s ease;
    }

    .quick-link:hover {
        background: #2e2e35;
        color: #fff;
    }

    .highlight-row {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 18px;
    }

    .highlight-card {
        background: #18181b;
        border: 1px solid #27272a;
        border-radius: 20px;
        padding: 20px;
    }

    .highlight-card h3 {
        margin: 0 0 10px;
        color: #fff;
        font-size: 18px;
    }

    .highlight-card p {
        margin: 0;
        color: #a1a1aa;
        line-height: 1.75;
        font-size: 14px;
    }

    @media (max-width: 900px) {
        .hero-stats,
        .highlight-row {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 768px) {
        .home-hero-box {
            padding: 26px;
        }

        .home-hero-box h1 {
            font-size: 30px;
        }

        .section-header {
            flex-direction: column;
            align-items: flex-start;
        }

        .wallpaper-card-image {
            aspect-ratio: 16 / 10;
        }

        .category-slider-wrap {
            gap: 8px;
        }

        .category-slider-btn {
            width: 38px;
            height: 38px;
            flex-basis: 38px;
        }
    }
</style>

<section class="home-hero">
    <div class="wrap">
        <div class="home-hero-box">
            <div class="hero-badge">✨ Free HD & 4K Desktop Wallpaper Collection</div>

            <h1>Download Free HD & 4K Desktop Wallpapers for PC</h1>
            <p>
                Explore high-quality desktop wallpapers across anime, cars, nature, AMOLED, AI art, gaming,
                abstract, and more. Discover the latest uploads, browse trending picks, and upgrade your
                PC or laptop screen with clean, high-resolution wallpapers.
            </p>

            <div class="hero-actions">
                <a class="hero-btn primary" href="#latest-wallpapers">Browse Latest</a>
                <a class="hero-btn secondary" href="<?php echo BASE_URL; ?>all-wallpapers.php">View All Desktop Wallpapers</a>
            </div>

            <div class="hero-stats">
                <div class="hero-stat">
                    <strong><?php echo (int)($stats['total_wallpapers'] ?? 0); ?></strong>
                    <span>Desktop Wallpapers</span>
                </div>
                <div class="hero-stat">
                    <strong><?php echo (int)($stats['total_featured'] ?? 0); ?></strong>
                    <span>Featured Picks</span>
                </div>
                <div class="hero-stat">
                    <strong><?php echo (int)($stats['total_downloads'] ?? 0); ?></strong>
                    <span>Total Downloads</span>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="page-section">
    <div class="wrap">
        <div class="highlight-row">
            <div class="highlight-card">
                <h3>Curated Desktop Collection</h3>
                <p>Browse a focused collection of desktop wallpapers selected for clean layouts and large-screen viewing.</p>
            </div>
            <div class="highlight-card">
                <h3>Fast Discovery</h3>
                <p>Jump into categories, explore recent uploads, and open wallpaper detail pages with a smooth browsing experience.</p>
            </div>
            <div class="highlight-card">
                <h3>Sharp Visual Quality</h3>
                <p>Find HD and 4K wallpapers designed to look crisp on PC monitors, laptops, and high-resolution displays.</p>
            </div>
        </div>
    </div>
</section>

<section class="page-section">
    <div class="wrap">
        <div class="home-info-block">
            <h2>About WallPixel</h2>
            <p>
                WallPixel is a free wallpaper platform built for desktop and mobile users who want clean browsing,
                organized categories, and high-quality backgrounds. Explore anime wallpapers, car wallpapers,
                nature wallpapers, AMOLED wallpapers, AI art backgrounds, and more in one place.
            </p>

            <div class="quick-links">
                <a class="quick-link" href="#latest-wallpapers">Latest Wallpapers</a>
                <a class="quick-link" href="#popular-wallpapers">Popular Wallpapers</a>
                <a class="quick-link" href="<?php echo BASE_URL; ?>all-wallpapers.php">All Desktop Wallpapers</a>
                <a class="quick-link" href="<?php echo BASE_URL; ?>mobile-wallpapers.php">Mobile Wallpapers</a>
            </div>
        </div>
    </div>
</section>

<section class="page-section">
    <div class="wrap">
        <div class="section-header">
            <h2 class="page-title">Browse Desktop Categories</h2>
        </div>
        <p class="section-subtext">Explore desktop wallpaper categories and jump into the styles you like most.</p>

        <?php if ($categoryResult && $categoryResult->num_rows > 0): ?>
            <div class="category-slider-wrap">
                <button class="category-slider-btn" id="catPrevBtn" type="button" aria-label="Scroll categories left">‹</button>

                <div class="category-filter-wrap" id="categorySlider">
                    <?php while ($cat = $categoryResult->fetch_assoc()): ?>
                        <a class="category-pill"
                            href="<?php echo BASE_URL; ?>category/?slug=<?php echo rawurlencode($cat['slug']); ?>&type=desktop">
                            <span class="category-pill-icon"><?php echo getCategoryIcon($cat['name']); ?></span>
                            <span class="category-pill-name"><?php echo htmlspecialchars($cat['name']); ?></span>
                            <span class="category-pill-count"><?php echo (int)$cat['total_wallpapers']; ?></span>
                        </a>
                    <?php endwhile; ?>
                </div>

                <button class="category-slider-btn" id="catNextBtn" type="button" aria-label="Scroll categories right">›</button>
            </div>
        <?php else: ?>
            <div class="empty">No desktop categories available right now.</div>
        <?php endif; ?>
    </div>
</section>

<div class="home-divider wrap"></div>

<section class="page-section" id="latest-wallpapers">
    <div class="wrap">
        <div class="section-header">
            <h2 class="page-title">Latest Desktop Wallpapers</h2>

            <div style="display:flex; gap:14px; flex-wrap:wrap;">
                <a class="section-link" href="<?php echo BASE_URL; ?>all-wallpapers.php">View All Desktop Wallpapers →</a>
                <a class="section-link" href="#popular-wallpapers">See what’s trending →</a>
            </div>
        </div>

        <p class="section-subtext">Fresh desktop wallpapers recently added to the collection.</p>

        <?php if ($result && $result->num_rows > 0): ?>
            <div class="wallpaper-grid">
                <?php $latestIndex = 0; ?>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <?php $latestIndex++; ?>
                    <a class="wallpaper-card" href="<?php echo BASE_URL; ?>wallpapers/<?php echo rawurlencode($row['slug']); ?>">
                        <div class="wallpaper-card-image">
                            <img
                                src="<?php echo BASE_URL . htmlspecialchars(ltrim(!empty($row['thumb_path']) ? $row['thumb_path'] : $row['image_path'], '/')); ?>"
                                alt="<?php echo htmlspecialchars(!empty($row['alt_text']) ? $row['alt_text'] : $row['title'] . ' desktop wallpaper'); ?>"
                                <?php echo $latestIndex <= 2 ? 'loading="eager" fetchpriority="high"' : 'loading="lazy"'; ?>
                                decoding="async">
                        </div>

                        <div class="wallpaper-card-body">
                            <h3><?php echo htmlspecialchars($row['title']); ?></h3>
                            <p><?php echo htmlspecialchars($row['category_name']); ?></p>
                            <div class="meta-row">
                                New • <?php echo (int)$row['downloads']; ?> downloads
                            </div>
                        </div>
                    </a>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="empty">No desktop wallpapers available right now. Please check back soon.</div>
        <?php endif; ?>
    </div>
</section>

<div class="home-divider wrap"></div>

<section class="page-section" id="popular-wallpapers">
    <div class="wrap">
        <div class="section-header">
            <h2 class="page-title">Popular Desktop Wallpapers</h2>
        </div>
        <p class="section-subtext">Most viewed and downloaded desktop wallpapers on the site.</p>

        <?php if ($popularResult && $popularResult->num_rows > 0): ?>
            <div class="wallpaper-grid">
                <?php while ($row = $popularResult->fetch_assoc()): ?>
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
        <?php else: ?>
            <div class="empty">No popular desktop wallpapers yet.</div>
        <?php endif; ?>
    </div>
</section>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const slider = document.getElementById("categorySlider");
    const prevBtn = document.getElementById("catPrevBtn");
    const nextBtn = document.getElementById("catNextBtn");

    if (!slider || !prevBtn || !nextBtn) return;

    const updateButtons = () => {
        const maxScrollLeft = slider.scrollWidth - slider.clientWidth;
        prevBtn.disabled = slider.scrollLeft <= 5;
        nextBtn.disabled = slider.scrollLeft >= maxScrollLeft - 5;
    };

    prevBtn.addEventListener("click", function() {
        slider.scrollBy({
            left: -320,
            behavior: "smooth"
        });
    });

    nextBtn.addEventListener("click", function() {
        slider.scrollBy({
            left: 320,
            behavior: "smooth"
        });
    });

    slider.addEventListener("scroll", updateButtons);
    window.addEventListener("resize", updateButtons);

    updateButtons();
});
</script>

<?php include("includes/footer.php"); ?>