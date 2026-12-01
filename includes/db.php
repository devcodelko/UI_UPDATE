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
                    $stmt = $db->query("SELECT * FROM admin_users LIMIT 1");
                    $row = $stmt->fetch();
                    if ($row) return $row;
                    break;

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
        try {
            switch ($collection) {
                case 'services':
                    if (!empty($itemData['id'])) {
                        $stmt = $db->prepare("UPDATE services SET title=:t, slug=:s, icon=:i, image=:img, short_desc=:sd, full_desc=:fd, features=:f WHERE id=:id");
                        $stmt->execute([
                            ':t' => $itemData['title'] ?? '', ':s' => $itemData['slug'] ?? '',
                            ':i' => $itemData['icon'] ?? '', ':img' => $itemData['image'] ?? null,
                            ':sd' => $itemData['short_desc'] ?? '', ':fd' => $itemData['full_desc'] ?? '',
                            ':f' => json_encode($itemData['features'] ?? []), ':id' => $itemData['id']
                        ]);
                    } else {
                        $stmt = $db->prepare("INSERT INTO services (title, slug, icon, image, short_desc, full_desc, features) VALUES (:t, :s, :i, :img, :sd, :fd, :f)");
                        $stmt->execute([
                            ':t' => $itemData['title'] ?? '', ':s' => $itemData['slug'] ?? '',
                            ':i' => $itemData['icon'] ?? '', ':img' => $itemData['image'] ?? null,
                            ':sd' => $itemData['short_desc'] ?? '', ':fd' => $itemData['full_desc'] ?? '',
                            ':f' => json_encode($itemData['features'] ?? [])
                        ]);
                        $itemData['id'] = (int)$db->lastInsertId();
                    }
                    break;

                case 'projects':
                    $desc = $itemData['desc'] ?? ($itemData['description'] ?? '');
                    if (!empty($itemData['id'])) {
                        $stmt = $db->prepare("UPDATE projects SET title=:t, category=:c, color=:clr, gradient=:gr, status=:st, badge_class=:bc, description=:d, tags=:tg, checklist=:cl, screenshots=:sc, actions=:ac, live_link=:l WHERE id=:id");
                        $stmt->execute([
                            ':t' => $itemData['title'] ?? '', ':c' => $itemData['category'] ?? '',
                            ':clr' => $itemData['color'] ?? '#0284c7', ':gr' => $itemData['gradient'] ?? '',
                            ':st' => $itemData['status'] ?? 'Live', ':bc' => $itemData['badge_class'] ?? 'badge-live',
                            ':d' => $desc, ':tg' => json_encode($itemData['tags'] ?? []),
                            ':cl' => json_encode($itemData['checklist'] ?? []), ':sc' => json_encode($itemData['screenshots'] ?? []),
                            ':ac' => json_encode($itemData['actions'] ?? []),
                            ':l' => $itemData['live_link'] ?? null, ':id' => $itemData['id']
                        ]);
                    } else {
                        $stmt = $db->prepare("INSERT INTO projects (title, category, color, gradient, status, badge_class, description, tags, checklist, screenshots, actions, live_link) VALUES (:t, :c, :clr, :gr, :st, :bc, :d, :tg, :cl, :sc, :ac, :l)");
                        $stmt->execute([
                            ':t' => $itemData['title'] ?? '', ':c' => $itemData['category'] ?? '',
                            ':clr' => $itemData['color'] ?? '#0284c7', ':gr' => $itemData['gradient'] ?? '',
                            ':st' => $itemData['status'] ?? 'Live', ':bc' => $itemData['badge_class'] ?? 'badge-live',
                            ':d' => $desc, ':tg' => json_encode($itemData['tags'] ?? []),
                            ':cl' => json_encode($itemData['checklist'] ?? []), ':sc' => json_encode($itemData['screenshots'] ?? []),
                            ':ac' => json_encode($itemData['actions'] ?? []),
                            ':l' => $itemData['live_link'] ?? null
                        ]);
                        $itemData['id'] = (int)$db->lastInsertId();
                    }
                    break;

                case 'team':
                    $isActive = isset($itemData['is_active']) ? (int)$itemData['is_active'] : 1;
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
                    if (!empty($itemData['id'])) {
                        $stmt = $db->prepare("UPDATE blogs SET title=:t, slug=:s, category=:c, category_label=:cl, author=:a, date=:d, image=:i, excerpt=:ex, content=:cnt, tags=:tg WHERE id=:id");
                        $stmt->execute([
                            ':t' => $itemData['title'] ?? '', ':s' => $itemData['slug'] ?? '',
                            ':c' => $itemData['category'] ?? '', ':cl' => $itemData['category_label'] ?? 'Technology',
                            ':a' => $itemData['author'] ?? '',
                            ':d' => $itemData['date'] ?? '', ':i' => $itemData['image'] ?? '',
                            ':ex' => $itemData['excerpt'] ?? '', ':cnt' => $itemData['content'] ?? '',
                            ':tg' => json_encode($itemData['tags'] ?? []), ':id' => $itemData['id']
                        ]);
                    } else {
                        $stmt = $db->prepare("INSERT INTO blogs (title, slug, category, category_label, author, date, image, excerpt, content, tags) VALUES (:t, :s, :c, :cl, :a, :d, :i, :ex, :cnt, :tg)");
                        $stmt->execute([
                            ':t' => $itemData['title'] ?? '', ':s' => $itemData['slug'] ?? '',
                            ':c' => $itemData['category'] ?? '', ':cl' => $itemData['category_label'] ?? 'Technology',
                            ':a' => $itemData['author'] ?? '',
                            ':d' => $itemData['date'] ?? '', ':i' => $itemData['image'] ?? '',
                            ':ex' => $itemData['excerpt'] ?? '', ':cnt' => $itemData['content'] ?? '',
                            ':tg' => json_encode($itemData['tags'] ?? [])
                        ]);
                        $itemData['id'] = (int)$db->lastInsertId();
                    }
                    break;

                case 'careers':
                    $isActive = isset($itemData['is_active']) ? (int)$itemData['is_active'] : 1;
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
                    if (!empty($itemData['id'])) {
                        $stmt = $db->prepare("UPDATE testimonials SET name=:n, role=:r, avatar=:a, content=:c, rating=:rt WHERE id=:id");
                        $stmt->execute([
                            ':n' => $itemData['name'] ?? '', ':r' => $itemData['role'] ?? '',
                            ':a' => $itemData['avatar'] ?? '', ':c' => $itemData['content'] ?? '',
                            ':rt' => $itemData['rating'] ?? 5, ':id' => $itemData['id']
                        ]);
                    } else {
                        $stmt = $db->prepare("INSERT INTO testimonials (name, role, avatar, content, rating) VALUES (:n, :r, :a, :c, :rt)");
                        $stmt->execute([
                            ':n' => $itemData['name'] ?? '', ':r' => $itemData['role'] ?? '',
                            ':a' => $itemData['avatar'] ?? '', ':c' => $itemData['content'] ?? '',
                            ':rt' => $itemData['rating'] ?? 5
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
    } else {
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

    // Sync JSON
    $items = get_data($collection);
    $filtered = [];
    $deleted = false;
    foreach ($items as $it) {
        if (isset($it['id']) && $it['id'] == $id) {
            $deleted = true;
            continue;
        }
        $filtered[] = $it;
    }
    if ($deleted) {
        $filePath = DATA_DIR . '/' . $collection . '.json';
        @file_put_contents($filePath, json_encode(array_values($filtered), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
    }
    return true;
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
