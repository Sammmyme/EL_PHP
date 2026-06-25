<?php
require 'db.php';
require 'app_helpers.php';

$page = $_GET['page'] ?? 'home';
$productId = isset($_GET['id']) ? (int)$_GET['id'] : 101;
$categorySlug = trim((string)($_GET['category'] ?? ''));

#Banner data preparation 
$bannerRows = $db->select('banners', '*', [
    'ORDER' => ['id' => 'ASC']
]);

$bannersByName = [];
foreach ($bannerRows as $bannerRow) {
    $bannerName = trim((string)($bannerRow['name'] ?? ''));

    if ($bannerName !== '') {
        $bannersByName[$bannerName] = $bannerRow;
    }
}

#Fetch and prepare catergory and product data
$mainBannerImage = resolve_image_url($bannersByName['main1']['image'] ?? '') ?: resolve_image_url('4x3_Estee-Lauder-TMall102136.jpg');
$detailBannerImage = resolve_image_url($bannersByName['re-nutrix']['image'] ?? '') ?: resolve_image_url('RN.jpg');
$heroSlides = array_fill(0, 5, $mainBannerImage);

$categories = $db->select('Category', '*', [
    'ORDER' => ['id' => 'ASC']
]);

$categoryProducts = $db->select('Products', '*', [
    'ORDER' => ['category_id' => 'ASC', 'id' => 'ASC']
]);

$featuredProductsByCategory = [];
foreach ($categoryProducts as $categoryProduct) {
    $categoryKey = (int)($categoryProduct['category_id'] ?? 0);

    if ($categoryKey > 0 && !isset($featuredProductsByCategory[$categoryKey])) {
        $featuredProductsByCategory[$categoryKey] = $categoryProduct;
    }
}

$defaultCategoryThumb = resolve_image_url('resize_RN-Other-1-283x300.jpg');
$categoryCards = [];

foreach ($categories as $category) {
    $categoryId = (int)($category['id'] ?? 0);
    $featuredProduct = $featuredProductsByCategory[$categoryId] ?? null;
    $thumbImage = resolve_image_url($category['image'] ?? '') ?: $defaultCategoryThumb;

    if ($thumbImage === $defaultCategoryThumb && $featuredProduct !== null) {
        $resolvedThumbImage = resolve_image_url($featuredProduct['image'] ?? '');
        if ($resolvedThumbImage !== '') {
            $thumbImage = $resolvedThumbImage;
        }
    }

    $categoryCards[] = [
        'id' => $categoryId,
        'slug' => slugify_name($category['name_en'] ?? ''),
        'name_en' => trim((string)($category['name_en'] ?? '')),
        'name_zh' => trim((string)($category['name_zh'] ?? '')),
        'product_id' => $featuredProduct['id'] ?? null,
        'thumb_image' => $thumbImage,
    ];
}
#Social media links
$socialItems = get_social_items($db);

#Category slug mapping and product selection for detail/category pages
$categoriesBySlug = [];
foreach ($categories as $category) {
    $slug = slugify_name($category['name_en'] ?? '');
    if ($slug !== '' && !isset($categoriesBySlug[$slug])) {
        $categoriesBySlug[$slug] = $category;
    }
}

# Initialize variables for selected category and product
$selectedCategory = null;
$selectedProduct = null;
$otherProducts = [];
$heroImage = $detailBannerImage;
$highlightImage = resolve_image_url('hightlight.png');
$mainProductImageUrl = '';
$usageInstruction = '';
$detailTitle = '';
$detailDescription = '';
$detailCategorySlug = '';

