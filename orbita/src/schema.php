<?php
declare(strict_types=1);
// Migrácie schémy. Spúšťa ich inštalátor; tabuľka `migrations` eviduje, čo už prebehlo.
function schema_migrations(string $driver): array {
    $pk = ['sqlite' => 'INTEGER PRIMARY KEY AUTOINCREMENT', 'mysql' => 'INT AUTO_INCREMENT PRIMARY KEY', 'pgsql' => 'SERIAL PRIMARY KEY'][$driver];
    $lt = $driver === 'mysql' ? 'LONGTEXT' : 'TEXT';
    $en = $driver === 'mysql' ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4' : '';
    return [
        'users' => "CREATE TABLE users (id $pk, name VARCHAR(120) NOT NULL, email VARCHAR(190) NOT NULL UNIQUE, password VARCHAR(255) NOT NULL, role VARCHAR(20) NOT NULL DEFAULT 'author', totp_secret VARCHAR(64) NULL, created_at VARCHAR(19) NOT NULL, last_login VARCHAR(19) NULL)$en",
        'categories' => "CREATE TABLE categories (id $pk, name VARCHAR(120) NOT NULL, slug VARCHAR(190) NOT NULL UNIQUE)$en",
        'media' => "CREATE TABLE media (id $pk, filename VARCHAR(190) NOT NULL, original VARCHAR(255) NOT NULL, mime VARCHAR(60) NOT NULL, size INT NOT NULL, alt VARCHAR(255) NOT NULL DEFAULT '', created_at VARCHAR(19) NOT NULL)$en",
        'posts' => "CREATE TABLE posts (id $pk, type VARCHAR(10) NOT NULL DEFAULT 'article', title VARCHAR(255) NOT NULL, slug VARCHAR(190) NOT NULL, excerpt $lt NULL, body $lt NULL, category_id INT NULL, status VARCHAR(12) NOT NULL DEFAULT 'draft', author_id INT NOT NULL, cover VARCHAR(190) NULL, published_at VARCHAR(19) NULL, created_at VARCHAR(19) NOT NULL, updated_at VARCHAR(19) NOT NULL, UNIQUE (slug))$en",
        'post_versions' => "CREATE TABLE post_versions (id $pk, post_id INT NOT NULL, title VARCHAR(255) NOT NULL, body $lt NULL, created_at VARCHAR(19) NOT NULL)$en",
        'tags' => "CREATE TABLE tags (id $pk, post_id INT NOT NULL, tag VARCHAR(60) NOT NULL)$en",
        'settings' => "CREATE TABLE settings (k VARCHAR(100) NOT NULL PRIMARY KEY, v $lt NULL)$en",
        'plugins' => "CREATE TABLE plugins (slug VARCHAR(100) NOT NULL PRIMARY KEY, enabled INT NOT NULL DEFAULT 0)$en",
        'login_attempts' => "CREATE TABLE login_attempts (id $pk, ip VARCHAR(64) NOT NULL, email VARCHAR(190) NOT NULL, ts INT NOT NULL)$en",
        'idx_posts' => 'CREATE INDEX idx_posts_status ON posts (type, status, published_at)',
        'posts_noindex' => 'ALTER TABLE posts ADD COLUMN noindex INT NOT NULL DEFAULT 0',
        'posts_answer' => 'ALTER TABLE posts ADD COLUMN show_answer INT NULL',
        'posts_seo_title' => 'ALTER TABLE posts ADD COLUMN seo_title VARCHAR(250) NULL',
        'posts_seo_desc' => 'ALTER TABLE posts ADD COLUMN seo_desc VARCHAR(400) NULL',
        'posts_seo_focus' => 'ALTER TABLE posts ADD COLUMN seo_focus VARCHAR(120) NULL',
        'posts_seo_canonical' => 'ALTER TABLE posts ADD COLUMN seo_canonical VARCHAR(500) NULL',
        'posts_seo_image' => 'ALTER TABLE posts ADD COLUMN seo_image VARCHAR(255) NULL',
        'posts_faq' => "ALTER TABLE posts ADD COLUMN faq $lt NULL",
        'visits' => "CREATE TABLE visits (id $pk, day CHAR(10) NOT NULL, ts INT NOT NULL, path VARCHAR(300) NOT NULL, ref VARCHAR(190) NULL, vid CHAR(16) NOT NULL)$en",
        'idx_visits' => 'CREATE INDEX idx_visits_day ON visits (day)',
        'idx_tags' => 'CREATE INDEX idx_tags_post ON tags (post_id)',
    ];
}
function run_migrations(PDO $pdo): array {
    $drv = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    $log = [];
    $pdo->exec('CREATE TABLE IF NOT EXISTS migrations (name VARCHAR(100) NOT NULL PRIMARY KEY)');
    $done = $pdo->query('SELECT name FROM migrations')->fetchAll(PDO::FETCH_COLUMN);
    $all = schema_migrations($drv); $n = 0;
    foreach ($all as $name => $sql) {
        if (in_array($name, $done, true)) continue;
        $pdo->exec($sql);
        $pdo->prepare('INSERT INTO migrations (name) VALUES (?)')->execute([$name]);
        $n++;
    }
    $log[] = "Migrácie $n nových / " . count($all) . ' celkom';
    return $log;
}
