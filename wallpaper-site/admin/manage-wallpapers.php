<?php
include("../includes/auth.php");
include("../includes/db.php");

// DELETE WALLPAPER
if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];

    $stmt = $conn->prepare("SELECT image_path, thumb_path FROM wallpapers WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $resultImg = $stmt->get_result();

    if ($resultImg->num_rows === 1) {
        $wallpaper = $resultImg->fetch_assoc();

        $fullImage = "../" . $wallpaper['image_path'];
        $thumbImage = "../" . $wallpaper['thumb_path'];

        if (file_exists($fullImage)) {
            unlink($fullImage);
        }

        if ($thumbImage !== $fullImage && file_exists($thumbImage)) {
            unlink($thumbImage);
        }

        $deleteStmt = $conn->prepare("DELETE FROM wallpapers WHERE id = ?");
        $deleteStmt->bind_param("i", $id);
        $deleteStmt->execute();
        $deleteStmt->close();
    }

    $stmt->close();

    header("Location: manage-wallpapers.php");
    exit;
}

// FILTER VALUES
$search = trim($_GET['search'] ?? '');
$categoryFilter = isset($_GET['category']) ? (int) $_GET['category'] : 0;
$statusFilter = trim($_GET['status'] ?? '');

// CATEGORY LIST FOR FILTER
$categories = $conn->query("SELECT id, name FROM categories ORDER BY name ASC");

// MAIN QUERY
$sql = "SELECT wallpapers.*, categories.name AS category_name
        FROM wallpapers
        JOIN categories ON wallpapers.category_id = categories.id
        WHERE 1=1";

$params = [];
$types = "";

if ($search !== '') {
    $sql .= " AND (wallpapers.title LIKE ? OR wallpapers.slug LIKE ? OR wallpapers.tags LIKE ?)";
    $searchLike = "%" . $search . "%";
    $params[] = $searchLike;
    $params[] = $searchLike;
    $params[] = $searchLike;
    $types .= "sss";
}

if ($categoryFilter > 0) {
    $sql .= " AND wallpapers.category_id = ?";
    $params[] = $categoryFilter;
    $types .= "i";
}

if ($statusFilter !== '' && in_array($statusFilter, ['published', 'draft'])) {
    $sql .= " AND wallpapers.status = ?";
    $params[] = $statusFilter;
    $types .= "s";
}

$sql .= " ORDER BY wallpapers.id DESC";

$stmt = $conn->prepare($sql);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Wallpapers</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #111;
            color: #fff;
            margin: 0;
        }

        * {
            box-sizing: border-box;
        }

        .admin-wrap {
            width: 95%;
            max-width: 1300px;
            margin: 30px auto;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            gap: 15px;
            flex-wrap: wrap;
        }

        .topbar a {
            color: #fff;
            text-decoration: none;
            margin-left: 12px;
        }

        .btn {
            display: inline-block;
            background: #4f46e5;
            color: #fff;
            text-decoration: none;
            padding: 10px 16px;
            border-radius: 8px;
            border: none;
            cursor: pointer;
        }

        .btn-secondary {
            display: inline-block;
            background: #27272a;
            color: #fff;
            text-decoration: none;
            padding: 10px 16px;
            border-radius: 8px;
            border: none;
            cursor: pointer;
        }

        .filter-box {
            background: #1c1c1c;
            border-radius: 12px;
            padding: 16px;
            margin-bottom: 20px;
        }

        .filter-form {
            display: grid;
            grid-template-columns: 1.5fr 1fr 1fr auto auto;
            gap: 12px;
        }

        .filter-form input,
        .filter-form select {
            width: 100%;
            padding: 11px 12px;
            border-radius: 8px;
            border: 1px solid #2f2f35;
            background: #111114;
            color: #fff;
            outline: none;
        }

        .filter-form input:focus,
        .filter-form select:focus {
            border-color: #4f46e5;
        }

        .table-wrap {
            overflow-x: auto;
            background: #1c1c1c;
            border-radius: 12px;
            padding: 15px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 950px;
        }

        th,
        td {
            padding: 14px 10px;
            border-bottom: 1px solid #2a2a2a;
            text-align: left;
            vertical-align: middle;
        }

        th {
            color: #bbb;
            font-size: 14px;
        }

        td img {
            width: 70px;
            height: 90px;
            object-fit: cover;
            border-radius: 8px;
            background: #222;
        }

        .status {
            padding: 5px 10px;
            border-radius: 999px;
            font-size: 12px;
            display: inline-block;
        }

        .published {
            background: #14532d;
            color: #bbf7d0;
        }

        .draft {
            background: #3f3f46;
            color: #e4e4e7;
        }

        .action-link {
            color: #93c5fd;
            text-decoration: none;
            margin-right: 12px;
        }

        .meta-text {
            color: #aaa;
            font-size: 13px;
        }

        @media (max-width: 900px) {
            .filter-form {
                grid-template-columns: 1fr;
            }

            .topbar a {
                margin-left: 0;
                margin-right: 12px;
            }
        }
    </style>
