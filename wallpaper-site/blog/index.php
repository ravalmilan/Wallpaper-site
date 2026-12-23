<?php
include("../includes/db.php");

// SINGLE BLOG POST
if (isset($_GET['slug']) && trim($_GET['slug']) !== '') {
    $slug = trim($_GET['slug']);

    $stmt = $conn->prepare("SELECT * FROM blog_posts WHERE slug = ? AND status = 'published' LIMIT 1");
    $stmt->bind_param("s", $slug);
    $stmt->execute();
    $result = $stmt->get_result();

    if (!$result || $result->num_rows !== 1) {
        http_response_code(404);
        die("Blog post not found.");
    }

    $blog = $result->fetch_assoc();

    $pageTitle = !empty($blog['meta_title']) ? $blog['meta_title'] : $blog['title'];
    $pageDescription = !empty($blog['meta_description'])
        ? $blog['meta_description']
        : mb_strimwidth(strip_tags($blog['content']), 0, 155, '...');

    include("../includes/header.php");
?>
    <style>
        .blog-single-section {
            padding: 40px 0 70px;
        }

        .blog-single-wrap {
            width: 92%;
            max-width: 920px;
            margin: 0 auto;
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 22px;
            color: #a5b4fc;
            text-decoration: none;
            font-size: 14px;
            transition: 0.2s ease;
        }

        .back-link:hover {
            color: #c7d2fe;
        }

        .blog-single-card {
            background: #18181b;
            border: 1px solid #27272a;
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 18px 50px rgba(0, 0, 0, 0.22);
        }

        .blog-single-body {
            padding: 28px;
        }

        .blog-badge {
            display: inline-block;
            background: rgba(79, 70, 229, 0.14);
            color: #c7d2fe;
            border: 1px solid rgba(99, 102, 241, 0.25);
            padding: 7px 12px;
            border-radius: 999px;
            font-size: 12px;
            margin-bottom: 18px;
        }

        .blog-single-title {
            margin: 0 0 14px;
            font-size: clamp(28px, 4vw, 42px);
            line-height: 1.2;
            color: #fff;
        }

        .blog-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 16px;
            color: #9ca3af;
            font-size: 14px;
            margin-bottom: 24px;
            padding-bottom: 18px;
            border-bottom: 1px solid #27272a;
        }

        .blog-hero-image {
            width: 100%;
            height: auto;
            display: block;
            max-height: 500px;
            object-fit: cover;
            background: #111;
            border-bottom: 1px solid #27272a;
        }

        .blog-content {
            color: #d4d4d8;
            line-height: 1.95;
            font-size: 16px;
        }

        .blog-content p {
            margin: 0 0 18px;
        }

        .blog-content h2,
        .blog-content h3,
        .blog-content h4 {
            color: #fff;
            margin: 28px 0 14px;
            line-height: 1.35;
        }

        .blog-content ul,
        .blog-content ol {
            padding-left: 22px;
            margin: 0 0 18px;
        }

        .blog-content li {
            margin-bottom: 8px;
        }

        .blog-content img {
            max-width: 100%;
            border-radius: 16px;
            margin: 18px 0;
        }

        .blog-content blockquote {
            margin: 22px 0;
            padding: 16px 18px;
            border-left: 4px solid #6366f1;
            background: #111114;
            border-radius: 12px;
            color: #cbd5e1;
        }

        .blog-content a {
            color: #a5b4fc;
        }

        .blog-bottom-nav {
            margin-top: 26px;
            padding-top: 22px;
            border-top: 1px solid #27272a;
        }

        .blog-bottom-nav a {
            display: inline-block;
            text-decoration: none;
            color: #fff;
            background: #4f46e5;
            padding: 12px 18px;
            border-radius: 12px;
            transition: 0.2s ease;
        }

        .blog-bottom-nav a:hover {
            background: #4338ca;
        }

        @media (max-width: 768px) {
            .blog-single-body {
                padding: 20px;
            }

            .blog-meta {
                gap: 10px;
            }
        }
    </style>

    <div class="blog-single-section">
        <div class="blog-single-wrap">
            <a class="back-link" href="/wallpaper-site/blog/">← Back to Blog</a>

            <article class="blog-single-card">
                <?php if (!empty($blog['featured_image'])): ?>
                    <img
                        class="blog-hero-image"
                        src="/wallpaper-site/<?php echo htmlspecialchars(ltrim($blog['featured_image'], '/')); ?>"
                        alt="<?php echo htmlspecialchars($blog['title']); ?>">
                <?php endif; ?>

                <div class="blog-single-body">
                    <span class="blog-badge">Wallpaper Blog</span>

                    <h1 class="blog-single-title"><?php echo htmlspecialchars($blog['title']); ?></h1>

                    <div class="blog-meta">
                        <span>Published on <?php echo htmlspecialchars(date("F j, Y", strtotime($blog['created_at']))); ?></span>
                        <span>Article Status: <?php echo htmlspecialchars(ucfirst($blog['status'])); ?></span>
                    </div>

                    <div class="blog-content">
                        <?php echo nl2br(htmlspecialchars($blog['content'])); ?>
                    </div>

                    <div class="blog-bottom-nav">
                        <a href="/wallpaper-site/blog/">Browse More Articles</a>
                    </div>
                </div>
            </article>
        </div>
    </div>

<?php
    include("../includes/footer.php");
    exit;
}

