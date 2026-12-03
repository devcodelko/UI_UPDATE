<?php
/**
 * Varion Consulting - Unified Data Access Layer (DAL)
 * Dual-Mode Engine: Seamless MySQL PDO Integration with Automatic Fallback Sync
 */

// Enable Output Buffering to prevent 'headers already sent' issues on redirects
if (!ob_get_level()) {
    ob_start();
}

@date_default_timezone_set('Asia/Kolkata');

if (session_status() === PHP_SESSION_NONE) {
    @ini_set('session.cookie_httponly', 1);
    @ini_set('session.use_only_cookies', 1);
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        @ini_set('session.cookie_secure', 1);
    }
    @session_start();
}

// Database Credentials (XAMPP Defaults)
define('DB_HOST', 'localhost');
define('DB_NAME', 'varion_db');
define('DB_USER', 'root');
define('DB_PASS', '');

define('DATA_DIR', dirname(__DIR__) . '/data');
define('UPLOAD_DIR', dirname(__DIR__) . '/assets/img/uploads');
define('RESUME_DIR', dirname(__DIR__) . '/assets/uploads/resumes');

// Ensure upload directories exist
if (!is_dir(UPLOAD_DIR)) {
    @mkdir(UPLOAD_DIR, 0755, true);
}
if (!is_dir(RESUME_DIR)) {
    @mkdir(RESUME_DIR, 0755, true);
}

/**
 * Returns a persistent PDO connection, or null if MySQL is inactive
 */
function get_db_connection() {
    static $pdo = null;
    static $attempted = false;

    if ($pdo !== null) {
        return $pdo;
    }
    if ($attempted) {
        return null;
    }

    $attempted = true;
    try {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        return $pdo;
    } catch (PDOException $e) {
        return null; // Fallback to JSON mode if MySQL is not started
    }
}

/**
 * Fetch a complete data collection
 */
function get_data($collection) {
    $db = get_db_connection();

    if ($db) {
        if (in_array($collection, ['services', 'projects', 'testimonials', 'blogs', 'custom_pages', 'header_menu_items'], true)) {
            ensure_system_tables();
        }
        try {
            switch ($collection) {
                case 'home':
                    $stmt = $db->query("SELECT key_value FROM settings WHERE key_name = 'home_data' LIMIT 1");
                    $val = $stmt->fetchColumn();
                    if ($val) {
                        $dec = json_decode($val, true);
                        if (is_array($dec)) return $dec;
                    }
                    break;

                case 'about':
                    $stmt = $db->query("SELECT key_value FROM settings WHERE key_name = 'about_data' LIMIT 1");
                    $val = $stmt->fetchColumn();
                    if ($val) {
                        $dec = json_decode($val, true);
                        if (is_array($dec)) return $dec;
                    }
                    break;

                case 'projects_page':
                    $stmt = $db->query("SELECT key_value FROM settings WHERE key_name = 'projects_page_data' LIMIT 1");
                    $val = $stmt->fetchColumn();
                    if ($val) {
                        $dec = json_decode($val, true);
                        if (is_array($dec)) return $dec;
                    }
                    break;

                case 'privacy_policy':
                    $stmt = $db->query("SELECT key_value FROM settings WHERE key_name = 'privacy_policy_data' LIMIT 1");
                    $val = $stmt->fetchColumn();
                    if ($val) {
                        $dec = json_decode($val, true);
                        if (is_array($dec)) return $dec;
                    }
                    break;

                case 'page_headers':
                    $stmt = $db->query("SELECT key_value FROM settings WHERE key_name = 'page_headers_data' LIMIT 1");
                    $val = $stmt->fetchColumn();
                    if ($val) {
                        $dec = json_decode($val, true);
                        if (is_array($dec)) return $dec;
                    }
                    break;

                case 'notifications':
                    $stmt = $db->query("SELECT key_value FROM settings WHERE key_name = 'notifications_data' LIMIT 1");
                    $val = $stmt->fetchColumn();
                    if ($val !== false && $val !== null) {
                        $dec = json_decode($val, true);
                        if (is_array($dec)) return $dec;
                    }
                    break;

                case 'settings':
                    $stmt = $db->query("SELECT key_name, key_value FROM settings");
                    $rows = $stmt->fetchAll();
                    $settings = [];
                    foreach ($rows as $r) {
                        $val = json_decode($r['key_value'], true);
                        $settings[$r['key_name']] = ($val !== null && (is_array($val) || is_object($val))) ? $val : $r['key_value'];
                    }
                    if (!empty($settings)) return $settings;
                    break;

                case 'admin':
                    $stmt = $db->query("SELECT * FROM admin_users ORDER BY id ASC LIMIT 1");
                    $row = $stmt->fetch();
                    if ($row) return $row;
                    break;

                case 'admin_users':
                    $stmt = $db->query("SELECT * FROM admin_users ORDER BY id ASC");
                    $rows = $stmt->fetchAll();
                    foreach ($rows as &$r) {
                        if (!empty($r['permissions']) && is_string($r['permissions'])) {
                            $dec = json_decode($r['permissions'], true);
                            $r['permissions'] = is_array($dec) ? $dec : null;
                        }
                    }
                    return $rows ? $rows : [];

                case 'activity_logs':
                    $stmt = $db->query("SELECT * FROM activity_logs ORDER BY id DESC LIMIT 1000");
                    $rows = $stmt->fetchAll();
                    return $rows ? $rows : [];

                case 'services':
                    $stmt = $db->query("SELECT * FROM services ORDER BY id ASC");
                    $rows = $stmt->fetchAll();
                    foreach ($rows as &$r) {
                        if (!empty($r['features']) && is_string($r['features'])) {
                            $decoded = json_decode($r['features'], true);
                            $r['features'] = is_array($decoded) ? $decoded : [];
                        }
                    }
                    if (!empty($rows)) return $rows;
                    break;

                case 'projects':
                    $stmt = $db->query("SELECT * FROM projects ORDER BY id ASC");
                    $rows = $stmt->fetchAll();
                    foreach ($rows as &$r) {
                        foreach (['tags', 'checklist', 'screenshots', 'actions'] as $col) {
                            if (!empty($r[$col]) && is_string($r[$col])) {
                                $dec = json_decode($r[$col], true);
                                $r[$col] = is_array($dec) ? $dec : [];
                            }
                        }
                    }
                    if (!empty($rows)) return $rows;
                    break;

                case 'blogs':
                    $stmt = $db->query("SELECT * FROM blogs ORDER BY id DESC");
                    $rows = $stmt->fetchAll();
                    foreach ($rows as &$r) {
                        if (!empty($r['tags']) && is_string($r['tags'])) {
                            $dec = json_decode($r['tags'], true);
                            $r['tags'] = is_array($dec) ? $dec : [];
                        }
                    }
                    if (!empty($rows)) return $rows;
                    break;

                case 'team':
                    $stmt = $db->query("SELECT * FROM team ORDER BY id ASC");
                    $rows = $stmt->fetchAll();
                    if (!empty($rows)) return $rows;
                    break;

                case 'careers':
                    $stmt = $db->query("SELECT * FROM careers ORDER BY id ASC");
                    $rows = $stmt->fetchAll();
                    foreach ($rows as &$r) {
                        foreach (['responsibilities', 'requirements'] as $col) {
                            if (!empty($r[$col]) && is_string($r[$col])) {
                                $dec = json_decode($r[$col], true);
                                $r[$col] = is_array($dec) ? $dec : [];
                            }
                        }
                    }
                    if (!empty($rows)) return $rows;
                    break;

                case 'testimonials':
                    $stmt = $db->query("SELECT * FROM testimonials ORDER BY id ASC");
                    $rows = $stmt->fetchAll();
                    if (!empty($rows)) return $rows;
                    break;

                case 'applications':
                    $stmt = $db->query("SELECT * FROM applications ORDER BY id DESC");
                    $rows = $stmt->fetchAll();
                    return $rows ? $rows : [];

                case 'messages':
                    $stmt = $db->query("SELECT * FROM messages ORDER BY id DESC");
                    $rows = $stmt->fetchAll();
                    return $rows ? $rows : [];

                case 'page_seo':
                    $stmt = $db->query("SELECT * FROM page_seo ORDER BY id ASC");
                    $rows = $stmt->fetchAll();
                    return $rows ? $rows : [];

                case 'error_logs':
                    $stmt = $db->query("SELECT * FROM error_logs ORDER BY id DESC LIMIT 500");
                    $rows = $stmt->fetchAll();
                    return $rows ? $rows : [];

                case 'custom_pages':
                    $stmt = $db->query("SELECT * FROM custom_pages ORDER BY id DESC");
                    $rows = $stmt->fetchAll();
                    return $rows ? $rows : [];

                case 'header_menu_items':
                    $stmt = $db->query("SELECT * FROM header_menu_items ORDER BY sort_order ASC, id ASC");
                    $rows = $stmt->fetchAll();
                    return $rows ? $rows : [];
            }
        } catch (Throwable $e) {
            // Smoothly fallback to JSON
        }
    }

    // JSON Fallback
    $filePath = DATA_DIR . '/' . $collection . '.json';
    if (!file_exists($filePath)) {
        return [];
    }
    $json = file_get_contents($filePath);
    $data = json_decode($json, true);
    return is_array($data) ? $data : [];
}

/**
 * Save a complete collection
 */
function save_data($collection, $data) {
    $db = get_db_connection();

    if ($db) {
        try {
            if ($collection === 'settings' && is_array($data)) {
                $stmt = $db->prepare("INSERT INTO settings (key_name, key_value) VALUES (:k, :v) ON DUPLICATE KEY UPDATE key_value = VALUES(key_value)");
                foreach ($data as $k => $v) {
                    $valStr = (is_array($v) || is_object($v)) ? json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : (string)$v;
                    $stmt->execute([':k' => $k, ':v' => $valStr]);
                }
            } elseif (($collection === 'home' || $collection === 'about' || $collection === 'projects_page' || $collection === 'privacy_policy' || $collection === 'page_headers' || $collection === 'notifications') && is_array($data)) {
                $keyName = $collection . '_data';
                $valStr = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                $stmt = $db->prepare("INSERT INTO settings (key_name, key_value) VALUES (:k, :v) ON DUPLICATE KEY UPDATE key_value = VALUES(key_value)");
                $stmt->execute([':k' => $keyName, ':v' => $valStr]);
            } elseif ($collection === 'admin' && is_array($data)) {
                $stmt = $db->prepare("UPDATE admin_users SET username = :u, email = :e, password_hash = :p WHERE id = 1");
                $stmt->execute([
                    ':u' => $data['username'] ?? 'admin',
                    ':e' => $data['email'] ?? 'admin@varionadvisors.com',
                    ':p' => $data['password_hash'] ?? ''
                ]);
                if (function_exists('sync_admin_users_json')) {
                    sync_admin_users_json();
                }
            } elseif ($collection === 'page_seo' && is_array($data)) {
                $stmt = $db->prepare("INSERT INTO page_seo (page_key, page_name, meta_title, meta_desc, meta_keywords) VALUES (:pk, :pn, :mt, :md, :mk) ON DUPLICATE KEY UPDATE page_name = VALUES(page_name), meta_title = VALUES(meta_title), meta_desc = VALUES(meta_desc), meta_keywords = VALUES(meta_keywords)");
                foreach ($data as $row) {
                    if (!is_array($row) || empty($row['page_key'])) continue;
                    $stmt->execute([
                        ':pk' => $row['page_key'],
                        ':pn' => $row['page_name'] ?? ucfirst($row['page_key']),
                        ':mt' => $row['meta_title'] ?? '',
                        ':md' => $row['meta_desc'] ?? '',
                        ':mk' => $row['meta_keywords'] ?? ''
                    ]);
                }
            }
        } catch (Throwable $e) {
            // Ignore DB error, proceed to JSON sync
        }
    }

    // Always keep JSON synchronized
    $filePath = DATA_DIR . '/' . $collection . '.json';
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    return file_put_contents($filePath, $json, LOCK_EX) !== false;
}

/**
 * Find an item by ID or Slug
 */
