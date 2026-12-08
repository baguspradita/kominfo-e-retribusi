<?php
require_once dirname(__DIR__) . '/modules/Post/Post.php';
$postModule = new Post(true);
$posts = $postModule->publicPosts(20);
?>
<div class="container py-5" style="max-width: 960px;">
  <div class="d-flex justify-content-between align-items-center mb-4 text-start">
    <div>
      <h1 class="h2 mb-1">Berita</h1>
      <p class="text-muted mb-0">Informasi dan update terbaru dari sistem.</p>
    </div>
  </div>

  <?php if (empty($posts)): ?>
    <div class="alert alert-info text-start">Belum ada berita yang dipublikasikan.</div>
  <?php else: ?>
    <div class="row g-3 text-start">
      <?php foreach ($posts as $item): ?>
        <div class="col-md-6">
          <article class="bg-white border rounded-3 shadow-sm p-4 h-100">
            <h2 class="h4"><a href="berita/<?= htmlspecialchars($item['slug']) ?>" class="text-decoration-none"><?= htmlspecialchars($item['title']) ?></a></h2>
            <div class="small text-muted mb-2"><?= htmlspecialchars($item['published_at'] ?? $item['created_at']) ?></div>
            <p><?= htmlspecialchars($item['excerpt']) ?></p>
            <a href="berita/<?= htmlspecialchars($item['slug']) ?>" class="btn btn-sm btn-primary">Baca</a>
          </article>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>