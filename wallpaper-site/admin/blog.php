<?php
include("../includes/auth.php");
include("../includes/db.php");

$success = "";
$error = "";

if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'added') $success = "Blog post added successfully!";
    if ($_GET['msg'] === 'updated') $success = "Blog post updated successfully!";
    if ($_GET['msg'] === 'deleted') $success = "Blog post deleted successfully!";
}

if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];

    $stmt = $conn->prepare("DELETE FROM blog_posts WHERE id = ?");
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        header("Location: blog.php?msg=deleted");
        exit;
    } else {
        $error = "Delete failed.";
    }
}

$result = $conn->query("SELECT * FROM blog_posts ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Blog</title>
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
            text-decoration: none;
            color: #fff;
            background: #27272a;
            padding: 10px 14px;
            border-radius: 10px;
            margin-left: 10px;
            font-size: 14px;
        }
        .top-links a.primary {
            background: #4f46e5;
        }
        .message {
            padding: 14px 16px;
            border-radius: 12px;
            margin-bottom: 18px;
            font-size: 14px;
        }
        .success {
            background: #14532d;
            color: #dcfce7;
            border: 1px solid #166534;
        }
        .error {
            background: #451a1a;
            color: #fecaca;
            border: 1px solid #7f1d1d;
        }
        .card {
            background: #18181b;
            border: 1px solid #27272a;
            border-radius: 18px;
            padding: 20px;
        }
        .table-wrap {
            overflow-x: auto;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 900px;
        }
        th, td {
            padding: 14px 10px;
            border-bottom: 1px solid #2a2a2a;
            text-align: left;
            vertical-align: top;
        }
        th {
            color: #aaa;
            font-size: 14px;
        }
        .status-badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 600;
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
            text-decoration: none;
            margin-right: 12px;
            font-size: 14px;
        }
        .edit { color: #93c5fd; }
        .view { color: #c7d2fe; }
        .delete { color: #f87171; }
        .excerpt {
            color: #aaa;
            font-size: 13px;
            line-height: 1.6;
            max-width: 320px;
        }
    </style>
</head>
<body>

<div class="wrap">
    <div class="topbar">
        <div>
            <h1>Manage Blog</h1>
            <p>Create, edit and publish SEO blog posts for traffic growth.</p>
        </div>

        <div class="top-links">
            <a href="dashboard.php">Dashboard</a>
            <a class="primary" href="add-blog.php">+ Add Blog Post</a>
        </div>
    </div>

    <?php if ($success): ?>
        <div class="message success"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="message error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <div class="card">
        <div class="table-wrap">
            <table>
                <tr>
                    <th>Title</th>
                    <th>Slug</th>
                    <th>Status</th>
                    <th>Excerpt</th>
                    <th>Created</th>
                    <th>Action</th>
                </tr>

                <?php if ($result && $result->num_rows > 0): ?>
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['title']); ?></td>
                            <td><?php echo htmlspecialchars($row['slug']); ?></td>
                            <td>
                                <span class="status-badge <?php echo $row['status'] === 'published' ? 'published' : 'draft'; ?>">
                                    <?php echo htmlspecialchars(ucfirst($row['status'])); ?>
                                </span>
                            </td>
                            <td class="excerpt">
                                <?php
                                $plain = strip_tags($row['content']);
                                echo htmlspecialchars(mb_strimwidth($plain, 0, 120, '...'));
                                ?>
                            </td>
                            <td><?php echo htmlspecialchars($row['created_at']); ?></td>
                            <td>
                                <a class="action-link edit" href="edit-blog.php?id=<?php echo $row['id']; ?>">Edit</a>
                                <a class="action-link view" href="../blog/index.php?slug=<?php echo urlencode($row['slug']); ?>" target="_blank">View</a>
                                <a class="action-link delete" href="?delete=<?php echo $row['id']; ?>" onclick="return confirm('Delete this blog post?')">Delete</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6">No blog posts found.</td>
                    </tr>
                <?php endif; ?>
            </table>
        </div>
    </div>
</div>

</body>
</html>