<?php
$pageTitle = "Disclaimer";
$pageDescription = "Read the disclaimer for WallPixel regarding content usage, wallpapers, and third-party services.";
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
            <h1>Disclaimer</h1>

            <p>
                The content available on WallPixel is provided for general informational and entertainment purposes only.
                While we aim to keep information accurate and updated, we make no guarantees regarding completeness,
                reliability, or accuracy.
            </p>

            <h2>Wallpaper Usage</h2>
            <p>
                Wallpapers available on this website are intended for personal use only. Users are responsible for ensuring
                that their use of any downloaded content complies with applicable copyright laws and licensing requirements.
            </p>

            <p>
                We do not claim ownership of all images displayed on this website unless stated otherwise. If you are the rightful
                owner of any content and believe it should be removed or credited, please contact us.
            </p>

            <h2>External Links</h2>
            <p>
                This website may contain links to third-party websites for reference or convenience. We do not control or guarantee
                the accuracy, relevance, or safety of content on external websites.
            </p>

            <h2>Advertising Disclaimer</h2>
            <p>
                WallPixel may display advertisements from third-party networks such as Google AdSense. These ads are provided by
                external vendors, and we do not control the content, claims, or offers displayed in such advertisements.
            </p>

            <h2>Limitation of Liability</h2>
            <p>
                Under no circumstances shall WallPixel be held liable for any loss or damage resulting from the use of this website,
                including but not limited to indirect or consequential loss arising from reliance on website content.
            </p>

            <h2>Contact for Issues</h2>
            <p>
                If you believe any content on this website violates your rights or contains an issue, please contact us with full details.
                We will review and take appropriate action as soon as possible.
            </p>

            <div class="info-note">
                By using this website, you agree to this disclaimer and its terms.
            </div>
        </div>
    </div>
</div>

<?php include("includes/footer.php"); ?>