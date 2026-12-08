<?php
class Post extends Database
{
    private $commentSettingKey = 'post_comments_enabled';

    function __construct($public = null)
    {
        $params = !empty($_POST) ? $_POST : $_GET;
        $isPublic = ($public === null)
            ? (isset($params['option']) && $params['option'] === 'PUBLIC')
            : (bool)$public;

        if ($isPublic) {
            parent::__construct(true);
        } else {
            parent::__construct();
        }
        $this->seedDefaults();
    }

    private function seedDefaults()
    {
        try {
            $sql = "INSERT INTO settings (nama_setting, nilai_setting, keterangan, Tanggal_Input, Tanggal_Updata)
                    VALUES (:nama, '1', 'Aktifkan komentar public untuk post', NOW(), NOW())
                    ON DUPLICATE KEY UPDATE nama_setting = nama_setting";
            $stmt = $this->dbFw->prepare($sql);
            $stmt->execute(array(':nama' => $this->commentSettingKey));
        } catch (Exception $e) {
        }
    }

    private function params()
    {
        return !empty($_POST) ? $_POST : $_GET;
    }

    private function slugify($text)
    {
        $text = strtolower(trim($text));
        $text = preg_replace('/[^a-z0-9]+/i', '-', $text);
        $text = trim($text, '-');
        return $text !== '' ? $text : 'post-' . date('YmdHis');
    }

    private function uniqueSlug($slug, $ignoreId = 0)
    {
        $base = $this->slugify($slug);
        $candidate = $base;
        $i = 2;
        do {
            $sql = 'SELECT COUNT(*) FROM posts WHERE slug=:slug AND id<>:id';
            $stmt = $this->dbFw->prepare($sql);
            $stmt->execute(array(':slug' => $candidate, ':id' => (int)$ignoreId));
            $exists = (int)$stmt->fetchColumn() > 0;
            if ($exists) {
                $candidate = $base . '-' . $i++;
            }
        } while ($exists);
        return $candidate;
    }

    private function excerpt($content, $length = 220)
    {
        $text = trim(strip_tags($content));
        if (strlen($text) <= $length) {
            return $text;
        }
        return substr($text, 0, $length) . '...';
    }

    private function currentUser()
    {
        try {
            return $this->getUserLogin();
        } catch (Exception $e) {
            return '';
        }
    }

    public function post_list()
    {
        $params = $this->params();
        $keyword = trim($params['keyword'] ?? '');
        $where = '';
        $bind = array();
        if ($keyword !== '') {
            $where = 'WHERE title LIKE :keyword OR slug LIKE :keyword OR status LIKE :keyword';
            $bind[':keyword'] = '%' . $keyword . '%';
        }

        $sql = "SELECT id, title, slug, status, allow_comments, published_at, created_at, updated_at
                FROM posts $where
                ORDER BY COALESCE(published_at, created_at) DESC, id DESC
                LIMIT 200";
        $stmt = $this->dbFw->prepare($sql);
        $stmt->execute($bind);
        echo json_encode(array('success' => true, 'result' => $stmt->fetchAll(PDO::FETCH_ASSOC)));
    }

    public function post_get()
    {
        $params = $this->params();
        $id = (int)($params['id'] ?? 0);
        $stmt = $this->dbFw->prepare('SELECT * FROM posts WHERE id=:id');
        $stmt->execute(array(':id' => $id));
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        echo json_encode(array('success' => (bool)$row, 'result' => $row, 'msg' => $row ? '' : 'Post tidak ditemukan'));
    }

