<?php
require 'db.php';
require 'app_helpers.php';

$socialItems = get_social_items($db);
?>
<!DOCTYPE html>
<html lang="zh-HK">
<head>
    <script src="https://kit.fontawesome.com/030b736b5e.js" crossorigin="anonymous"></script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <style>
        body { background: #fff; color: #111; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; min-height: 100vh; }
        .app-shell { max-width: 420px; margin: 0 auto; background: #fff; }
        .page-panel { background: #fff; overflow: hidden; }
        .page-header { position: relative; display: flex; align-items: center; justify-content: center; padding: 20px 0 18px; }
        .page-header::after { content: ""; position: absolute; left: 0; right: 0; bottom: 0; height: 4px; background: linear-gradient(90deg, #caa23c, #e6cc6b); }
        .back-arrow { position: absolute; left: 16px; top: 50%; transform: translateY(-50%); color: #081b4f; font-size: 24px; text-decoration: none; }
        .brand-logo { width: 220px; max-width: 100%; display: block; }
        .content-section { padding: 24px 20px 0; }
        .section-title { font-size: 24px; font-weight: 700; color: #081b4f; margin-bottom: 8px; }
        .section-subtitle { color: #555; font-size: 14px; line-height: 1.5; margin-bottom: 18px; }
        .management-actions { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
        .management-heading { grid-column: 1 / -1; font-size: 16px; font-weight: 700; color: #081b4f; margin: 6px 0 0; }
        .page-footer { background: #09113f; color: #fff; text-align: center; padding: 28px 20px 20px; margin-top: 32px; border-bottom-left-radius: 28px; border-bottom-right-radius: 28px; }
        .page-footer h2 { font-size: 20px; font-weight: 600; margin-bottom: 18px; line-height: 1.4; }
        .social-row { display: flex; align-items: center; justify-content: space-between; gap: 14px; margin: 0 auto; max-width: 320px; padding: 0 6px; }
        .social-row a, .social-row i { color: #fff; font-size: 38px; text-decoration: none; }
        .footer-links { margin-top: 18px; font-size: 14px; line-height: 1.6; }
        .footer-links a, .footer-links span { display: block; color: #b8abff; text-decoration: none; }
    </style>
</head>
<body class="bg-white">
    <div class="app-shell container-fluid px-0">
        <div class="page-panel">
            <header class="page-header">
                <a href="index.php" class="back-arrow" aria-label="Back to home">&#8249;</a>
                <img src="images/logo.png" alt="Estée Lauder" class="brand-logo img-fluid">
            </header>

            <main class="content-section">
                <h1 class="section-title">Admin Portal</h1>
                <div class="management-actions" aria-label="Admin actions">
                    <h2 class="management-heading">Categories Management</h2>
                    <a href="add_category.php" class="btn btn-outline-secondary rounded-20">Add Category</a>
                    <a href="delete_category.php" class="btn btn-outline-secondary rounded-20">Delete Category</a>
                    <h2 class="management-heading">Products Management</h2>
                    <a href="add_product.php" class="btn btn-outline-secondary rounded-20">Add Product</a>
                    <a href="delete_product.php" class="btn btn-outline-secondary rounded-20">Delete Product</a>
                </div>
            </main>
        </div>

        <footer class="page-footer">
            <h2>跟蹤 Estee Lauder 的最新動態</h2>
            <div class="social-row" aria-label="Social links">
                <?php render_social_links($socialItems); ?>
            </div>
            <div class="footer-links">
                <a href="https://www.esteelauder.com.hk/privacy" target="_blank" rel="noreferrer">私隱政策和私隱聲明</a>
                <a href="https://www.esteelauder.com.hk/terms-conditions" target="_blank" rel="noreferrer">條款及細則</a>
                <span>© Estée Lauder Inc</span>
            </div>
        </footer>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</body>
</html>