function get_item($collection, $id) {
    if (is_array($id)) {
        $id = $id['id'] ?? ($id['slug'] ?? null);
    }
    if ($id === null || $id === '') {
        return null;
    }

    $db = get_db_connection();

    if ($db) {
        try {
            $tableName = $collection;
            if ($collection === 'admin') $tableName = 'admin_users';

            $slugCollections = ['blogs', 'services', 'careers'];
            if (in_array($collection, $slugCollections)) {
                if (is_numeric($id)) {
                    $stmt = $db->prepare("SELECT * FROM `{$tableName}` WHERE id = :id OR slug = :slug LIMIT 1");
                    $stmt->execute([':id' => (int)$id, ':slug' => (string)$id]);
                } else {
                    $stmt = $db->prepare("SELECT * FROM `{$tableName}` WHERE slug = :slug LIMIT 1");
                    $stmt->execute([':slug' => (string)$id]);
                }
            } else {
                $stmt = $db->prepare("SELECT * FROM `{$tableName}` WHERE id = :id LIMIT 1");
                $stmt->execute([':id' => (int)$id]);
            }

            if ($stmt) {
                $item = $stmt->fetch();
                if ($item) {
                    // Decode JSON fields
                    foreach (['features', 'tags', 'checklist', 'screenshots', 'actions', 'responsibilities', 'requirements'] as $col) {
                        if (!empty($item[$col]) && is_string($item[$col])) {
                            $dec = json_decode($item[$col], true);
                            $item[$col] = is_array($dec) ? $dec : [];
                        }
                    }
                    return $item;
                }
            }
        } catch (Throwable $e) {
            // Gracefully fallback to JSON if database table or column is missing
        }
    }

    // JSON Fallback
    $items = get_data($collection);
    foreach ($items as $item) {
        if (isset($item['id']) && $item['id'] == $id) return $item;
        if (isset($item['slug']) && $item['slug'] === $id) return $item;
    }
    return null;
}

/**
 * Insert or update an item by ID
 */
