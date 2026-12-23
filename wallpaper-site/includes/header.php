<?php
if (!isset($pageTitle)) {
    $pageTitle = "WallPixel";
}
if (!isset($pageDescription)) {
    $pageDescription = "Download high quality wallpapers for mobile and desktop.";
}
if (!defined('BASE_URL')) {
    define('BASE_URL', '/wallpaper-site/');
}

$currentPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

function isNavActive($path, $targets)
{
    foreach ($targets as $target) {
        if ($path === $target) {
            return true;
        }
    }
    return false;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle); ?></title>
    <meta name="description" content="<?php echo htmlspecialchars($pageDescription); ?>">

    <style>
        * {
            box-sizing: border-box;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            font-family: Arial, sans-serif;
            background: #0f0f10;
            color: #fff;
            margin: 0;
            padding: 0;
        }

        .wrap {
            width: 92%;
            max-width: 1200px;
            margin: 0 auto;
        }

        .site-header {
            position: sticky;
            top: 0;
            z-index: 1000;
            background: rgba(15, 15, 16, 0.92);
            backdrop-filter: blur(14px);
            border-bottom: 1px solid #232329;
        }

        .header-flex {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            min-height: 74px;
            padding: 12px 0;
        }

        .logo a {
            color: #fff;
            text-decoration: none;
            font-size: 28px;
            font-weight: 800;
            letter-spacing: -0.6px;
        }

        .header-right {
            display: flex;
            align-items: center;
            gap: 18px;
            flex: 1;
            justify-content: flex-end;
        }

        .nav {
            display: flex;
            align-items: center;
            gap: 18px;
            flex-wrap: wrap;
        }

        .nav a {
            color: #cfcfd4;
            text-decoration: none;
            font-size: 14px;
            transition: 0.2s ease;
            position: relative;
        }

        .nav a:hover,
        .nav a.active {
            color: #fff;
        }

        .nav a::after {
            content: "";
            position: absolute;
            left: 0;
            bottom: -6px;
            width: 0;
            height: 2px;
            background: #4f46e5;
            transition: width 0.2s ease;
        }

        .nav a:hover::after,
        .nav a.active::after {
            width: 100%;
        }

        .search-box {
            position: relative;
            min-width: 260px;
        }

        .search-box form {
            margin: 0;
        }

        .search-box input {
            width: 100%;
            padding: 11px 14px;
            padding-right: 42px;
            border-radius: 12px;
            border: 1px solid #2f2f35;
            background: #18181b;
            color: #fff;
            outline: none;
            transition: 0.2s ease;
            font-size: 14px;
        }

        .search-box input::placeholder {
            color: #8f8f97;
        }

        .search-box input:focus {
            border-color: #4f46e5;
            background: #1b1b20;
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.14);
        }

        .search-icon {
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #8f8f97;
            font-size: 14px;
            pointer-events: none;
        }

        .page-section {
            padding: 34px 0;
        }

        .page-title {
            margin: 0 0 18px;
            font-size: 20px;
            line-height: 1.3;
        }

        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
        }

        a.card-link {
            text-decoration: none;
            color: inherit;
        }

        .card {
            background: #18181b;
            border: 1px solid #27272a;
            border-radius: 18px;
            overflow: hidden;
            transition: 0.22s ease;
        }

        .card:hover {
            transform: translateY(-4px);
            border-color: #3f3f46;
        }

        .card img {
            width: 100%;
            height: 320px;
            object-fit: cover;
            display: block;
            background: #111;
        }

        .card-content {
            padding: 14px;
        }

        .card-content h3 {
            font-size: 16px;
            line-height: 1.45;
            margin: 0 0 8px;
            color: #fff;
        }

        .card-content p {
            font-size: 13px;
            color: #b3b3b3;
            margin: 0;
        }

        .badge-line {
            color: #8f8f97;
            font-size: 12px;
            margin-top: 8px;
        }

        .empty {
            background: #18181b;
            border: 1px solid #27272a;
            padding: 18px;
            border-radius: 16px;
            color: #b3b3b3;
        }

        .category-intro {
            color: #b3b3b3;
            margin-bottom: 20px;
            line-height: 1.7;
        }

        #live-search-suggestions {
            position: absolute;
            top: calc(100% + 8px);
            left: 0;
            width: 100%;
            background: #18181b;
            border: 1px solid #2a2a2a;
            border-radius: 14px;
            display: none;
            z-index: 999;
            overflow: hidden;
            box-shadow: 0 18px 40px rgba(0, 0, 0, 0.35);
        }

        .search-suggestion-item {
            display: block;
            padding: 12px 14px;
            color: #fff;
            text-decoration: none;
            border-bottom: 1px solid #2a2a2a;
            transition: 0.2s ease;
        }

        .search-suggestion-item:hover {
            background: #232329;
        }

        .search-suggestion-item:last-child {
            border-bottom: none;
        }

        .search-suggestion-item strong {
            display: block;
            font-size: 14px;
            line-height: 1.4;
            margin-bottom: 3px;
        }

        .search-suggestion-item small {
            color: #8f8f97 !important;
            font-size: 12px;
        }

        @media (max-width: 980px) {
            .header-flex {
                flex-direction: column;
                align-items: stretch;
            }

            .header-right {
                flex-direction: column;
                align-items: stretch;
                gap: 14px;
            }

            .nav {
                justify-content: flex-start;
                gap: 14px;
            }

            .search-box {
                min-width: 100%;
            }
        }

        @media (max-width: 640px) {
            .logo a {
                font-size: 24px;
            }

            .nav {
                gap: 12px;
            }

            .nav a {
                font-size: 13px;
            }

            .card img {
                height: 260px;
            }
        }
    </style>