</head>

<body>

    <div class="admin-wrap">
        <div class="topbar">
            <div>
                <h1 style="margin:0;">Manage Wallpapers</h1>
                <p style="margin:8px 0 0; color:#bbb;">All uploaded wallpapers</p>
            </div>
            <div>
                <a class="btn" href="add-wallpaper.php">Add New</a>
                <a href="dashboard.php">Dashboard</a>
            </div>
        </div>

        <div class="filter-box">
            <form method="GET" class="filter-form">
                <input
                    type="text"
                    name="search"
                    placeholder="Search by title, slug, or tags..."
                    value="<?php echo htmlspecialchars($search); ?>">

                <select name="category">
                    <option value="0">All Categories</option>
                    <?php
                    if ($categories && $categories->num_rows > 0):
                        while ($cat = $categories->fetch_assoc()):
                    ?>
                            <option value="<?php echo $cat['id']; ?>" <?php echo ($categoryFilter === (int)$cat['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['name']); ?>
                            </option>
                    <?php
                        endwhile;
                    endif;
                    ?>
                </select>

                <select name="status">
                    <option value="">All Status</option>
                    <option value="published" <?php echo ($statusFilter === 'published') ? 'selected' : ''; ?>>Published</option>
                    <option value="draft" <?php echo ($statusFilter === 'draft') ? 'selected' : ''; ?>>Draft</option>
                </select>

                <button type="submit" class="btn">Search</button>
                <a href="manage-wallpapers.php" class="btn-secondary">Reset</a>
            </form>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Preview</th>
                        <th>Title</th>
                        <th>Category</th>
                        <th>Status</th>
                        <th>Views</th>
                        <th>Downloads</th>
                        <th>Created</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result && $result->num_rows > 0): ?>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <img src="../<?php echo htmlspecialchars($row['thumb_path']); ?>" alt="<?php echo htmlspecialchars($row['title']); ?>">
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($row['title']); ?></strong><br>
                                    <span class="meta-text"><?php echo htmlspecialchars($row['slug']); ?></span>
                                </td>
                                <td><?php echo htmlspecialchars($row['category_name']); ?></td>
                                <td>
                                    <span class="status <?php echo $row['status'] === 'published' ? 'published' : 'draft'; ?>">
                                        <?php echo htmlspecialchars($row['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo (int) $row['views']; ?></td>
                                <td><?php echo (int) $row['downloads']; ?></td>
                                <td><?php echo htmlspecialchars($row['created_at']); ?></td>
                                <td>
                                    <a class="action-link" href="edit-wallpaper.php?id=<?php echo $row['id']; ?>">Edit</a>
                                    <a class="action-link" href="../wallpapers/index.php?slug=<?php echo urlencode($row['slug']); ?>" target="_blank">View</a>
                                    <a class="action-link" href="?delete=<?php echo $row['id']; ?>" onclick="return confirm('Are you sure you want to delete this wallpaper?')">Delete</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8">No wallpapers found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</body>

</html>