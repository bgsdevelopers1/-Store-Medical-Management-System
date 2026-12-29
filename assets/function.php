<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/security.php';

/**
 * Fetch and cache site settings for the current request.
 *
 * @return array{title: string, name: string}
 */
function siteInfo(): array
{
    static $site = null;
    if ($site !== null) {
        return $site;
    }

    try {
        $row = getDb()->fetchOne('SELECT title, name FROM site WHERE id = 1');
        if (is_array($row)) {
            $site = [
                'title' => (string) ($row['title'] ?? 'Medical Store Management'),
                'name'  => (string) ($row['name'] ?? 'Medical Store'),
            ];
            return $site;
        }
    } catch (Throwable $e) {
        // Fallback when DB is unreachable during error views
    }

    $site = [
        'title' => 'Medical Store Management',
        'name'  => 'Medical Store',
    ];
    return $site;
}

function siteTitle(): string
{
    return siteInfo()['title'];
}

function siteName(): string
{
    return siteInfo()['name'];
}

function adminName(): string
{
    $user = currentUser();
    return $user ? (string) $user['name'] : 'Staff';
}

function getAdminName(int|string $id): string
{
    $row = getDb()->fetchOne('SELECT name FROM users WHERE id = ?', [(int) $id]);
    return $row ? (string) $row['name'] : 'Unknown';
}

function getAllCat(?int $selectedId = null): void
{
    $rows = getDb()->fetchAll('SELECT id, name FROM categories ORDER BY name ASC, id ASC');
    foreach ($rows as $row) {
        $id = (int) $row['id'];
        $selected = ($selectedId !== null && $selectedId === $id) ? ' selected' : '';
        echo '<option value="' . e((string) $id) . '"' . $selected . '>' . e($row['name']) . '</option>';
    }
}

/**
 * Resolve a safe image filename inside photo/, falling back to fk.jpg if missing.
 */
function safePhotoPath(?string $filename, string $fallback = 'fk.jpg'): string
{
    $name = basename((string) $filename);
    if ($name !== '' && is_file(__DIR__ . '/../photo/' . $name)) {
        return 'photo/' . rawurlencode($name);
    }
    return 'photo/' . rawurlencode($fallback);
}
