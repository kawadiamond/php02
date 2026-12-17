<?php
// api.php - 脆弱性情報取得 & MySQL永続化API
error_reporting(0);
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/config.php';

try {
    $pdo = getDb();
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'DB接続エラー']);
    exit;
}

// DBから全状態を読み込む
function loadStore(PDO $pdo): array {
    // 1. sites
    $sites = $pdo->query('SELECT id, name, url, rss FROM sites ORDER BY sort_order ASC, created_at ASC')->fetchAll();

    // 2. readIds
    $readIds = $pdo->query('SELECT article_id FROM read_articles')->fetchAll(PDO::FETCH_COLUMN);

    // 3. clips
    $clipRows = $pdo->query('SELECT article_id, article_json, memo, clipped_at FROM clips')->fetchAll();
    $clips = [];
    foreach ($clipRows as $row) {
        $article = json_decode($row['article_json'], true);
        if ($article) {
            $clips[$row['article_id']] = [
                'article' => $article,
                'memo' => $row['memo'] ?? '',
                'clippedAt' => $row['clipped_at']
            ];
        }
    }

    return [
        'sites' => $sites,
        'readIds' => $readIds,
        'clips' => empty($clips) ? new stdClass() : $clips
    ];
}

// DBへ全状態を保存する（トランザクションで整合性を保証）
function saveStore(PDO $pdo, array $input): void {
    $pdo->beginTransaction();
    try {
        // sites の更新
        if (isset($input['sites']) && is_array($input['sites'])) {
            $pdo->exec('DELETE FROM sites');
            $stmt = $pdo->prepare('INSERT INTO sites (id, name, url, rss, sort_order) VALUES (?, ?, ?, ?, ?)');
            foreach (array_values($input['sites']) as $idx => $s) {
                $stmt->execute([
                    $s['id'] ?? ('site_' . $idx),
                    $s['name'] ?? '',
                    $s['url'] ?? '',
                    $s['rss'] ?? '',
                    $idx + 1
                ]);
            }
        }

        // readIds の更新
        if (isset($input['readIds']) && is_array($input['readIds'])) {
            $pdo->exec('DELETE FROM read_articles');
            $stmt = $pdo->prepare('INSERT IGNORE INTO read_articles (article_id) VALUES (?)');
            foreach (array_unique($input['readIds']) as $rid) {
                $stmt->execute([$rid]);
            }
        }

        // clips の更新
        if (isset($input['clips']) && is_array($input['clips'])) {
            $pdo->exec('DELETE FROM clips');
            $stmt = $pdo->prepare('INSERT INTO clips (article_id, article_json, memo, clipped_at) VALUES (?, ?, ?, ?)');
            foreach ($input['clips'] as $articleId => $c) {
                $stmt->execute([
                    $articleId,
                    json_encode($c['article'] ?? [], JSON_UNESCAPED_UNICODE),
                    $c['memo'] ?? '',
                    $c['clippedAt'] ?? date('c')
                ]);
            }
        }

        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

// 外部RSS取得（本番はSSL検証ON、XAMPPローカルはOFF）
function fetchUrl(string $url) {
    if (function_exists('curl_init')) {
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT => 12,
            CURLOPT_USERAGENT => 'Mozilla/5.0 (compatible; VulnHubBot/1.0)',
            CURLOPT_SSL_VERIFYPEER => IS_PRODUCTION,
            CURLOPT_SSL_VERIFYHOST => IS_PRODUCTION ? 2 : 0,
        ]);
        $res = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($res !== false && $code >= 200 && $code < 400) {
            return $res;
        }
    }
    $ctx = stream_context_create([
        'http' => ['timeout' => 10, 'header' => "User-Agent: VulnHubBot/1.0\r\n"],
        'ssl' => ['verify_peer' => IS_PRODUCTION, 'verify_peer_name' => IS_PRODUCTION]
    ]);
    return @file_get_contents($url, false, $ctx);
}

function detectSeverity(string $title, string $desc): string {
    $text = mb_strtolower($title . ' ' . $desc, 'UTF-8');
    $criticalKeywords = [
        'critical', 'cvss 9.', 'cvss: 9.', 'cvss 10', '緊急', '極めて重大',
        'ゼロデイ', 'zero-day', 'zero day', 'リモートコード実行', 'rce', 'actively exploited', '悪用を確認'
    ];
    foreach ($criticalKeywords as $kw) {
        if (mb_strpos($text, $kw) !== false) return 'CRITICAL';
    }
    $highKeywords = ['high', '重要', '深刻', '脆弱性対策', '任意コード', '権限昇格', 'authentication bypass', 'sql injection'];
    foreach ($highKeywords as $kw) {
        if (mb_strpos($text, $kw) !== false) return 'HIGH';
    }
    $medKeywords = ['medium', '警告', '注意喚起', 'xss', 'dos', 'サービス運用妨害'];
    foreach ($medKeywords as $kw) {
        if (mb_strpos($text, $kw) !== false) return 'MEDIUM';
    }
    return 'INFO';
}

