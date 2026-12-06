<?php
declare(strict_types=1);
require __DIR__ . '/public-layout.php';

try {
    $stmt = database()->prepare('SELECT * FROM pages WHERE id = ?');
    $stmt->execute([is_string($_GET['id'] ?? null) ? $_GET['id'] : '']);
    $page = $stmt->fetch();
} catch (Throwable $e) {
    error_log((string) $e);
    http_response_code(500);
    exit('Page data is unavailable.');
}
if (!$page) {
    http_response_code(404);
    exit('Page not found.');
}
pageHeader($page['title']);
?>
<main class="contact-page"><div class="container contact-content"><h1><?= e($page['title']) ?></h1><p class="page-content"><?= nl2br(e($page['content'])) ?></p></div></main>
<?php pageFooter(); ?>
