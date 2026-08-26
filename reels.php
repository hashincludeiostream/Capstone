<?php
require_once 'config.php';

// Get search and filter parameters
$search = sanitize_input($_GET['search'] ?? '');
$category = sanitize_input($_GET['category'] ?? '');
$sort = sanitize_input($_GET['sort'] ?? 'recent');
$current_user_id = (int) ($_SESSION['user_id'] ?? 0);

// Build query
$where_conditions = ["r.is_active = 1"];
$params = [];
$types = "";

if (!empty($search)) {
    $where_conditions[] = "(r.title LIKE ? OR r.description LIKE ? OR s.salon_name LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "sss";
}

if (!empty($category)) {
    $where_conditions[] = "r.category = ?";
    $params[] = $category;
    $types .= "s";
}

$where_clause = "WHERE " . implode(" AND ", $where_conditions);

// Sorting
$sort_options = [
    'recent' => 'r.created_at DESC',
    'popular' => 'r.views DESC',
    'likes' => 'r.likes DESC',
    'title_asc' => 'r.title ASC'
];
$order_by = $sort_options[$sort] ?? 'r.created_at DESC';

// Get reels with salon information
$query = "SELECT r.*, s.salon_name, s.address, s.logo, 
          COALESCE(AVG(rating.rating), 0) as avg_rating,
          (SELECT COUNT(*) FROM reel_comments rc WHERE rc.reel_id = r.id) as comment_count,
          (SELECT COUNT(*) FROM reel_shares rs WHERE rs.reel_id = r.id) as share_count,
          EXISTS(SELECT 1 FROM reel_likes rl WHERE rl.reel_id = r.id AND rl.user_id = ?) as user_liked,
          EXISTS(SELECT 1 FROM reel_saves rsv WHERE rsv.reel_id = r.id AND rsv.user_id = ?) as user_saved
          FROM reels r 
          JOIN salons s ON r.salon_id = s.id 
          LEFT JOIN reviews rating ON s.id = rating.salon_id 
          $where_clause 
          GROUP BY r.id 
          ORDER BY $order_by 
          LIMIT 50";

$params = array_merge([$current_user_id, $current_user_id], $params);
$types = "ii" . $types;
$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$reels = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Get reel categories for filtering
$categories_query = "SELECT DISTINCT category FROM reels WHERE is_active = 1 ORDER BY category ASC";
$categories_result = $conn->query($categories_query);
$categories = [];
while ($row = $categories_result->fetch_assoc()) {
    $categories[] = $row['category'];
}

$message = get_message();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reels - Nail Glam Hub</title>
    <link rel="stylesheet" href="css/base.css">
    <link rel="stylesheet" href="css/pinterest.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=Dancing+Script:wght@400;700&display=swap" rel="stylesheet">
