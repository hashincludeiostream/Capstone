<?php
require_once 'config.php';

header('Content-Type: application/json');

if (!is_logged_in() || ($_SESSION['user_type'] ?? '') !== 'customer') {
    echo json_encode(['success' => false, 'message' => 'Please sign in as a customer.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

$user_id = (int) $_SESSION['user_id'];
$action = sanitize_input($_POST['action'] ?? '');
$reel_id = (int) ($_POST['reel_id'] ?? 0);
$comment = trim($_POST['comment'] ?? '');

if ($reel_id <= 0 || !in_array($action, ['like', 'save', 'comment', 'share', 'view'], true)) {
    echo json_encode(['success' => false, 'message' => 'Invalid reel action.']);
    exit;
}

$verify = $conn->prepare("SELECT id FROM reels WHERE id = ? AND is_active = 1");
$verify->bind_param("i", $reel_id);
$verify->execute();
if ($verify->get_result()->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Reel not found.']);
    exit;
}
$verify->close();

try {
    if ($action === 'like') {
        $check = $conn->prepare("SELECT id FROM reel_likes WHERE reel_id = ? AND user_id = ?");
        $check->bind_param("ii", $reel_id, $user_id);
        $check->execute();
        $liked = $check->get_result()->num_rows > 0;
        $check->close();

        if ($liked) {
            $stmt = $conn->prepare("DELETE FROM reel_likes WHERE reel_id = ? AND user_id = ?");
            $stmt->bind_param("ii", $reel_id, $user_id);
            $stmt->execute();
            $stmt->close();
            $liked = false;
        } else {
            $stmt = $conn->prepare("INSERT INTO reel_likes (reel_id, user_id) VALUES (?, ?)");
            $stmt->bind_param("ii", $reel_id, $user_id);
            $stmt->execute();
            $stmt->close();
            $liked = true;
        }

        $conn->query("UPDATE reels r SET likes = (SELECT COUNT(*) FROM reel_likes rl WHERE rl.reel_id = r.id) WHERE r.id = $reel_id");
    } elseif ($action === 'save') {
        $check = $conn->prepare("SELECT id FROM reel_saves WHERE reel_id = ? AND user_id = ?");
        $check->bind_param("ii", $reel_id, $user_id);
        $check->execute();
        $saved = $check->get_result()->num_rows > 0;
        $check->close();

        if ($saved) {
            $stmt = $conn->prepare("DELETE FROM reel_saves WHERE reel_id = ? AND user_id = ?");
            $stmt->bind_param("ii", $reel_id, $user_id);
            $stmt->execute();
            $stmt->close();
            $saved = false;
        } else {
            $stmt = $conn->prepare("INSERT INTO reel_saves (reel_id, user_id) VALUES (?, ?)");
            $stmt->bind_param("ii", $reel_id, $user_id);
            $stmt->execute();
            $stmt->close();
            $saved = true;
        }
    } elseif ($action === 'comment') {
        if ($comment === '') {
            echo json_encode(['success' => false, 'message' => 'Comment cannot be empty.']);
            exit;
        }

        $stmt = $conn->prepare("INSERT INTO reel_comments (reel_id, user_id, comment) VALUES (?, ?, ?)");
        $stmt->bind_param("iis", $reel_id, $user_id, $comment);
        $stmt->execute();
        $stmt->close();
    } elseif ($action === 'share') {
        $stmt = $conn->prepare("INSERT INTO reel_shares (reel_id, user_id) VALUES (?, ?)");
        $stmt->bind_param("ii", $reel_id, $user_id);
        $stmt->execute();
        $stmt->close();
    } elseif ($action === 'view') {
        $stmt = $conn->prepare("UPDATE reels SET views = views + 1 WHERE id = ?");
        $stmt->bind_param("i", $reel_id);
        $stmt->execute();
        $stmt->close();
    }

    $counts_query = "SELECT
        r.views,
        r.likes,
        (SELECT COUNT(*) FROM reel_comments WHERE reel_id = r.id) AS comments,
        (SELECT COUNT(*) FROM reel_shares WHERE reel_id = r.id) AS shares,
        EXISTS(SELECT 1 FROM reel_likes WHERE reel_id = r.id AND user_id = ?) AS liked,
        EXISTS(SELECT 1 FROM reel_saves WHERE reel_id = r.id AND user_id = ?) AS saved
        FROM reels r
        WHERE r.id = ?";
    $stmt = $conn->prepare($counts_query);
    $stmt->bind_param("iii", $user_id, $user_id, $reel_id);
    $stmt->execute();
    $counts = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    echo json_encode(['success' => true, 'action' => $action, 'counts' => $counts]);
} catch (Exception $e) {
    error_log("Reel action error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Unable to save this action.']);
}
?>