// BLOG LISTING
$pageTitle = "Wallpaper Blog";
$pageDescription = "Read wallpaper guides, curated collections, setup inspiration, and useful articles for desktop and mobile backgrounds.";
include("../includes/header.php");

$result = $conn->query("SELECT * FROM blog_posts WHERE status = 'published' ORDER BY id DESC");
?>

<style>
    .blog-list-section {
        padding: 40px 0 70px;
    }

    .blog-list-wrap {
        width: 92%;
        max-width: 1220px;
        margin: 0 auto;
    }

    .blog-list-header {
        margin-bottom: 28px;
    }

    .blog-list-title {
        margin: 0 0 10px;
        font-size: clamp(30px, 4vw, 42px);
        color: #fff;
    }

    .blog-list-subtext {
        margin: 0;
        color: #a1a1aa;
        max-width: 760px;
        line-height: 1.8;
    }

    .featured-blog-list {
        display: flex;
        flex-direction: column;
        gap: 28px;
    }

    .featured-blog-link {
        text-decoration: none;
        color: inherit;
        display: block;
    }

    .featured-blog {
        position: relative;
        min-height: 380px;
        border-radius: 28px;
        overflow: hidden;
        background: #111;
        border: 1px solid #27272a;
        box-shadow: 0 18px 50px rgba(0, 0, 0, 0.24);
        transition: transform 0.25s ease, border-color 0.25s ease, box-shadow 0.25s ease;
    }

    .featured-blog:hover {
        transform: translateY(-4px);
        border-color: #3f3f46;
        box-shadow: 0 22px 55px rgba(0, 0, 0, 0.30);
    }

    .featured-blog img {
        width: 100%;
        height: 100%;
        min-height: 380px;
        object-fit: cover;
        display: block;
        transition: transform 0.45s ease;
    }

    .featured-blog:hover img {
        transform: scale(1.04);
    }

    .featured-overlay {
        position: absolute;
        inset: 0;
        display: flex;
        align-items: flex-end;
        padding: 28px;
        background: linear-gradient(to top, rgba(0, 0, 0, 0.88) 8%, rgba(0, 0, 0, 0.38) 50%, rgba(0, 0, 0, 0.08) 100%);
    }

    .featured-content {
        max-width: 760px;
    }

    .featured-date {
        display: inline-block;
        color: #d4d4d8;
        font-size: 13px;
        margin-bottom: 10px;
    }

    .featured-content h2 {
        margin: 0 0 12px;
        color: #fff;
        font-size: clamp(26px, 3vw, 38px);
        line-height: 1.2;
    }

    .featured-content p {
        margin: 0 0 16px;
        color: #d4d4d8;
        font-size: 15px;
        line-height: 1.8;
        max-width: 680px;
    }

    .featured-read {
        display: inline-block;
        color: #fff;
        background: rgba(79, 70, 229, 0.95);
        padding: 12px 18px;
        border-radius: 12px;
        font-size: 14px;
        font-weight: 600;
        transition: 0.2s ease;
    }

    .featured-blog:hover .featured-read {
        background: rgba(67, 56, 202, 1);
    }

    .empty-state {
        background: #18181b;
        border: 1px solid #27272a;
        border-radius: 18px;
        padding: 24px;
        color: #a1a1aa;
        line-height: 1.8;
    }

    @media (max-width: 768px) {
        .featured-blog {
            min-height: 300px;
            border-radius: 22px;
        }

        .featured-blog img {
            min-height: 300px;
        }

        .featured-overlay {
            padding: 20px;
        }

        .featured-content h2 {
            font-size: 24px;
        }

        .featured-content p {
            font-size: 14px;
            line-height: 1.7;
        }
    }
</style>

<div class="blog-list-section">
    <div class="blog-list-wrap">
        <div class="blog-list-header">
            <h1 class="blog-list-title">Wallpaper Blog</h1>
            <p class="blog-list-subtext">
                Explore wallpaper guides, curated collections, setup ideas, aesthetic inspiration, and useful articles for desktop and mobile backgrounds.
            </p>
        </div>

        <?php if ($result && $result->num_rows > 0): ?>
            <div class="featured-blog-list">
                <?php while ($row = $result->fetch_assoc()): ?>
                    <a class="featured-blog-link" href="/wallpaper-site/blog/<?php echo urlencode($row['slug']); ?>">
                        <div class="featured-blog">
                            <?php if (!empty($row['featured_image'])): ?>
                                <img
                                    src="/wallpaper-site/<?php echo htmlspecialchars(ltrim($row['featured_image'], '/')); ?>"
                                    alt="<?php echo htmlspecialchars($row['title']); ?>">
                            <?php else: ?>
                                <div class="empty-state">No featured image available for this article.</div>
                            <?php endif; ?>

                            <div class="featured-overlay">
                                <div class="featured-content">
                                    <span class="featured-date">
                                        <?php echo htmlspecialchars(date("F j, Y", strtotime($row['created_at']))); ?>
                                    </span>

                                    <h2><?php echo htmlspecialchars($row['title']); ?></h2>

                                    <p>
                                        <?php
                                        $plain = strip_tags($row['content']);
                                        echo htmlspecialchars(mb_strimwidth($plain, 0, 180, '...'));
                                        ?>
                                    </p>

                                    <span class="featured-read">Read Article →</span>
                                </div>
                            </div>
                        </div>
                    </a>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                No blog posts have been published yet. New wallpaper articles and curated guides will appear here soon.
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include("../includes/footer.php"); ?>