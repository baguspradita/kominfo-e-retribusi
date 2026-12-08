<?php
require_once dirname(__DIR__) . '/modules/Post/Post.php';
$postModule = new Post(true);
$slug = $routeParams['slug'] ?? '';
$post = $postModule->publicPostBySlug($slug);
?>
<div class="container py-5 text-start" style="max-width: 860px;">
  <?php if (!$post): ?>
    <div class="alert alert-warning">Berita tidak ditemukan.</div>
  <?php else: ?>
    <?php
      $commentsEnabled = $postModule->commentsEnabled() && (int)$post['allow_comments'] === 1;
      $comments = $postModule->publicComments($post['id']);
    ?>
    <article class="bg-white border rounded-3 shadow-sm p-4 mb-4">
      <h1 class="h2 mb-2"><?= htmlspecialchars($post['title']) ?></h1>
      <div class="small text-muted mb-4"><?= htmlspecialchars($post['published_at'] ?? $post['created_at']) ?></div>
      <div class="post-content-public">
        <?= nl2br(htmlspecialchars($post['content'])) ?>
      </div>
    </article>

    <section class="bg-white border rounded-3 shadow-sm p-4 mb-4">
      <h2 class="h4 mb-3">Komentar</h2>
      <?php if (empty($comments)): ?>
        <p class="text-muted">Belum ada komentar yang disetujui.</p>
      <?php else: ?>
        <?php foreach ($comments as $comment): ?>
          <div class="border-bottom pb-3 mb-3">
            <strong><?= htmlspecialchars($comment['author_name']) ?></strong>
            <div class="small text-muted"><?= htmlspecialchars($comment['created_at']) ?></div>
            <p class="mb-0"><?= nl2br(htmlspecialchars($comment['body'])) ?></p>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </section>

    <?php if ($commentsEnabled): ?>
      <section class="bg-white border rounded-3 shadow-sm p-4">
        <h2 class="h4 mb-3">Tulis Komentar</h2>
        <form id="comment-form">
          <input type="hidden" name="post_id" value="<?= (int)$post['id'] ?>">
          <div class="mb-3">
            <label class="form-label">Nama</label>
            <input type="text" name="author_name" class="form-control">
          </div>
          <div class="mb-3">
            <label class="form-label">Email</label>
            <input type="email" name="author_email" class="form-control">
          </div>
          <div class="mb-3">
            <label class="form-label">Komentar</label>
            <textarea name="body" class="form-control" rows="4"></textarea>
          </div>
          <button type="submit" class="btn btn-primary">Kirim Komentar</button>
        </form>
        <div id="comment-msg" class="mt-3"></div>
      </section>
    <?php else: ?>
      <div class="alert alert-secondary">Komentar untuk berita ini sedang dinonaktifkan.</div>
    <?php endif; ?>
  <?php endif; ?>
</div>