    public function post_save()
    {
        $params = $this->params();
        $id = (int)($params['id'] ?? 0);
        $title = trim($params['title'] ?? '');
        $slug = trim($params['slug'] ?? '');
        $content = trim($params['content'] ?? '');
        $status = in_array(($params['status'] ?? 'draft'), array('draft', 'published'), true) ? $params['status'] : 'draft';
        $allowComments = isset($params['allow_comments']) && (string)$params['allow_comments'] === '1' ? 1 : 0;

        if ($title === '' || $content === '') {
            echo json_encode(array('success' => false, 'msg' => 'Judul dan konten wajib diisi'));
            return;
        }

        $slug = $this->uniqueSlug($slug !== '' ? $slug : $title, $id);
        $user = $this->currentUser();

        try {
            if ($id > 0) {
                $sql = "UPDATE posts SET title=:title, slug=:slug, content=:content, excerpt=:excerpt,
                            status=:status, allow_comments=:allow_comments,
                            published_at=CASE WHEN :status_pub='published' AND published_at IS NULL THEN NOW() WHEN :status_pub2='draft' THEN NULL ELSE published_at END,
                            updated_by=:updated_by, updated_at=NOW()
                        WHERE id=:id";
                $stmt = $this->dbFw->prepare($sql);
                $stmt->execute(array(
                    ':title' => $title,
                    ':slug' => $slug,
                    ':content' => $content,
                    ':excerpt' => $this->excerpt($content),
                    ':status' => $status,
                    ':status_pub' => $status,
                    ':status_pub2' => $status,
                    ':allow_comments' => $allowComments,
                    ':updated_by' => $user,
                    ':id' => $id,
                ));
            } else {
                $sql = "INSERT INTO posts (title, slug, content, excerpt, status, allow_comments, published_at, created_by, updated_by)
                        VALUES (:title, :slug, :content, :excerpt, :status, :allow_comments,
                            CASE WHEN :status_pub='published' THEN NOW() ELSE NULL END, :created_by, :updated_by)";
                $stmt = $this->dbFw->prepare($sql);
                $stmt->execute(array(
                    ':title' => $title,
                    ':slug' => $slug,
                    ':content' => $content,
                    ':excerpt' => $this->excerpt($content),
                    ':status' => $status,
                    ':status_pub' => $status,
                    ':allow_comments' => $allowComments,
                    ':created_by' => $user,
                    ':updated_by' => $user,
                ));
                $id = (int)$this->dbFw->lastInsertId();
            }
            echo json_encode(array('success' => true, 'msg' => 'Post tersimpan', 'result' => array('id' => $id, 'slug' => $slug)));
        } catch (Exception $e) {
            echo json_encode(array('success' => false, 'msg' => $e->getMessage()));
        }
    }

    public function post_delete()
    {
        $params = $this->params();
        $id = (int)($params['id'] ?? 0);
        if ($id < 1) {
            echo json_encode(array('success' => false, 'msg' => 'Post tidak valid'));
            return;
        }

        try {
            $this->dbFw->beginTransaction();
            $stmt = $this->dbFw->prepare('DELETE FROM post_comments WHERE post_id=:id');
            $stmt->execute(array(':id' => $id));
            $stmt = $this->dbFw->prepare('DELETE FROM posts WHERE id=:id');
            $stmt->execute(array(':id' => $id));
            $this->dbFw->commit();
            echo json_encode(array('success' => true, 'msg' => 'Post dihapus'));
        } catch (Exception $e) {
            if ($this->dbFw->inTransaction()) {
                $this->dbFw->rollBack();
            }
            echo json_encode(array('success' => false, 'msg' => $e->getMessage()));
        }
    }

    public function post_settings()
    {
        echo json_encode(array('success' => true, 'result' => array('comments_enabled' => $this->commentsEnabled() ? '1' : '0')));
    }

    public function post_settings_save()
    {
        $params = $this->params();
        $enabled = isset($params['comments_enabled']) && (string)$params['comments_enabled'] === '1' ? '1' : '0';
        $sql = "INSERT INTO settings (nama_setting, nilai_setting, keterangan, Tanggal_Input, Tanggal_Updata)
                VALUES (:nama, :nilai, 'Aktifkan komentar public untuk post', NOW(), NOW())
                ON DUPLICATE KEY UPDATE nilai_setting=VALUES(nilai_setting), Tanggal_Updata=NOW()";
        $stmt = $this->dbFw->prepare($sql);
        $stmt->execute(array(':nama' => $this->commentSettingKey, ':nilai' => $enabled));
        echo json_encode(array('success' => true, 'msg' => 'Setting komentar tersimpan'));
    }

    public function post_comments()
    {
        $params = $this->params();
        $postId = (int)($params['post_id'] ?? 0);
        $where = $postId > 0 ? 'WHERE c.post_id=:post_id' : '';
        $sql = "SELECT c.*, p.title post_title
                FROM post_comments c
                LEFT JOIN posts p ON p.id=c.post_id
                $where
                ORDER BY c.created_at DESC
                LIMIT 300";
        $stmt = $this->dbFw->prepare($sql);
        $stmt->execute($postId > 0 ? array(':post_id' => $postId) : array());
        echo json_encode(array('success' => true, 'result' => $stmt->fetchAll(PDO::FETCH_ASSOC)));
    }

