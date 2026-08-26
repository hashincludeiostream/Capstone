<?php
require_once 'config.php';

// Check if user is logged in and is a customer
if (!is_logged_in() || !is_customer()) {
    display_message('error', 'Please sign in as a customer to leave reviews.');
    redirect('signin.php');
}

$salon_id = sanitize_input($_GET['salon_id'] ?? '');
$appointment_id = sanitize_input($_GET['appointment_id'] ?? '');
$customer_id = $_SESSION['user_id'];

$errors = [];
$success = '';

// Validate salon
if (empty($salon_id) || !is_numeric($salon_id)) {
    display_message('error', 'Invalid salon ID.');
    redirect('salons.php');
}

// Get salon information
$salon_query = "SELECT * FROM salons WHERE id = ? AND is_active = 1";
$stmt = $conn->prepare($salon_query);
$stmt->bind_param("i", $salon_id);
$stmt->execute();
$salon = $stmt->get_result()->fetch_assoc();

if (!$salon) {
    display_message('error', 'Salon not found.');
    redirect('salons.php');
}

// Check if customer has completed appointments at this salon
$check_appointment = "SELECT id FROM appointments WHERE customer_id = ? AND salon_id = ? AND status = 'completed'";
$stmt = $conn->prepare($check_appointment);
$stmt->bind_param("ii", $customer_id, $salon_id);
$stmt->execute();
$has_completed_appointment = $stmt->get_result()->num_rows > 0;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request. Please try again.';
    } else {
        $rating = sanitize_input($_POST['rating'] ?? '');
        $review_text = sanitize_input($_POST['review_text'] ?? '');

        // Validation
        if (empty($rating) || !is_numeric($rating) || $rating < 1 || $rating > 5) {
            $errors[] = 'Please select a valid rating (1-5 stars).';
        }
        
        if (empty($review_text)) {
            $errors[] = 'Review text is required.';
        }

        // Check if customer already reviewed this salon
        if (empty($errors)) {
            $check_review = "SELECT id FROM reviews WHERE customer_id = ? AND salon_id = ?";
            $stmt = $conn->prepare($check_review);
            $stmt->bind_param("ii", $customer_id, $salon_id);
            $stmt->execute();
            $existing_review = $stmt->get_result()->fetch_assoc();
            
            if ($existing_review) {
                $errors[] = 'You have already reviewed this salon.';
            }
            $stmt->close();
        }

        // If no errors, create review
        if (empty($errors)) {
            // Handle appointment_id - set to NULL if empty or invalid
            $appointment_id = (!empty($appointment_id) && is_numeric($appointment_id)) ? $appointment_id : null;
            
            $insert_query = "INSERT INTO reviews (customer_id, salon_id, appointment_id, rating, review_text) 
                           VALUES (?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($insert_query);
            $stmt->bind_param("iiiis", $customer_id, $salon_id, $appointment_id, $rating, $review_text);
            
            if ($stmt->execute()) {
                $success = 'Review submitted successfully! Thank you for your feedback.';
                
                // Clear form data
                $_POST = [];
                
                // Redirect to dashboard after 2 seconds
                header("refresh:2;url=dashboard.php");
            } else {
                $errors[] = 'Failed to submit review. Please try again.';
            }
            $stmt->close();
        }
    }
}

