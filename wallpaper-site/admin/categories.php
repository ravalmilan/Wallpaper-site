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
    return $text ?: 'category-' . time();
}

// Success/error from redirect
if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'added') {
        $success = "Category added successfully!";
    } elseif ($_GET['msg'] === 'updated') {
        $success = "Category updated successfully!";
    } elseif ($_GET['msg'] === 'deleted') {
        $success = "Category deleted successfully!";
    } elseif ($_GET['msg'] === 'delete-blocked') {
        $error = "Cannot delete category with wallpapers.";
    }
}

// ADD CATEGORY
if (isset($_POST['add_category'])) {
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if ($name === '') {
        $error = "Category name is required.";
    } elseif (strlen($name) < 2) {
        $error = "Category name must be at least 2 characters.";
    } else {
        $slug = generateSlug($name);

        // Same name check
        $nameCheck = $conn->prepare("SELECT id FROM categories WHERE LOWER(name) = LOWER(?) LIMIT 1");
        $nameCheck->bind_param("s", $name);
        $nameCheck->execute();
        $nameResult = $nameCheck->get_result();

        if ($nameResult->num_rows > 0) {
            $error = "This category already exists.";
        } else {
            // Same slug check
            $slugCheck = $conn->prepare("SELECT id FROM categories WHERE slug = ? LIMIT 1");
            $slugCheck->bind_param("s", $slug);
            $slugCheck->execute();
            $slugResult = $slugCheck->get_result();

            if ($slugResult->num_rows > 0) {
                $error = "A similar category already exists.";
            } else {
                $stmt = $conn->prepare("INSERT INTO categories (name, slug, description) VALUES (?, ?, ?)");
                $stmt->bind_param("sss", $name, $slug, $description);

                if ($stmt->execute()) {
                    header("Location: categories.php?msg=added");
                    exit;
                } else {
                    $error = "Insert failed.";
                }

                $stmt->close();
            }

            $slugCheck->close();
        }

        $nameCheck->close();
    }
}

// DELETE CATEGORY
if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];

    $check = $conn->prepare("SELECT COUNT(*) as total FROM wallpapers WHERE category_id = ?");
    $check->bind_param("i", $id);
    $check->execute();
    $res = $check->get_result()->fetch_assoc();
    $check->close();

    if ($res['total'] > 0) {
        header("Location: categories.php?msg=delete-blocked");
        exit;
    } else {
        $stmt = $conn->prepare("DELETE FROM categories WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();

        header("Location: categories.php?msg=deleted");
        exit;
    }
}

// SEARCH
$search = trim($_GET['search'] ?? '');

