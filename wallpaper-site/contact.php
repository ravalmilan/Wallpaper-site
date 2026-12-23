<?php
$pageTitle = "Contact Us";
$pageDescription = "Contact WallPixel for support, suggestions, feedback, or copyright-related concerns.";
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

    .contact-box {
        margin-top: 22px;
        padding: 20px;
        border-radius: 16px;
        background: #111114;
        border: 1px solid #2a2a30;
    }

    .contact-box p {
        margin: 0 0 10px;
    }

    .contact-box p:last-child {
        margin-bottom: 0;
    }

    .contact-box strong {
        color: #fff;
    }

    .contact-note {
        margin-top: 20px;
        padding: 16px 18px;
        background: #15151a;
        border: 1px solid #27272a;
        border-radius: 14px;
        color: #bdbdc7;
    }

    .contact-links {
        margin-top: 22px;
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
    }

    .contact-links a {
        display: inline-block;
        padding: 11px 16px;
        border-radius: 12px;
        text-decoration: none;
        background: #232329;
        color: #fff;
        transition: 0.2s ease;
        font-size: 14px;
    }

    .contact-links a:hover {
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
            <h1>Contact Us</h1>

            <p>
                If you have any questions, suggestions, feedback, or copyright-related concerns, feel free to contact us.
                We review genuine messages carefully and try to respond within a reasonable time.
            </p>

            <div class="contact-box">
                <p><strong>Email:</strong> your@email.com</p>
                <p><strong>Website:</strong> WallPixel</p>
                <p><strong>Response Time:</strong> Usually within 24–72 hours</p>
            </div>

            <h2>For Copyright or Content Issues</h2>
            <p>
                If you believe any content on this website should be reviewed or removed, please contact us with complete details,
                including the relevant page link and a short explanation of the concern.
            </p>

            <div class="contact-note">
                Please use a valid email address when contacting us so we can respond properly. Incomplete or unclear requests may take longer to review.
            </div>

            <h2>Other Useful Pages</h2>
            <p>
                You can also review our important website pages for more information about how WallPixel works and how content is presented on the site.
            </p>

            <div class="contact-links">
                <a href="/wallpaper-site/about.php">About Us</a>
                <a href="/wallpaper-site/privacy-policy.php">Privacy Policy</a>
                <a href="/wallpaper-site/disclaimer.php">Disclaimer</a>
            </div>
        </div>
    </div>
</div>

<?php include("includes/footer.php"); ?>