<?php

function resolve_image_url($fileName)
{
    $name = trim((string)$fileName);

    if ($name === '') {
        return '';
    }

    if (str_starts_with($name, 'images/')) {
        $name = substr($name, 7);
    }

    $imagesPath = __DIR__ . '/images/' . $name;
    if (file_exists($imagesPath)) {
        return 'images/' . $name;
    }

    $rootPath = __DIR__ . '/' . $name;
    if (file_exists($rootPath)) {
        return $name;
    }

    return '';
}

function resolve_social_icon_class(array $socialItem)
{
    $iconClass = trim((string)($socialItem['icon_class'] ?? ''));

    if ($iconClass !== '') {
        return $iconClass;
    }

    $name = strtolower(trim((string)($socialItem['name'] ?? '')));
    $fallbackIcons = [
        'facebook' => 'fa-brands fa-facebook-f',
        'instagram' => 'fa-brands fa-instagram',
        'wechat' => 'fa-brands fa-weixin',
    ];

    if (!isset($fallbackIcons[$name])) {
        return '';
    }

    return $fallbackIcons[$name];
}

function get_social_items($db)
{
    return $db->select('social', '*', [
        'ORDER' => ['id' => 'ASC']
    ]);
}

function store_uploaded_image(array $file, $prefix = 'upload')
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return [null, ''];
    }

    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        return [null, 'Upload failed. Please try again.'];
    }

    $originalName = (string)($file['name'] ?? '');
    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'];

    if (!in_array($extension, $allowedExtensions, true)) {
        return [null, 'Please upload a JPG, PNG, GIF, WEBP, or SVG image.'];
    }

    $targetFileName = sprintf('%s-%s.%s', $prefix, bin2hex(random_bytes(8)), $extension);
    $targetPath = __DIR__ . '/images/' . $targetFileName;
    $tmpName = (string)($file['tmp_name'] ?? '');

    if ($tmpName === '') {
        return [null, 'Upload failed. Missing temporary file.'];
    }

    if (!move_uploaded_file($tmpName, $targetPath)) {
        return [null, 'Upload failed while saving the image.'];
    }

    return [$targetFileName, ''];
}

function slugify_name($value)
{
    $value = strtolower(trim((string)$value));
    $value = preg_replace('/[^a-z0-9]+/', '-', $value);
    $value = trim((string)$value, '-');

    return $value;
}

function delete_managed_image($fileName, array $allowedPrefixes)
{
    $name = trim((string)$fileName);

    if ($name === '') {
        return;
    }

    $baseName = basename($name);
    $isManaged = false;

    foreach ($allowedPrefixes as $prefix) {
        if (str_starts_with($baseName, $prefix)) {
            $isManaged = true;
            break;
        }
    }

    if (!$isManaged) {
        return;
    }

    $resolvedPath = __DIR__ . '/images/' . $baseName;
    if (is_file($resolvedPath)) {
        unlink($resolvedPath);
    }
}

function render_social_links(array $socialItems)
{
    if (empty($socialItems)) {
        return;
    }

    foreach ($socialItems as $socialItem) {
        $iconClass = resolve_social_icon_class($socialItem);
        $linkUrl = trim((string)($socialItem['link'] ?? ''));
        $name = trim((string)($socialItem['name'] ?? 'Social'));

        if ($iconClass === '') {
            continue;
        }

        if ($linkUrl !== '') {
            echo '<a href="' . htmlspecialchars($linkUrl, ENT_QUOTES, 'UTF-8') . '" target="_blank" rel="noreferrer">';
            echo '<i class="' . htmlspecialchars($iconClass, ENT_QUOTES, 'UTF-8') . '" aria-label="' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '"></i>';
            echo '</a>';
            continue;
        }

        echo '<i class="' . htmlspecialchars($iconClass, ENT_QUOTES, 'UTF-8') . '" aria-label="' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '"></i>';
    }
}