function save_item($collection, $itemData) {
    $db = get_db_connection();

    if ($db) {
        if (in_array($collection, ['services', 'projects', 'testimonials', 'blogs', 'custom_pages', 'header_menu_items'], true)) {
            ensure_system_tables();
        }
        try {
            switch ($collection) {
                case 'services':
                    $isActive = isset($itemData['is_active']) ? (int)$itemData['is_active'] : 1;
                    $itemData['is_active'] = $isActive;
                    if (!empty($itemData['id'])) {
                        $stmt = $db->prepare("UPDATE services SET title=:t, slug=:s, icon=:i, image=:img, short_desc=:sd, full_desc=:fd, features=:f, is_active=:ia WHERE id=:id");
                        $stmt->execute([
                            ':t' => $itemData['title'] ?? '', ':s' => $itemData['slug'] ?? '',
                            ':i' => $itemData['icon'] ?? '', ':img' => $itemData['image'] ?? null,
                            ':sd' => $itemData['short_desc'] ?? '', ':fd' => $itemData['full_desc'] ?? '',
                            ':f' => json_encode($itemData['features'] ?? []), ':ia' => $isActive, ':id' => $itemData['id']
                        ]);
                    } else {
                        $stmt = $db->prepare("INSERT INTO services (title, slug, icon, image, short_desc, full_desc, features, is_active) VALUES (:t, :s, :i, :img, :sd, :fd, :f, :ia)");
                        $stmt->execute([
                            ':t' => $itemData['title'] ?? '', ':s' => $itemData['slug'] ?? '',
                            ':i' => $itemData['icon'] ?? '', ':img' => $itemData['image'] ?? null,
                            ':sd' => $itemData['short_desc'] ?? '', ':fd' => $itemData['full_desc'] ?? '',
                            ':f' => json_encode($itemData['features'] ?? []), ':ia' => $isActive
                        ]);
                        $itemData['id'] = (int)$db->lastInsertId();
                    }
                    break;

                case 'projects':
                    $desc = $itemData['desc'] ?? ($itemData['description'] ?? '');
                    $isActive = isset($itemData['is_active']) ? (int)$itemData['is_active'] : 1;
                    $itemData['is_active'] = $isActive;
                    if (!empty($itemData['id'])) {
                        $stmt = $db->prepare("UPDATE projects SET title=:t, category=:c, color=:clr, gradient=:gr, status=:st, badge_class=:bc, description=:d, tags=:tg, checklist=:cl, screenshots=:sc, actions=:ac, live_link=:l, is_active=:ia WHERE id=:id");
                        $stmt->execute([
                            ':t' => $itemData['title'] ?? '', ':c' => $itemData['category'] ?? '',
                            ':clr' => $itemData['color'] ?? '#0284c7', ':gr' => $itemData['gradient'] ?? '',
                            ':st' => $itemData['status'] ?? 'Live', ':bc' => $itemData['badge_class'] ?? 'badge-live',
                            ':d' => $desc, ':tg' => json_encode($itemData['tags'] ?? []),
                            ':cl' => json_encode($itemData['checklist'] ?? []), ':sc' => json_encode($itemData['screenshots'] ?? []),
                            ':ac' => json_encode($itemData['actions'] ?? []),
                            ':l' => $itemData['live_link'] ?? null, ':ia' => $isActive, ':id' => $itemData['id']
                        ]);
                    } else {
                        $stmt = $db->prepare("INSERT INTO projects (title, category, color, gradient, status, badge_class, description, tags, checklist, screenshots, actions, live_link, is_active) VALUES (:t, :c, :clr, :gr, :st, :bc, :d, :tg, :cl, :sc, :ac, :l, :ia)");
                        $stmt->execute([
                            ':t' => $itemData['title'] ?? '', ':c' => $itemData['category'] ?? '',
                            ':clr' => $itemData['color'] ?? '#0284c7', ':gr' => $itemData['gradient'] ?? '',
                            ':st' => $itemData['status'] ?? 'Live', ':bc' => $itemData['badge_class'] ?? 'badge-live',
                            ':d' => $desc, ':tg' => json_encode($itemData['tags'] ?? []),
                            ':cl' => json_encode($itemData['checklist'] ?? []), ':sc' => json_encode($itemData['screenshots'] ?? []),
                            ':ac' => json_encode($itemData['actions'] ?? []),
                            ':l' => $itemData['live_link'] ?? null, ':ia' => $isActive
                        ]);
                        $itemData['id'] = (int)$db->lastInsertId();
                    }
                    break;

                case 'team':
                    $isActive = isset($itemData['is_active']) ? (int)$itemData['is_active'] : 1;
                    $itemData['is_active'] = $isActive;
                    if (!empty($itemData['id'])) {
                        $stmt = $db->prepare("UPDATE team SET name=:n, role=:r, role_badge=:rb, skill_tag=:st, photo=:p, bio=:b, linkedin=:l, email=:e, is_active=:ia WHERE id=:id");
                        $stmt->execute([
                            ':n' => $itemData['name'] ?? '', ':r' => $itemData['role'] ?? '',
                            ':rb' => $itemData['role_badge'] ?? '', ':st' => $itemData['skill_tag'] ?? '',
                            ':p' => $itemData['photo'] ?? '', ':b' => $itemData['bio'] ?? '',
                            ':l' => $itemData['linkedin'] ?? '', ':e' => $itemData['email'] ?? '',
                            ':ia' => $isActive,
                            ':id' => $itemData['id']
                        ]);
                    } else {
                        $stmt = $db->prepare("INSERT INTO team (name, role, role_badge, skill_tag, photo, bio, linkedin, email, is_active) VALUES (:n, :r, :rb, :st, :p, :b, :l, :e, :ia)");
                        $stmt->execute([
                            ':n' => $itemData['name'] ?? '', ':r' => $itemData['role'] ?? '',
                            ':rb' => $itemData['role_badge'] ?? '', ':st' => $itemData['skill_tag'] ?? '',
                            ':p' => $itemData['photo'] ?? '', ':b' => $itemData['bio'] ?? '',
                            ':l' => $itemData['linkedin'] ?? '', ':e' => $itemData['email'] ?? '',
                            ':ia' => $isActive
                        ]);
                        $itemData['id'] = (int)$db->lastInsertId();
                    }
                    break;

                case 'blogs':
                    $isActive = isset($itemData['is_active']) ? (int)$itemData['is_active'] : 1;
                    $itemData['is_active'] = $isActive;
                    if (!empty($itemData['id'])) {
                        $stmt = $db->prepare("UPDATE blogs SET title=:t, slug=:s, category=:c, category_label=:cl, author=:a, date=:d, image=:i, excerpt=:ex, content=:cnt, tags=:tg, is_active=:ia WHERE id=:id");
                        $stmt->execute([
                            ':t' => $itemData['title'] ?? '', ':s' => $itemData['slug'] ?? '',
                            ':c' => $itemData['category'] ?? '', ':cl' => $itemData['category_label'] ?? 'Technology',
                            ':a' => $itemData['author'] ?? '',
                            ':d' => $itemData['date'] ?? '', ':i' => $itemData['image'] ?? '',
                            ':ex' => $itemData['excerpt'] ?? '', ':cnt' => $itemData['content'] ?? '',
                            ':tg' => json_encode($itemData['tags'] ?? []), ':ia' => $isActive, ':id' => $itemData['id']
                        ]);
                    } else {
                        $stmt = $db->prepare("INSERT INTO blogs (title, slug, category, category_label, author, date, image, excerpt, content, tags, is_active) VALUES (:t, :s, :c, :cl, :a, :d, :i, :ex, :cnt, :tg, :ia)");
                        $stmt->execute([
                            ':t' => $itemData['title'] ?? '', ':s' => $itemData['slug'] ?? '',
                            ':c' => $itemData['category'] ?? '', ':cl' => $itemData['category_label'] ?? 'Technology',
                            ':a' => $itemData['author'] ?? '',
                            ':d' => $itemData['date'] ?? '', ':i' => $itemData['image'] ?? '',
                            ':ex' => $itemData['excerpt'] ?? '', ':cnt' => $itemData['content'] ?? '',
                            ':tg' => json_encode($itemData['tags'] ?? []), ':ia' => $isActive
                        ]);
                        $itemData['id'] = (int)$db->lastInsertId();
                    }
                    break;

                case 'careers':
                    $isActive = isset($itemData['is_active']) ? (int)$itemData['is_active'] : 1;
                    $itemData['is_active'] = $isActive;
                    if (!empty($itemData['id'])) {
                        $stmt = $db->prepare("UPDATE careers SET title=:t, full_title=:ft, slug=:s, department=:dp, tag=:tg, location=:l, type=:tp, experience=:ex, vacancy=:v, salary=:sal, overview=:ov, responsibilities=:rs, requirements=:rq, is_active=:ia WHERE id=:id");
                        $stmt->execute([
                            ':t' => $itemData['title'] ?? '', ':ft' => $itemData['full_title'] ?? ($itemData['title'] ?? ''),
                            ':s' => $itemData['slug'] ?? '', ':dp' => $itemData['department'] ?? '',
                            ':tg' => $itemData['tag'] ?? '', ':l' => $itemData['location'] ?? '',
                            ':tp' => $itemData['type'] ?? '', ':ex' => $itemData['experience'] ?? '',
                            ':v' => $itemData['vacancy'] ?? '', ':sal' => $itemData['salary'] ?? '',
                            ':ov' => $itemData['overview'] ?? '', ':rs' => json_encode($itemData['responsibilities'] ?? []),
                            ':rq' => json_encode($itemData['requirements'] ?? []),
                            ':ia' => $isActive,
                            ':id' => $itemData['id']
                        ]);
                    } else {
                        $stmt = $db->prepare("INSERT INTO careers (title, full_title, slug, department, tag, location, type, experience, vacancy, salary, overview, responsibilities, requirements, is_active) VALUES (:t, :ft, :s, :dp, :tg, :l, :tp, :ex, :v, :sal, :ov, :rs, :rq, :ia)");
                        $stmt->execute([
                            ':t' => $itemData['title'] ?? '', ':ft' => $itemData['full_title'] ?? ($itemData['title'] ?? ''),
                            ':s' => $itemData['slug'] ?? '', ':dp' => $itemData['department'] ?? '',
                            ':tg' => $itemData['tag'] ?? '', ':l' => $itemData['location'] ?? '',
                            ':tp' => $itemData['type'] ?? '', ':ex' => $itemData['experience'] ?? '',
                            ':v' => $itemData['vacancy'] ?? '', ':sal' => $itemData['salary'] ?? '',
                            ':ov' => $itemData['overview'] ?? '', ':rs' => json_encode($itemData['responsibilities'] ?? []),
                            ':rq' => json_encode($itemData['requirements'] ?? []),
                            ':ia' => $isActive
                        ]);
                        $itemData['id'] = (int)$db->lastInsertId();
                    }
                    break;

                case 'testimonials':
                    $isActive = isset($itemData['is_active']) ? (int)$itemData['is_active'] : 1;
                    $itemData['is_active'] = $isActive;
                    if (!empty($itemData['id'])) {
                        $stmt = $db->prepare("UPDATE testimonials SET name=:n, role=:r, avatar=:a, content=:c, rating=:rt, is_active=:ia WHERE id=:id");
                        $stmt->execute([
                            ':n' => $itemData['name'] ?? '', ':r' => $itemData['role'] ?? '',
                            ':a' => $itemData['avatar'] ?? '', ':c' => $itemData['content'] ?? '',
                            ':rt' => $itemData['rating'] ?? 5, ':ia' => $isActive, ':id' => $itemData['id']
                        ]);
                    } else {
                        $stmt = $db->prepare("INSERT INTO testimonials (name, role, avatar, content, rating, is_active) VALUES (:n, :r, :a, :c, :rt, :ia)");
                        $stmt->execute([
                            ':n' => $itemData['name'] ?? '', ':r' => $itemData['role'] ?? '',
                            ':a' => $itemData['avatar'] ?? '', ':c' => $itemData['content'] ?? '',
                            ':rt' => $itemData['rating'] ?? 5, ':ia' => $isActive
                        ]);
                        $itemData['id'] = (int)$db->lastInsertId();
                    }
                    break;

                case 'applications':
                    $stmt = $db->prepare("INSERT INTO applications (name, email, phone, role, cover_note, resume_path, date) VALUES (:n, :e, :p, :r, :cn, :rp, :d)");
                    $stmt->execute([
                        ':n' => $itemData['name'] ?? '', ':e' => $itemData['email'] ?? '',
                        ':p' => $itemData['phone'] ?? '', ':r' => $itemData['role'] ?? '',
                        ':cn' => $itemData['cover_note'] ?? '', ':rp' => $itemData['resume_path'] ?? '',
                        ':d' => $itemData['date'] ?? date('Y-m-d H:i')
                    ]);
                    $itemData['id'] = (int)$db->lastInsertId();
                    break;

                case 'messages':
                    $stmt = $db->prepare("INSERT INTO messages (name, email, phone, subject, message, date) VALUES (:n, :e, :p, :s, :m, :d)");
                    $stmt->execute([
                        ':n' => $itemData['name'] ?? '', ':e' => $itemData['email'] ?? '',
                        ':p' => $itemData['phone'] ?? '', ':s' => $itemData['subject'] ?? '',
                        ':m' => $itemData['message'] ?? '', ':d' => $itemData['date'] ?? date('Y-m-d H:i')
                    ]);
                    $itemData['id'] = (int)$db->lastInsertId();
                    break;

                case 'page_seo':
                    $stmt = $db->prepare("INSERT INTO page_seo (page_key, page_name, meta_title, meta_desc, meta_keywords) VALUES (:pk, :pn, :mt, :md, :mk) ON DUPLICATE KEY UPDATE page_name = VALUES(page_name), meta_title = VALUES(meta_title), meta_desc = VALUES(meta_desc), meta_keywords = VALUES(meta_keywords)");
                    $stmt->execute([
                        ':pk' => $itemData['page_key'] ?? '',
                        ':pn' => $itemData['page_name'] ?? '',
                        ':mt' => $itemData['meta_title'] ?? '',
                        ':md' => $itemData['meta_desc'] ?? '',
                        ':mk' => $itemData['meta_keywords'] ?? ''
                    ]);
                    if (empty($itemData['id'])) {
                        $idStmt = $db->prepare("SELECT id FROM page_seo WHERE page_key = :pk LIMIT 1");
                        $idStmt->execute([':pk' => $itemData['page_key'] ?? '']);
                        $itemData['id'] = (int)$idStmt->fetchColumn();
                    }
                    break;

                case 'error_logs':
                    $stmt = $db->prepare("INSERT INTO error_logs (level, error_type, message, file, line, url, method, ip_address, user_agent, context, is_resolved, created_at) VALUES (:lv, :et, :msg, :fl, :ln, :url, :mth, :ip, :ua, :ctx, :res, :dt)");
                    $stmt->execute([
                        ':lv'  => $itemData['level'] ?? 'ERROR',
                        ':et'  => $itemData['error_type'] ?? 'Application Error',
                        ':msg' => $itemData['message'] ?? '',
                        ':fl'  => $itemData['file'] ?? '',
                        ':ln'  => (int)($itemData['line'] ?? 0),
                        ':url' => $itemData['url'] ?? '',
                        ':mth' => $itemData['method'] ?? 'GET',
                        ':ip'  => $itemData['ip_address'] ?? '',
                        ':ua'  => $itemData['user_agent'] ?? '',
                        ':ctx' => is_string($itemData['context'] ?? null) ? $itemData['context'] : json_encode($itemData['context'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                        ':res' => (int)($itemData['is_resolved'] ?? 0),
                        ':dt'  => $itemData['created_at'] ?? date('Y-m-d H:i:s')
                    ]);
                    $itemData['id'] = (int)$db->lastInsertId();
                    break;

                case 'custom_pages':
                    $status = ($itemData['status'] ?? 'draft') === 'published' ? 'published' : 'draft';
                    $showHeader = !empty($itemData['show_in_header']) ? 1 : 0;
                    $itemData['status'] = $status;
                    $itemData['show_in_header'] = $showHeader;
                    if (!empty($itemData['id'])) {
                        $stmt = $db->prepare("UPDATE custom_pages SET title=:t, slug=:s, meta_title=:mt, meta_desc=:md, meta_keywords=:mk, content=:cnt, status=:st, show_in_header=:sh WHERE id=:id");
                        $stmt->execute([
                            ':t'   => $itemData['title'] ?? '',
                            ':s'   => $itemData['slug'] ?? '',
                            ':mt'  => $itemData['meta_title'] ?? '',
                            ':md'  => $itemData['meta_desc'] ?? '',
                            ':mk'  => $itemData['meta_keywords'] ?? '',
                            ':cnt' => $itemData['content'] ?? '',
                            ':st'  => $status,
                            ':sh'  => $showHeader,
                            ':id'  => (int)$itemData['id']
                        ]);
                    } else {
                        $stmt = $db->prepare("INSERT INTO custom_pages (title, slug, meta_title, meta_desc, meta_keywords, content, status, show_in_header, created_by) VALUES (:t, :s, :mt, :md, :mk, :cnt, :st, :sh, :cb)");
                        $stmt->execute([
                            ':t'   => $itemData['title'] ?? '',
                            ':s'   => $itemData['slug'] ?? '',
                            ':mt'  => $itemData['meta_title'] ?? '',
                            ':md'  => $itemData['meta_desc'] ?? '',
                            ':mk'  => $itemData['meta_keywords'] ?? '',
                            ':cnt' => $itemData['content'] ?? '',
                            ':st'  => $status,
                            ':sh'  => $showHeader,
                            ':cb'  => !empty($itemData['created_by']) ? (int)$itemData['created_by'] : null
                        ]);
                        $itemData['id'] = (int)$db->lastInsertId();
                    }
                    break;

                case 'header_menu_items':
                    $linkType = in_array($itemData['link_type'] ?? '', ['system', 'page', 'custom'], true) ? $itemData['link_type'] : 'custom';
                    $isActive = isset($itemData['is_active']) ? (int)$itemData['is_active'] : 1;
                    $openNew = !empty($itemData['open_new_tab']) ? 1 : 0;
                    $isSys = !empty($itemData['is_system']) ? 1 : 0;
                    $cpId = !empty($itemData['custom_page_id']) ? (int)$itemData['custom_page_id'] : null;
                    $sortOrd = (int)($itemData['sort_order'] ?? 0);
                    $itemData['link_type'] = $linkType;
                    $itemData['is_active'] = $isActive;
                    $itemData['open_new_tab'] = $openNew;
                    $itemData['is_system'] = $isSys;
                    $itemData['custom_page_id'] = $cpId;
                    $itemData['sort_order'] = $sortOrd;
                    if (!empty($itemData['id'])) {
                        $stmt = $db->prepare("UPDATE header_menu_items SET label=:lb, link_type=:lt, page_key=:pk, custom_page_id=:cpid, url=:url, sort_order=:so, is_active=:ia, open_new_tab=:ont, is_system=:isys WHERE id=:id");
                        $stmt->execute([
                            ':lb'   => $itemData['label'] ?? '',
                            ':lt'   => $linkType,
                            ':pk'   => $itemData['page_key'] ?? null,
                            ':cpid' => $cpId,
                            ':url'  => $itemData['url'] ?? '',
                            ':so'   => $sortOrd,
                            ':ia'   => $isActive,
                            ':ont'  => $openNew,
                            ':isys' => $isSys,
                            ':id'   => (int)$itemData['id']
                        ]);
                    } else {
                        $stmt = $db->prepare("INSERT INTO header_menu_items (label, link_type, page_key, custom_page_id, url, sort_order, is_active, open_new_tab, is_system) VALUES (:lb, :lt, :pk, :cpid, :url, :so, :ia, :ont, :isys)");
                        $stmt->execute([
                            ':lb'   => $itemData['label'] ?? '',
                            ':lt'   => $linkType,
                            ':pk'   => $itemData['page_key'] ?? null,
                            ':cpid' => $cpId,
                            ':url'  => $itemData['url'] ?? '',
                            ':so'   => $sortOrd,
                            ':ia'   => $isActive,
                            ':ont'  => $openNew,
                            ':isys' => $isSys
                        ]);
                        $itemData['id'] = (int)$db->lastInsertId();
                    }
                    break;
            }
        } catch (Throwable $e) {}
    }

    // Also update JSON collection to keep it synced
    $items = get_data($collection);
    $found = false;
    if (!empty($itemData['id'])) {
        foreach ($items as $idx => $it) {
            if (isset($it['id']) && $it['id'] == $itemData['id']) {
                $items[$idx] = array_merge($it, $itemData);
                $found = true;
                break;
            }
        }
    } elseif ($collection === 'page_seo' && !empty($itemData['page_key'])) {
        foreach ($items as $idx => $it) {
            if (isset($it['page_key']) && $it['page_key'] === $itemData['page_key']) {
                $itemData['id'] = $it['id'] ?? ($idx + 1);
                $items[$idx] = array_merge($it, $itemData);
                $found = true;
                break;
            }
        }
    }
    if (!$found && empty($itemData['id'])) {
        $maxId = 0;
        foreach ($items as $it) {
            if (isset($it['id']) && $it['id'] > $maxId) $maxId = (int)$it['id'];
        }
        $itemData['id'] = $maxId + 1;
    }
    if (!$found) $items[] = $itemData;

    $filePath = DATA_DIR . '/' . $collection . '.json';
    @file_put_contents($filePath, json_encode($items, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
    return $itemData;
}

/**
 * Delete an item by ID
 */
function delete_item($collection, $id) {
    if (is_array($id)) {
        $id = $id['id'] ?? null;
    }
    if ($id === null || $id === '') {
        return false;
    }

    $db = get_db_connection();

    if ($db) {
        try {
            $tableName = $collection;
            if ($collection === 'admin') $tableName = 'admin_users';
            $stmt = $db->prepare("DELETE FROM `{$tableName}` WHERE id = :id");
            if ($stmt) {
                $stmt->execute([':id' => $id]);
            }
        } catch (Throwable $e) {}
    }

    // Sync JSON directly from the local JSON mirror so deleted records are always removed
    $filePath = DATA_DIR . '/' . $collection . '.json';
    if (file_exists($filePath)) {
        $items = json_decode((string)@file_get_contents($filePath), true);
        if (is_array($items)) {
            $filtered = [];
            $deleted = false;
            foreach ($items as $it) {
                if (is_array($it) && isset($it['id']) && (string)$it['id'] === (string)$id) {
                    $deleted = true;
                    continue;
                }
                $filtered[] = $it;
            }
            if ($deleted) {
                @file_put_contents($filePath, json_encode(array_values($filtered), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
            }
        }
    }
    return true;
}

/**
 * Filter a collection array to only active items (defaults to active if column/key omitted)
 */
function filter_active_items($items) {
    if (!is_array($items)) {
        return [];
    }
    return array_values(array_filter($items, function ($item) {
        return !isset($item['is_active']) || (int)$item['is_active'] === 1;
    }));
}

/**
 * Toggle is_active (1 <-> 0) for a collection item and persist to MySQL + JSON
 */
function toggle_item_active($collection, $id) {
    $item = get_item($collection, $id);
    if (!$item) {
        return null;
    }
    $currentStatus = (!isset($item['is_active']) || (int)$item['is_active'] === 1) ? 1 : 0;
    $newStatus = $currentStatus ? 0 : 1;
    $item['is_active'] = $newStatus;
    $saved = save_item($collection, $item);
    return [
        'item' => $saved ?: $item,
        'old'  => $currentStatus,
        'new'  => $newStatus
    ];
}

/**
 * Upload an image safely
 */
function upload_image($fileInputName, $destDir = UPLOAD_DIR, $allowedExts = ['jpg', 'jpeg', 'png', 'svg', 'webp', 'gif']) {
    if (!isset($_FILES[$fileInputName]) || $_FILES[$fileInputName]['error'] !== UPLOAD_ERR_OK) {
        return null;
    }

    $file = $_FILES[$fileInputName];

    // Max 5MB file size limit
    if ($file['size'] > 5 * 1024 * 1024) {
        return null;
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if (!in_array($ext, $allowedExts)) {
        return null;
    }

    // Additional security: verify image files with getimagesize
    if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'])) {
        $imgInfo = @getimagesize($file['tmp_name']);
        if ($imgInfo === false) {
            return null;
        }
    }

    $safeName = 'upload_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $targetPath = $destDir . '/' . $safeName;

    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        if ($destDir === UPLOAD_DIR) {
            return 'assets/img/uploads/' . $safeName;
        } else {
            return 'assets/uploads/resumes/' . $safeName;
        }
    }
    return null;
}

/**
 * Flash message helper
 */
function set_flash($type, $message) {
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message
    ];
}

function get_flash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * CSRF Protection
 */
function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf() {
    $token = $_POST['csrf_token'] ?? ($_GET['csrf_token'] ?? ($_GET['csrf'] ?? ''));
    if (empty($token) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        if (!headers_sent()) {
            http_response_code(403);
        }
        die('CSRF token validation failed. Please reload and try again.');
    }
}

/**
 * Universal Page Header Helpers
 */
function get_page_header($pageKey) {
    $defaults = [
        'services' => [
            'subtitle' => 'Our Core Services',
            'title' => 'Results-Driven Technology Services',
            'desc' => 'VAA cutting-edge technology services are designed to help your business achieve its goals by delivering innovative solutions tailored to your unique needs.'
        ],
        'projects' => [
            'subtitle' => 'Project Portfolio',
            'title' => 'Results-Driven Projects & Case Studies',
            'desc' => ''
        ],
        'team' => [
            'subtitle' => 'Our Leadership & Experts',
            'title' => 'Meet The Minds Driving Innovation',
            'desc' => ''
        ],
        'blog' => [
            'subtitle' => 'Varion Blogs & Insights',
            'title' => 'Explore Technology, AI & Business Insights',
            'desc' => ''
        ],
        'careers' => [
            'subtitle' => 'Careers',
            'title' => "We're Looking For Talented People",
            'desc' => ''
        ],
        'contact' => [
            'subtitle' => 'contact us',
            'title' => 'Let’s Start Working Together. Get in Touch',
            'desc' => ''
        ]
    ];

    $headers = get_data('page_headers');
    if (!is_array($headers)) {
        $headers = [];
    }

    $pageData = $headers[$pageKey] ?? [];
    $default = $defaults[$pageKey] ?? ['subtitle' => '', 'title' => '', 'desc' => ''];
    return array_merge($default, is_array($pageData) ? $pageData : []);
}

function save_page_header($pageKey, $data) {
    $headers = get_data('page_headers');
    if (!is_array($headers)) {
        $headers = [];
    }
    $headers[$pageKey] = array_merge($headers[$pageKey] ?? [], $data);
    return save_data('page_headers', $headers);
}

/**
 * Admin Notification Helpers (Contact Inquiries, Newsletter Subscriptions, Job Applications)
 */
function add_notification($type, $title, $message, $link = 'index', $meta = []) {
    $notifications = get_data('notifications');
    if (!is_array($notifications)) {
        $notifications = [];
    }

    try {
        $rand = bin2hex(random_bytes(4));
    } catch (Throwable $e) {
        $rand = (string)mt_rand(10000, 99999);
    }

    $newItem = [
        'id' => 'ntf_' . time() . '_' . $rand,
        'type' => $type, // 'contact', 'newsletter', 'job'
        'title' => $title,
        'message' => $message,
        'link' => $link,
        'meta' => is_array($meta) ? $meta : [],
        'is_read' => false,
        'timestamp' => time(),
        'created_at' => date('Y-m-d H:i:s')
    ];

    array_unshift($notifications, $newItem);
    // Keep up to latest 50 notifications
    if (count($notifications) > 50) {
        $notifications = array_slice($notifications, 0, 50);
    }

    save_data('notifications', $notifications);
    return $newItem;
}

function get_notifications($limit = 20) {
    $notifications = get_data('notifications');
    if (!is_array($notifications)) {
        return [];
    }
    if ($limit > 0 && count($notifications) > $limit) {
        return array_slice($notifications, 0, $limit);
    }
    return $notifications;
}

function get_unread_notifications_count() {
    $notifications = get_data('notifications');
    if (!is_array($notifications)) {
        return 0;
    }
    $count = 0;
    foreach ($notifications as $n) {
        if (empty($n['is_read'])) {
            $count++;
        }
    }
    return $count;
}

function mark_notification_read($id) {
    if (empty($id)) {
        return false;
    }
    $notifications = get_data('notifications');
    if (!is_array($notifications)) {
        return false;
    }
    $updated = false;
    foreach ($notifications as &$n) {
        if (isset($n['id']) && (string)$n['id'] === (string)$id) {
            $n['is_read'] = true;
            $updated = true;
            break;
        }
    }
    unset($n);
    if ($updated) {
        return save_data('notifications', $notifications);
    }
    return false;
}

function mark_all_notifications_read() {
    $notifications = get_data('notifications');
    if (!is_array($notifications)) {
        return true;
    }
    foreach ($notifications as &$n) {
        $n['is_read'] = true;
    }
    unset($n);
    return save_data('notifications', $notifications);
}

function clear_all_notifications() {
    return save_data('notifications', []);
}

function format_notification_time($notif) {
    $ts = !empty($notif['timestamp']) ? (int)$notif['timestamp'] : (!empty($notif['created_at']) ? strtotime($notif['created_at']) : time());
    $diff = time() - $ts;
    if ($diff < 60) {
        return 'Just now';
    } elseif ($diff < 3600) {
        $m = floor($diff / 60);
        return $m . 'm ago';
    } elseif ($diff < 86400) {
        $h = floor($diff / 3600);
        return $h . 'h ago';
    } elseif ($diff < 604800) {
        $d = floor($diff / 86400);
        return $d . 'd ago';
    }
    return date('d M, h:i A', $ts);
}

/**
 * Ensure dynamic SEO and Error Log tables exist if MySQL is running
 */
function ensure_system_tables() {
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;
    $db = get_db_connection();
    if (!$db) {
        return;
    }
    try {
        $db->exec("CREATE TABLE IF NOT EXISTS `page_seo` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `page_key` varchar(64) NOT NULL,
            `page_name` varchar(120) NOT NULL,
            `meta_title` varchar(255) NOT NULL DEFAULT '',
            `meta_desc` text NOT NULL,
            `meta_keywords` text NOT NULL,
            `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
            PRIMARY KEY (`id`),
            UNIQUE KEY `page_key` (`page_key`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $db->exec("CREATE TABLE IF NOT EXISTS `error_logs` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `level` varchar(32) NOT NULL DEFAULT 'ERROR',
            `error_type` varchar(100) NOT NULL DEFAULT 'Application Error',
            `message` text NOT NULL,
            `file` varchar(500) NOT NULL DEFAULT '',
            `line` int(11) NOT NULL DEFAULT 0,
            `url` varchar(500) NOT NULL DEFAULT '',
            `method` varchar(16) NOT NULL DEFAULT 'GET',
            `ip_address` varchar(64) NOT NULL DEFAULT '',
            `user_agent` varchar(500) NOT NULL DEFAULT '',
            `context` longtext DEFAULT NULL,
            `is_resolved` tinyint(1) NOT NULL DEFAULT 0,
            `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
            PRIMARY KEY (`id`),
            KEY `idx_level` (`level`),
            KEY `idx_created_at` (`created_at`),
            KEY `idx_resolved` (`is_resolved`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $db->exec("CREATE TABLE IF NOT EXISTS `activity_logs` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `user_id` int(11) DEFAULT NULL,
            `username` varchar(100) NOT NULL DEFAULT '',
            `user_role` varchar(50) NOT NULL DEFAULT '',
            `action` varchar(50) NOT NULL DEFAULT '',
            `module` varchar(100) NOT NULL DEFAULT '',
            `record_id` varchar(100) DEFAULT NULL,
            `description` text DEFAULT NULL,
            `old_values` longtext DEFAULT NULL,
            `new_values` longtext DEFAULT NULL,
            `ip_address` varchar(64) NOT NULL DEFAULT '',
            `user_agent` varchar(500) NOT NULL DEFAULT '',
            `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
            PRIMARY KEY (`id`),
            KEY `idx_act_user` (`user_id`),
            KEY `idx_act_module` (`module`),
            KEY `idx_act_action` (`action`),
            KEY `idx_act_created` (`created_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        foreach (['services', 'projects', 'testimonials', 'blogs'] as $contentTbl) {
            $colCheck = $db->query("SHOW COLUMNS FROM `{$contentTbl}` LIKE 'is_active'")->fetch();
            if (!$colCheck) {
                $db->exec("ALTER TABLE `{$contentTbl}` ADD COLUMN `is_active` TINYINT(1) NOT NULL DEFAULT 1");
            }
        }

        $db->exec("CREATE TABLE IF NOT EXISTS `custom_pages` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `title` varchar(255) NOT NULL,
            `slug` varchar(160) NOT NULL,
            `meta_title` varchar(255) NOT NULL DEFAULT '',
            `meta_desc` text NOT NULL,
            `meta_keywords` text NOT NULL,
            `content` longtext NOT NULL,
            `status` enum('published','draft') NOT NULL DEFAULT 'draft',
            `show_in_header` tinyint(1) NOT NULL DEFAULT 0,
            `created_by` int(11) DEFAULT NULL,
            `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
            `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
            PRIMARY KEY (`id`),
            UNIQUE KEY `uniq_custom_page_slug` (`slug`),
            KEY `idx_custom_page_status` (`status`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $db->exec("CREATE TABLE IF NOT EXISTS `header_menu_items` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `label` varchar(120) NOT NULL,
            `link_type` enum('system','page','custom') NOT NULL DEFAULT 'custom',
            `page_key` varchar(160) DEFAULT NULL,
            `custom_page_id` int(11) DEFAULT NULL,
            `url` varchar(500) NOT NULL DEFAULT '',
            `sort_order` int(11) NOT NULL DEFAULT 0,
            `is_active` tinyint(1) NOT NULL DEFAULT 1,
            `open_new_tab` tinyint(1) NOT NULL DEFAULT 0,
            `is_system` tinyint(1) NOT NULL DEFAULT 0,
            `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
            `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
            PRIMARY KEY (`id`),
            KEY `idx_menu_sort` (`sort_order`),
            KEY `idx_menu_active` (`is_active`),
            KEY `idx_menu_custom_page` (`custom_page_id`),
            CONSTRAINT `fk_menu_custom_page` FOREIGN KEY (`custom_page_id`) REFERENCES `custom_pages` (`id`) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    } catch (Throwable $e) {
        // Ignore DDL failure safely
    }
}

/**
 * Default SEO Metadata Definitions for All Public Pages
 */
function get_default_page_seo() {
    return [
        'home' => [
            'page_key' => 'home',
            'page_name' => 'Home Page (index)',
            'meta_title' => 'Varion Consulting | Clarity • Alignment • Transformation | AI & Digital Solutions',
            'meta_desc' => 'Varion Consulting drives enterprise growth through cutting-edge AI, machine learning, cloud infrastructure, cybersecurity, and strategic digital transformation solutions.',
            'meta_keywords' => 'Varion Consulting, Varion Advisors, Artificial Intelligence, Machine Learning, Cloud Computing, Cyber Security, Software Development, Data Analytics, Digital Transformation, IT Consulting India'
        ],
        'about' => [
            'page_key' => 'about',
            'page_name' => 'About Us (about)',
            'meta_title' => 'About Us | Varion Consulting - Empowering Business Transformation',
            'meta_desc' => 'Learn about Varion Consulting - empowering business transformation through AI, advanced data analytics, and cloud engineering.',
            'meta_keywords' => 'About Varion Consulting, Varion Advisors, Management Consulting, Technology Advisory, IT Strategy, Digital Innovation, Enterprise Architecture'
        ],
        'services' => [
            'page_key' => 'services',
            'page_name' => 'Services (services)',
            'meta_title' => 'Services | Varion Consulting - AI, Cloud, Cybersecurity & Software',
            'meta_desc' => 'Explore Varion Consulting cutting-edge technology and digital transformation services.',
            'meta_keywords' => 'Data Bank Management, Cybersecurity Risk Assessment, Custom Software Development, Data Analytics Engineering, Business Intelligence Consulting, Digital Marketing, Varion Consulting Services'
        ],
        'projects' => [
            'page_key' => 'projects',
            'page_name' => 'Projects Portfolio (project)',
            'meta_title' => 'Varion Consulting | Projects',
            'meta_desc' => 'Explore Varion Advisors Analytics showcase projects, enterprise platforms, and digital solutions.',
            'meta_keywords' => 'Varion Advisors Analytics, Projects, Web Applications, Mobile Applications, Portfolio, CRM Solutions'
        ],
        'team' => [
            'page_key' => 'team',
            'page_name' => 'Our Team (team)',
            'meta_title' => 'Our Team - Varion Advisors Analytics',
            'meta_desc' => 'Meet the leadership, data scientists, cloud architects, and governance advisors behind Varion Advisors Analytics.',
            'meta_keywords' => 'Varion Advisors Analytics, Leadership, Executive Team, Data Scientists, Engineers'
        ],
        'blog' => [
            'page_key' => 'blog',
            'page_name' => 'Blogs & Insights (blog)',
            'meta_title' => 'Blogs & Insights | Varion Advisors - Tech, AI & Business Trends',
            'meta_desc' => 'Stay informed with cutting-edge insights, expert analyses, and industry trends covering Artificial Intelligence, cybersecurity, fintech, and digital transformation.',
            'meta_keywords' => 'Varion Advisors Blog, Technology Insights, AI Trends, Cybercrime Analysis, Cloud Computing Articles, Data Analytics Whitepapers, Digital Transformation News'
        ],
        'blog-details' => [
            'page_key' => 'blog-details',
            'page_name' => 'Blog Details Template (blog-details)',
            'meta_title' => '{title} - Varion Advisors Analytics',
            'meta_desc' => '{excerpt}',
            'meta_keywords' => 'Varion Advisors Analytics Blog, {category}, {title}, {tags}'
        ],
        'careers' => [
            'page_key' => 'careers',
            'page_name' => 'Careers (careers)',
            'meta_title' => 'Careers | Join Varion Advisors - Build the Future with Us',
            'meta_desc' => 'Join Varion Advisors and shape the future of technology and enterprise consulting. Discover exciting career opportunities in AI, software engineering, and data analytics.',
            'meta_keywords' => 'Varion Advisors Careers, Tech Jobs Lucknow, Mumbai Tech Jobs, Software Engineer Hiring, Data Scientist Jobs, UX UI Designer, Product Management Careers'
        ],
        'career-details' => [
            'page_key' => 'career-details',
            'page_name' => 'Career Details Template (career-details)',
            'meta_title' => '{title} - Careers | Varion Advisors Analytics',
            'meta_desc' => '{overview}',
            'meta_keywords' => 'Varion Advisors Analytics Careers, Job Openings, {title}, {department}, Tech Jobs'
        ],
        'contact' => [
            'page_key' => 'contact',
            'page_name' => 'Contact Us (contact)',
            'meta_title' => 'Contact Us | Varion Consulting - Connect With Our Experts',
            'meta_desc' => 'Get in touch with Varion Consulting for expert technology consulting, enterprise solutions, and strategic advisory. Offices in Lucknow and Mumbai.',
            'meta_keywords' => 'Contact Varion Consulting, Varion Advisors Office, Lucknow Office, Mumbai Office, IT Consultation, Enterprise Tech Support, Hire Varion Advisors'
        ],
        'privacy-policy' => [
            'page_key' => 'privacy-policy',
            'page_name' => 'Privacy Policy (privacy-policy)',
            'meta_title' => 'Privacy Policy | Varion Advisors Analytics',
            'meta_desc' => 'Read the official Privacy Policy of Varion Advisors Analytics Pvt Ltd. Learn how we collect, use, and protect your information.',
            'meta_keywords' => 'Privacy Policy, Varion Advisors Analytics, Data Privacy, User Terms, Data Security, IT Consulting Privacy'
        ]
    ];
}

/**
 * Fetch all page SEO entries keyed by page_key, seeding any missing defaults
 */
function get_all_page_seo($resetCache = false) {
    static $cachedMap = null;
    if ($resetCache) {
        $cachedMap = null;
    }
    if ($cachedMap !== null) {
        return $cachedMap;
    }

    ensure_system_tables();
    $defaults = get_default_page_seo();
    $rows = get_data('page_seo');

    $map = [];
    if (is_array($rows)) {
        foreach ($rows as $row) {
            if (!empty($row['page_key'])) {
                $map[$row['page_key']] = $row;
            }
        }
    }

    // Seed any missing default pages without overwriting customized rows
    $missingAdded = false;
    foreach ($defaults as $key => $def) {
        if (!isset($map[$key])) {
            // Pull initial values from legacy settings/privacy_policy if available
            if ($key === 'home') {
                $settings = get_data('settings');
                if (!empty($settings['seo']['meta_title'])) $def['meta_title'] = $settings['seo']['meta_title'];
                if (!empty($settings['seo']['meta_desc'])) $def['meta_desc'] = $settings['seo']['meta_desc'];
                if (!empty($settings['seo']['meta_keywords'])) $def['meta_keywords'] = $settings['seo']['meta_keywords'];
            } elseif ($key === 'privacy-policy') {
                $policy = get_data('privacy_policy');
                if (!empty($policy['meta_title'])) $def['meta_title'] = $policy['meta_title'];
                if (!empty($policy['meta_description'])) $def['meta_desc'] = $policy['meta_description'];
                if (!empty($policy['meta_keywords'])) $def['meta_keywords'] = $policy['meta_keywords'];
            }
            $saved = save_item('page_seo', $def);
            $map[$key] = $saved;
            $missingAdded = true;
        }
    }

    if ($missingAdded) {
        // Keep ordered map aligned with defaults order
        $ordered = [];
        foreach ($defaults as $k => $v) {
            if (isset($map[$k])) {
                $ordered[$k] = $map[$k];
            }
        }
        foreach ($map as $k => $v) {
            if (!isset($ordered[$k])) {
                $ordered[$k] = $v;
            }
        }
        $map = $ordered;
    }

    $cachedMap = $map;
    return $cachedMap;
}

/**
 * Resolve dynamic SEO metadata ($pageTitle, $pageDesc, $pageKeywords) for a page
 */
function get_page_seo($pageKey, $replacements = []) {
    $allSeo = get_all_page_seo();
    $defaults = get_default_page_seo();
    $settings = get_data('settings');

    $entry = $allSeo[$pageKey] ?? ($defaults[$pageKey] ?? []);
    $fallback = $defaults[$pageKey] ?? ($defaults['home'] ?? [
        'meta_title' => $settings['seo']['meta_title'] ?? 'Varion Consulting',
        'meta_desc' => $settings['seo']['meta_desc'] ?? '',
        'meta_keywords' => $settings['seo']['meta_keywords'] ?? ''
    ]);

    $title = !empty($entry['meta_title']) ? $entry['meta_title'] : ($fallback['meta_title'] ?? ($settings['seo']['meta_title'] ?? 'Varion Consulting'));
    $desc = !empty($entry['meta_desc']) ? $entry['meta_desc'] : ($fallback['meta_desc'] ?? ($settings['seo']['meta_desc'] ?? ''));
    $keywords = !empty($entry['meta_keywords']) ? $entry['meta_keywords'] : ($fallback['meta_keywords'] ?? ($settings['seo']['meta_keywords'] ?? ''));

    if (!empty($replacements) && is_array($replacements)) {
        $title = strtr($title, $replacements);
        $desc = strtr($desc, $replacements);
        $keywords = strtr($keywords, $replacements);
    }

    // Clean up trailing/duplicate commas in keywords if an optional placeholder was empty
    if ($keywords !== '') {
        $parts = array_values(array_filter(array_map('trim', explode(',', $keywords)), function ($item) {
            return $item !== '';
        }));
        $keywords = implode(', ', $parts);
    }

    return [
        'meta_title' => trim($title),
        'meta_desc' => trim($desc),
        'meta_keywords' => trim($keywords)
    ];
}

/**
 * Save or update SEO metadata for a given page_key
 */
function save_page_seo($pageKey, $data) {
    ensure_system_tables();
    $allSeo = get_all_page_seo();
    $defaults = get_default_page_seo();
    $existing = $allSeo[$pageKey] ?? ($defaults[$pageKey] ?? ['page_key' => $pageKey, 'page_name' => ucfirst($pageKey)]);

    $payload = [
        'id' => $existing['id'] ?? null,
        'page_key' => $pageKey,
        'page_name' => trim($data['page_name'] ?? ($existing['page_name'] ?? ucfirst($pageKey))),
        'meta_title' => trim($data['meta_title'] ?? ($existing['meta_title'] ?? '')),
        'meta_desc' => trim($data['meta_desc'] ?? ($existing['meta_desc'] ?? '')),
        'meta_keywords' => trim($data['meta_keywords'] ?? ($existing['meta_keywords'] ?? ''))
    ];

    $saved = save_item('page_seo', $payload);
    // Keep JSON indexed sequentially cleanly by page_key or id
    get_all_page_seo(true);

    // Keep legacy settings['seo'] and privacy_policy metadata synchronized
    if ($pageKey === 'home') {
        $settings = get_data('settings');
        if (!is_array($settings)) $settings = [];
        $settings['seo']['meta_title'] = $payload['meta_title'];
        $settings['seo']['meta_desc'] = $payload['meta_desc'];
        $settings['seo']['meta_keywords'] = $payload['meta_keywords'];
        save_data('settings', $settings);
    } elseif ($pageKey === 'privacy-policy') {
        $policy = get_data('privacy_policy');
        if (!is_array($policy)) $policy = [];
        $policy['meta_title'] = $payload['meta_title'];
        $policy['meta_description'] = $payload['meta_desc'];
        $policy['meta_keywords'] = $payload['meta_keywords'];
        save_data('privacy_policy', $policy);
    }

    return $saved;
}

/**
 * Application Error Logging Engine (MySQL + JSON fallback)
 */
function log_app_error($level, $errorType, $message, $file = '', $line = 0, $context = []) {
    static $isLogging = false;
    if ($isLogging) {
        return null;
    }
    $isLogging = true;

    try {
        ensure_system_tables();

        $allowedLevels = ['ERROR', 'FATAL', 'EXCEPTION', 'WARNING', 'NOTICE', 'INFO'];
        $level = strtoupper(trim((string)$level));
        if (!in_array($level, $allowedLevels, true)) {
            $level = 'ERROR';
        }

        $url = $_SERVER['REQUEST_URI'] ?? (PHP_SAPI === 'cli' ? ('CLI: ' . implode(' ', $_SERVER['argv'] ?? [])) : '');
        $url = preg_replace('/([?&](?:csrf|csrf_token|token|password|new_password)=)[^&]*/i', '$1[REDACTED]', (string)$url);
        $method = $_SERVER['REQUEST_METHOD'] ?? (PHP_SAPI === 'cli' ? 'CLI' : 'GET');
        $ip = $_SERVER['REMOTE_ADDR'] ?? (PHP_SAPI === 'cli' ? '127.0.0.1' : '');
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';

        $entry = [
            'level' => $level,
            'error_type' => substr((string)$errorType, 0, 100),
            'message' => (string)$message,
            'file' => substr((string)$file, 0, 500),
            'line' => (int)$line,
            'url' => substr((string)$url, 0, 500),
            'method' => substr((string)$method, 0, 16),
            'ip_address' => substr((string)$ip, 0, 64),
            'user_agent' => substr((string)$ua, 0, 500),
            'context' => !empty($context) ? json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
            'is_resolved' => 0,
            'created_at' => date('Y-m-d H:i:s')
        ];

        $db = get_db_connection();
        if ($db) {
            try {
                $stmt = $db->prepare("INSERT INTO error_logs (level, error_type, message, file, line, url, method, ip_address, user_agent, context, is_resolved, created_at) VALUES (:lv, :et, :msg, :fl, :ln, :url, :mth, :ip, :ua, :ctx, :res, :dt)");
                $stmt->execute([
                    ':lv'  => $entry['level'],
                    ':et'  => $entry['error_type'],
                    ':msg' => $entry['message'],
                    ':fl'  => $entry['file'],
                    ':ln'  => $entry['line'],
                    ':url' => $entry['url'],
                    ':mth' => $entry['method'],
                    ':ip'  => $entry['ip_address'],
                    ':ua'  => $entry['user_agent'],
                    ':ctx' => $entry['context'],
                    ':res' => $entry['is_resolved'],
                    ':dt'  => $entry['created_at']
                ]);
                $entry['id'] = (int)$db->lastInsertId();
            } catch (Throwable $e) {
                // Fallback safely to JSON sync below
            }
        }

        // Keep JSON file synchronized (newest first, capped at 500 logs)
        $jsonPath = DATA_DIR . '/error_logs.json';
        $items = [];
        if (file_exists($jsonPath)) {
            $decoded = json_decode((string)@file_get_contents($jsonPath), true);
            if (is_array($decoded)) {
                $items = $decoded;
            }
        }
        if (empty($entry['id'])) {
            $maxId = 0;
            foreach ($items as $it) {
                if (isset($it['id']) && (int)$it['id'] > $maxId) {
                    $maxId = (int)$it['id'];
                }
            }
            $entry['id'] = $maxId + 1;
        }
        array_unshift($items, $entry);
        if (count($items) > 500) {
            $items = array_slice($items, 0, 500);
        }
        @file_put_contents($jsonPath, json_encode($items, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);

        $isLogging = false;
        return $entry;
    } catch (Throwable $e) {
        $isLogging = false;
        return null;
    }
}

function get_unresolved_error_logs_count() {
    ensure_system_tables();
    $db = get_db_connection();
    if ($db) {
        try {
            return (int)$db->query("SELECT COUNT(*) FROM error_logs WHERE is_resolved = 0")->fetchColumn();
        } catch (Throwable $e) {}
    }
    $logs = get_data('error_logs');
    $count = 0;
    foreach ($logs as $l) {
        if (empty($l['is_resolved'])) {
            $count++;
        }
    }
    return $count;
}

function resolve_error_log($id, $resolved = true) {
    $id = (int)$id;
    if ($id <= 0) return false;
    $status = $resolved ? 1 : 0;

    $db = get_db_connection();
    if ($db) {
        try {
            $stmt = $db->prepare("UPDATE error_logs SET is_resolved = :r WHERE id = :id");
            $stmt->execute([':r' => $status, ':id' => $id]);
        } catch (Throwable $e) {}
    }

    $jsonPath = DATA_DIR . '/error_logs.json';
    if (file_exists($jsonPath)) {
        $items = json_decode((string)@file_get_contents($jsonPath), true);
        if (is_array($items)) {
            foreach ($items as &$it) {
                if (isset($it['id']) && (int)$it['id'] === $id) {
                    $it['is_resolved'] = $status;
                    break;
                }
            }
            unset($it);
            @file_put_contents($jsonPath, json_encode($items, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
        }
    }
    return true;
}

function clear_error_logs($mode = 'all') {
    $db = get_db_connection();
    if ($db) {
        try {
            if ($mode === 'resolved') {
                $db->exec("DELETE FROM error_logs WHERE is_resolved = 1");
            } else {
                $db->exec("TRUNCATE TABLE error_logs");
            }
        } catch (Throwable $e) {}
    }

    $jsonPath = DATA_DIR . '/error_logs.json';
    if ($mode === 'resolved' && file_exists($jsonPath)) {
        $items = json_decode((string)@file_get_contents($jsonPath), true);
        if (is_array($items)) {
            $filtered = array_values(array_filter($items, function ($it) {
                return empty($it['is_resolved']);
            }));
            @file_put_contents($jsonPath, json_encode($filtered, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
        }
    } else {
        @file_put_contents($jsonPath, json_encode([], JSON_PRETTY_PRINT), LOCK_EX);
    }
    return true;
}

function delete_error_log($id) {
    $id = (int)$id;
    if ($id <= 0) return false;

    $db = get_db_connection();
    if ($db) {
        try {
            $stmt = $db->prepare("DELETE FROM error_logs WHERE id = :id");
            $stmt->execute([':id' => $id]);
        } catch (Throwable $e) {}
    }

    $jsonPath = DATA_DIR . '/error_logs.json';
    if (file_exists($jsonPath)) {
        $items = json_decode((string)@file_get_contents($jsonPath), true);
        if (is_array($items)) {
            $filtered = array_values(array_filter($items, function ($it) use ($id) {
                return !isset($it['id']) || (int)$it['id'] !== $id;
            }));
            @file_put_contents($jsonPath, json_encode($filtered, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
        }
    }
    return true;
}

/**
 * Register global PHP error, exception, and fatal shutdown handlers
 */
function register_error_logger() {
    static $registered = false;
    if ($registered) {
        return;
    }
    $registered = true;

    set_error_handler(function ($severity, $message, $file, $line) {
        // Respect @ suppression operator (PHP 7 & PHP 8)
        if (!(error_reporting() & $severity)) {
            return false;
        }

        $levelMap = [
            E_ERROR             => ['ERROR', 'PHP Fatal Error'],
            E_WARNING           => ['WARNING', 'PHP Warning'],
            E_PARSE             => ['FATAL', 'PHP Parse Error'],
            E_NOTICE            => ['NOTICE', 'PHP Notice'],
            E_CORE_ERROR        => ['FATAL', 'PHP Core Error'],
            E_CORE_WARNING      => ['WARNING', 'PHP Core Warning'],
            E_COMPILE_ERROR     => ['FATAL', 'PHP Compile Error'],
            E_COMPILE_WARNING   => ['WARNING', 'PHP Compile Warning'],
            E_USER_ERROR        => ['ERROR', 'Application Error'],
            E_USER_WARNING      => ['WARNING', 'Application Warning'],
            E_USER_NOTICE       => ['NOTICE', 'Application Notice'],
            E_RECOVERABLE_ERROR => ['ERROR', 'Recoverable Error'],
            E_DEPRECATED        => ['NOTICE', 'PHP Deprecated'],
            E_USER_DEPRECATED   => ['NOTICE', 'User Deprecated']
        ];

        $meta = $levelMap[$severity] ?? ['ERROR', 'PHP Error #' . $severity];
        log_app_error($meta[0], $meta[1], $message, $file, $line);

        return false; // Allow standard PHP error handler to continue
    });

    set_exception_handler(function ($exception) {
        log_app_error(
            'EXCEPTION',
            get_class($exception),
            $exception->getMessage(),
            $exception->getFile(),
            $exception->getLine(),
            ['trace' => substr($exception->getTraceAsString(), 0, 3000)]
        );

        if (PHP_SAPI !== 'cli') {
            if (!headers_sent()) {
                http_response_code(500);
            }
            echo '<div style="font-family:sans-serif;padding:24px;max-width:640px;margin:40px auto;border:1px solid #fecaca;background:#fef2f2;color:#991b1b;border-radius:10px;">'
               . '<h3 style="margin-top:0;">Something went wrong</h3>'
               . '<p style="margin-bottom:0;">An unexpected application error occurred and has been logged for review.</p>'
               . '</div>';
        }
    });

    register_shutdown_function(function () {
        $lastError = error_get_last();
        if ($lastError && in_array($lastError['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR], true)) {
            log_app_error(
                'FATAL',
                'PHP Fatal Shutdown',
                $lastError['message'] ?? 'Fatal error',
                $lastError['file'] ?? '',
                $lastError['line'] ?? 0
            );
        }
    });
}

/**
 * Multi-User Admin CRUD & Sync Helpers (MySQL + JSON Fallback)
 */
function sync_admin_users_json() {
    $db = get_db_connection();
    if (!$db) {
        return;
    }
    try {
        $rows = $db->query("SELECT * FROM admin_users ORDER BY id ASC")->fetchAll();
        foreach ($rows as &$r) {
            if (!empty($r['permissions']) && is_string($r['permissions'])) {
                $dec = json_decode($r['permissions'], true);
                $r['permissions'] = is_array($dec) ? $dec : null;
            }
        }
        unset($r);
        @file_put_contents(DATA_DIR . '/admin_users.json', json_encode($rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
        $primarySuperAdmin = null;
        foreach ($rows as $r) {
            if ((int)($r['id'] ?? 0) === 1 && ($r['role'] ?? 'super_admin') === 'super_admin') {
                $primarySuperAdmin = $r;
                break;
            }
        }
        if ($primarySuperAdmin !== null) {
            @file_put_contents(DATA_DIR . '/admin.json', json_encode($primarySuperAdmin, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
        }
    } catch (Throwable $e) {}
}

function count_active_super_admins($excludeId = 0) {
    $excludeId = (int)$excludeId;
    $count = 0;
    foreach (get_all_admin_users() as $u) {
        $uid = (int)($u['id'] ?? 0);
        if ($excludeId > 0 && $uid === $excludeId) {
            continue;
        }
        $isActive = !isset($u['is_active']) || (int)$u['is_active'] === 1;
        if ($isActive && ($u['role'] ?? '') === 'super_admin') {
            $count++;
        }
    }
    return $count;
}

function get_all_admin_users() {
    $db = get_db_connection();
    if ($db) {
        try {
            $rows = $db->query("SELECT * FROM admin_users ORDER BY id ASC")->fetchAll();
            foreach ($rows as &$r) {
                if (!empty($r['permissions']) && is_string($r['permissions'])) {
                    $dec = json_decode($r['permissions'], true);
                    $r['permissions'] = is_array($dec) ? $dec : null;
                }
            }
            unset($r);
            return $rows ? $rows : [];
        } catch (Throwable $e) {}
    }

    $jsonPath = DATA_DIR . '/admin_users.json';
    if (file_exists($jsonPath)) {
        $dec = json_decode((string)@file_get_contents($jsonPath), true);
        if (is_array($dec) && !empty($dec)) {
            return $dec;
        }
    }
    $legacy = get_data('admin');
    if (!empty($legacy) && is_array($legacy)) {
        $legacy['role'] = $legacy['role'] ?? 'super_admin';
        $legacy['is_active'] = $legacy['is_active'] ?? 1;
        return [$legacy];
    }
    return [];
}

function get_admin_user_by_id($id) {
    $id = (int)$id;
    if ($id <= 0) return null;
    $db = get_db_connection();
    if ($db) {
        try {
            $stmt = $db->prepare("SELECT * FROM admin_users WHERE id = :id LIMIT 1");
            $stmt->execute([':id' => $id]);
            $row = $stmt->fetch();
            if ($row) {
                if (!empty($row['permissions']) && is_string($row['permissions'])) {
                    $dec = json_decode($row['permissions'], true);
                    $row['permissions'] = is_array($dec) ? $dec : null;
                }
                return $row;
            }
        } catch (Throwable $e) {}
    }
    foreach (get_all_admin_users() as $u) {
        if ((int)($u['id'] ?? 0) === $id) {
            return $u;
        }
    }
    return null;
}

function get_admin_user_by_username($username) {
    $username = trim((string)$username);
    if ($username === '') return null;
    $db = get_db_connection();
    if ($db) {
        try {
            $stmt = $db->prepare("SELECT * FROM admin_users WHERE username = :u LIMIT 1");
            $stmt->execute([':u' => $username]);
            $row = $stmt->fetch();
            if ($row) {
                if (!empty($row['permissions']) && is_string($row['permissions'])) {
                    $dec = json_decode($row['permissions'], true);
                    $row['permissions'] = is_array($dec) ? $dec : null;
                }
                return $row;
            }
        } catch (Throwable $e) {}
    }
    foreach (get_all_admin_users() as $u) {
        if (strcasecmp($u['username'] ?? '', $username) === 0) {
            return $u;
        }
    }
    return null;
}

function save_admin_user($userData) {
    $id = !empty($userData['id']) ? (int)$userData['id'] : 0;
    $allowedRoles = ['super_admin', 'hr', 'seo'];
    $role = in_array($userData['role'] ?? '', $allowedRoles, true) ? $userData['role'] : 'hr';
    $permsVal = null;
    if (isset($userData['permissions'])) {
        if (is_array($userData['permissions'])) {
            $permsVal = json_encode($userData['permissions'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } elseif (is_string($userData['permissions']) && $userData['permissions'] !== '') {
            $permsVal = $userData['permissions'];
        }
    }

    $db = get_db_connection();
    if ($db) {
        if ($id > 0) {
            $sql = "UPDATE admin_users SET username = :u, email = :e, full_name = :fn, role = :r, is_active = :ia, permissions = :p";
            $params = [
                ':u' => trim($userData['username'] ?? ''),
                ':e' => trim($userData['email'] ?? ''),
                ':fn' => trim($userData['full_name'] ?? ''),
                ':r' => $role,
                ':ia' => isset($userData['is_active']) ? (int)$userData['is_active'] : 1,
                ':p' => $permsVal,
                ':id' => $id
            ];
            if (!empty($userData['password_hash'])) {
                $sql .= ", password_hash = :pw";
                $params[':pw'] = $userData['password_hash'];
            }
            $sql .= " WHERE id = :id";
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
        } else {
            $stmt = $db->prepare("INSERT INTO admin_users (username, email, full_name, password_hash, role, is_active, permissions) VALUES (:u, :e, :fn, :pw, :r, :ia, :p)");
            $stmt->execute([
                ':u' => trim($userData['username'] ?? ''),
                ':e' => trim($userData['email'] ?? ''),
                ':fn' => trim($userData['full_name'] ?? ''),
                ':pw' => $userData['password_hash'] ?? '',
                ':r' => $role,
                ':ia' => isset($userData['is_active']) ? (int)$userData['is_active'] : 1,
                ':p' => $permsVal
            ]);
            $id = (int)$db->lastInsertId();
        }
        sync_admin_users_json();
        return get_admin_user_by_id($id);
    }

    // JSON-only fallback
    $users = get_all_admin_users();
    $savedRow = null;
    if ($id > 0) {
        foreach ($users as &$u) {
            if ((int)($u['id'] ?? 0) === $id) {
                $u = array_merge($u, [
                    'username' => trim($userData['username'] ?? $u['username']),
                    'email' => trim($userData['email'] ?? $u['email']),
                    'full_name' => trim($userData['full_name'] ?? ($u['full_name'] ?? '')),
                    'role' => $role,
                    'is_active' => isset($userData['is_active']) ? (int)$userData['is_active'] : 1,
                    'permissions' => is_array($userData['permissions'] ?? null) ? $userData['permissions'] : ($permsVal ? json_decode($permsVal, true) : null),
                    'updated_at' => date('Y-m-d H:i:s')
                ]);
                if (!empty($userData['password_hash'])) {
                    $u['password_hash'] = $userData['password_hash'];
                }
                $savedRow = $u;
                break;
            }
        }
        unset($u);
    } else {
        $maxId = 0;
        foreach ($users as $u) {
            if ((int)($u['id'] ?? 0) > $maxId) $maxId = (int)$u['id'];
        }
        $id = $maxId + 1;
        $savedRow = [
            'id' => $id,
            'username' => trim($userData['username'] ?? ''),
            'email' => trim($userData['email'] ?? ''),
            'full_name' => trim($userData['full_name'] ?? ''),
            'password_hash' => $userData['password_hash'] ?? '',
            'role' => $role,
            'is_active' => isset($userData['is_active']) ? (int)$userData['is_active'] : 1,
            'permissions' => is_array($userData['permissions'] ?? null) ? $userData['permissions'] : ($permsVal ? json_decode($permsVal, true) : null),
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ];
        $users[] = $savedRow;
    }
    @file_put_contents(DATA_DIR . '/admin_users.json', json_encode(array_values($users), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
    if ($id === 1 && $savedRow) {
        @file_put_contents(DATA_DIR . '/admin.json', json_encode($savedRow, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
    }
    return $savedRow;
}

function delete_admin_user($id) {
    $id = (int)$id;
    if ($id <= 0) return false;
    $db = get_db_connection();
    if ($db) {
        $stmt = $db->prepare("DELETE FROM admin_users WHERE id = :id");
        $stmt->execute([':id' => $id]);
        sync_admin_users_json();
        return true;
    }
    $users = array_values(array_filter(get_all_admin_users(), function ($u) use ($id) {
        return (int)($u['id'] ?? 0) !== $id;
    }));
    @file_put_contents(DATA_DIR . '/admin_users.json', json_encode($users, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
    return true;
}

function touch_admin_last_login($id) {
    $id = (int)$id;
    if ($id <= 0) return;
    $db = get_db_connection();
    if ($db) {
        try {
            $stmt = $db->prepare("UPDATE admin_users SET last_login_at = NOW() WHERE id = :id");
            $stmt->execute([':id' => $id]);
            sync_admin_users_json();
        } catch (Throwable $e) {}
    }
}

/**
 * Activity Audit Log Helpers
 */
function sanitize_audit_data($data) {
    if ($data === null) return null;
    if (!is_array($data)) {
        if (is_string($data)) {
            return preg_replace('/([?&](?:csrf|csrf_token|token|password|new_password)=)[^&]*/i', '$1[REDACTED]', $data);
        }
        return $data;
    }
    $masked = [];
    foreach ($data as $k => $v) {
        $lk = strtolower((string)$k);
        if (
            strpos($lk, 'password') !== false ||
            strpos($lk, 'hash') !== false ||
            strpos($lk, 'secret') !== false ||
            strpos($lk, 'token') !== false ||
            strpos($lk, 'session') !== false ||
            strpos($lk, 'cookie') !== false ||
            strpos($lk, 'phpsessid') !== false
        ) {
            $masked[$k] = '[REDACTED]';
        } elseif (is_array($v)) {
            $masked[$k] = sanitize_audit_data($v);
        } elseif (is_string($v)) {
            $cleanStr = preg_replace('/([?&](?:csrf|csrf_token|token|password|new_password)=)[^&]*/i', '$1[REDACTED]', $v);
            $masked[$k] = strlen($cleanStr) > 2000 ? (substr($cleanStr, 0, 2000) . '...[truncated]') : $cleanStr;
        } else {
            $masked[$k] = $v;
        }
    }
    return $masked;
}

function log_activity($action, $module, $recordId = null, $description = '', $oldValues = null, $newValues = null, $overrideUser = null) {
    try {
        ensure_system_tables();

        $userId = $overrideUser['id'] ?? ($_SESSION['admin_user_id'] ?? null);
        $username = $overrideUser['username'] ?? ($_SESSION['admin_user'] ?? 'system');
        if (is_array($username)) {
            $username = $username['username'] ?? 'admin';
        }
        $userRole = $overrideUser['role'] ?? ($_SESSION['admin_role'] ?? 'super_admin');

        $oldClean = $oldValues !== null ? sanitize_audit_data($oldValues) : null;
        $newClean = $newValues !== null ? sanitize_audit_data($newValues) : null;

        $oldJson = $oldClean !== null ? json_encode($oldClean, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null;
        $newJson = $newClean !== null ? json_encode($newClean, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null;

        $ip = $_SERVER['REMOTE_ADDR'] ?? (PHP_SAPI === 'cli' ? '127.0.0.1' : '');
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';

        $entry = [
            'user_id' => $userId !== null ? (int)$userId : null,
            'username' => substr((string)$username, 0, 100),
            'user_role' => substr((string)$userRole, 0, 50),
            'action' => strtoupper(substr(trim((string)$action), 0, 50)),
            'module' => strtolower(substr(trim((string)$module), 0, 100)),
            'record_id' => $recordId !== null ? substr((string)$recordId, 0, 100) : null,
            'description' => (string)$description,
            'old_values' => $oldJson,
            'new_values' => $newJson,
            'ip_address' => substr((string)$ip, 0, 64),
            'user_agent' => substr((string)$ua, 0, 500),
            'created_at' => date('Y-m-d H:i:s')
        ];

        $db = get_db_connection();
        if ($db) {
            try {
                $stmt = $db->prepare("INSERT INTO activity_logs (user_id, username, user_role, action, module, record_id, description, old_values, new_values, ip_address, user_agent, created_at) VALUES (:uid, :uname, :urole, :act, :mod, :rid, :desc, :oldv, :newv, :ip, :ua, :dt)");
                $stmt->execute([
                    ':uid' => $entry['user_id'],
                    ':uname' => $entry['username'],
                    ':urole' => $entry['user_role'],
                    ':act' => $entry['action'],
                    ':mod' => $entry['module'],
                    ':rid' => $entry['record_id'],
                    ':desc' => $entry['description'],
                    ':oldv' => $entry['old_values'],
                    ':newv' => $entry['new_values'],
                    ':ip' => $entry['ip_address'],
                    ':ua' => $entry['user_agent'],
                    ':dt' => $entry['created_at']
                ]);
                $entry['id'] = (int)$db->lastInsertId();
            } catch (Throwable $e) {}
        }

        // Sync JSON fallback (newest first, max 1000 rows)
        $jsonPath = DATA_DIR . '/activity_logs.json';
        $items = [];
        if (file_exists($jsonPath)) {
            $dec = json_decode((string)@file_get_contents($jsonPath), true);
            if (is_array($dec)) $items = $dec;
        }
        if (empty($entry['id'])) {
            $maxId = 0;
            foreach ($items as $it) {
                if (isset($it['id']) && (int)$it['id'] > $maxId) $maxId = (int)$it['id'];
            }
            $entry['id'] = $maxId + 1;
        }
        array_unshift($items, $entry);
        if (count($items) > 1000) {
            $items = array_slice($items, 0, 1000);
        }
        @file_put_contents($jsonPath, json_encode($items, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);

        return $entry;
    } catch (Throwable $e) {
        return null;
    }
}

function clear_activity_logs() {
    $db = get_db_connection();
    if ($db) {
        try {
            $db->exec("TRUNCATE TABLE activity_logs");
        } catch (Throwable $e) {}
    }
    @file_put_contents(DATA_DIR . '/activity_logs.json', json_encode([], JSON_PRETTY_PRINT), LOCK_EX);
    return true;
}

/**
 * Reserved slugs that custom pages cannot overwrite
 */
function get_reserved_page_slugs() {
    return [
        'index', 'home', 'about', 'services', 'project', 'projects', 'team',
        'blog', 'blog-details', 'careers', 'career-details', 'contact',
        'privacy-policy', 'admin', 'page', 'router', 'assets', 'data',
        'includes', 'uploads'
    ];
}

function normalize_page_slug($raw) {
    $slug = strtolower(trim((string)$raw));
    $slug = preg_replace('/[^a-z0-9\-_]+/', '-', $slug);
    $slug = preg_replace('/-+/', '-', (string)$slug);
    $slug = trim((string)$slug, '-_');
    return substr($slug, 0, 140);
}

function is_safe_menu_url($url) {
    $u = trim((string)$url);
    if ($u === '') {
        return false;
    }
    if (preg_match('/^\s*(javascript|vbscript|data)\s*:/i', $u)) {
        return false;
    }
    return true;
}

/**
 * Sanitize rich HTML content for dynamic custom pages (blocks XSS vectors while keeping formatting tags)
 */
function sanitize_custom_page_html($html) {
    $html = (string)$html;
    if (trim($html) === '') {
        return '';
    }
    // Remove HTML comments and dangerous executable tags with inner bodies
    $html = preg_replace('/<!--[\s\S]*?-->/', '', $html);
    $html = preg_replace('/<\s*(script|style|iframe|object|embed|applet|svg|math|noscript)\b[^>]*>[\s\S]*?<\/\s*\1\s*>/i', '', (string)$html);
    // Strip standalone/unclosed dangerous tags
    $html = preg_replace('/<\/?\s*(script|style|iframe|object|embed|applet|form|input|textarea|button|select|meta|link|base|svg|math)\b[^>]*>/i', '', (string)$html);
    // Strip inline JS event handlers (on*) and srcdoc/formaction
    $html = preg_replace('/\s+on[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', (string)$html);
    $html = preg_replace('/\s+(?:srcdoc|formaction)\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', (string)$html);
    // Neutralize javascript:/vbscript:/data:text/html URIs in attributes and inline styles
    $html = preg_replace('/(href|src|action)\s*=\s*(["\'])\s*(?:javascript|vbscript|data\s*:\s*text\/html)[^"\']*\2/i', '$1=$2#$2', (string)$html);
    $html = preg_replace('/expression\s*\(|javascript\s*:/i', '', (string)$html);
    return trim((string)$html);
}

function get_custom_pages($publishedOnly = false) {
    ensure_system_tables();
    $pages = get_data('custom_pages');
    if (!is_array($pages)) {
        $pages = [];
    }
    if ($publishedOnly) {
        $pages = array_values(array_filter($pages, function ($p) {
            return ($p['status'] ?? 'draft') === 'published';
        }));
    }
    return $pages;
}

function get_custom_page_by_id($id) {
    ensure_system_tables();
    return get_item('custom_pages', (int)$id);
}

function get_custom_page_by_slug($slug) {
    ensure_system_tables();
    $cleanSlug = normalize_page_slug($slug);
    if ($cleanSlug === '') {
        return null;
    }
    $db = get_db_connection();
    if ($db) {
        try {
            $stmt = $db->prepare("SELECT * FROM custom_pages WHERE slug = :s LIMIT 1");
            $stmt->execute([':s' => $cleanSlug]);
            $row = $stmt->fetch();
            if ($row) {
                return $row;
            }
        } catch (Throwable $e) {}
    }
    foreach (get_custom_pages(false) as $p) {
        if (($p['slug'] ?? '') === $cleanSlug) {
            return $p;
        }
    }
    return null;
}

function is_custom_page_slug_available($slug, $excludeId = null) {
    $cleanSlug = normalize_page_slug($slug);
    if ($cleanSlug === '' || strlen($cleanSlug) < 2) {
        return false;
    }
    if (in_array($cleanSlug, get_reserved_page_slugs(), true)) {
        return false;
    }
    $rootDir = dirname(__DIR__);
    if (file_exists($rootDir . '/' . $cleanSlug . '.php') || is_dir($rootDir . '/' . $cleanSlug)) {
        return false;
    }
    $existing = get_custom_page_by_slug($cleanSlug);
    if ($existing && (int)($existing['id'] ?? 0) !== (int)$excludeId) {
        return false;
    }
    return true;
}

function save_custom_page($data) {
    ensure_system_tables();
    return save_item('custom_pages', $data);
}

function delete_custom_page($id) {
    ensure_system_tables();
    $cid = (int)$id;
    // Remove linked menu items safely before deleting custom page
    $menuItems = get_header_menu_items(false);
    foreach ($menuItems as $mi) {
        if ((int)($mi['custom_page_id'] ?? 0) === $cid) {
            delete_item('header_menu_items', (int)$mi['id']);
        }
    }
    return delete_item('custom_pages', $cid);
}

function get_system_menu_destinations() {
    return [
        'home'           => ['label' => 'Home', 'url' => './', 'page_key' => 'home', 'title' => 'Home Page'],
        'about'          => ['label' => 'About', 'url' => 'about', 'page_key' => 'about', 'title' => 'About Us'],
        'services'       => ['label' => 'Service', 'url' => 'services', 'page_key' => 'services', 'title' => 'Services'],
        'projects'       => ['label' => 'Projects', 'url' => 'project', 'page_key' => 'projects', 'title' => 'Projects Portfolio'],
        'team'           => ['label' => 'Team', 'url' => 'team', 'page_key' => 'team', 'title' => 'Our Team'],
        'blog'           => ['label' => 'Blog', 'url' => 'blog', 'page_key' => 'blog', 'title' => 'Blogs & Insights'],
        'careers'        => ['label' => 'Careers', 'url' => 'careers', 'page_key' => 'careers', 'title' => 'Careers'],
        'contact'        => ['label' => 'Contact Us', 'url' => 'contact', 'page_key' => 'contact', 'title' => 'Contact Us'],
        'privacy-policy' => ['label' => 'Privacy Policy', 'url' => 'privacy-policy', 'page_key' => 'privacy-policy', 'title' => 'Privacy Policy']
    ];
}

function seed_default_header_menu_items() {
    static $seededInRequest = false;
    ensure_system_tables();
    $existing = get_data('header_menu_items');
    if (!empty($existing)) {
        $seededInRequest = true;
        return $existing;
    }
    if ($seededInRequest) {
        return [];
    }
    $seededInRequest = true;

    $db = get_db_connection();
    if ($db) {
        try {
            $alreadySeeded = $db->query("SELECT key_value FROM settings WHERE key_name = 'header_menu_seeded' LIMIT 1")->fetchColumn();
            if ($alreadySeeded === '1') {
                return [];
            }
        } catch (Throwable $e) {}
    }

    $defaults = [
        ['label' => 'Home', 'link_type' => 'system', 'page_key' => 'home', 'url' => './', 'sort_order' => 1, 'is_active' => 1, 'open_new_tab' => 0, 'is_system' => 1],
        ['label' => 'About', 'link_type' => 'system', 'page_key' => 'about', 'url' => 'about', 'sort_order' => 2, 'is_active' => 1, 'open_new_tab' => 0, 'is_system' => 1],
        ['label' => 'Service', 'link_type' => 'system', 'page_key' => 'services', 'url' => 'services', 'sort_order' => 3, 'is_active' => 1, 'open_new_tab' => 0, 'is_system' => 1],
        ['label' => 'Projects', 'link_type' => 'system', 'page_key' => 'projects', 'url' => 'project', 'sort_order' => 4, 'is_active' => 1, 'open_new_tab' => 0, 'is_system' => 1],
        ['label' => 'Team', 'link_type' => 'system', 'page_key' => 'team', 'url' => 'team', 'sort_order' => 5, 'is_active' => 1, 'open_new_tab' => 0, 'is_system' => 1],
        ['label' => 'Blog', 'link_type' => 'system', 'page_key' => 'blog', 'url' => 'blog', 'sort_order' => 6, 'is_active' => 1, 'open_new_tab' => 0, 'is_system' => 1],
        ['label' => 'Careers', 'link_type' => 'system', 'page_key' => 'careers', 'url' => 'careers', 'sort_order' => 7, 'is_active' => 1, 'open_new_tab' => 0, 'is_system' => 1],
        ['label' => 'Contact Us', 'link_type' => 'system', 'page_key' => 'contact', 'url' => 'contact', 'sort_order' => 8, 'is_active' => 1, 'open_new_tab' => 0, 'is_system' => 1],
    ];

    $saved = [];
    foreach ($defaults as $d) {
        $saved[] = save_item('header_menu_items', $d);
    }

    if ($db) {
        try {
            $stmt = $db->prepare("INSERT INTO settings (key_name, key_value) VALUES ('header_menu_seeded', '1') ON DUPLICATE KEY UPDATE key_value = '1'");
            $stmt->execute();
        } catch (Throwable $e) {}
    }

    return $saved;
}

function get_header_menu_items($frontendOnly = false) {
    $items = seed_default_header_menu_items();
    if (!is_array($items)) {
        $items = [];
    }
    usort($items, function ($a, $b) {
        $sa = (int)($a['sort_order'] ?? 0);
        $sb = (int)($b['sort_order'] ?? 0);
        if ($sa === $sb) {
            return (int)($a['id'] ?? 0) <=> (int)($b['id'] ?? 0);
        }
        return $sa <=> $sb;
    });

    $customPagesById = [];
    foreach (get_custom_pages(false) as $cp) {
        $customPagesById[(int)($cp['id'] ?? 0)] = $cp;
    }

    $result = [];
    foreach ($items as $it) {
        $lt = $it['link_type'] ?? 'custom';
        $cpId = !empty($it['custom_page_id']) ? (int)$it['custom_page_id'] : 0;
        if ($lt === 'page' && $cpId > 0) {
            $linkedPage = $customPagesById[$cpId] ?? null;
            if ($linkedPage) {
                $it['url'] = $linkedPage['slug'];
                $it['page_key'] = $linkedPage['slug'];
                $it['page_status'] = $linkedPage['status'] ?? 'draft';
            } else {
                $it['page_status'] = 'missing';
            }
        }
        if ($frontendOnly) {
            if (empty($it['is_active']) || (int)$it['is_active'] !== 1) {
                continue;
            }
            if ($lt === 'page' && ($it['page_status'] ?? '') !== 'published') {
                continue;
            }
        }
        $result[] = $it;
    }
    return $result;
}

function save_header_menu_item($data) {
    ensure_system_tables();
    return save_item('header_menu_items', $data);
}

function delete_header_menu_item($id) {
    ensure_system_tables();
    return delete_item('header_menu_items', (int)$id);
}

function move_header_menu_item($id, $direction = 'up') {
    $items = get_header_menu_items(false);
    // Ensure sequential 1..N sort_order before swapping
    $idxFound = -1;
    foreach ($items as $i => $it) {
        $seq = $i + 1;
        if ((int)($it['sort_order'] ?? 0) !== $seq) {
            $it['sort_order'] = $seq;
            save_item('header_menu_items', $it);
            $items[$i]['sort_order'] = $seq;
        }
        if ((int)($it['id'] ?? 0) === (int)$id) {
            $idxFound = $i;
        }
    }
    if ($idxFound < 0) {
        return false;
    }
    $swapIdx = ($direction === 'up') ? ($idxFound - 1) : ($idxFound + 1);
    if ($swapIdx < 0 || $swapIdx >= count($items)) {
        return false;
    }
    $a = $items[$idxFound];
    $b = $items[$swapIdx];
    $tmpOrder = $a['sort_order'];
    $a['sort_order'] = $b['sort_order'];
    $b['sort_order'] = $tmpOrder;
    save_item('header_menu_items', $a);
    save_item('header_menu_items', $b);
    return true;
}

function sync_custom_page_header_menu($pageId, $title, $slug, $showInHeader) {
    $cid = (int)$pageId;
    if ($cid <= 0) {
        return;
    }
    $items = get_header_menu_items(false);
    $existing = null;
    $maxOrder = 0;
    foreach ($items as $it) {
        $so = (int)($it['sort_order'] ?? 0);
        if ($so > $maxOrder) {
            $maxOrder = $so;
        }
        if ((int)($it['custom_page_id'] ?? 0) === $cid && !$existing) {
            $existing = $it;
        }
    }

    if ($showInHeader) {
        if ($existing) {
            $existing['link_type'] = 'page';
            $existing['page_key'] = $slug;
            $existing['url'] = $slug;
            $existing['is_active'] = 1;
            save_header_menu_item($existing);
        } else {
            save_header_menu_item([
                'label'          => trim((string)$title) !== '' ? trim((string)$title) : $slug,
                'link_type'      => 'page',
                'page_key'       => $slug,
                'custom_page_id' => $cid,
                'url'            => $slug,
                'sort_order'     => $maxOrder + 1,
                'is_active'      => 1,
                'open_new_tab'   => 0,
                'is_system'      => 0
            ]);
        }
    } elseif ($existing) {
        $existing['url'] = $slug;
        $existing['page_key'] = $slug;
        $existing['is_active'] = 0;
        save_header_menu_item($existing);
    }
}

register_error_logger();
