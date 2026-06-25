<?php
require 'db.php';
require 'app_helpers.php';

$message = '';
$error = '';
$selectedCategoryId = trim((string)($_GET['category_id'] ?? $_POST['category_id'] ?? ''));

if (isset($_GET['deleted']) && $_GET['deleted'] === '1') {
    $message = 'Product deleted successfully.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idRaw = trim((string)($_POST['delete_id'] ?? ''));

    if ($idRaw === '' || !ctype_digit($idRaw)) {
        $error = 'Invalid product ID.';
    } else {
        $product = $db->get('Products', '*', ['id' => (int)$idRaw]);
        $db->delete('Products', ['id' => (int)$idRaw]);

        if ($product) {
            delete_managed_image($product['image'] ?? '', ['product-']);
        }

        $redirectQuery = 'deleted=1';
        if ($selectedCategoryId !== '' && ctype_digit($selectedCategoryId)) {
            $redirectQuery .= '&category_id=' . (int)$selectedCategoryId;
        }

        header('Location: delete_product.php?' . $redirectQuery);
        exit;
    }
}

$categories = $db->select('Category', ['id', 'name_en'], ['ORDER' => ['id' => 'ASC']]);

$productWhere = ['ORDER' => ['id' => 'ASC']];
if ($selectedCategoryId !== '') {
    if (!ctype_digit($selectedCategoryId)) {
        $error = 'Invalid category ID.';
        $selectedCategoryId = '';
    } else {
        $productWhere['category_id'] = (int)$selectedCategoryId;
    }
}

$products = $db->select('Products', '*', $productWhere);
$socialItems = get_social_items($db);
?>

<!DOCTYPE html>
<html lang="zh-HK">
<head>
    <script src="https://kit.fontawesome.com/030b736b5e.js" crossorigin="anonymous"></script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delete Product</title>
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
        .filter-form { margin-bottom: 18px; }
        .form-group label { display: block; font-size: 13px; color: #444; margin-bottom: 6px; font-weight: 600; }
        .form-control { width: 100%; border: 1px solid #d8dce6; padding: 10px 12px; font-size: 14px; color: #111; outline: none; background: #fff; }
        .form-control:focus { border-color: #081b4f; }
        .product-list { list-style: none; margin: 0; padding: 0; display: grid; gap: 10px; }
        .product-item { border: 1px solid #ececec; padding: 12px; display: flex; align-items: center; justify-content: space-between; gap: 12px; }
        .product-name { font-size: 14px; color: #111; line-height: 1.4; }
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
                <h1 class="section-title">Delete Product</h1>
                <p class="section-subtitle">Remove products one by one from your catalog.</p>

                <?php if ($message !== ''): ?>
                    <p class="status-message success"><?php echo htmlspecialchars($message); ?></p>
                <?php endif; ?>
                <?php if ($error !== ''): ?>
                    <p class="status-message error"><?php echo htmlspecialchars($error); ?></p>
                <?php endif; ?>

                <form action="delete_product.php" method="get" class="filter-form">
                    <div class="form-group">
                        <label for="category_id">Category</label>
                        <select id="category_id" name="category_id" class="form-control" onchange="this.form.submit()">
                            <option value="">Select a category</option>
                            <?php foreach ($categories as $category): ?>
                                <?php $selected = ((string)$category['id'] === $selectedCategoryId) ? 'selected' : ''; ?>
                                <option value="<?php echo (int)$category['id']; ?>" <?php echo $selected; ?>>
                                    <?php echo htmlspecialchars((int)$category['id'] . ' - ' . $category['name_en']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </form>

                <?php if ($selectedCategoryId === ''): ?>
                    <p class="empty-note">Choose a category to see its products.</p>
                <?php elseif (!empty($products)): ?>
                    <ul class="product-list">
                        <?php foreach ($products as $product): ?>
                            <li class="product-item">
                                <span class="product-name"><?php echo htmlspecialchars((int)$product['id'] . ' - ' . $product['name_en']); ?></span>
                                <form action="delete_product.php" method="post" class="delete-form" onsubmit="return confirm('Are you sure you want to delete this product?');">
                                    <input type="hidden" name="delete_id" value="<?php echo (int)$product['id']; ?>">
                                    <input type="hidden" name="category_id" value="<?php echo htmlspecialchars($selectedCategoryId); ?>">
                                    <button type="submit" class="btn btn-outline-danger btn-sm rounded-0">Delete</button>
                                </form>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p class="empty-note">No products found.</p>
                <?php endif; ?>

                <div class="button-row">
                    <a href="add_product.php" class="btn btn-outline-primary rounded-0">Add Product</a>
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