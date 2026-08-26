<?php
require_once 'config.php';

// Check if user is logged in and is salon owner
if (!is_logged_in() || $_SESSION['user_type'] !== 'salon_owner') {
    display_message('error', 'Access denied. Salon owner access required.');
    redirect('signin.php');
}

// Get salon information
$stmt = $conn->prepare("SELECT * FROM salons WHERE owner_id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$salon = $stmt->get_result()->fetch_assoc();

if (!$salon) {
    display_message('error', 'Salon not found. Please register your salon first.');
    redirect('register-salon.php');
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = sanitize_input($_POST['title'] ?? '');
    $description = sanitize_input($_POST['description'] ?? '');
    $category = sanitize_input($_POST['category'] ?? 'Nail Art');
    
    // Validate required fields
    if (empty($title)) {
        display_message('error', 'Title is required.');
    } else {
        // Handle video upload
        $video_path = '';
        $video_file = $_FILES['video'] ?? null;
        
        if ($video_file && $video_file['error'] === UPLOAD_ERR_OK) {
            $upload_dir = 'uploads/reels/videos/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_extension = strtolower(pathinfo($video_file['name'], PATHINFO_EXTENSION));
            $allowed_extensions = ['mp4', 'mov', 'avi', 'webm'];
            
            if (in_array($file_extension, $allowed_extensions)) {
                $file_name = uniqid() . '_' . time() . '.' . $file_extension;
                $upload_path = $upload_dir . $file_name;
                
                if (move_uploaded_file($video_file['tmp_name'], $upload_path)) {
                    $video_path = $upload_path;
                } else {
                    display_message('error', 'Failed to upload video file.');
                }
            } else {
                display_message('error', 'Invalid video format. Allowed: MP4, MOV, AVI, WEBM');
            }
        }
        
        // Handle thumbnail upload
        $thumbnail_path = '';
        $thumbnail_file = $_FILES['thumbnail'] ?? null;
        
        if ($thumbnail_file && $thumbnail_file['error'] === UPLOAD_ERR_OK) {
            $upload_dir = 'uploads/reels/thumbnails/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_extension = strtolower(pathinfo($thumbnail_file['name'], PATHINFO_EXTENSION));
            $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
            
            if (in_array($file_extension, $allowed_extensions)) {
                $file_name = uniqid() . '_' . time() . '.' . $file_extension;
                $upload_path = $upload_dir . $file_name;
                
                if (move_uploaded_file($thumbnail_file['tmp_name'], $upload_path)) {
                    $thumbnail_path = $upload_path;
                } else {
                    display_message('error', 'Failed to upload thumbnail image.');
                }
            } else {
                display_message('error', 'Invalid image format. Allowed: JPG, JPEG, PNG, GIF');
            }
        }
        
        // If no video or thumbnail uploaded, show error
        if (empty($video_path) && empty($thumbnail_path)) {
            display_message('error', 'Please upload at least a video or thumbnail image.');
        } else {
            // Insert reel into database
            $stmt = $conn->prepare("INSERT INTO reels (salon_id, title, description, video_url, thumbnail, category, duration) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $duration = 0; // You can add logic to get video duration if needed
            $stmt->bind_param("isssssi", $salon['id'], $title, $description, $video_path, $thumbnail_path, $category, $duration);
            
            if ($stmt->execute()) {
                display_message('success', 'Reel uploaded successfully!');
                redirect('salon-dashboard.php');
            } else {
                display_message('error', 'Failed to save reel. Please try again.');
            }
        }
    }
}

$message = get_message();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Reel - Nail Glam Hub</title>
    <link rel="stylesheet" href="css/base.css">
    <link rel="stylesheet" href="css/dashboard.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=Dancing+Script:wght@400;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'DM Sans', sans-serif;
            background: #F5F3EF;
            color: #1A1410;
            min-height: 100vh;
        }

        .upload-container {
            max-width: 800px;
            margin: 40px auto;
            padding: 40px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            border: 1px solid #EDEBE7;
        }

        .upload-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .upload-header h1 {
            font-family: 'Cormorant Garamond', serif;
            font-size: 32px;
            color: #1A1410;
            margin-bottom: 10px;
        }

        .upload-header p {
            color: #6B6460;
            font-size: 14px;
        }

        .form-group {
            margin-bottom: 25px;
        }

        .form-group label {
            display: block;
            font-weight: 600;
            color: #1A1410;
            margin-bottom: 8px;
            font-size: 14px;
        }

        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #EDEBE7;
            border-radius: 8px;
            font-size: 16px;
            font-family: inherit;
            transition: border-color 0.3s;
        }

        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            outline: none;
            border-color: #C9A96E;
        }

        .form-group textarea {
            min-height: 120px;
            resize: vertical;
        }

        .form-group small {
            display: block;
            margin-top: 5px;
            color: #6B6460;
            font-size: 12px;
        }

        .file-upload-group {
            border: 2px dashed #EDEBE7;
            border-radius: 8px;
            padding: 30px;
            text-align: center;
            background: #FAF9F7;
            transition: all 0.3s;
        }

        .file-upload-group:hover {
            border-color: #C9A96E;
            background: #F5F3EF;
        }

        .file-upload-group input[type="file"] {
            display: none;
        }

        .file-upload-label {
            cursor: pointer;
            display: inline-block;
            padding: 12px 25px;
            background: #C9A96E;
            color: white;
            border-radius: 8px;
            font-weight: 600;
            transition: background-color 0.3s;
        }

        .file-upload-label:hover {
            background: #b8935a;
        }

        .file-upload-info {
            margin-top: 15px;
            color: #6B6460;
            font-size: 13px;
        }

        .btn-submit {
            background: linear-gradient(135deg, #8B008B 0%, #FF1493 100%);
            color: white;
            border: none;
            padding: 15px 40px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            transition: transform 0.3s, box-shadow 0.3s;
            width: 100%;
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255, 20, 147, 0.3);
        }

        .btn-cancel {
            background: transparent;
            color: #6B6460;
            border: 2px solid #EDEBE7;
            padding: 15px 40px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            transition: all 0.3s;
            width: 100%;
            margin-top: 10px;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }

        .btn-cancel:hover {
            border-color: #C9A96E;
            color: #C9A96E;
        }

        .message {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 25px;
            font-size: 14px;
        }

        .message.error {
            background: #FEE8E8;
            color: #721c24;
            border-left: 4px solid #C96E6E;
        }

        .message.success {
            background: #EAF7EE;
            color: #155724;
            border-left: 4px solid #5A9E6F;
        }

        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: #C9A96E;
            text-decoration: none;
            font-weight: 600;
            transition: color 0.3s;
        }

        .back-link:hover {
            color: #8B008B;
        }

        @media (max-width: 768px) {
            .upload-container {
                margin: 20px;
                padding: 25px;
            }

            .upload-header h1 {
                font-size: 24px;
            }
        }
    </style>
