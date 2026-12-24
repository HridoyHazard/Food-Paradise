<?php
/**
 * AJAX endpoint: toggle a recipe like for the signed-in user.
 * Returns JSON: {ok, liked, likes} or {ok:false, login:true} when signed out.
 */
require __DIR__ . '/includes/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'POST only']);
    exit;
}

if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'login' => true]);
    exit;
}

// CSRF defence: require the per-session token rendered in the page <meta>.
$sentToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? '');
if (!is_string($sentToken) || $sentToken === '' || !hash_equals(csrf_token(), $sentToken)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Invalid security token']);
    exit;
}

// Same-origin check as a second layer (also covers browsers that omit Origin).
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origin) {
    $parts = parse_url($origin);
    $originHost = is_array($parts) ? ($parts['host'] ?? '') : '';
    if (is_array($parts) && isset($parts['port'])) {
        $originHost .= ':' . $parts['port'];
    }
    $self = $_SERVER['HTTP_HOST'] ?? '';
    if (strcasecmp((string) $originHost, (string) $self) !== 0) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Cross-origin request rejected']);
        exit;
    }
}

$recipeId = (int) input_str($_POST['recipe_id'] ?? 0);
if ($recipeId <= 0 || !content_tables_ready() || !db_one('SELECT id FROM recipes WHERE id = ?', [$recipeId])) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'error' => 'Recipe not found']);
    exit;
}

$userId = (int) current_user()['id'];

// Race-safe toggle: try to remove the like first; if nothing was removed,
// insert — and if a concurrent request already inserted it, treat it as liked.
$liked = db_exec('DELETE FROM recipe_likes WHERE user_id = ? AND recipe_id = ?', [$userId, $recipeId]) === 0;
if ($liked) {
    try {
        db_exec('INSERT INTO recipe_likes (user_id, recipe_id, created_at) VALUES (?, ?, NOW())', [$userId, $recipeId]);
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() !== 1062) {
            throw $e;
        }
        // Lost the race — the like already exists, so the net state is "liked".
    }
}

$likes = (int) db_val('SELECT COUNT(*) FROM recipe_likes WHERE recipe_id = ?', [$recipeId]);
echo json_encode(['ok' => true, 'liked' => $liked, 'likes' => $likes]);
