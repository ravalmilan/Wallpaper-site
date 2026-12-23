<?php
$pageTitle = "About Us";
$pageDescription = "Learn more about WallPixel, a platform for high-quality HD, Full HD, and 4K wallpapers for mobile and desktop.";
include("includes/header.php");
?>

<style>
    .info-page {
        padding: 40px 0 70px;
    }

    .info-wrap {
        width: 92%;
        max-width: 920px;
        margin: 0 auto;
    }

    .info-card {
        background: #18181b;
        border: 1px solid #27272a;
        border-radius: 22px;
        padding: 30px;
    }

    .info-card h1 {
        margin: 0 0 14px;
        font-size: 34px;
        color: #fff;
    }

    .info-card h2 {
        margin: 28px 0 12px;
        color: #fff;
        font-size: 22px;
    }

    .info-card p {
        color: #cfcfcf;
        line-height: 1.9;
        font-size: 15px;
        margin: 0 0 14px;
    }

    .info-lead {
        font-size: 16px;
        color: #d4d4d8;
    }

    .info-highlight {
        margin-top: 20px;
        padding: 18px 20px;
        background: #111114;
        border: 1px solid #2a2a30;
        border-radius: 16px;
    }

    .info-highlight p {
        margin: 0;
        color: #bdbdc7;
    }

    .info-links {
        margin-top: 22px;
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
    }

    .info-links a {
        display: inline-block;
        padding: 11px 16px;
        border-radius: 12px;
        text-decoration: none;
        background: #232329;
        color: #fff;
        transition: 0.2s ease;
        font-size: 14px;
    }

    .info-links a:hover {
        background: #2f2f35;
    }

    @media (max-width: 640px) {
        .info-card {
            padding: 22px;
        }

        .info-card h1 {
            font-size: 28px;
        }

        .info-card h2 {
            font-size: 20px;
        }
    }
</style>

<div class="info-page">
    <div class="info-wrap">
        <div class="info-card">
            <h1>About WallPixel</h1>

            <p class="info-lead">
                Welcome to <strong>WallPixel</strong>, a wallpaper platform created for users who want clean, high-quality,
                and visually appealing wallpapers for desktop and mobile devices.
            </p>

            <p>
                We publish a growing collection of HD, Full HD, and 4K wallpapers across popular categories such as
                Anime, AI Art, Cars, AMOLED, Nature, Abstract, and more. Our goal is to make wallpaper discovery simple,
                organized, and enjoyable for every visitor.
            </p>

            <h2>Our Mission</h2>
            <p>
                Our mission is to provide a better browsing experience for wallpaper lovers by offering a clean interface,
                structured categories, and useful content that helps visitors quickly find wallpapers they actually want to use.
            </p>

            <h2>What We Offer</h2>
            <p>
                WallPixel offers wallpaper browsing, category-based discovery, and blog content related to wallpapers,
                setup inspiration, and curated collections. We focus on making wallpapers easy to explore, preview, and download.
            </p>

            <h2>Our Focus</h2>
            <p>
                We care about presentation, quality, and user experience. That means keeping the website simple to navigate,
                mobile friendly, and useful for people who visit to discover wallpapers for daily use, personalization,
                and creative inspiration.
            </p>

            <h2>Content & Usage</h2>
            <p>
                Wallpapers available on this website are intended for browsing and personal use. We try to keep content
                organized and relevant, and we continue to improve the website structure, categories, and informational pages over time.
            </p>

            <div class="info-highlight">
                <p>
                    We are continuously working on improving WallPixel by adding more wallpapers, better categories,
                    cleaner navigation, and useful blog content for our visitors.
                </p>
            </div>

            <h2>Get in Touch</h2>
            <p>
                If you have feedback, suggestions, or any content-related concern, please visit our contact page.
                We appreciate genuine feedback and aim to improve the site experience regularly.
            </p>

            <div class="info-links">
                <a href="/wallpaper-site/contact.php">Contact Us</a>
                <a href="/wallpaper-site/privacy-policy.php">Privacy Policy</a>
                <a href="/wallpaper-site/disclaimer.php">Disclaimer</a>
            </div>
        </div>
    </div>
</div>

<?php include("includes/footer.php"); ?>