function extractCves(string $text): array {
    preg_match_all('/CVE-\d{4}-\d{4,7}/i', $text, $matches);
    return array_values(array_unique(array_map('strtoupper', $matches[0] ?? [])));
}

function buildArticle(array $site, string $title, string $link, string $desc, int $ts): array {
    $descShort = mb_strimwidth(preg_replace('/\s+/', ' ', $desc), 0, 260, '...', 'UTF-8');
    $id = md5($site['id'] . '|' . ($link ?: $title));
    return [
        'id' => $id,
        'siteId' => $site['id'],
        'siteName' => $site['name'],
        'title' => $title ?: '(タイトルなし)',
        'link' => $link ?: $site['url'],
        'summary' => $descShort,
        'timestamp' => $ts ?: time(),
        'severity' => detectSeverity($title, $desc),
        'cves' => extractCves($title . ' ' . $desc)
    ];
}

function parseFeed(string $xmlStr, array $site): array {
    libxml_use_internal_errors(true);
    $xml = simplexml_load_string($xmlStr);
    if (!$xml) return [];

    $items = [];
    $dcNs = 'http://purl.org/dc/elements/1.1/';

    if (isset($xml->channel->item) && count($xml->channel->item) > 0) {
        foreach ($xml->channel->item as $entry) {
            $title = trim((string)$entry->title);
            $link = trim((string)$entry->link);
            $desc = trim(strip_tags((string)$entry->description));
            $dateStr = (string)$entry->pubDate ?: (string)$entry->children($dcNs)->date;
            $items[] = buildArticle($site, $title, $link, $desc, $dateStr ? strtotime($dateStr) : time());
        }
    } elseif (isset($xml->item) && count($xml->item) > 0) {
        foreach ($xml->item as $entry) {
            $title = trim((string)$entry->title);
            $link = trim((string)$entry->link);
            $desc = trim(strip_tags((string)$entry->description));
            $dateStr = (string)$entry->children($dcNs)->date;
            $items[] = buildArticle($site, $title, $link, $desc, $dateStr ? strtotime($dateStr) : time());
        }
    } elseif (isset($xml->entry) && count($xml->entry) > 0) {
        foreach ($xml->entry as $entry) {
            $title = trim((string)$entry->title);
            $link = '';
            foreach ($entry->link as $l) {
                $href = (string)$l['href'];
                if ($href) { $link = $href; break; }
            }
            $desc = trim(strip_tags((string)($entry->summary ?: $entry->content)));
            $dateStr = (string)($entry->updated ?: $entry->published);
            $items[] = buildArticle($site, $title, $link, $desc, $dateStr ? strtotime($dateStr) : time());
        }
    }

    return array_slice($items, 0, 15);
}

// ルーティング
$action = $_GET['action'] ?? '';

if ($action === 'load') {
    echo json_encode(['ok' => true, 'data' => loadStore($pdo)], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'save_state') {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) {
        echo json_encode(['ok' => false, 'error' => 'Invalid JSON']);
        exit;
    }
    try {
        saveStore($pdo, $input);
        echo json_encode(['ok' => true]);
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode(['ok' => false, 'error' => '保存エラー']);
    }
    exit;
}

if ($action === 'fetch_feeds') {
    $sites = $pdo->query('SELECT id, name, url, rss FROM sites ORDER BY sort_order ASC')->fetchAll();
    $allArticles = [];
    $statuses = [];

    foreach ($sites as $site) {
        if (empty($site['rss'])) {
            $statuses[$site['id']] = ['ok' => false, 'msg' => 'RSS URL未設定'];
            continue;
        }
        $raw = fetchUrl($site['rss']);
        if (!$raw) {
            $statuses[$site['id']] = ['ok' => false, 'msg' => '取得失敗'];
            continue;
        }
        $parsed = parseFeed($raw, $site);
        $statuses[$site['id']] = ['ok' => true, 'count' => count($parsed)];
        $allArticles = array_merge($allArticles, $parsed);
    }

    echo json_encode([
        'ok' => true,
        'fetchedAt' => time(),
        'statuses' => $statuses,
        'articles' => $allArticles
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode(['ok' => false, 'error' => 'Unknown action']);