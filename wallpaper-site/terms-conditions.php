<?php
$pageTitle = "Terms & Conditions";
$pageDescription = "Read the Terms and Conditions for using WallPixel and accessing its content.";
include("includes/header.php");
?>

<style>
    .info-page {
        padding: 40px 0 70px;
    }

    .info-wrap {
        width: 92%;
        max-width: 950px;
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

    .info-note {
        margin-top: 20px;
        padding: 16px 18px;
        background: #111114;
        border: 1px solid #2a2a30;
        border-radius: 14px;
        color: #bdbdc7;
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
            <h1>Terms & Conditions</h1>

            <p>
                By accessing and using WallPixel, you agree to comply with the following terms and conditions.
                If you do not agree with any part of these terms, you should not use this website.
            </p>

            <h2>Use of Content</h2>
            <p>
                Wallpapers and content available on this website are provided for personal use only unless otherwise stated.
                You agree not to reproduce, distribute, or use content for commercial purposes without proper permission.
            </p>

            <p>
                Users are responsible for ensuring that their use of wallpapers complies with applicable copyright laws
                and licensing requirements.
            </p>

            <h2>Website Usage</h2>
            <p>
                You agree not to misuse this website in any way, including attempting unauthorized access,
                distributing harmful content, or engaging in activities that may damage the website or affect other users.
            </p>

            <h2>Intellectual Property</h2>
            <p>
                All trademarks, logos, and website content belong to their respective owners.
                WallPixel does not claim ownership of all wallpapers unless explicitly stated.
            </p>

            <h2>Third-Party Links</h2>
            <p>
                This website may include links to third-party websites for reference or convenience.
                We are not responsible for the content, policies, or practices of those external websites.
            </p>

            <h2>Disclaimer of Liability</h2>
            <p>
                WallPixel shall not be held liable for any damages or losses resulting from the use of this website
                or reliance on its content. Use of the website is at your own risk.
            </p>

            <h2>Changes to Terms</h2>
            <p>
                We may update or modify these Terms & Conditions at any time without prior notice.
                Continued use of the website after changes indicates acceptance of the updated terms.
            </p>

            <div class="info-note">
                By continuing to use WallPixel, you agree to these Terms & Conditions.
            </div>
        </div>
    </div>
</div>

<?php include("includes/footer.php"); ?>