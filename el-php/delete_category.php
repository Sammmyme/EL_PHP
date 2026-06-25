<?php
require 'db.php';
require 'app_helpers.php';

$message = '';
$error = '';

if (isset($_GET['deleted']) && $_GET['deleted'] === '1') {
    $message = 'Category deleted successfully.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idRaw = trim((string)($_POST['delete_id'] ?? ''));

    if ($idRaw === '' || !ctype_digit($idRaw)) {
        $error = 'Invalid category ID.';
    } else {
        $categoryId = (int)$idRaw;
        $category = $db->get('Category', '*', ['id' => $categoryId]);
        $categoryBanner = $db->get('banners', '*', ['name' => 'category-id-' . $categoryId]);
        $products = $db->select('Products', ['image'], ['category_id' => $categoryId]);
        $db->delete('Products', ['category_id' => $categoryId]);
        $db->delete('Category', ['id' => $categoryId]);
        $db->delete('banners', ['name' => 'category-id-' . $categoryId]);

        foreach ($products as $product) {
            delete_managed_image($product['image'] ?? '', ['product-']);
        }

        if ($category) {
            delete_managed_image($category['image'] ?? '', ['category-']);
            delete_managed_image($category['banner_image'] ?? '', ['category-banner-']);
        }

        if ($categoryBanner) {
            delete_managed_image($categoryBanner['image'] ?? '', ['category-banner-']);
        }

        header('Location: delete_category.php?deleted=1');
        exit;
    }
}

$categories = $db->select('Category', '*', ['ORDER' => ['id' => 'ASC']]);
$socialItems = get_social_items($db);
?>

<!DOCTYPE html>
<html lang="zh-HK">
<head>
    <script src="https://kit.fontawesome.com/030b736b5e.js" crossorigin="anonymous"></script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delete Category</title>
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
        .status-message { margin-bottom: 14px; padding: 10px 12px; font-size: 14px; border-left: 4px solid; }
        .status-message.success { background: #eef8f1; color: #1b6f3a; border-color: #1b6f3a; }
        .status-message.error { background: #fff1f1; color: #9b1c1c; border-color: #9b1c1c; }
        .category-list { list-style: none; margin: 0; padding: 0; display: grid; gap: 10px; }
        .category-item { border: 1px solid #ececec; padding: 12px; display: flex; align-items: center; justify-content: space-between; gap: 12px; }
        .category-name { font-size: 14px; color: #111; line-height: 1.4; }
        .delete-form { margin: 0; }
        .empty-note { border: 1px dashed #cfcfcf; padding: 14px; font-size: 14px; color: #555; }
        .button-row { display: flex; gap: 10px; margin-top: 16px; }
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
                <h1 class="section-title">Delete Category</h1>
                <p class="section-subtitle">Deleting a category will also delete all products linked to it.</p>

                <?php if ($message !== ''): ?>
                    <p class="status-message success"><?php echo htmlspecialchars($message); ?></p>
                <?php endif; ?>

                <?php if ($error !== ''): ?>
                    <p class="status-message error"><?php echo htmlspecialchars($error); ?></p>
                <?php endif; ?>

                <?php if (!empty($categories)): ?>
                    <ul class="category-list">
                        <?php foreach ($categories as $category): ?>
                            <li class="category-item">
                                <span class="category-name"><?php echo htmlspecialchars($category['name_en'] . ' / ' . $category['name_zh']); ?></span>
                                <form action="delete_category.php" method="post" class="delete-form" onsubmit="return confirm('Delete this category and its products?');">
                                    <input type="hidden" name="delete_id" value="<?php echo (int)$category['id']; ?>">
                                    <button type="submit" class="btn btn-outline-danger btn-sm rounded-0">Delete</button>
                                </form>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p class="empty-note">No categories found.</p>
                <?php endif; ?>

                <div class="button-row">
                    <a href="add_category.php" class="btn btn-outline-primary rounded-0">Add Category</a>
                    <a href="index.php" class="btn btn-outline-primary rounded-0">Back Home</a>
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