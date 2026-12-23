<?php
include("../includes/auth.php");
include("../includes/db.php");

// Stats
$totalWallpapers = $conn->query("SELECT COUNT(*) AS total FROM wallpapers")->fetch_assoc()['total'];
$totalPublished = $conn->query("SELECT COUNT(*) AS total FROM wallpapers WHERE status = 'published'")->fetch_assoc()['total'];
$totalDrafts = $conn->query("SELECT COUNT(*) AS total FROM wallpapers WHERE status = 'draft'")->fetch_assoc()['total'];
$totalFeatured = $conn->query("SELECT COUNT(*) AS total FROM wallpapers WHERE featured = 1")->fetch_assoc()['total'];
$totalCategories = $conn->query("SELECT COUNT(*) AS total FROM categories")->fetch_assoc()['total'];
$totalBlogs = $conn->query("SELECT COUNT(*) AS total FROM blog_posts")->fetch_assoc()['total'];
$totalViews = $conn->query("SELECT COALESCE(SUM(views), 0) AS total FROM wallpapers")->fetch_assoc()['total'];
$totalDownloads = $conn->query("SELECT COALESCE(SUM(downloads), 0) AS total FROM wallpapers")->fetch_assoc()['total'];

// Recent wallpapers
$recentWallpapers = $conn->query("SELECT wallpapers.*, categories.name AS category_name
                                  FROM wallpapers
                                  LEFT JOIN categories ON wallpapers.category_id = categories.id
                                  ORDER BY wallpapers.id DESC
                                  LIMIT 5");

// Top wallpapers
$topWallpapers = $conn->query("SELECT title, slug, views, downloads
                               FROM wallpapers
                               WHERE status = 'published'
                               ORDER BY views DESC, downloads DESC, id DESC
                               LIMIT 5");

// Recent categories
$recentCategories = $conn->query("SELECT *
                                  FROM categories
                                  ORDER BY id DESC
                                  LIMIT 5");

// Recent blog posts
$recentBlogs = $conn->query("SELECT *
                             FROM blog_posts
                             ORDER BY id DESC
                             LIMIT 5");
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #0f0f10;
            color: #fff;
        }

        .admin-wrap {
            width: 92%;
            max-width: 1280px;
            margin: 30px auto;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            margin-bottom: 24px;
            flex-wrap: wrap;
        }

        .topbar h1 {
            margin: 0;
            font-size: 32px;
        }

        .topbar p {
            margin: 8px 0 0;
            color: #aaa;
            line-height: 1.6;
        }

        .topbar-actions {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }

        .topbar-actions a {
            text-decoration: none;
            color: #fff;
            background: #27272a;
            padding: 10px 14px;
            border-radius: 10px;
            font-size: 14px;
        }

        .topbar-actions a.primary {
            background: #4f46e5;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 18px;
            margin-bottom: 28px;
        }

        .card {
            background: #18181b;
            border: 1px solid #27272a;
            border-radius: 18px;
            padding: 20px;
        }

        .stat-card h3 {
            margin: 0 0 10px;
            font-size: 14px;
            color: #bbb;
            font-weight: 600;
        }

        .stat-card p {
            margin: 0;
            font-size: 30px;
            font-weight: bold;
        }

        .stat-card small {
            display: block;
            margin-top: 10px;
            color: #8b8b93;
            font-size: 13px;
        }

        .actions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 16px;
            margin-bottom: 28px;
        }

        .action-card {
            display: flex;
            align-items: center;
            gap: 14px;
            text-decoration: none;
            color: #fff;
            background: linear-gradient(135deg, #18181b 0%, #141418 100%);
            border: 1px solid #27272a;
            border-radius: 18px;
            padding: 18px;
            min-height: 88px;
            transition: 0.22s ease;
        }

        .action-card:hover {
            transform: translateY(-4px);
            border-color: #4f46e5;
            box-shadow: 0 14px 30px rgba(0, 0, 0, 0.22);
        }

        .action-icon {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            background: rgba(79, 70, 229, 0.14);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            flex-shrink: 0;
        }

        .action-text {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .action-text h3 {
            margin: 0;
            font-size: 16px;
            line-height: 1.3;
        }

        .action-text span {
            color: #9ca3af;
            font-size: 13px;
        }

        .dashboard-grid {
            display: grid;
            grid-template-columns: 1.3fr 1fr;
            gap: 20px;
        }

        .section-title {
            margin: 0 0 18px;
            font-size: 20px;
        }

        .table-wrap {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            padding: 12px 10px;
            border-bottom: 1px solid #2a2a2a;
            text-align: left;
            vertical-align: top;
            font-size: 14px;
        }

        th {
            color: #aaa;
            font-weight: 600;
        }

        .status-badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-badge.published {
            background: #14532d;
            color: #bbf7d0;
        }

        .status-badge.draft {
            background: #3f3f46;
            color: #e4e4e7;
        }

        .list-box {
            display: grid;
            gap: 12px;
        }

        .mini-item {
            background: #111114;
            border: 1px solid #232329;
            border-radius: 14px;
            padding: 14px;
        }

        .mini-item h4 {
            margin: 0 0 6px;
            font-size: 15px;
        }

        .mini-item p {
            margin: 0;
            color: #aaa;
            font-size: 13px;
            line-height: 1.6;
        }

        .mini-item a {
            color: #c7d2fe;
            text-decoration: none;
        }

        .quick-links {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 12px;
        }

        .quick-links a {
            text-decoration: none;
            color: #ddd;
            background: #232329;
            padding: 8px 12px;
            border-radius: 999px;
            font-size: 13px;
        }

        .muted {
            color: #8b8b93;
            font-size: 13px;
        }

        @media (max-width: 980px) {
            .dashboard-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

    <div class="admin-wrap">

        <div class="topbar">
            <div>
                <h1>Welcome, <?php echo htmlspecialchars($_SESSION['admin_username']); ?></h1>
                <p>
                    Manage wallpapers, categories, blog content, and monitor site activity from one place.
                </p>
            </div>

            <div class="topbar-actions">
                <a class="primary" href="add-wallpaper.php">+ Add Wallpaper</a>
                <a href="blog.php">Blog</a>
                <a href="../index.php" target="_blank">View Website</a>
                <a href="logout.php">Logout</a>
            </div>
        </div>

        <div class="stats">
            <div class="card stat-card">
                <h3>Total Wallpapers</h3>
                <p><?php echo (int)$totalWallpapers; ?></p>
                <small>All uploaded wallpapers</small>
            </div>

            <div class="card stat-card">
                <h3>Published</h3>
                <p><?php echo (int)$totalPublished; ?></p>
                <small>Visible on public website</small>
            </div>

            <div class="card stat-card">
                <h3>Drafts</h3>
                <p><?php echo (int)$totalDrafts; ?></p>
                <small>Not publicly visible yet</small>
            </div>

            <div class="card stat-card">
                <h3>Featured</h3>
                <p><?php echo (int)$totalFeatured; ?></p>
                <small>Homepage highlighted items</small>
            </div>

            <div class="card stat-card">
                <h3>Categories</h3>
                <p><?php echo (int)$totalCategories; ?></p>
                <small>Wallpaper organization groups</small>
            </div>

            <div class="card stat-card">
                <h3>Blog Posts</h3>
                <p><?php echo (int)$totalBlogs; ?></p>
                <small>SEO content count</small>
            </div>

            <div class="card stat-card">
                <h3>Total Views</h3>
                <p><?php echo (int)$totalViews; ?></p>
                <small>All wallpaper page views</small>
            </div>

            <div class="card stat-card">
                <h3>Total Downloads</h3>
                <p><?php echo (int)$totalDownloads; ?></p>
                <small>All tracked downloads</small>
            </div>
        </div>

        <div class="actions-grid">
            <a class="action-card" href="add-wallpaper.php">
                <div class="action-icon">🖼️</div>
                <div class="action-text">
                    <h3>Add Wallpaper</h3>
                    <span>Upload new</span>
                </div>
            </a>

            <a class="action-card" href="manage-wallpapers.php">
                <div class="action-icon">📂</div>
                <div class="action-text">
                    <h3>Wallpapers</h3>
                    <span>View & manage</span>
                </div>
            </a>

            <a class="action-card" href="categories.php">
                <div class="action-icon">🏷️</div>
                <div class="action-text">
                    <h3>Categories</h3>
                    <span>Edit groups</span>
                </div>
            </a>

            <a class="action-card" href="blog.php">
                <div class="action-icon">✍️</div>
                <div class="action-text">
                    <h3>Blog</h3>
                    <span>Posts & drafts</span>
                </div>
            </a>
        </div>

        <div class="dashboard-grid">
            <div style="display:grid; gap:20px;">
                <div class="card">
                    <h2 class="section-title">Recent Wallpapers</h2>

                    <div class="table-wrap">
                        <table>
                            <tr>
                                <th>Title</th>
                                <th>Category</th>
                                <th>Status</th>
                                <th>Views</th>
                                <th>Downloads</th>
                            </tr>

                            <?php if ($recentWallpapers && $recentWallpapers->num_rows > 0): ?>
                                <?php while ($row = $recentWallpapers->fetch_assoc()): ?>
                                    <tr>
                                        <td>
                                            <a href="edit-wallpaper.php?id=<?php echo $row['id']; ?>" style="color:#c7d2fe; text-decoration:none;">
                                                <?php echo htmlspecialchars($row['title']); ?>
                                            </a>
                                        </td>
                                        <td><?php echo htmlspecialchars($row['category_name'] ?? '—'); ?></td>
                                        <td>
                                            <span class="status-badge <?php echo ($row['status'] === 'published') ? 'published' : 'draft'; ?>">
                                                <?php echo htmlspecialchars(ucfirst($row['status'])); ?>
                                            </span>
                                        </td>
                                        <td><?php echo (int)$row['views']; ?></td>
                                        <td><?php echo (int)$row['downloads']; ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5">No wallpapers found.</td>
                                </tr>
                            <?php endif; ?>
                        </table>
                    </div>

                    <div class="quick-links">
                        <a href="add-wallpaper.php">Add New</a>
                        <a href="manage-wallpapers.php">View All Wallpapers</a>
                    </div>
                </div>

                <div class="card">
                    <h2 class="section-title">Top Performing Wallpapers</h2>

                    <div class="list-box">
                        <?php if ($topWallpapers && $topWallpapers->num_rows > 0): ?>
                            <?php while ($top = $topWallpapers->fetch_assoc()): ?>
                                <div class="mini-item">
                                    <h4>
                                        <a href="../wallpaper/index.php?slug=<?php echo urlencode($top['slug']); ?>" target="_blank">
                                            <?php echo htmlspecialchars($top['title']); ?>
                                        </a>
                                    </h4>
                                    <p><?php echo (int)$top['views']; ?> views • <?php echo (int)$top['downloads']; ?> downloads</p>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="mini-item">
                                <p>No wallpaper performance data yet.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div style="display:grid; gap:20px;">
                <div class="card">
                    <h2 class="section-title">Recent Categories</h2>

                    <div class="list-box">
                        <?php if ($recentCategories && $recentCategories->num_rows > 0): ?>
                            <?php while ($cat = $recentCategories->fetch_assoc()): ?>
                                <div class="mini-item">
                                    <h4>
                                        <a href="edit-category.php?id=<?php echo $cat['id']; ?>">
                                            <?php echo htmlspecialchars($cat['name']); ?>
                                        </a>
                                    </h4>
                                    <p><?php echo !empty($cat['description']) ? htmlspecialchars($cat['description']) : 'No description added yet.'; ?></p>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="mini-item">
                                <p>No categories found.</p>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="quick-links">
                        <a href="categories.php">Manage Categories</a>
                    </div>
                </div>

                <div class="card">
                    <h2 class="section-title">Recent Blog Posts</h2>

                    <div class="list-box">
                        <?php if ($recentBlogs && $recentBlogs->num_rows > 0): ?>
                            <?php while ($blog = $recentBlogs->fetch_assoc()): ?>
                                <div class="mini-item">
                                    <h4>
                                        <a href="blog.php">
                                            <?php echo htmlspecialchars($blog['title']); ?>
                                        </a>
                                    </h4>
                                    <p>
                                        Status:
                                        <?php echo htmlspecialchars(ucfirst($blog['status'])); ?>
                                    </p>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="mini-item">
                                <p>No blog posts created yet.</p>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="quick-links">
                        <a href="blog.php">Manage Blog</a>
                    </div>
                </div>

                <div class="card">
                    <h2 class="section-title">Quick Notes</h2>
                    <p class="muted">
                        Keep adding keyword-rich wallpapers, useful category descriptions, and blog posts to improve SEO, user retention and AdSense approval chances.
                    </p>
                    <div class="quick-links">
                        <a href="add-wallpaper.php">Upload Wallpaper</a>
                        <a href="categories.php">Update Categories</a>
                        <a href="blog.php">Write Blog</a>
                        <a href="../index.php" target="_blank">Open Site</a>
                    </div>
                </div>
            </div>
        </div>

    </div>

</body>

</html>