# Handle detail and category pages
if ($page === 'detail' || $page === 'category') {
    if ($page === 'category') {
        $selectedCategory = $categoriesBySlug[$categorySlug] ?? null;

        if (!$selectedCategory) {
            die('Category not found!');
        }

        $categoryId = (int)$selectedCategory['id'];
        $detailCategorySlug = slugify_name($selectedCategory['name_en'] ?? '');
        $categoryScopedProducts = array_values(array_filter($categoryProducts, static function ($productRow) use ($categoryId) {
            return (int)($productRow['category_id'] ?? 0) === $categoryId;
        }));

        foreach ($categoryScopedProducts as $categoryScopedProduct) {
            if ((int)($categoryScopedProduct['id'] ?? 0) === $productId) {
                $selectedProduct = $categoryScopedProduct;
                break;
            }
        }

        if ($selectedProduct === null && !empty($categoryScopedProducts)) {
            $selectedProduct = $categoryScopedProducts[0];
        }

        if ($selectedProduct !== null) {
            $otherProducts = array_values(array_filter($categoryScopedProducts, static function ($productRow) use ($selectedProduct) {
                return (int)($productRow['id'] ?? 0) !== (int)$selectedProduct['id'];
            }));
            $mainProductImageUrl = resolve_image_url($selectedProduct['image'] ?? '');
            $usageInstruction = trim((string)($selectedProduct['usage_instructions'] ?? ''));
            $detailTitle = trim((string)($selectedProduct['name_en'] ?? ''));
            $detailDescription = trim((string)($selectedProduct['description'] ?? ''));
        } else {
            $mainProductImageUrl = resolve_image_url($selectedCategory['image'] ?? '');
            $detailTitle = trim((string)($selectedCategory['name_en'] ?? ''));
            $detailDescription = 'No products found in this category yet.';
        }

        $categoryBannerKey = 'category-id-' . $categoryId;
        $heroImage = resolve_image_url($bannersByName[$categoryBannerKey]['image'] ?? '')
            ?: resolve_image_url($selectedCategory['banner_image'] ?? '')
            ?: $heroImage;
    } else {
        $selectedProduct = $db->get('Products', '*', ['id' => $productId]);

        if (!$selectedProduct) {
            die('Product not found!');
        }

        $selectedCategory = $db->get('Category', '*', ['id' => (int)($selectedProduct['category_id'] ?? 0)]);
        $detailCategorySlug = slugify_name($selectedCategory['name_en'] ?? '');
        $usageInstruction = trim((string)($selectedProduct['usage_instructions'] ?? ''));
        $otherProducts = $db->select('Products', '*', [
            'id[!]' => $productId,
            'category_id' => (int)($selectedProduct['category_id'] ?? 0),
            'ORDER' => ['id' => 'ASC']
        ]);
        $mainProductImageUrl = resolve_image_url($selectedProduct['image'] ?? '');
        $detailTitle = trim((string)($selectedProduct['name_en'] ?? ''));
        $detailDescription = trim((string)($selectedProduct['description'] ?? ''));
    }

    ?>
    <!DOCTYPE html>
    <html lang="zh-HK">
    <head>
        <script src="https://kit.fontawesome.com/030b736b5e.js" crossorigin="anonymous"></script>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?php echo htmlspecialchars($detailTitle); ?> - Detail</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
        <style>
            * { margin: 0; padding: 0; box-sizing: border-box; }
            html { scroll-behavior: smooth; }
            body { background: #fff; color: #111; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; min-height: 100vh; }
            .app-shell { max-width: 420px; margin: 0 auto; background: #fff; }
            .page-panel { background: #fff; overflow: hidden; }
            .page-header { position: relative; display: flex; align-items: center; justify-content: center; padding: 20px 0 18px; }
            .page-header::after { content: ""; position: absolute; left: 0; right: 0; bottom: 0; height: 4px; background: linear-gradient(90deg, #caa23c, #e6cc6b); }
            .back-arrow { position: absolute; left: 16px; top: 50%; transform: translateY(-50%); color: #081b4f; font-size: 30px; line-height: 1; text-decoration: none; z-index: 2; }
            .brand-logo { width: 220px; max-width: 100%; display: block; }
            .hero-promo-img { width: 100%; display: block; object-fit: cover; }
            .detail-section { padding: 24px 24px 0; text-align: center; }
            .highlight-img { width: 128px; max-width: 100%; display: inline-block; }
            .product-img { display: block; width: min(220px, 70vw); margin: 24px auto 0; object-fit: contain; }
            .product-description { max-width: 360px; margin: 24px auto 0; text-align: left; line-height: 1.7; color: #111; font-size: 14px; }
            .product-description h2 { font-size: 18px; margin-bottom: 12px; line-height: 1.45; font-weight: 600; }
            .product-description p + p { margin-top: 14px; }
            .other-products-toggle { margin: 18px auto 0; border: 0; background: transparent; padding: 0; cursor: pointer; display: block; }
            .other-products-toggle img { width: 140px; max-width: 100%; display: block; margin: 0 auto; }
            .other-products { margin-top: 16px; display: none; }
            .other-products.is-visible { display: block; }
            .other-product-card { margin-top: 16px; padding-top: 16px; border-top: 1px solid #ececec; text-align: left; }
            .other-product-card a { color: inherit; text-decoration: none; }
            .other-product-card img { width: min(180px, 60vw); display: block; margin: 0 auto 12px; object-fit: contain; }
            .other-product-card h3 { font-size: 16px; line-height: 1.4; margin-bottom: 8px; }
            .other-product-empty { margin-top: 12px; color: #444; font-size: 14px; }
            .page-footer { background: #09113f; color: #fff; text-align: center; padding: 28px 20px 20px; margin-top: 32px; border-bottom-left-radius: 28px; border-bottom-right-radius: 28px; }
            .page-footer h2 { font-size: 20px; font-weight: 600; margin-bottom: 18px; line-height: 1.4; }
            .social-row { display: flex; align-items: center; justify-content: space-between; gap: 14px; margin: 0 auto; max-width: 320px; padding: 0 6px; }
            .social-row a, .social-row i { color: #fff; font-size: 38px; text-decoration: none; }
            .footer-links { margin-top: 18px; font-size: 14px; line-height: 1.6; }
            .footer-links a, .footer-links span { display: block; color: #b8abff; text-decoration: none; }
            .top-button { position: fixed; right: calc(50% - 190px); bottom: 28px; width: 68px; height: 68px; background: #d6bd6f; color: #081b4f; text-decoration: none; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 4px; box-shadow: 0 8px 18px rgba(0, 0, 0, 0.18); opacity: 0; transform: translateY(12px); pointer-events: none; transition: opacity 0.25s ease, transform 0.25s ease; }
            .top-button-arrow { font-size: 20px; line-height: 1; }
            .top-button span { font-size: 14px; line-height: 1; }
            @media (max-width: 420px) { .top-button { right: 16px; } }
            .top-button.is-visible { pointer-events: auto; }
        </style>
    </head>
    <body id="top" class="bg-white">
        <div class="app-shell container-fluid px-0">
            <div class="page-panel">
                <header class="page-header position-relative">
                    <a href="index.php" class="back-arrow" aria-label="Back to home">&#8249;</a>
                    <img src="images/logo.png" alt="Estée Lauder" class="brand-logo img-fluid">
                </header>

                <img src="<?php echo htmlspecialchars($heroImage); ?>" alt="Re-Nutriv" class="hero-promo-img img-fluid">

                <section class="detail-section">
                    <img src="<?php echo htmlspecialchars($highlightImage); ?>" alt="Featured products" class="highlight-img img-fluid">

                    <?php if ($mainProductImageUrl !== ''): ?>
                        <img src="<?php echo htmlspecialchars($mainProductImageUrl); ?>" alt="<?php echo htmlspecialchars($detailTitle); ?>" class="product-img img-fluid">
                    <?php endif; ?>

                    <div class="product-description mx-auto">
                        <h2>
                            <?php echo htmlspecialchars($detailTitle); ?>
                            <br>
                            <?php echo htmlspecialchars($selectedProduct['name_zh'] ?? $selectedCategory['name_zh'] ?? ''); ?>
                        </h2>
                        <p><?php echo nl2br(htmlspecialchars($detailDescription)); ?></p>
                        <?php if ($usageInstruction !== ''): ?>
                            <p><strong>使用方法：</strong><br><?php echo nl2br(htmlspecialchars($usageInstruction)); ?></p>
                        <?php endif; ?>
                    </div>

                    <button type="button" class="other-products-toggle btn btn-link text-decoration-none" id="otherProductsToggle" aria-expanded="false" aria-controls="otherProductsList">
                        <img src="images/other.png" alt="Show other products">
                    </button>

                    <div id="otherProductsList" class="other-products" aria-hidden="true">
                        <?php if (!empty($otherProducts)): ?>
                            <?php foreach ($otherProducts as $other): ?>
                                <article class="other-product-card card border-0 shadow-sm rounded-0">
                                    <a href="index.php?page=category&category=<?php echo urlencode($detailCategorySlug); ?>&id=<?php echo (int)$other['id']; ?>">
                                        <?php $otherImageUrl = resolve_image_url($other['image'] ?? ''); ?>
                                        <?php if ($otherImageUrl !== ''): ?>
                                            <img src="<?php echo htmlspecialchars($otherImageUrl); ?>" alt="<?php echo htmlspecialchars($other['name_en'] ?? 'Product'); ?>" class="img-fluid">
                                        <?php endif; ?>
                                        <h3><?php echo htmlspecialchars(($other['name_en'] ?? '') . ' ' . ($other['name_zh'] ?? '')); ?></h3>
                                    </a>
                                </article>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="other-product-empty">No Other Products Found.</p>
                        <?php endif; ?>
                    </div>
                </section>

                <footer class="page-footer mt-4">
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
        </div>

        <a href="#top" class="top-button rounded-circle" aria-label="Back to top">
            <span class="top-button-arrow" aria-hidden="true">&#8593;</span>
            <span>TOP</span>
        </a>

        <script>
            (function () {
                var toggle = document.getElementById('otherProductsToggle');
                var list = document.getElementById('otherProductsList');
                var topButton = document.querySelector('.top-button');

                if (toggle && list) {
                    toggle.addEventListener('click', function () {
                        var visible = list.classList.toggle('is-visible');
                        toggle.setAttribute('aria-expanded', visible ? 'true' : 'false');
                        list.setAttribute('aria-hidden', visible ? 'false' : 'true');
                    });
                }

                function updateTopButton() {
                    if (!topButton) {
                        return;
                    }

                    var scrollTop = window.scrollY || document.documentElement.scrollTop || 0;
                    var maxFade = 180;
                    var opacity = Math.min(scrollTop / maxFade, 1);

                    topButton.style.opacity = opacity.toFixed(3);
                    topButton.style.transform = opacity > 0 ? 'translateY(0)' : 'translateY(12px)';
                    topButton.classList.toggle('is-visible', opacity > 0);
                }

                updateTopButton();
                window.addEventListener('scroll', updateTopButton, { passive: true });
                window.addEventListener('resize', updateTopButton);
            })();
        </script>
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    </body>
    </html>
    <?php
    exit;
}

# Render the home page
?>
<!DOCTYPE html>
<html lang="zh-HK">
<head>
    <script src="https://kit.fontawesome.com/030b736b5e.js" crossorigin="anonymous"></script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Estée Lauder Hong Kong</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { background: #fff; color: #111; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; min-height: 100vh; padding: 0; }
        .app-shell { max-width: 420px; margin: 0 auto; padding: 0; }
        .page-panel { background: #fff; border-radius: 24px; overflow: visible; box-shadow: none; }
        .page-header { text-align: center; padding: 20px 0 20px; position: sticky; top: 0; background: #fff; z-index: 10; }
        .page-header::after { content: ""; position: absolute; left: 0; right: 0; bottom: 0; height: 5px; background: linear-gradient(90deg, #d4af37, #f5e4ae); }
        .brand-logo { width: 240px; max-width: 100%; display: inline-block; }
        .hero-carousel { position: relative; margin-top: -5px; z-index: 1; overflow: hidden; }
        .hero-track { display: flex; transition: transform 0.3s ease; }
        .hero-slide { min-width: 100%; }
        .hero-promo-img { width: 100%; display: block; object-fit: cover; }
        .hero-carousel-control { position: absolute; top: 50%; transform: translateY(-50%); width: 40px; height: 40px; border: 0; background: transparent; color: #fff; font-size: 34px; line-height: 1; display: flex; align-items: center; justify-content: center; cursor: pointer; text-shadow: 0 1px 6px rgba(0, 0, 0, 0.55); }
        .hero-carousel-control.prev { left: 12px; }
        .hero-carousel-control.next { right: 12px; }
        .category-wrap { position: relative; margin: 0; padding: 0; width: 100%; display: block; background: #fff; overflow: visible; border-radius: 0 0 24px 24px; }
        .category-item:last-child { margin-bottom: 0; }
        .category-item:last-child::before { border-bottom-left-radius: 0; }
        .category-wrap::before { display: none; }
        .category-item { display: grid; grid-template-columns: auto 1fr auto; align-items: center; gap: 12px; background: #fff; padding: 14px 16px 14px 24px; position: relative; border: none; margin: 0; width: 100%; border-radius: 0; text-decoration: none; color: inherit; box-sizing: border-box; }
        .category-item::before { content: ""; position: absolute; left: 0; top: 0; bottom: 0; width: 14px; background: #000; }
        .category-item:nth-child(even)::before { background: #d4af37; }
        .category-item + .category-item { border-top: 1px solid #f0f0f2; }
        .category-thumb { width: 52px; height: 52px; overflow: hidden; flex-shrink: 0; background: #f7f7f7; display: inline-flex; align-items: center; justify-content: center; border: none; }
        .category-thumb img { width: 100%; height: 100%; object-fit: contain; }
        .category-text h5 { font-size: 15px; margin: 0; color: #111; line-height: 1.2; letter-spacing: 0.02em; }
        .category-text p { margin: 4px 0 0; font-size: 13px; color: #555; line-height: 1.4; }
        .management-actions { display: flex; justify-content: center; padding: 18px 16px 0; }
        .management-actions a { display: block; min-width: 140px; text-align: center; padding: 10px 20px; border: 1px solid #081b4f; color: #081b4f; text-decoration: none; font-size: 13px; font-weight: 600; background: #fff; transition: background-color 0.2s ease, color 0.2s ease; }
        .management-actions a:hover { background: #081b4f; color: #fff; }
        .page-footer { background: #09113f; color: #fff; text-align: center; padding: 28px 20px 20px; margin-top: 32px; border-bottom-left-radius: 28px; border-bottom-right-radius: 28px; }
        .page-footer h2 { font-size: 20px; font-weight: 600; margin-bottom: 18px; line-height: 1.4; }
        .social-row { display: flex; align-items: center; justify-content: space-between; gap: 14px; margin: 0 auto; max-width: 320px; padding: 0 6px; }
        .social-row a, .social-row i { color: #fff; font-size: 38px; text-decoration: none; }
        .footer-links { margin-top: 18px; font-size: 14px; line-height: 1.6; }
        .footer-links a, .footer-links span { display: block; color: #b8abff; text-decoration: none; }
        .arrow-icon { width: 10px; height: 10px; border-top: 2px solid #081b4f; border-right: 2px solid #081b4f; transform: rotate(45deg); justify-self: end; margin-right: 4px; }
    </style>
</head>
<body class="bg-white">
    <div class="app-shell container-fluid px-0">
        <div class="page-panel">
            <header class="page-header">
                <img src="images/logo.png" alt="Estée Lauder" class="brand-logo img-fluid">
            </header>

            <section class="hero-carousel position-relative" aria-label="Banner gallery">
                <div class="hero-track" id="heroTrack">
                    <?php foreach ($heroSlides as $slideIndex => $slideImage): ?>
                        <div class="hero-slide" aria-hidden="<?php echo $slideIndex === 0 ? 'false' : 'true'; ?>">
                            <img src="<?php echo htmlspecialchars($slideImage); ?>" alt="Estée Lauder banner <?php echo $slideIndex + 1; ?>" class="hero-promo-img img-fluid">
                        </div>
                    <?php endforeach; ?>
                </div>
                <button type="button" class="hero-carousel-control prev btn btn-link p-0 text-decoration-none" id="heroPrev" aria-label="Previous banner">&#8249;</button>
                <button type="button" class="hero-carousel-control next btn btn-link p-0 text-decoration-none" id="heroNext" aria-label="Next banner">&#8250;</button>
            </section>

            <div class="category-wrap">
                <?php if (!empty($categoryCards)): ?>
                    <?php foreach ($categoryCards as $index => $categoryCard): ?>
                        <a
                            class="category-item<?php echo $index === 0 ? ' selected' : ''; ?>"
                            href="index.php?page=category&category=<?php echo urlencode($categoryCard['slug']); ?>"
                        >
                            <div class="category-thumb rounded-circle">
                                <?php if ($categoryCard['thumb_image'] !== ''): ?>
                                    <img src="<?php echo htmlspecialchars($categoryCard['thumb_image']); ?>" alt="<?php echo htmlspecialchars($categoryCard['name_en'] ?: 'Category'); ?>" class="img-fluid">
                                <?php endif; ?>
                            </div>
                            <div class="category-text">
                                <h5 class="mb-0"><?php echo htmlspecialchars($categoryCard['name_en']); ?></h5>
                                <p class="mb-0"><?php echo htmlspecialchars($categoryCard['name_zh']); ?></p>
                            </div>
                            <div class="arrow-icon"></div>
                        </a>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="category-item">
                        <div class="category-text">
                            <h5 class="mb-0">No categories found</h5>
                            <p class="mb-0">Add a category to display it here.</p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <div class="management-actions" aria-label="Management actions">
                <a href="admin.php" class="btn btn-outline-primary rounded-20">Admin Portal</a>
            </div>
        </div>
        
        <footer class="page-footer mt-4">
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

    <script>
        (function () {
            var track = document.getElementById('heroTrack');
            var prevButton = document.getElementById('heroPrev');
            var nextButton = document.getElementById('heroNext');

            if (!track || !prevButton || !nextButton) {
                return;
            }

            var slides = track.querySelectorAll('.hero-slide');
            var totalSlides = slides.length;
            var currentIndex = 0;

            function renderSlide() {
                track.style.transform = 'translateX(-' + (currentIndex * 100) + '%)';

                slides.forEach(function (slide, index) {
                    slide.setAttribute('aria-hidden', index === currentIndex ? 'false' : 'true');
                });
            }

            prevButton.addEventListener('click', function () {
                currentIndex = (currentIndex - 1 + totalSlides) % totalSlides;
                renderSlide();
            });

            nextButton.addEventListener('click', function () {
                currentIndex = (currentIndex + 1) % totalSlides;
                renderSlide();
            });

            renderSlide();
        })();
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</body>
</html>