</head>
<body>
    <div class="upload-container">
        <a href="salon-dashboard.php" class="back-link">← Back to Dashboard</a>
        
        <div class="upload-header">
            <h1>Upload New Reel</h1>
            <p>Share your nail art creations with the community</p>
        </div>

        <?php if ($message): ?>
            <div class="message <?php echo $message['type']; ?>">
                <?php echo htmlspecialchars($message['text']); ?>
            </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <label for="title">Title *</label>
                <input type="text" id="title" name="title" required placeholder="Enter a catchy title for your reel">
            </div>

            <div class="form-group">
                <label for="description">Description</label>
                <textarea id="description" name="description" placeholder="Describe your nail art, techniques used, or inspiration..."></textarea>
            </div>

            <div class="form-group">
                <label for="category">Category</label>
                <select id="category" name="category">
                    <option value="Nail Art">Nail Art</option>
                    <option value="Manicure">Manicure</option>
                    <option value="Pedicure">Pedicure</option>
                    <option value="Gel Nails">Gel Nails</option>
                    <option value="Acrylic Nails">Acrylic Nails</option>
                    <option value="Nail Extensions">Nail Extensions</option>
                    <option value="Nail Art Design">Nail Art Design</option>
                    <option value="Tutorial">Tutorial</option>
                    <option value="Before & After">Before & After</option>
                    <option value="Other">Other</option>
                </select>
            </div>

            <div class="form-group">
                <label>Video File *</label>
                <div class="file-upload-group">
                    <input type="file" id="video" name="video" accept="video/mp4,video/mov,video/avi,video/webm" onchange="updateFileName(this, 'video-name')">
                    <label for="video" class="file-upload-label">Choose Video</label>
                    <div class="file-upload-info" id="video-name">
                        Supported formats: MP4, MOV, AVI, WEBM<br>
                        Max size: 100MB
                    </div>
                </div>
            </div>

            <div class="form-group">
                <label>Thumbnail Image</label>
                <div class="file-upload-group">
                    <input type="file" id="thumbnail" name="thumbnail" accept="image/jpeg,image/jpg,image/png,image/gif" onchange="updateFileName(this, 'thumbnail-name')">
                    <label for="thumbnail" class="file-upload-label">Choose Thumbnail</label>
                    <div class="file-upload-info" id="thumbnail-name">
                        Supported formats: JPG, JPEG, PNG, GIF<br>
                        Recommended size: 1080x1920 (9:16 aspect ratio)
                    </div>
                </div>
            </div>

            <button type="submit" class="btn-submit">Upload Reel</button>
            <a href="salon-dashboard.php" class="btn-cancel">Cancel</a>
        </form>
    </div>

    <script>
        function updateFileName(input, displayId) {
            const display = document.getElementById(displayId);
            if (input.files && input.files.length > 0) {
                const fileName = input.files[0].name;
                const fileSize = (input.files[0].size / (1024 * 1024)).toFixed(2);
                display.innerHTML = `<strong>Selected:</strong> ${fileName}<br><strong>Size:</strong> ${fileSize} MB`;
                display.style.color = '#5A9E6F';
            } else {
                if (displayId === 'video-name') {
                    display.innerHTML = 'Supported formats: MP4, MOV, AVI, WEBM<br>Max size: 100MB';
                } else {
                    display.innerHTML = 'Supported formats: JPG, JPEG, PNG, GIF<br>Recommended size: 1080x1920 (9:16 aspect ratio)';
                }
                display.style.color = '#6B6460';
            }
        }
    </script>
</body>
</html>
