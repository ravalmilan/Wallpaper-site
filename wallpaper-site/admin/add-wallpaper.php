<?php
include("../includes/auth.php");
include("../includes/db.php");
include("../includes/functions.php");

$success = "";
$error = "";

if (isset($_POST['submit'])) {
    $title = trim($_POST['title'] ?? '');
    $category_id = (int) ($_POST['category_id'] ?? 0);
    $device_type = isset($_POST['device_type']) ? trim($_POST['device_type']) : 'desktop';
    $description = trim($_POST['description'] ?? '');
    $tags = trim($_POST['tags'] ?? '');
    $resolution = trim($_POST['resolution'] ?? '');
    $alt_text = trim($_POST['alt_text'] ?? '');
    $meta_title = trim($_POST['meta_title'] ?? '');
    $meta_description = trim($_POST['meta_description'] ?? '');
    $featured = isset($_POST['featured']) ? (int) $_POST['featured'] : 0;
    $status = isset($_POST['status']) ? trim($_POST['status']) : 'draft';

    $slug = generateSlug($title);

    $slugCheck = $conn->prepare("SELECT id FROM wallpapers WHERE slug = ? LIMIT 1");
    $slugCheck->bind_param("s", $slug);
    $slugCheck->execute();
    $slugResult = $slugCheck->get_result();

    if ($slugResult->num_rows > 0) {
        $slug = $slug . '-' . time();
    }
    $slugCheck->close();

    if (empty($title)) {
        $error = "Title is required.";
    } elseif ($category_id <= 0) {
        $error = "Please select a category.";
    } elseif (!in_array($device_type, ['desktop', 'mobile'], true)) {
        $error = "Please select a valid wallpaper type.";
    } elseif (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
        $error = "Please upload a valid image.";
    } else {
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
        $image_name = $_FILES['image']['name'];
        $tmp_name = $_FILES['image']['tmp_name'];

        $ext = strtolower(pathinfo($image_name, PATHINFO_EXTENSION));

        if (!in_array($ext, $allowedExtensions, true)) {
            $error = "Only JPG, JPEG, PNG, and WEBP files are allowed.";
        } else {
            $safeFileName = preg_replace('/[^a-zA-Z0-9_-]/', '-', pathinfo($image_name, PATHINFO_FILENAME));
            $new_name = time() . "_" . $safeFileName . "." . $ext;

            $fullDir = "../uploads/full/";

            if (!is_dir($fullDir)) {
                mkdir($fullDir, 0777, true);
            }

            $upload_path = $fullDir . $new_name;

            $image_db_path = "uploads/full/" . $new_name;
            $thumb_path = $image_db_path; // thumbnail ke jagah original image hi use hogi

            if (move_uploaded_file($tmp_name, $upload_path)) {
                $stmt = $conn->prepare("INSERT INTO wallpapers 
                    (title, slug, category_id, device_type, tags, resolution, image_path, thumb_path, alt_text, short_desc, meta_title, meta_description, featured, status) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

                $stmt->bind_param(
                    "ssisssssssssis",
                    $title,
                    $slug,
                    $category_id,
                    $device_type,
                    $tags,
                    $resolution,
                    $image_db_path,
                    $thumb_path,
                    $alt_text,
                    $description,
                    $meta_title,
                    $meta_description,
                    $featured,
                    $status
                );

                if ($stmt->execute()) {
                    $success = "Wallpaper uploaded successfully!";
                    $_POST = [];
                } else {
                    $error = "Database insert failed: " . $stmt->error;
                }

                $stmt->close();
            } else {
                $error = "Image upload failed.";
            }
        }
    }
}

$categories = $conn->query("SELECT * FROM categories ORDER BY name ASC");
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Wallpaper</title>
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

        textarea {
            min-height: 120px;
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

        .info-list {
            display: grid;
            gap: 14px;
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

        @media (max-width: 900px) {
            .form-layout {
                grid-template-columns: 1fr;
            }

            .top-links a {
                margin-left: 0;
                margin-right: 14px;
            }
        }
    </style>
</head>

<body>

    <div class="admin-wrap">
        <div class="topbar">
            <div>
                <h1>Add Wallpaper</h1>
                <p>Upload a new wallpaper with SEO-ready details and publishing controls.</p>
            </div>

            <div class="top-links">
                <a href="dashboard.php">Dashboard</a>
                <a href="manage-wallpapers.php">Manage Wallpapers</a>
                <a href="../index.php" target="_blank">View Website</a>
            </div>
        </div>

        <?php if (!empty($success)): ?>
            <div class="message success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="message error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
            <div class="form-layout">
                <div class="card">
                    <h2>Wallpaper Details</h2>

                    <div class="form-group">
                        <label>Title *</label>
                        <input type="text" name="title" required value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label>Category *</label>
                        <select name="category_id" required>
                            <option value="">Select Category</option>
                            <?php while ($row = $categories->fetch_assoc()): ?>
                                <option value="<?php echo $row['id']; ?>" <?php echo (isset($_POST['category_id']) && $_POST['category_id'] == $row['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($row['name']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Wallpaper Type *</label>
                        <select name="device_type" required>
                            <option value="desktop" <?php echo (($_POST['device_type'] ?? 'desktop') === 'desktop') ? 'selected' : ''; ?>>Desktop</option>
                            <option value="mobile" <?php echo (($_POST['device_type'] ?? '') === 'mobile') ? 'selected' : ''; ?>>Mobile</option>
                        </select>
                        <div class="helper">Choose Desktop for PC/laptop wallpapers and Mobile for phone wallpapers.</div>
                    </div>

                    <div class="form-group">
                        <label>Wallpaper Image *</label>
                        <input type="file" name="image" required>
                        <div class="helper">Allowed formats: JPG, JPEG, PNG, WEBP.</div>
                    </div>

                    <div class="form-group">
                        <label>Short Description</label>
                        <textarea name="description"><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                    </div>

                    <div class="form-group">
                        <label>Tags</label>
                        <input type="text" name="tags" placeholder="car, racing, sports car, dark" value="<?php echo htmlspecialchars($_POST['tags'] ?? ''); ?>">
                        <div class="helper">Separate tags using commas.</div>
                    </div>

                    <div class="form-group">
                        <label>Resolution *</label>
                        <select name="resolution" required>
                            <option value="">Select Resolution</option>
                            <option value="1920x1080" <?php echo (($_POST['resolution'] ?? '') == '1920x1080') ? 'selected' : ''; ?>>
                                Desktop (1920x1080)
                            </option>
                            <option value="1080x1920" <?php echo (($_POST['resolution'] ?? '') == '1080x1920') ? 'selected' : ''; ?>>
                                Mobile (1080x1920)
                            </option>
                        </select>
                        <div class="helper">Desktop = Landscape | Mobile = Portrait</div>
                    </div>

                    <div class="form-group">
                        <label>Alt Text</label>
                        <input type="text" name="alt_text" placeholder="Describe the wallpaper for SEO and accessibility" value="<?php echo htmlspecialchars($_POST['alt_text'] ?? ''); ?>">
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
                        <textarea name="meta_description"><?php echo htmlspecialchars($_POST['meta_description'] ?? ''); ?></textarea>
                    </div>

                    <div class="form-group">
                        <label>Featured</label>
                        <select name="featured">
                            <option value="0" <?php echo (($_POST['featured'] ?? '0') == '0') ? 'selected' : ''; ?>>No</option>
                            <option value="1" <?php echo (($_POST['featured'] ?? '') == '1') ? 'selected' : ''; ?>>Yes</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Status</label>
                        <select name="status">
                            <option value="published" <?php echo (($_POST['status'] ?? 'published') == 'published') ? 'selected' : ''; ?>>Published</option>
                            <option value="draft" <?php echo (($_POST['status'] ?? '') == 'draft') ? 'selected' : ''; ?>>Draft</option>
                        </select>
                    </div>

                    <button type="submit" name="submit" class="submit-btn">Upload Wallpaper</button>

                    <div class="info-list" style="margin-top:20px;">
                        <div class="info-box">
                            <h3>Best Practice</h3>
                            <p>Use a strong title, descriptive alt text, meaningful tags, and a short SEO-friendly description.</p>
                        </div>

                        <div class="info-box">
                            <h3>SEO Tip</h3>
                            <p>Desktop example: 4K Mountain Landscape Wallpaper for PC. Mobile example: AMOLED Space Wallpaper for Mobile.</p>
                        </div>

                        <div class="info-box">
                            <h3>Publishing Tip</h3>
                            <p>Set important wallpapers as Featured to highlight them on the homepage.</p>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>

</body>

</html>