<?php
include("../includes/auth.php");
include("../includes/db.php");

$error = "";

function generateSlug($text)
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9\s-]/', '', $text);
    $text = preg_replace('/[\s-]+/', '-', $text);
    return $text ?: 'category-' . time();
}

if (!isset($_GET['id']) || empty($_GET['id'])) {
    die("Category ID missing.");
}

$id = (int) $_GET['id'];

// Fetch current category
$stmt = $conn->prepare("SELECT * FROM categories WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows !== 1) {
    die("Category not found.");
}

$category = $result->fetch_assoc();

// Update category
if (isset($_POST['update_category'])) {
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);

    if (empty($name)) {
        $error = "Category name is required.";
    } else {
        $slug = generateSlug($name);

        $slugCheck = $conn->prepare("SELECT id FROM categories WHERE slug = ? AND id != ? LIMIT 1");
        $slugCheck->bind_param("si", $slug, $id);
        $slugCheck->execute();
        $slugResult = $slugCheck->get_result();

        if ($slugResult->num_rows > 0) {
            $slug = $slug . '-' . time();
        }

        $updateStmt = $conn->prepare("UPDATE categories SET name = ?, slug = ?, description = ? WHERE id = ?");
        $updateStmt->bind_param("sssi", $name, $slug, $description, $id);

        if ($updateStmt->execute()) {
            header("Location: categories.php?msg=updated");
            exit;
        } else {
            $error = "Update failed.";
        }
    }

    $category['name'] = $name;
    $category['description'] = $description;
    $category['slug'] = $slug ?? $category['slug'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Category</title>
    <style>
        body {
            background: #0f0f10;
            color: #fff;
            font-family: Arial, sans-serif;
            margin: 0;
        }

        .wrap {
            width: 92%;
            max-width: 800px;
            margin: 30px auto;
        }

        .card {
            background: #18181b;
            border: 1px solid #27272a;
            border-radius: 16px;
            padding: 22px;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            gap: 20px;
            flex-wrap: wrap;
        }

        .topbar a {
            color: #c7d2fe;
            text-decoration: none;
            margin-left: 12px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            color: #bbb;
            font-size: 14px;
        }

        input, textarea {
            width: 100%;
            padding: 12px;
            border-radius: 10px;
            border: 1px solid #2f2f35;
            background: #111114;
            color: #fff;
            margin-bottom: 16px;
            box-sizing: border-box;
        }

        textarea {
            min-height: 120px;
            resize: vertical;
        }

        button {
            background: #4f46e5;
            color: #fff;
            border: none;
            padding: 12px 18px;
            border-radius: 10px;
            cursor: pointer;
        }

        button:hover {
            background: #4338ca;
        }

        .message {
            padding: 12px;
            border-radius: 10px;
            margin-bottom: 15px;
            background: #451a1a;
            color: #fecaca;
        }

        .meta-box {
            background: #111114;
            border: 1px solid #2a2a2a;
            border-radius: 12px;
            padding: 14px;
            margin-bottom: 20px;
            color: #aaa;
            font-size: 14px;
            line-height: 1.7;
        }

        .meta-box strong {
            color: #fff;
        }
    </style>
</head>
<body>

<div class="wrap">

    <div class="topbar">
        <h1>Edit Category</h1>
        <div>
            <a href="dashboard.php">Dashboard</a>
            <a href="categories.php">Back to Categories</a>
        </div>
    </div>

    <?php if ($error): ?>
        <div class="message"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <div class="card">
        <div class="meta-box">
            <div><strong>Current Slug:</strong> <?php echo htmlspecialchars($category['slug']); ?></div>
        </div>

        <form method="POST">
            <label>Category Name</label>
            <input type="text" name="name" required value="<?php echo htmlspecialchars($category['name']); ?>">

            <label>Description</label>
            <textarea name="description"><?php echo htmlspecialchars($category['description']); ?></textarea>

            <button type="submit" name="update_category">Update Category</button>
        </form>
    </div>

</div>

</body>
</html>