</head>
<body>
    <?php require_once 'pinterest-sidebar.php'; ?>

    <!-- Instagram-style Reels Container -->
    <div class="reels-container">
        <!-- Reels Feed -->
        <div class="reels-feed">
            <?php if (!empty($reels)): ?>
                <?php foreach ($reels as $index => $reel): ?>
                    <div class="reel-item" data-reel-id="<?php echo $reel['id']; ?>">
                        <!-- Video/Thumbnail Container -->
                        <div class="reel-video-container">
                            <?php if ($reel['video_url']): ?>
                                <video class="reel-video" loop muted playsinline poster="<?php echo htmlspecialchars($reel['thumbnail'] ?? ''); ?>">
                                    <source src="<?php echo htmlspecialchars($reel['video_url']); ?>" type="video/mp4">
                                </video>
                            <?php elseif ($reel['thumbnail']): ?>
                                <img src="<?php echo htmlspecialchars($reel['thumbnail']); ?>" alt="<?php echo htmlspecialchars($reel['title']); ?>" class="reel-thumbnail">
                            <?php else: ?>
                                <div class="reel-placeholder">
                                    <span class="placeholder-icon">🎬</span>
                                </div>
                            <?php endif; ?>
                            
                            <!-- Play/Pause Button -->
                            <button class="reel-play-btn" onclick="togglePlay(this)">
                                <span class="play-icon">▶</span>
                                <span class="pause-icon" style="display: none;">⏸</span>
                            </button>
                        </div>

                        <!-- Right Side Actions -->
                        <div class="reel-actions">
                            <div class="reel-action" onclick="likeReel(<?php echo $reel['id']; ?>, this)">
                                <div class="action-icon">
                                    <span class="heart-icon <?php echo $reel['user_liked'] ? 'liked' : ''; ?>"><?php echo $reel['user_liked'] ? '♥' : '♡'; ?></span>
                                </div>
                                <span class="action-count"><?php echo number_format($reel['likes'] ?? 0); ?></span>
                            </div>
                            <div class="reel-action" onclick="openComments(<?php echo $reel['id']; ?>)">
                                <div class="action-icon">
                                    <span>💬</span>
                                </div>
                                <span class="action-count"><?php echo number_format($reel['comment_count'] ?? 0); ?></span>
                            </div>
                            <div class="reel-action" onclick="shareReel(<?php echo $reel['id']; ?>)">
                                <div class="action-icon">
                                    <span>↗</span>
                                </div>
                                <span class="action-count"><?php echo number_format($reel['share_count'] ?? 0); ?></span>
                            </div>
                            <div class="reel-action" onclick="saveReel(<?php echo $reel['id']; ?>, this)">
                                <div class="action-icon">
                                    <span class="save-icon <?php echo $reel['user_saved'] ? 'saved' : ''; ?>"><?php echo $reel['user_saved'] ? '&#10003;' : '&#128278;'; ?></span>
                                </div>
                                <span class="action-count"><?php echo $reel['user_saved'] ? 'Saved' : 'Save'; ?></span>
                            </div>
                            <div class="reel-action" onclick="viewSalon(<?php echo $reel['salon_id']; ?>)">
                                <div class="action-icon salon-avatar">
                                    <?php if ($reel['logo']): ?>
                                        <img src="<?php echo htmlspecialchars($reel['logo']); ?>" alt="<?php echo htmlspecialchars($reel['salon_name']); ?>">
                                    <?php else: ?>
                                        <span><?php echo strtoupper(substr($reel['salon_name'] ?? 'S', 0, 1)); ?></span>
                                    <?php endif; ?>
                                </div>
                                <span class="action-count">View</span>
                            </div>
                        </div>

                        <!-- Bottom Info -->
                        <div class="reel-info">
                            <div class="reel-user">
                                <?php if ($reel['logo']): ?>
                                    <img src="<?php echo htmlspecialchars($reel['logo']); ?>" alt="<?php echo htmlspecialchars($reel['salon_name']); ?>" class="user-avatar-small">
                                <?php else: ?>
                                    <div class="user-avatar-small"><?php echo strtoupper(substr($reel['salon_name'] ?? 'S', 0, 1)); ?></div>
                                <?php endif; ?>
                                <span class="user-name"><?php echo htmlspecialchars($reel['salon_name']); ?></span>
                                <button class="follow-btn">Follow</button>
                            </div>
                            <div class="reel-caption">
                                <p><?php echo htmlspecialchars($reel['description'] ?? $reel['title']); ?></p>
                            </div>
                            <div class="reel-meta">
                                <span class="reel-category"><?php echo htmlspecialchars($reel['category']); ?></span>
                                <span class="reel-views"><?php echo number_format($reel['views'] ?? 0); ?> views</span>
                                <span class="reel-time"><?php echo timeAgo($reel['created_at']); ?></span>
                            </div>
                            <div class="reel-audio">
                                <span class="audio-icon">🎵</span>
                                <marquee class="audio-text">Original Audio - <?php echo htmlspecialchars($reel['salon_name']); ?></marquee>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="reels-empty">
                    <div class="empty-icon">🎬</div>
                    <h2>No reels found</h2>
                    <p>Check back soon for amazing nail art content!</p>
                    <a href="reels.php" class="clear-filters-btn">Clear Filters</a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function filterByCategory(category) {
            const url = new URL(window.location);
            if (category === '') {
                url.searchParams.delete('category');
            } else {
                url.searchParams.set('category', category);
            }
            window.location.href = url.toString();
        }

        function togglePlay(btn) {
            const container = btn.closest('.reel-video-container');
            const video = container.querySelector('video');
            const playIcon = btn.querySelector('.play-icon');
            const pauseIcon = btn.querySelector('.pause-icon');

            if (video) {
                if (video.paused) {
                    video.play();
                    playIcon.style.display = 'none';
                    pauseIcon.style.display = 'block';
                } else {
                    video.pause();
                    playIcon.style.display = 'block';
                    pauseIcon.style.display = 'none';
                }
            }
        }

        function likeReel(reelId, btn) {
            const heartIcon = btn.querySelector('.heart-icon');
            const countSpan = btn.querySelector('.action-count');

            postReelAction('like', reelId).then(data => {
                if (!data.success) {
                    alert(data.message || 'Please sign in as a customer to like reels.');
                    return;
                }

                const liked = data.counts.liked === 1 || data.counts.liked === '1';
                heartIcon.textContent = liked ? '?' : '?';
                heartIcon.classList.toggle('liked', liked);
                countSpan.textContent = Number(data.counts.likes || 0).toLocaleString();
            });
        }

        function saveReel(reelId, btn) {
            const saveIcon = btn.querySelector('.save-icon');
            const countSpan = btn.querySelector('.action-count');

            postReelAction('save', reelId).then(data => {
                if (!data.success) {
                    alert(data.message || 'Please sign in as a customer to save reels.');
                    return;
                }

                const saved = data.counts.saved === 1 || data.counts.saved === '1';
                saveIcon.textContent = saved ? '?' : '??';
                saveIcon.classList.toggle('saved', saved);
                countSpan.textContent = saved ? 'Saved' : 'Save';
            });
        }

        function openComments(reelId) {
            const comment = prompt('Enter your comment:');
            if (comment) {
                postReelAction('comment', reelId, { comment }).then(data => {
                    if (!data.success) {
                        alert(data.message || 'Unable to post comment.');
                        return;
                    }

                    const reel = document.querySelector(`[data-reel-id="${reelId}"]`);
                    const countSpan = reel.querySelectorAll('.reel-action .action-count')[1];
                    countSpan.textContent = Number(data.counts.comments || 0).toLocaleString();
                });
            }
        }

        function shareReel(reelId) {
            const url = window.location.href;
            postReelAction('share', reelId).then(data => {
                if (data.success) {
                    const reel = document.querySelector(`[data-reel-id="${reelId}"]`);
                    const countSpan = reel.querySelectorAll('.reel-action .action-count')[2];
                    countSpan.textContent = Number(data.counts.shares || 0).toLocaleString();
                }
            });

            navigator.clipboard.writeText(url).then(() => {
                alert('Link copied to clipboard!');
            }).catch(() => {
                prompt('Copy this link:', url);
            });
        }

        function postReelAction(action, reelId, extraData = {}) {
            const formData = new FormData();
            formData.append('action', action);
            formData.append('reel_id', reelId);

            Object.entries(extraData).forEach(([key, value]) => {
                formData.append(key, value);
            });

            return fetch('reel-action.php', {
                method: 'POST',
                body: formData
            }).then(response => response.json());
        }

        function viewSalon(salonId) {
            // Redirect to salons page with salon filter
            window.location.href = 'salons.php?salon_id=' + salonId;
        }

        function timeAgo(dateString) {
            const date = new Date(dateString);
            const now = new Date();
            const seconds = Math.floor((now - date) / 1000);
            
            const intervals = {
                year: 31536000,
                month: 2592000,
                week: 604800,
                day: 86400,
                hour: 3600,
                minute: 60
            };

            for (const [unit, secondsInUnit] of Object.entries(intervals)) {
                const interval = Math.floor(seconds / secondsInUnit);
                if (interval >= 1) {
                    return interval + ' ' + unit + (interval > 1 ? 's' : '') + ' ago';
                }
            }
            return 'Just now';
        }

        // Intersection Observer for auto-play
        const reels = document.querySelectorAll('.reel-item');
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                const video = entry.target.querySelector('video');
                const playBtn = entry.target.querySelector('.reel-play-btn');
                const playIcon = playBtn?.querySelector('.play-icon');
                const pauseIcon = playBtn?.querySelector('.pause-icon');

                if (entry.isIntersecting && video) {
                    video.play();
                    if (playIcon) playIcon.style.display = 'none';
                    if (pauseIcon) pauseIcon.style.display = 'block';
                } else if (video) {
                    video.pause();
                    if (playIcon) playIcon.style.display = 'block';
                    if (pauseIcon) pauseIcon.style.display = 'none';
                }
            });
        }, { threshold: 0.7 });

        reels.forEach(reel => observer.observe(reel));

        const viewedReels = new Set();
        const viewObserver = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting && entry.intersectionRatio >= 0.7) {
                    const reelId = entry.target.dataset.reelId;
                    if (viewedReels.has(reelId)) {
                        return;
                    }

                    viewedReels.add(reelId);
                    postReelAction('view', reelId).then(data => {
                        if (data.success) {
                            const viewText = entry.target.querySelector('.reel-views');
                            viewText.textContent = `${Number(data.counts.views || 0).toLocaleString()} views`;
                        }
                    });
                }
            });
        }, { threshold: 0.7 });

        reels.forEach(reel => viewObserver.observe(reel));
    </script>

    <style>
        /* Card-style Reels Layout */
        .reels-container {
            margin-left: 280px;
            background: #f5f5f5;
            min-height: 100vh;
            padding: 40px;
        }

        /* Reels Feed - Grid Layout */
        .reels-feed {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(450px, 1fr));
            gap: 30px;
            padding-bottom: 40px;
            width: 100%;
        }

        .reel-item {
            background: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            display: flex;
            flex-direction: column;
            position: relative;
            aspect-ratio: 16 / 9;
            max-height: 80vh;
        }

        /* Video Container */
        .reel-video-container {
            flex: 1;
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            background: #000;
        }

        .reel-video, .reel-thumbnail {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .reel-placeholder {
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, #1a1a1a 0%, #2d2d2d 100%);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .placeholder-icon {
            font-size: 60px;
            opacity: 0.5;
        }

        .reel-play-btn {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: rgba(255, 255, 255, 0.2);
            border: none;
            border-radius: 50%;
            width: 60px;
            height: 60px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-size: 24px;
            color: white;
            transition: all 0.3s;
            z-index: 10;
            backdrop-filter: blur(10px);
        }

        .reel-play-btn:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: translate(-50%, -50%) scale(1.1);
        }

        /* Right Side Actions */
        .reel-actions {
            position: absolute;
            right: 15px;
            bottom: 72px;
            width: 45px;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 18px;
            z-index: 10;
        }

        .reel-action {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 3px;
            cursor: pointer;
        }

        .action-icon {
            width: 42px;
            height: 42px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            transition: all 0.3s;
            backdrop-filter: blur(10px);
            color: white;
        }

        .reel-action:hover .action-icon {
            background: rgba(255, 255, 255, 0.3);
            transform: scale(1.1);
        }

        .heart-icon {
            color: white;
            transition: color 0.3s;
        }

        .heart-icon.liked {
            color: #ff3040;
        }

        .save-icon.saved {
            color: #FF1493;
        }

        .action-count {
            color: white;
            font-size: 11px;
            font-weight: 600;
            text-shadow: 0 1px 3px rgba(0,0,0,0.5);
        }

        .salon-avatar {
            overflow: hidden;
            background: linear-gradient(135deg, #8B008B 0%, #FF1493 100%);
            border: 2px solid white;
        }

        .salon-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        /* Bottom Info */
        .reel-info {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            padding: 15px;
            background: linear-gradient(transparent, rgba(0, 0, 0, 0.9));
            color: white;
            z-index: 10;
        }

        .reel-user {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 10px;
        }

        .user-avatar-small {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            background: linear-gradient(135deg, #8B008B 0%, #FF1493 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 14px;
            overflow: hidden;
            color: white;
            border: 2px solid white;
        }

        .user-avatar-small img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .user-name {
            font-weight: 700;
            font-size: 14px;
            color: white;
            text-shadow: 0 1px 3px rgba(0,0,0,0.5);
        }

        .follow-btn {
            background: linear-gradient(135deg, #8B008B 0%, #FF1493 100%);
            border: none;
            color: white;
            padding: 4px 14px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 11px;
            font-weight: 700;
            transition: all 0.3s;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .follow-btn:hover {
            opacity: 0.9;
            transform: scale(1.05);
        }

        .reel-caption {
            margin-bottom: 10px;
        }

        .reel-caption p {
            font-size: 13px;
            line-height: 1.4;
            color: white;
            text-shadow: 0 1px 3px rgba(0,0,0,0.5);
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .reel-meta {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 11px;
            color: rgba(255, 255, 255, 0.8);
            margin-bottom: 8px;
        }

        .reel-category {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            padding: 3px 8px;
            border-radius: 10px;
            font-weight: 600;
        }

        .reel-audio {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 11px;
            color: white;
        }

        .audio-icon {
            font-size: 14px;
        }

        .audio-text {
            flex: 1;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            text-shadow: 0 1px 3px rgba(0,0,0,0.5);
        }

        /* Empty State */
        .reels-empty {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            grid-column: 1 / -1;
            padding: 100px 20px;
            color: #333;
            text-align: center;
        }

        .empty-icon {
            font-size: 80px;
            margin-bottom: 20px;
            opacity: 0.5;
        }

        .reels-empty h2 {
            font-size: 24px;
            margin-bottom: 10px;
            color: #333;
        }

        .reels-empty p {
            color: #666;
            margin-bottom: 20px;
        }

        .clear-filters-btn {
            background: linear-gradient(135deg, #8B008B 0%, #FF1493 100%);
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 25px;
            cursor: pointer;
            text-decoration: none;
            font-weight: 600;
        }

        /* Responsive */
        @media (max-width: 1200px) {
            .reels-feed {
                grid-template-columns: repeat(auto-fill, minmax(400px, 1fr));
            }
        }

        @media (max-width: 1000px) {
            .reels-feed {
                grid-template-columns: repeat(auto-fill, minmax(380px, 1fr));
            }
        }

        @media (max-width: 768px) {
            .reels-container {
                margin-left: 0;
                padding: 20px;
            }

            .reels-feed {
                grid-template-columns: 1fr;
                gap: 20px;
            }

            .reel-item {
                aspect-ratio: 16 / 9;
                max-height: 70vh;
            }

            .reel-actions {
                width: 40px;
                gap: 15px;
                right: 12px;
                bottom: 70px;
            }

            .action-icon {
                width: 38px;
                height: 38px;
                font-size: 20px;
            }

            .reel-info {
                padding: 12px;
            }

            .user-avatar-small {
                width: 32px;
                height: 32px;
                font-size: 13px;
            }

            .user-name {
                font-size: 13px;
            }

            .reel-caption p {
                font-size: 12px;
            }
        }
    </style>
</body>
</html>
