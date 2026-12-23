<?php
include("../includes/auth.php");
include("../includes/db.php");

$success = "";
$error = "";

function generateSlug($text)
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9\s-]/', '', $text);
    $text = preg_replace('/[\s-]+/', '-', $text);
    return $text ?: 'wallpaper-' . time();
}

if (!isset($_GET['id']) || empty($_GET['id'])) {
    die("Wallpaper ID missing.");
}

$id = (int) $_GET['id'];

// FETCH CURRENT WALLPAPER
$stmt = $conn->prepare("SELECT * FROM wallpapers WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows !== 1) {
    die("Wallpaper not found.");
}

$wallpaper = $result->fetch_assoc();

// UPDATE WALLPAPER
if (isset($_POST['update_wallpaper'])) {
    $title = trim($_POST['title']);
    $category_id = (int) $_POST['category_id'];
    $description = trim($_POST['description']);
    $tags = trim($_POST['tags']);
    $resolution = trim($_POST['resolution']);
    $alt_text = trim($_POST['alt_text']);
    $meta_title = trim($_POST['meta_title']);
    $meta_description = trim($_POST['meta_description']);
    $featured = isset($_POST['featured']) ? (int) $_POST['featured'] : 0;
    $status = isset($_POST['status']) ? trim($_POST['status']) : 'draft';

    if (empty($title)) {
        $error = "Title is required.";
    } elseif ($category_id <= 0) {
        $error = "Please select a valid category.";
    } else {
        $slug = generateSlug($title);

        // unique slug check except current wallpaper
        $slugCheck = $conn->prepare("SELECT id FROM wallpapers WHERE slug = ? AND id != ? LIMIT 1");
        $slugCheck->bind_param("si", $slug, $id);
        $slugCheck->execute();
        $slugResult = $slugCheck->get_result();

        if ($slugResult->num_rows > 0) {
            $slug = $slug . '-' . time();
        }

        $updateStmt = $conn->prepare("UPDATE wallpapers 
            SET title = ?, slug = ?, category_id = ?, short_desc = ?, status = ?, tags = ?, resolution = ?, alt_text = ?, meta_title = ?, meta_description = ?, featured = ?
            WHERE id = ?");

        $updateStmt->bind_param(
            "ssisssssssii",
            $title,
            $slug,
            $category_id,
            $description,
            $status,
            $tags,
            $resolution,
            $alt_text,
            $meta_title,
            $meta_description,
            $featured,
            $id
        );

        if ($updateStmt->execute()) {
            header("Location: manage-wallpapers.php?updated=1");
            exit;
        } else {
            $error = "Update failed. Please try again.";
        }
    }

    // form refill ke liye local variable update
    $wallpaper['title'] = $title;
    $wallpaper['category_id'] = $category_id;
    $wallpaper['short_desc'] = $description;
    $wallpaper['tags'] = $tags;
    $wallpaper['resolution'] = $resolution;
    $wallpaper['alt_text'] = $alt_text;
    $wallpaper['meta_title'] = $meta_title;
    $wallpaper['meta_description'] = $meta_description;
    $wallpaper['featured'] = $featured;
    $wallpaper['status'] = $status;
}

// FETCH CATEGORIES
$categories = $conn->query("SELECT * FROM categories ORDER BY name ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Wallpaper</title>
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
            max-width: 1200px;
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
            font-size: 30px;
        }

        .topbar p {
            margin: 8px 0 0;
            color: #aaa;
        }

        .top-links a {
            color: #c7d2fe;
            text-decoration: none;
            margin-left: 14px;
            font-size: 14px;
        }

        .message {
            padding: 14px 16px;
            border-radius: 12px;
            margin-bottom: 18px;
            font-size: 14px;
        }

        .message.success {
            background: #14532d;
            color: #dcfce7;
            border: 1px solid #166534;
        }

        .message.error {
            background: #451a1a;
            color: #fecaca;
            border: 1px solid #7f1d1d;
        }

        .form-layout {
            display: grid;
            grid-template-columns: 1.3fr 0.9fr;
            gap: 24px;
        }

        .card {
            background: #18181b;
            border: 1px solid #27272a;
            border-radius: 18px;
            padding: 22px;
        }

        .card h2 {
            margin-top: 0;
            margin-bottom: 18px;
            font-size: 20px;
        }

        .preview-image {
            width: 100%;
            max-width: 260px;
            height: 320px;
            object-fit: cover;
            border-radius: 16px;
            display: block;
            margin-bottom: 18px;
            border: 1px solid #2f2f35;
            background: #111114;
        }

        .preview-meta {
            margin-bottom: 18px;
            color: #a1a1aa;
            font-size: 14px;
            line-height: 1.7;
        }

        .preview-meta strong {
            color: #fff;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            font-size: 14px;
            color: #bbb;
            margin-bottom: 8px;
        }

        input[type="text"],
        select,
        textarea {
            width: 100%;
            padding: 12px 14px;
            border-radius: 12px;
            border: 1px solid #2f2f35;
            background: #111114;
            color: #fff;
            outline: none;
        }

        textarea {
            min-height: 120px;
            resize: vertical;
        }

        input[type="text"]:focus,
        select:focus,
        textarea:focus {
            border-color: #4f46e5;
        }

        .submit-btn {
            background: #4f46e5;
            color: #fff;
            border: none;
            padding: 14px 20px;
            border-radius: 12px;
            cursor: pointer;
            font-size: 15px;
            font-weight: 600;
        }

        .submit-btn:hover {
            background: #4338ca;
        }

        .info-list {
            display: grid;
            gap: 14px;
            margin-top: 20px;
        }

        .info-box {
            background: #111114;
            border: 1px solid #2a2a30;
            border-radius: 14px;
            padding: 16px;
        }

        .info-box h3 {
            margin: 0 0 8px;
            font-size: 15px;
        }

        .info-box p {
            margin: 0;
            color: #aaa;
            font-size: 14px;
            line-height: 1.7;
        }

        .helper {
            color: #888;
            font-size: 12px;
            margin-top: 6px;
        }

        .status-badge {
            display: inline-block;
            padding: 6px 10px;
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

        @media (max-width: 900px) {
            .form-layout {
                grid-template-columns: 1fr;
            }

            .top-links a {
                margin-left: 0;
                margin-right: 14px;
            }

            .preview-image {
                max-width: 100%;
                height: auto;
            }
        }
    </style>
</head>
<body>

<div class="admin-wrap">
    <div class="topbar">
        <div>
            <h1>Edit Wallpaper</h1>
            <p>Update content, SEO fields, featured status and publishing details.</p>
        </div>

        <div class="top-links">
            <a href="dashboard.php">Dashboard</a>
            <a href="manage-wallpapers.php">Manage Wallpapers</a>
            <a href="../wallpaper/index.php?slug=<?php echo urlencode($wallpaper['slug']); ?>" target="_blank">View Live</a>
        </div>
    </div>

    <?php if (!empty($success)): ?>
        <div class="message success"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="message error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="form-layout">
            <div class="card">
                <h2>Wallpaper Details</h2>

                <div class="form-group">
                    <label>Title *</label>
                    <input type="text" name="title" required value="<?php echo htmlspecialchars($wallpaper['title']); ?>">
                </div>

                <div class="form-group">
                    <label>Category *</label>
                    <select name="category_id" required>
                        <option value="">Select Category</option>
                        <?php while ($cat = $categories->fetch_assoc()): ?>
                            <option value="<?php echo $cat['id']; ?>" <?php echo ($cat['id'] == $wallpaper['category_id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['name']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Short Description</label>
                    <textarea name="description"><?php echo htmlspecialchars($wallpaper['short_desc']); ?></textarea>
                </div>

                <div class="form-group">
                    <label>Tags</label>
                    <input type="text" name="tags" value="<?php echo htmlspecialchars($wallpaper['tags']); ?>">
                    <div class="helper">Separate tags using commas.</div>
                </div>

                <div class="form-group">
                    <label>Resolution</label>
                    <input type="text" name="resolution" value="<?php echo htmlspecialchars($wallpaper['resolution']); ?>">
                </div>

                <div class="form-group">
                    <label>Alt Text</label>
                    <input type="text" name="alt_text" value="<?php echo htmlspecialchars($wallpaper['alt_text']); ?>">
                </div>
            </div>

            <div class="card">
                <h2>SEO & Publishing</h2>

                <img class="preview-image" src="../<?php echo htmlspecialchars($wallpaper['thumb_path']); ?>" alt="Wallpaper Preview">

                <div class="preview-meta">
                    <div><strong>Current Slug:</strong> <?php echo htmlspecialchars($wallpaper['slug']); ?></div>
                    <div><strong>Views:</strong> <?php echo (int)$wallpaper['views']; ?></div>
                    <div><strong>Downloads:</strong> <?php echo (int)$wallpaper['downloads']; ?></div>
                    <div style="margin-top:8px;">
                        <span class="status-badge <?php echo ($wallpaper['status'] === 'published') ? 'published' : 'draft'; ?>">
                            <?php echo htmlspecialchars(ucfirst($wallpaper['status'])); ?>
                        </span>
                    </div>
                </div>

                <div class="form-group">
                    <label>Meta Title</label>
                    <input type="text" name="meta_title" value="<?php echo htmlspecialchars($wallpaper['meta_title']); ?>">
                </div>

                <div class="form-group">
                    <label>Meta Description</label>
                    <textarea name="meta_description"><?php echo htmlspecialchars($wallpaper['meta_description']); ?></textarea>
                </div>

                <div class="form-group">
                    <label>Featured</label>
                    <select name="featured">
                        <option value="0" <?php echo ($wallpaper['featured'] == 0) ? 'selected' : ''; ?>>No</option>
                        <option value="1" <?php echo ($wallpaper['featured'] == 1) ? 'selected' : ''; ?>>Yes</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Status</label>
                    <select name="status">
                        <option value="published" <?php echo ($wallpaper['status'] === 'published') ? 'selected' : ''; ?>>Published</option>
                        <option value="draft" <?php echo ($wallpaper['status'] === 'draft') ? 'selected' : ''; ?>>Draft</option>
                    </select>
                </div>

                <button type="submit" name="update_wallpaper" class="submit-btn">Update Wallpaper</button>

                <div class="info-list">
                    <div class="info-box">
                        <h3>Edit Tip</h3>
                        <p>Keep the title clear, descriptive, and keyword-rich for better ranking and discovery.</p>
                    </div>

                    <div class="info-box">
                        <h3>SEO Tip</h3>
                        <p>Improve meta title, meta description, tags and alt text to make search and indexing stronger.</p>
                    </div>

                    <div class="info-box">
                        <h3>Publishing Tip</h3>
                        <p>Use Draft when a wallpaper is not ready for public view. Use Featured for homepage highlight.</p>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

</body>
</html>