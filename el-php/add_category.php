<?php
require 'db.php';
require 'app_helpers.php';

$message = '';
$error = '';
$form = [
    'name_en' => '',
    'name_zh' => ''
];

if (isset($_GET['success']) && $_GET['success'] === '1') {
    $message = 'Category added successfully!';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['name_en'] = trim((string)($_POST['name_en'] ?? ''));
    $form['name_zh'] = trim((string)($_POST['name_zh'] ?? ''));
    $uploadedImage = $_FILES['image'] ?? [];
    $uploadedBannerImage = $_FILES['banner_image'] ?? [];

    if ($form['name_en'] === '' || $form['name_zh'] === '') {
        $error = 'Please fill in both category names.';
    }

    $imageFileName = null;
    $bannerImageFileName = null;
    if ($error === '') {
        [$imageFileName, $uploadError] = store_uploaded_image($uploadedImage, 'category');
        if ($uploadError !== '') {
            $error = $uploadError;
        }
    }

    if ($error === '') {
        [$bannerImageFileName, $uploadError] = store_uploaded_image($uploadedBannerImage, 'category-banner');
        if ($uploadError !== '') {
            $error = $uploadError;
        }
    }

    if ($error === '') {
        $db->insert('Category', [
            'name_en' => $form['name_en'],
            'name_zh' => $form['name_zh'],
            'image' => $imageFileName,
            'banner_image' => $bannerImageFileName
        ]);

        $categoryId = (int)$db->id();
        if ($bannerImageFileName !== null && $categoryId > 0) {
            $db->insert('banners', [
                'name' => 'category-id-' . $categoryId,
                'image' => $bannerImageFileName
            ]);
        }

        header('Location: add_category.php?success=1');
        exit;
    }
}

$socialItems = get_social_items($db);
?>

<!DOCTYPE html>
<html lang="zh-HK">
<head>
    <script src="https://kit.fontawesome.com/030b736b5e.js" crossorigin="anonymous"></script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Category</title>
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
        .form-card { border: 1px solid #ececec; background: #fff; padding: 16px; }
        .form-group + .form-group { margin-top: 14px; }
        .form-group label { display: block; font-size: 13px; color: #444; margin-bottom: 6px; font-weight: 600; }
        .form-control { width: 100%; border: 1px solid #d8dce6; padding: 10px 12px; font-size: 14px; color: #111; outline: none; }
        .form-control:focus { border-color: #081b4f; }
        .button-row { display: flex; gap: 10px; margin-top: 18px; }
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
                <h1 class="section-title">Add Category</h1>
                <p class="section-subtitle">Create a new category that can be assigned to products.</p>

                <?php if ($message !== ''): ?>
                    <p class="status-message success"><?php echo htmlspecialchars($message); ?></p>
                <?php endif; ?>

                <?php if ($error !== ''): ?>
                    <p class="status-message error"><?php echo htmlspecialchars($error); ?></p>
                <?php endif; ?>

                <form action="add_category.php" method="post" enctype="multipart/form-data" class="form-card">
                    <div class="form-group">
                        <label for="name_en">English Name</label>
                        <input id="name_en" class="form-control" type="text" name="name_en" required value="<?php echo htmlspecialchars($form['name_en']); ?>">
                    </div>

                    <div class="form-group">
                        <label for="name_zh">Chinese Name</label>
                        <input id="name_zh" class="form-control" type="text" name="name_zh" required value="<?php echo htmlspecialchars($form['name_zh']); ?>">
                    </div>

                    <div class="form-group">
                        <label for="image">Category Photo</label>
                        <input id="image" class="form-control" type="file" name="image" accept=".jpg,.jpeg,.png,.gif,.webp,.svg,image/*">
                    </div>

                    <div class="form-group">
                        <label for="banner_image">Banner Photo</label>
                        <input id="banner_image" class="form-control" type="file" name="banner_image" accept=".jpg,.jpeg,.png,.gif,.webp,.svg,image/*">
                    </div>

                    <div class="button-row">
                        <button type="submit" class="btn btn-primary rounded-0">Add Category</button>
                        <a href="index.php" class="btn btn-outline-primary rounded-0">Back Home</a>
                    </div>
                </form>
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