</head>
<body>

<header class="site-header">
    <div class="wrap">
        <div class="header-flex">
            <div class="logo">
                <a href="<?php echo BASE_URL; ?>">WallPixel</a>
            </div>

            <div class="header-right">
                <nav class="nav">
                    <a href="<?php echo BASE_URL; ?>" class="<?php echo isNavActive($currentPath, ['/wallpaper-site/', '/wallpaper-site/index.php']) ? 'active' : ''; ?>">Home</a>

                    <a href="<?php echo BASE_URL; ?>all-wallpapers.php" class="<?php echo isNavActive($currentPath, ['/wallpaper-site/all-wallpapers.php']) ? 'active' : ''; ?>">Desktop Wallpapers</a>

                    <a href="<?php echo BASE_URL; ?>mobile-wallpapers.php" class="<?php echo isNavActive($currentPath, ['/wallpaper-site/mobile-wallpapers.php']) ? 'active' : ''; ?>">Mobile Wallpapers</a>

                    <a href="<?php echo BASE_URL; ?>category/" class="<?php echo isNavActive($currentPath, ['/wallpaper-site/category/', '/wallpaper-site/category/index.php']) ? 'active' : ''; ?>">Categories</a>

                    <a href="<?php echo BASE_URL; ?>blog/" class="<?php echo isNavActive($currentPath, ['/wallpaper-site/blog/', '/wallpaper-site/blog/index.php']) ? 'active' : ''; ?>">Blog</a>

                    <a href="<?php echo BASE_URL; ?>about.php" class="<?php echo isNavActive($currentPath, ['/wallpaper-site/about.php']) ? 'active' : ''; ?>">About</a>

                    <a href="<?php echo BASE_URL; ?>contact.php" class="<?php echo isNavActive($currentPath, ['/wallpaper-site/contact.php']) ? 'active' : ''; ?>">Contact</a>
                </nav>

                <div class="search-box">
                    <form action="<?php echo BASE_URL; ?>search.php" method="GET" autocomplete="off">
                        <input type="text" id="live-search-input" name="q" placeholder="Search wallpapers...">
                        <span class="search-icon">⌕</span>
                    </form>
                    <div id="live-search-suggestions"></div>
                </div>
            </div>
        </div>
    </div>
</header>

<script>
document.addEventListener("DOMContentLoaded", function () {
    const input = document.getElementById("live-search-input");
    const box = document.getElementById("live-search-suggestions");

    if (!input || !box) return;

    input.addEventListener("input", function () {
        const query = this.value.trim();

        if (query.length < 2) {
            box.style.display = "none";
            box.innerHTML = "";
            return;
        }

        fetch("<?php echo BASE_URL; ?>search-suggest.php?q=" + encodeURIComponent(query))
            .then(response => response.text())
            .then(data => {
                if (data.trim() !== "") {
                    box.innerHTML = data;
                    box.style.display = "block";
                } else {
                    box.innerHTML = "";
                    box.style.display = "none";
                }
            })
            .catch(() => {
                box.innerHTML = "";
                box.style.display = "none";
            });
    });

    document.addEventListener("click", function (e) {
        if (!box.contains(e.target) && e.target !== input) {
            box.style.display = "none";
        }
    });

    input.addEventListener("focus", function () {
        if (box.innerHTML.trim() !== "") {
            box.style.display = "block";
        }
    });
});
</script>