    public function post_comment_update()
    {
        $params = $this->params();
        $id = (int)($params['id'] ?? 0);
        $status = in_array(($params['status'] ?? 'pending'), array('pending', 'approved', 'spam'), true) ? $params['status'] : 'pending';
        $stmt = $this->dbFw->prepare('UPDATE post_comments SET status=:status, updated_at=NOW() WHERE id=:id');
        $stmt->execute(array(':status' => $status, ':id' => $id));
        echo json_encode(array('success' => true, 'msg' => 'Status komentar tersimpan'));
    }

    public function post_comment_delete()
    {
        $params = $this->params();
        $id = (int)($params['id'] ?? 0);
        $stmt = $this->dbFw->prepare('DELETE FROM post_comments WHERE id=:id');
        $stmt->execute(array(':id' => $id));
        echo json_encode(array('success' => true, 'msg' => 'Komentar dihapus'));
    }

    public function commentsEnabled()
    {
        $stmt = $this->dbFw->prepare('SELECT nilai_setting FROM settings WHERE nama_setting=:nama LIMIT 1');
        $stmt->execute(array(':nama' => $this->commentSettingKey));
        $value = $stmt->fetchColumn();
        return $value === false || (string)$value === '1';
    }

    public function publicPosts($limit = 20)
    {
        $stmt = $this->dbFw->prepare("SELECT id, title, slug, excerpt, published_at, created_at
                                      FROM posts
                                      WHERE status='published'
                                      ORDER BY COALESCE(published_at, created_at) DESC, id DESC
                                      LIMIT :limit");
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function publicPostBySlug($slug)
    {
        $stmt = $this->dbFw->prepare("SELECT * FROM posts WHERE slug=:slug AND status='published' LIMIT 1");
        $stmt->execute(array(':slug' => $slug));
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function publicComments($postId)
    {
        $stmt = $this->dbFw->prepare("SELECT author_name, body, created_at
                                      FROM post_comments
                                      WHERE post_id=:post_id AND status='approved'
                                      ORDER BY created_at ASC");
        $stmt->execute(array(':post_id' => (int)$postId));
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function PUBLIC_list()
    {
        echo json_encode(array('success' => true, 'result' => $this->publicPosts(20)));
    }

    public function PUBLIC_detail()
    {
        $params = $this->params();
        $post = $this->publicPostBySlug($params['slug'] ?? '');
        echo json_encode(array('success' => (bool)$post, 'result' => $post));
    }

    public function PUBLIC_addComment()
    {
        $params = $this->params();
        $postId = (int)($params['post_id'] ?? 0);
        $name = trim($params['author_name'] ?? '');
        $email = trim($params['author_email'] ?? '');
        $body = trim($params['body'] ?? '');

        $stmt = $this->dbFw->prepare("SELECT allow_comments FROM posts WHERE id=:id AND status='published'");
        $stmt->execute(array(':id' => $postId));
        $post = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$post) {
            echo json_encode(array('success' => false, 'msg' => 'Post tidak ditemukan'));
            return;
        }
        if (!$this->commentsEnabled() || (int)$post['allow_comments'] !== 1) {
            echo json_encode(array('success' => false, 'msg' => 'Komentar sedang dinonaktifkan'));
            return;
        }
        if ($name === '' || $body === '') {
            echo json_encode(array('success' => false, 'msg' => 'Nama dan komentar wajib diisi'));
            return;
        }

        $sql = "INSERT INTO post_comments (post_id, author_name, author_email, body, status, ip_address, user_agent)
                VALUES (:post_id, :author_name, :author_email, :body, 'pending', :ip_address, :user_agent)";
        $stmt = $this->dbFw->prepare($sql);
        $stmt->execute(array(
            ':post_id' => $postId,
            ':author_name' => $name,
            ':author_email' => $email,
            ':body' => $body,
            ':ip_address' => $_SERVER['REMOTE_ADDR'] ?? '',
            ':user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
        ));
        echo json_encode(array('success' => true, 'msg' => 'Komentar terkirim dan menunggu moderasi'));
    }
}