if ($search !== '') {
    $searchLike = "%" . $search . "%";
    $stmt = $conn->prepare("
        SELECT categories.*, 
        (SELECT COUNT(*) FROM wallpapers WHERE wallpapers.category_id = categories.id) AS total_wallpapers
        FROM categories
        WHERE name LIKE ? OR slug LIKE ? OR description LIKE ?
        ORDER BY name ASC
    ");
    $stmt->bind_param("sss", $searchLike, $searchLike, $searchLike);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query("
        SELECT categories.*, 
        (SELECT COUNT(*) FROM wallpapers WHERE wallpapers.category_id = categories.id) AS total_wallpapers
        FROM categories
        ORDER BY name ASC
    ");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Categories</title>
    <style>
        body {
            background: #0f0f10;
            color: #fff;
            font-family: Arial, sans-serif;
            margin: 0;
        }

        * {
            box-sizing: border-box;
        }

        .wrap {
            width: 92%;
            max-width: 1100px;
            margin: 30px auto;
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

        .card {
            background: #18181b;
            border: 1px solid #27272a;
            border-radius: 16px;
            padding: 20px;
            margin-bottom: 20px;
        }

        input, textarea {
            width: 100%;
            padding: 12px;
            border-radius: 10px;
            border: 1px solid #2f2f35;
            background: #111114;
            color: #fff;
            margin-bottom: 12px;
            box-sizing: border-box;
            outline: none;
        }

        input:focus, textarea:focus {
            border-color: #4f46e5;
        }

        .search-row {
            display: grid;
            grid-template-columns: 1fr auto auto;
            gap: 10px;
            margin-bottom: 10px;
        }

        button, .btn-reset {
            background: #4f46e5;
            color: #fff;
            border: none;
            padding: 12px 18px;
            border-radius: 10px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }

        button:hover, .btn-reset:hover {
            background: #4338ca;
        }

        .btn-reset {
            background: #27272a;
        }

        .btn-reset:hover {
            background: #3a3a3f;
        }

        .table-wrap {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 850px;
        }

        th, td {
            padding: 12px;
            border-bottom: 1px solid #2a2a2a;
            text-align: left;
            vertical-align: top;
        }

        th {
            color: #bbb;
        }

        .badge {
            font-size: 12px;
            background: #27272a;
            padding: 4px 8px;
            border-radius: 6px;
            display: inline-block;
        }

        .delete {
            color: #f87171;
            text-decoration: none;
            margin-right: 12px;
        }

        .edit {
            color: #93c5fd;
            text-decoration: none;
            margin-right: 12px;
        }

        .message {
            padding: 12px;
            border-radius: 10px;
            margin-bottom: 15px;
        }

        .success {
            background: #14532d;
            color: #bbf7d0;
        }

        .error {
            background: #451a1a;
            color: #fecaca;
        }

        .desc {
            color: #a1a1aa;
            font-size: 13px;
            line-height: 1.6;
            max-width: 320px;
        }

        .muted {
            color: #888;
            font-size: 13px;
        }

        @media (max-width: 768px) {
            .search-row {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>

<div class="wrap">

    <div class="topbar">
        <h1>Categories</h1>
        <div>
            <a href="dashboard.php">Dashboard</a>
            <a href="manage-wallpapers.php">Wallpapers</a>
        </div>
    </div>

    <?php if ($success): ?>
        <div class="message success"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="message error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <div class="card">
        <h2>Add Category</h2>

        <form method="POST">
            <input
                type="text"
                name="name"
                placeholder="Category Name"
                required
                value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>">

            <textarea
                name="description"
                placeholder="Category description (SEO friendly)"><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>

            <button type="submit" name="add_category">Add Category</button>
        </form>
    </div>

    <div class="card">
        <h2>All Categories</h2>

        <form method="GET" class="search-row">
            <input
                type="text"
                name="search"
                placeholder="Search by name, slug or description..."
                value="<?php echo htmlspecialchars($search); ?>">
            <button type="submit">Search</button>
            <a href="categories.php" class="btn-reset">Reset</a>
        </form>

        <div class="table-wrap">
            <table>
                <tr>
                    <th>#</th>
                    <th>Name</th>
                    <th>Slug</th>
                    <th>Description</th>
                    <th>Wallpapers</th>
                    <th>Action</th>
                </tr>

                <?php if ($result && $result->num_rows > 0): ?>
                    <?php $serial = 1; ?>
                    <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $serial++; ?></td>
                        <td><?php echo htmlspecialchars($row['name']); ?></td>
                        <td><?php echo htmlspecialchars($row['slug']); ?></td>
                        <td class="desc">
                            <?php echo !empty($row['description']) ? htmlspecialchars($row['description']) : '—'; ?>
                        </td>
                        <td><span class="badge"><?php echo (int)$row['total_wallpapers']; ?></span></td>
                        <td>
                            <a class="edit" href="edit-category.php?id=<?php echo $row['id']; ?>">Edit</a>
                            <a class="delete" href="?delete=<?php echo $row['id']; ?>" onclick="return confirm('Delete this category?')">Delete</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="muted">No categories found.</td>
                    </tr>
                <?php endif; ?>
            </table>
        </div>

    </div>

</div>

</body>
</html>