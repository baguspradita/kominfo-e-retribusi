CREATE TABLE IF NOT EXISTS `posts` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `content` mediumtext NOT NULL,
  `excerpt` text,
  `status` varchar(20) NOT NULL DEFAULT 'draft',
  `allow_comments` tinyint(1) NOT NULL DEFAULT 1,
  `published_at` datetime DEFAULT NULL,
  `created_by` varchar(100) DEFAULT NULL,
  `updated_by` varchar(100) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `posts_slug_unique` (`slug`),
  KEY `posts_status_idx` (`status`),
  KEY `posts_published_at_idx` (`published_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `post_comments` (
  `id` int NOT NULL AUTO_INCREMENT,
  `post_id` int NOT NULL,
  `author_name` varchar(120) NOT NULL,
  `author_email` varchar(160) DEFAULT NULL,
  `body` text NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `ip_address` varchar(64) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `post_comments_post_idx` (`post_id`),
  KEY `post_comments_status_idx` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO settings (nama_setting, nilai_setting, keterangan, Tanggal_Input, Tanggal_Updata)
VALUES ('post_comments_enabled', '1', 'Aktifkan komentar public untuk post', NOW(), NOW())
ON DUPLICATE KEY UPDATE nama_setting = VALUES(nama_setting);

INSERT INTO modules (module_id, module, name, description, menu, iconcls, icon, active, onmenu, onview)
VALUES ('post', 'Post', 'Post / Berita', 'Manajemen post, berita, dan komentar public', '020;Konten/', 'fa fa-newspaper-o', '', 1, 1, 'tabpanel')
ON DUPLICATE KEY UPDATE module='Post', name='Post / Berita', description=VALUES(description), menu=VALUES(menu), active=1, onmenu=1;

INSERT INTO actions (module_id, action_id, `option`, `action`, description, log) VALUES
('post', 'post_list', 'post', 'list', 'Daftar post', 0),
('post', 'post_get', 'post', 'get', 'Ambil detail post', 0),
('post', 'post_save', 'post', 'save', 'Simpan post', 1),
('post', 'post_delete', 'post', 'delete', 'Hapus post', 1),
('post', 'post_comments', 'post', 'comments', 'Daftar komentar post', 0),
('post', 'post_comment_update', 'post', 'comment_update', 'Update status komentar', 1),
('post', 'post_comment_delete', 'post', 'comment_delete', 'Hapus komentar', 1),
('post', 'post_settings', 'post', 'settings', 'Ambil setting post', 0),
('post', 'post_settings_save', 'post', 'settings_save', 'Simpan setting post', 1)
ON DUPLICATE KEY UPDATE `option`=VALUES(`option`), `action`=VALUES(`action`), description=VALUES(description), log=VALUES(log);

INSERT INTO group_has_modules (group_id, module_id)
SELECT 'admin', 'post'
WHERE NOT EXISTS (SELECT 1 FROM group_has_modules WHERE group_id='admin' AND module_id='post');

INSERT INTO group_has_actions (group_id, module_id, action_id)
SELECT 'admin', a.module_id, a.action_id
FROM actions a
WHERE a.module_id='post'
  AND NOT EXISTS (
    SELECT 1 FROM group_has_actions gha
    WHERE gha.group_id='admin' AND gha.module_id=a.module_id AND gha.action_id=a.action_id
  );

INSERT INTO posts (title, slug, content, excerpt, status, allow_comments, published_at, created_by, updated_by)
SELECT 'Selamat Datang di BASEFW', 'selamat-datang-di-basefw',
       'Ini adalah contoh post pertama. Konten ini dikelola dari modul Post di area admin dan ditampilkan di halaman publik.',
       'Ini adalah contoh post pertama. Konten ini dikelola dari modul Post di area admin dan ditampilkan di halaman publik.',
       'published', 1, NOW(), 'system', 'system'
WHERE NOT EXISTS (SELECT 1 FROM posts WHERE slug='selamat-datang-di-basefw');