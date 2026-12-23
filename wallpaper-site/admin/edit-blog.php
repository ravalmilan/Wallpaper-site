<?php
include("../includes/auth.php");
include("../includes/db.php");

$error = "";
$success = "";

function generateSlug($text)
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9\s-]/', '', $text);
    $text = preg_replace('/[\s-]+/', '-', $text);
    $text = trim($text, '-');
    return $text ?: 'blog-' . time();
}

function deleteOldImage($path)
{
    if (!empty($path)) {
        $fullPath = "../" . ltrim($path, '/');
        if (file_exists($fullPath) && is_file($fullPath)) {
            @unlink($fullPath);
        }
    }
}

if (!isset($_GET['id']) || empty($_GET['id'])) {
    die("Blog ID missing.");
}

$id = (int) $_GET['id'];

$stmt = $conn->prepare("SELECT * FROM blog_posts WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows !== 1) {
    die("Blog post not found.");
}

$blog = $result->fetch_assoc();

if (isset($_POST['update_blog'])) {
    $title = trim($_POST['title'] ?? '');
    $custom_slug = trim($_POST['slug'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $meta_title = trim($_POST['meta_title'] ?? '');
    $meta_description = trim($_POST['meta_description'] ?? '');
    $status = trim($_POST['status'] ?? 'draft');
    $remove_featured_image = isset($_POST['remove_featured_image']) ? 1 : 0;

    $featured_image = $blog['featured_image'];

    if (empty($title) || empty($content)) {
        $error = "Title and content are required.";
    } elseif (!in_array($status, ['published', 'draft'], true)) {
        $error = "Invalid status selected.";
    } else {
        $slug = !empty($custom_slug) ? generateSlug($custom_slug) : generateSlug($title);

        $slugCheck = $conn->prepare("SELECT id FROM blog_posts WHERE slug = ? AND id != ? LIMIT 1");
        $slugCheck->bind_param("si", $slug, $id);
        $slugCheck->execute();
        $slugResult = $slugCheck->get_result();

        if ($slugResult->num_rows > 0) {
            $slug = $slug . '-' . time();
        }

        if ($remove_featured_image && !empty($featured_image)) {
            deleteOldImage($featured_image);
            $featured_image = "";
        }

        if (isset($_FILES['featured_image']) && $_FILES['featured_image']['error'] === 0) {
            $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
            $image_name = $_FILES['featured_image']['name'];
            $tmp_name = $_FILES['featured_image']['tmp_name'];
            $image_size = $_FILES['featured_image']['size'];
            $ext = strtolower(pathinfo($image_name, PATHINFO_EXTENSION));

            if (!in_array($ext, $allowedExtensions, true)) {
                $error = "Featured image must be JPG, JPEG, PNG, or WEBP.";
            } elseif ($image_size > 10 * 1024 * 1024) {
                $error = "Featured image must be less than 10MB.";
            } else {
                $safeFileName = preg_replace('/[^a-zA-Z0-9_-]/', '-', pathinfo($image_name, PATHINFO_FILENAME));
                $safeFileName = trim($safeFileName, '-');
                $new_name = time() . "_" . ($safeFileName ?: 'blog-image') . "." . $ext;
                $upload_path = "../uploads/full/" . $new_name;

                if (move_uploaded_file($tmp_name, $upload_path)) {
                    if (!empty($blog['featured_image']) && $blog['featured_image'] !== $featured_image) {
                        deleteOldImage($blog['featured_image']);
                    } elseif (!empty($blog['featured_image']) && !$remove_featured_image) {
                        deleteOldImage($blog['featured_image']);
                    }

                    $featured_image = "uploads/full/" . $new_name;
                } else {
                    $error = "Featured image upload failed.";
                }
            }
        }

        if (empty($error)) {
            $updateStmt = $conn->prepare("UPDATE blog_posts 
                SET title = ?, slug = ?, content = ?, featured_image = ?, meta_title = ?, meta_description = ?, status = ?
                WHERE id = ?");

            $updateStmt->bind_param(
                "sssssssi",
                $title,
                $slug,
                $content,
                $featured_image,
                $meta_title,
                $meta_description,
                $status,
                $id
            );

            if ($updateStmt->execute()) {
                header("Location: blog.php?msg=updated");
                exit;
            } else {
                $error = "Update failed. Please try again.";
            }
        }
    }

    $blog['title'] = $title;
    $blog['slug'] = $slug ?? $blog['slug'];
    $blog['content'] = $content;
    $blog['meta_title'] = $meta_title;
    $blog['meta_description'] = $meta_description;
    $blog['status'] = $status;
    $blog['featured_image'] = $featured_image;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Blog Post</title>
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

        .top-links {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
        }

        .top-links a {
            color: #c7d2fe;
            text-decoration: none;
            font-size: 14px;
        }

        .top-links a:hover {
            color: #fff;
        }

        .message {
            padding: 14px 16px;
            border-radius: 12px;
            margin-bottom: 18px;
            font-size: 14px;
            border: 1px solid;
        }

        .message.error {
            background: #451a1a;
            color: #fecaca;
            border-color: #7f1d1d;
        }

        .message.success {
            background: #052e16;
            color: #bbf7d0;
            border-color: #166534;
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

        input[type="text"],
        input[type="file"],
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

        input[type="text"]:focus,
        select:focus,
        textarea:focus {
            border-color: #4f46e5;
        }

        textarea {
            min-height: 320px;
            resize: vertical;
        }

        .small-text {
            margin-top: 8px;
            color: #8f8f97;
            font-size: 12px;
            line-height: 1.6;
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
            width: 100%;
        }

        .submit-btn:hover {
            background: #4338ca;
        }

        .preview-image {
            width: 100%;
            max-width: 280px;
            border-radius: 16px;
            display: block;
            margin-bottom: 16px;
            border: 1px solid #2f2f35;
            background: #111114;
        }

        .checkbox-row {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 10px;
        }

        .checkbox-row input[type="checkbox"] {
            width: auto;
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

        .slug-preview,
        .blog-preview-link {
            background: #111114;
            border: 1px solid #2a2a30;
            border-radius: 12px;
            padding: 12px 14px;
            color: #cfcfcf;
            font-size: 13px;
            word-break: break-word;
        }

        .blog-preview-link a {
            color: #c7d2fe;
            text-decoration: none;
        }

        .blog-preview-link a:hover {
            color: #fff;
        }

        @media (max-width: 900px) {
            .form-layout {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>

<div class="wrap">
    <div class="topbar">
        <div>
            <h1>Edit Blog Post</h1>
            <p>Update blog content, SEO, featured image and publishing settings.</p>
        </div>

        <div class="top-links">
            <a href="dashboard.php">Dashboard</a>
            <a href="blog.php">Manage Blog</a>
            <?php if (!empty($blog['slug'])): ?>
                <a href="../blog/index.php?slug=<?php echo urlencode($blog['slug']); ?>" target="_blank">View Post</a>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($error): ?>
        <div class="message error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="message success"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
        <div class="form-layout">
            <div class="card">
                <h2>Blog Content</h2>

                <div class="form-group">
                    <label>Title *</label>
                    <input type="text" name="title" required value="<?php echo htmlspecialchars($blog['title']); ?>">
                </div>

                <div class="form-group">
                    <label>Slug</label>
                    <input type="text" name="slug" value="<?php echo htmlspecialchars($blog['slug']); ?>">
                    <div class="small-text">You can edit the slug manually or leave it based on the title.</div>
                </div>

                <div class="form-group">
                    <label>Current Blog URL</label>
                    <div class="blog-preview-link">
                        <a href="../blog/index.php?slug=<?php echo urlencode($blog['slug']); ?>" target="_blank">
                            ../blog/index.php?slug=<?php echo htmlspecialchars($blog['slug']); ?>
                        </a>
                    </div>
                </div>

                <div class="form-group">
                    <label>Featured Image</label>
                    <?php if (!empty($blog['featured_image'])): ?>
                        <img class="preview-image" src="../<?php echo htmlspecialchars($blog['featured_image']); ?>" alt="Blog Preview">
                    <?php endif; ?>

                    <input type="file" name="featured_image" accept=".jpg,.jpeg,.png,.webp">

                    <?php if (!empty($blog['featured_image'])): ?>
                        <label class="checkbox-row">
                            <input type="checkbox" name="remove_featured_image" value="1">
                            <span>Remove current featured image</span>
                        </label>
                    <?php endif; ?>

                    <div class="small-text">Allowed: JPG, JPEG, PNG, WEBP. Max size: 10MB.</div>
                </div>

                <div class="form-group">
                    <label>Content *</label>
                    <textarea name="content" required><?php echo htmlspecialchars($blog['content']); ?></textarea>
                </div>
            </div>

            <div class="card">
                <h2>SEO & Publishing</h2>

                <div class="form-group">
                    <label>Meta Title</label>
                    <input type="text" name="meta_title" value="<?php echo htmlspecialchars($blog['meta_title']); ?>">
                    <div class="small-text">Recommended around 50–60 characters.</div>
                </div>

                <div class="form-group">
                    <label>Meta Description</label>
                    <textarea name="meta_description" style="min-height:120px;"><?php echo htmlspecialchars($blog['meta_description']); ?></textarea>
                    <div class="small-text">Recommended around 140–160 characters.</div>
                </div>

                <div class="form-group">
                    <label>Status</label>
                    <select name="status">
                        <option value="published" <?php echo ($blog['status'] === 'published') ? 'selected' : ''; ?>>Published</option>
                        <option value="draft" <?php echo ($blog['status'] === 'draft') ? 'selected' : ''; ?>>Draft</option>
                    </select>
                </div>

                <button type="submit" name="update_blog" class="submit-btn">Update Blog Post</button>

                <div class="info-box">
                    <h3>SEO Tip</h3>
                    <p>Keep the title clear, slug short, and meta description natural. Use the featured image only when it matches the article topic and looks clean in the blog listing.</p>
                </div>

                <div class="info-box">
                    <h3>Publishing Note</h3>
                    <p>If a post is set to draft, it will stay saved in admin but won’t appear publicly on the blog page.</p>
                </div>
            </div>
        </div>
    </form>
</div>

</body>
</html>