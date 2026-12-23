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
    return $text ?: 'blog-' . time();
}

if (isset($_POST['submit'])) {
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);
    $meta_title = trim($_POST['meta_title']);
    $meta_description = trim($_POST['meta_description']);
    $status = trim($_POST['status']);

    $featured_image = "";

    if (empty($title) || empty($content)) {
        $error = "Title and content are required.";
    } else {
        $slug = generateSlug($title);

        $slugCheck = $conn->prepare("SELECT id FROM blog_posts WHERE slug = ? LIMIT 1");
        $slugCheck->bind_param("s", $slug);
        $slugCheck->execute();
        $slugResult = $slugCheck->get_result();

        if ($slugResult->num_rows > 0) {
            $slug = $slug . '-' . time();
        }

        if (isset($_FILES['featured_image']) && $_FILES['featured_image']['error'] === 0) {
            $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
            $image_name = $_FILES['featured_image']['name'];
            $tmp_name = $_FILES['featured_image']['tmp_name'];
            $image_size = $_FILES['featured_image']['size'];
            $ext = strtolower(pathinfo($image_name, PATHINFO_EXTENSION));

            if (!in_array($ext, $allowedExtensions)) {
                $error = "Featured image must be JPG, JPEG, PNG, or WEBP.";
            } elseif ($image_size > 10 * 1024 * 1024) {
                $error = "Featured image must be less than 10MB.";
            } else {
                $safeFileName = preg_replace('/[^a-zA-Z0-9_-]/', '-', pathinfo($image_name, PATHINFO_FILENAME));
                $new_name = time() . "_" . $safeFileName . "." . $ext;
                $upload_path = "../uploads/full/" . $new_name;

                if (move_uploaded_file($tmp_name, $upload_path)) {
                    $featured_image = "uploads/full/" . $new_name;
                } else {
                    $error = "Featured image upload failed.";
                }
            }
        }

        if (empty($error)) {
            $stmt = $conn->prepare("INSERT INTO blog_posts 
                (title, slug, content, featured_image, meta_title, meta_description, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?)");

            $stmt->bind_param(
                "sssssss",
                $title,
                $slug,
                $content,
                $featured_image,
                $meta_title,
                $meta_description,
                $status
            );

            if ($stmt->execute()) {
                header("Location: blog.php?msg=added");
                exit;
            } else {
                $error = "Database insert failed.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Blog Post</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #0f0f10;
            color: #fff;
        }
        .wrap {
            width: 92%;
            max-width: 1200px;
            margin: 30px auto;
        }
        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            flex-wrap: wrap;
            margin-bottom: 24px;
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
        .error {
            background: #451a1a;
            color: #fecaca;
            border: 1px solid #7f1d1d;
        }
        .form-layout {
            display: grid;
            grid-template-columns: 1.4fr 0.9fr;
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
        .form-group {
            margin-bottom: 18px;
        }
        .form-group label {
            display: block;
            font-size: 14px;
            color: #bbb;
            margin-bottom: 8px;
        }
        input[type="text"], input[type="file"], select, textarea {
            width: 100%;
            padding: 12px 14px;
            border-radius: 12px;
            border: 1px solid #2f2f35;
            background: #111114;
            color: #fff;
            outline: none;
        }
        textarea {
            min-height: 320px;
            resize: vertical;
        }
        input[type="text"]:focus,
        input[type="file"]:focus,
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
        .helper {
            color: #888;
            font-size: 12px;
            margin-top: 6px;
        }
        .info-box {
            background: #111114;
            border: 1px solid #2a2a30;
            border-radius: 14px;
            padding: 16px;
            margin-top: 14px;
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
        @media (max-width: 900px) {
            .form-layout { grid-template-columns: 1fr; }
            .top-links a { margin-left: 0; margin-right: 14px; }
        }
    </style>
</head>
<body>

<div class="wrap">
    <div class="topbar">
        <div>
            <h1>Add Blog Post</h1>
            <p>Create SEO blog content for traffic and authority.</p>
        </div>

        <div class="top-links">
            <a href="dashboard.php">Dashboard</a>
            <a href="blog.php">Manage Blog</a>
        </div>
    </div>

    <?php if ($error): ?>
        <div class="message error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
        <div class="form-layout">
            <div class="card">
                <h2>Blog Content</h2>

                <div class="form-group">
                    <label>Title *</label>
                    <input type="text" name="title" required value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label>Featured Image</label>
                    <input type="file" name="featured_image">
                    <div class="helper">Optional. JPG, JPEG, PNG, WEBP. Max 10MB.</div>
                </div>

                <div class="form-group">
                    <label>Content *</label>
                    <textarea name="content" required><?php echo htmlspecialchars($_POST['content'] ?? ''); ?></textarea>
                </div>
            </div>

            <div class="card">
                <h2>SEO & Publishing</h2>

                <div class="form-group">
                    <label>Meta Title</label>
                    <input type="text" name="meta_title" value="<?php echo htmlspecialchars($_POST['meta_title'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label>Meta Description</label>
                    <textarea name="meta_description" style="min-height:120px;"><?php echo htmlspecialchars($_POST['meta_description'] ?? ''); ?></textarea>
                </div>

                <div class="form-group">
                    <label>Status</label>
                    <select name="status">
                        <option value="published" <?php echo (($_POST['status'] ?? 'published') === 'published') ? 'selected' : ''; ?>>Published</option>
                        <option value="draft" <?php echo (($_POST['status'] ?? '') === 'draft') ? 'selected' : ''; ?>>Draft</option>
                    </select>
                </div>

                <button type="submit" name="submit" class="submit-btn">Publish Blog Post</button>

                <div class="info-box">
                    <h3>Best Practice</h3>
                    <p>Write helpful, keyword-focused blog posts like wallpaper guides, category explainers and curated collections.</p>
                </div>

                <div class="info-box">
                    <h3>SEO Tip</h3>
                    <p>Use a strong title, meta title and meta description to improve blog visibility in search results.</p>
                </div>
            </div>
        </div>
    </form>
</div>

</body>
</html>