$message = get_message();
$csrf_token = generate_csrf_token();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Leave Review - Nail Glam Hub</title>
    <link rel="stylesheet" href="styles.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=Dancing+Script:wght@400;700&display=swap" rel="stylesheet">
    <style>
        .review-container {
            max-width: 800px;
            margin: 0 auto;
            padding: 40px 20px;
        }
        
        .review-header {
            text-align: center;
            margin-bottom: 40px;
        }
        
        .review-header h1 {
            color: #8B008B;
            font-size: 42px;
            margin-bottom: 15px;
        }
        
        .salon-info {
            background-color: #FFE4E1;
            padding: 25px;
            border-radius: 15px;
            margin-bottom: 30px;
            text-align: center;
        }
        
        .salon-info h2 {
            color: #8B008B;
            margin-bottom: 15px;
        }
        
        .salon-info p {
            color: #666;
            margin-bottom: 10px;
        }
        
        .review-form {
            background-color: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .form-group {
            margin-bottom: 25px;
        }
        
        .form-group label {
            display: block;
            font-weight: bold;
            color: #8B008B;
            margin-bottom: 10px;
        }
        
        .rating-group {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-bottom: 25px;
        }
        
        .star-rating {
            font-size: 48px;
            color: #ddd;
            cursor: pointer;
            transition: color 0.3s;
        }
        
        .star-rating:hover,
        .star-rating.active {
            color: #FFD700;
        }
        
        .form-group textarea {
            width: 100%;
            padding: 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 16px;
            font-family: inherit;
            min-height: 150px;
            resize: vertical;
        }
        
        .form-group textarea:focus {
            outline: none;
            border-color: #FF69B4;
        }
        
        .btn-submit {
            background-color: #FF69B4;
            color: white;
            border: none;
            padding: 15px 40px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 18px;
            font-weight: 500;
            transition: background-color 0.3s;
            width: 100%;
        }
        
        .btn-submit:hover {
            background-color: #FF1493;
        }
        
        .btn-submit:disabled {
            background-color: #ccc;
            cursor: not-allowed;
        }
        
        .warning-box {
            background-color: #fff3cd;
            border: 1px solid #ffeaa7;
            color: #856404;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
        }
        
        .warning-box h3 {
            color: #856404;
            margin-bottom: 15px;
        }
        
        .warning-box ul {
            margin-left: 20px;
        }
        
        .warning-box li {
            margin-bottom: 8px;
        }
    </style>
</head>
<body>
    <?php require_once 'navigation.php'; ?>

    <main class="review-container">
        <?php if ($message): ?>
            <div class="message <?php echo $message['type']; ?>" style="background-color: <?php echo $message['type'] === 'error' ? '#f8d7da' : ($message['type'] === 'success' ? '#d4edda' : '#d1ecf1'); ?>; color: <?php echo $message['type'] === 'error' ? '#721c24' : ($message['type'] === 'success' ? '#155724' : '#0c5460'); ?>; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                <?php echo htmlspecialchars($message['text']); ?>
            </div>
        <?php endif; ?>

        <div class="review-header">
            <h1>Leave a Review</h1>
            <p style="color: #666; font-size: 18px;">Share your experience with this salon</p>
        </div>

        <div class="salon-info">
            <h2><?php echo htmlspecialchars($salon['salon_name']); ?></h2>
            <p>📍 <?php echo htmlspecialchars($salon['address']); ?></p>
            <p>📞 <?php echo htmlspecialchars($salon['phone']); ?></p>
        </div>

        <?php if (!$has_completed_appointment): ?>
            <div class="warning-box">
                <h3>⚠️ Review Requirement</h3>
                <p>You need to have completed at least one appointment at this salon before leaving a review.</p>
                <ul>
                    <li>Book an appointment at this salon</li>
                    <li>Complete your service</li>
                    <li>Return here to leave your review</li>
                </ul>
                <p><a href="book-appointment.php?salon_id=<?php echo $salon_id; ?>" style="color: #FF69B4; font-weight: bold;">Book Appointment Now</a></p>
            </div>
        <?php endif; ?>

        <div class="review-form">
            <?php if (!empty($errors)): ?>
                <div class="error-messages" style="background-color: #f8d7da; color: #721c24; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                    <?php foreach ($errors as $error): ?>
                        <p><?php echo htmlspecialchars($error); ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="success-message" style="background-color: #d4edda; color: #155724; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                    <p><?php echo htmlspecialchars($success); ?></p>
                </div>
            <?php endif; ?>
            
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                
                <div class="form-group">
                    <label>Rating *</label>
                    <div class="rating-group">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <span class="star-rating" data-rating="<?php echo $i; ?>" onclick="setRating(<?php echo $i; ?>)">★</span>
                        <?php endfor; ?>
                        <input type="hidden" id="rating" name="rating" value="<?php echo htmlspecialchars($_POST['rating'] ?? ''); ?>" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="review_text">Your Review *</label>
                    <textarea id="review_text" name="review_text" required 
                              placeholder="Tell us about your experience..."><?php echo htmlspecialchars($_POST['review_text'] ?? ''); ?></textarea>
                </div>
                
                <button type="submit" class="btn-submit" <?php echo $has_completed_appointment ? '' : 'disabled'; ?>>
                    <?php echo $has_completed_appointment ? 'Submit Review' : 'Complete Appointment First'; ?>
                </button>
            </form>
        </div>
    </main>

    <script>
        function setRating(rating) {
            // Update hidden input
            document.getElementById('rating').value = rating;
            
            // Update star display
            const stars = document.querySelectorAll('.star-rating');
            stars.forEach((star, index) => {
                if (index < rating) {
                    star.classList.add('active');
                } else {
                    star.classList.remove('active');
                }
            });
        }
        
        // Initialize rating from form
        document.addEventListener('DOMContentLoaded', function() {
            const currentRating = document.getElementById('rating').value;
            if (currentRating) {
                setRating(parseInt(currentRating));
            }
        });
        
        // Auto-hide messages
        const messages = document.querySelectorAll('.message, .error-messages, .success-message');
        messages.forEach(message => {
            setTimeout(() => {
                message.style.opacity = '0';
                setTimeout(() => message.remove(), 300);
            }, 5000);
        });
    </script>
</body>
</html>
