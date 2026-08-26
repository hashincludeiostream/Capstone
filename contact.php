<?php
require_once 'config.php';

$errors = [];
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request. Please try again.';
    } else {
        $name = sanitize_input($_POST['name'] ?? '');
        $email = sanitize_input($_POST['email'] ?? '');
        $phone = sanitize_input($_POST['phone'] ?? '');
        $subject = sanitize_input($_POST['subject'] ?? '');
        $message = sanitize_input($_POST['message'] ?? '');

        // Validation
        if (empty($name)) {
            $errors[] = 'Name is required.';
        }
        
        if (empty($email)) {
            $errors[] = 'Email is required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Invalid email format.';
        }
        
        if (empty($subject)) {
            $errors[] = 'Subject is required.';
        }
        
        if (empty($message)) {
            $errors[] = 'Message is required.';
        }

        // If no errors, process the contact form
        if (empty($errors)) {
            // In a real application, you would:
            // 1. Send email to admin
            // 2. Save to database
            // 3. Send confirmation email to user
            
            // For now, we'll just show success message
            $success = 'Thank you for contacting us! We will get back to you within 24 hours.';
            
            // Clear form data
            $_POST = [];
        }
    }
}

$csrf_token = generate_csrf_token();
$message = get_message();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us - Nail Glam Hub</title>
    <link rel="stylesheet" href="css/base.css">
    <link rel="stylesheet" href="css/contact.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=Dancing+Script:wght@400;700&display=swap" rel="stylesheet">
    <style>
        .contact-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 40px 20px;
        }
        
        .contact-header {
            text-align: center;
            margin-bottom: 50px;
        }
        
        .contact-header h1 {
            color: #8B008B;
            font-size: 42px;
            margin-bottom: 15px;
        }
        
        .contact-content {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 60px;
            margin-bottom: 50px;
        }
        
        .contact-info {
            background-color: #FFE4E1;
            padding: 40px;
            border-radius: 15px;
        }
        
        .contact-info h2 {
            color: #8B008B;
            font-size: 28px;
            margin-bottom: 30px;
        }
        
        .contact-item {
            display: flex;
            align-items: flex-start;
            gap: 20px;
            margin-bottom: 25px;
        }
        
        .contact-icon {
            width: 50px;
            height: 50px;
            background-color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: #FF69B4;
            flex-shrink: 0;
        }
        
        .contact-details h3 {
            color: #8B008B;
            margin-bottom: 5px;
        }
        
        .contact-details p {
            color: #666;
            line-height: 1.6;
        }
        
        .contact-form {
            background-color: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .contact-form h2 {
            color: #8B008B;
            font-size: 28px;
            margin-bottom: 30px;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
        }
        
        .form-group.full-width {
            grid-column: 1 / -1;
        }
        
        .form-group label {
            font-weight: bold;
            color: #8B008B;
            margin-bottom: 8px;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 16px;
            font-family: inherit;
        }
        
        .form-group textarea {
            min-height: 150px;
            resize: vertical;
        }
        
        .form-group input:focus,
        .form-group select:focus,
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
        }
        
        .btn-submit:hover {
            background-color: #FF1493;
        }
        
        .map-section {
            margin-top: 50px;
        }
        
        .map-section h2 {
            color: #8B008B;
            font-size: 32px;
            margin-bottom: 30px;
            text-align: center;
        }
        
        .map-container {
            background-color: #FFE4E1;
            height: 400px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: #8B008B;
        }
        
                
        .social-links {
            display: flex;
            gap: 15px;
            margin-top: 30px;
        }
        
        .social-link {
            width: 40px;
            height: 40px;
            background-color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            font-size: 20px;
            color: #FF69B4;
            transition: background-color 0.3s;
        }
        
        .social-link:hover {
            background-color: #FF69B4;
            color: white;
        }
        
    </style>
</head>
<body>
    <?php require_once 'navigation.php'; ?>

    <main class="contact-container">
        <?php if ($message): ?>
            <div class="message <?php echo $message['type']; ?>" style="background-color: <?php echo $message['type'] === 'error' ? '#f8d7da' : ($message['type'] === 'success' ? '#d4edda' : '#d1ecf1'); ?>; color: <?php echo $message['type'] === 'error' ? '#721c24' : ($message['type'] === 'success' ? '#155724' : '#0c5460'); ?>; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                <?php echo htmlspecialchars($message['text']); ?>
            </div>
        <?php endif; ?>

        <div class="contact-header">
            <h1>Get in Touch</h1>
            <p style="color: #666; font-size: 18px;">We're here to help and answer any questions you might have</p>
        </div>

        <div class="contact-content">
            <div class="contact-info">
                <h2>Contact Information</h2>
                
                <div class="contact-item">
                    <div class="contact-icon">📍</div>
                    <div class="contact-details">
                        <h3>Office Address</h3>
                        <p>123 Glam Street<br>Davao City, 8000<br>Philippines</p>
                    </div>
                </div>
                
                <div class="contact-item">
                    <div class="contact-icon">📞</div>
                    <div class="contact-details">
                        <h3>Phone</h3>
                        <p>+63 (82) 123-4567<br>+63 912 345 6789</p>
                    </div>
                </div>
                
                <div class="contact-item">
                    <div class="contact-icon">📧</div>
                    <div class="contact-details">
                        <h3>Email</h3>
                        <p>info@nailglamhub.com<br>support@nailglamhub.com</p>
                    </div>
                </div>
                
                <div class="contact-item">
                    <div class="contact-icon">⏰</div>
                    <div class="contact-details">
                        <h3>Business Hours</h3>
                        <p>Monday - Friday: 9:00 AM - 6:00 PM<br>Saturday: 9:00 AM - 4:00 PM<br>Sunday: Closed</p>
                    </div>
                </div>
                
                <div class="social-links">
                    <a href="#" class="social-link">f</a>
                    <a href="#" class="social-link">📷</a>
                    <a href="#" class="social-link">🐦</a>
                    <a href="#" class="social-link">in</a>
                </div>
            </div>
            
            <div class="contact-form">
                <h2>Send us a Message</h2>
                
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
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="name">Full Name *</label>
                            <input type="text" id="name" name="name" required value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="email">Email Address *</label>
                            <input type="email" id="email" name="email" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="phone">Phone Number</label>
                            <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="subject">Subject *</label>
                            <select id="subject" name="subject" required>
                                <option value="">Select a subject</option>
                                <option value="general" <?php echo (($_POST['subject'] ?? '') === 'general' ? 'selected' : ''); ?>>General Inquiry</option>
                                <option value="booking" <?php echo (($_POST['subject'] ?? '') === 'booking' ? 'selected' : ''); ?>>Booking Question</option>
                                <option value="technical" <?php echo (($_POST['subject'] ?? '') === 'technical' ? 'selected' : ''); ?>>Technical Support</option>
                                <option value="partnership" <?php echo (($_POST['subject'] ?? '') === 'partnership' ? 'selected' : ''); ?>>Partnership</option>
                                <option value="complaint" <?php echo (($_POST['subject'] ?? '') === 'complaint' ? 'selected' : ''); ?>>Complaint</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group full-width">
                        <label for="message">Message *</label>
                        <textarea id="message" name="message" required><?php echo htmlspecialchars($_POST['message'] ?? ''); ?></textarea>
                    </div>
                    
                    <button type="submit" class="btn-submit">Send Message</button>
                </form>
            </div>
        </div>
        
        <div class="map-section">
            <h2>Find Us</h2>
            <div class="map-container">
                📍 Interactive Map Coming Soon
            </div>
        </div>
    </main>

    <script>
    document.addEventListener('DOMContentLoaded', function () {

        // Auto-hide ONLY form alerts
        const alerts = document.querySelectorAll(
            '.error-messages, .success-message'
        );

        alerts.forEach(alert => {

            setTimeout(() => {
                alert.style.display = 'none';
            }, 5000);

        });

    });
    </script>

    <!-- Floating Chat Widget -->
    <div class="chat-widget">
        
        <!-- Chat Toggle Button -->
        <div class="chat-toggle" id="chatToggle">
            💅
        </div>

        <!-- Chat Box -->
        <div class="chat-box" id="chatBox">

            <!-- Header -->
            <div class="chat-header">
                <div class="chat-header-info">
                    <div class="bot-avatar">🤖</div>
                    <div>
                        <h3>ChengSon bot</h3>
                        <span>Online</span>
                    </div>
                </div>

                <div class="chat-header-actions">
                    <button class="reset-chat" id="resetChat" type="button" title="Reset chat">Reset</button>
                    <button class="close-chat" id="closeChat" type="button">✕</button>
                </div>
            </div>

            <!-- Messages -->
            <div class="chat-messages" id="chatMessages">

                <div class="bot-message">
                    Hi there, I'm ChengSon. Think of me as your little nail-nav helper, ready to point you in the right direction.
                </div>

                <!-- FAQ Choices -->
                <div class="chat-suggestions">

                    <button class="suggest-btn">How do I navigate the website?</button>
                    <button class="suggest-btn">How do I find a salon?</button>
                    <button class="suggest-btn">Where can I see services?</button>
                    <button class="suggest-btn">Where can I see reviews?</button>
                    <button class="suggest-btn extra-suggestion">How do I go to the home page?</button>
                    <button class="suggest-btn extra-suggestion">Where is the About page?</button>
                    <button class="suggest-btn extra-suggestion">How do I contact support?</button>
                    <button class="suggest-btn extra-suggestion">How do I book an appointment?</button>
                    <button class="suggest-btn extra-suggestion">Where can I find salon details?</button>
                    <button class="suggest-btn extra-suggestion">How do I sign up?</button>
                    <button class="suggest-btn extra-suggestion">How do I view my profile?</button>
                    <button class="suggest-btn extra-suggestion">Where is the dashboard?</button>
                    <button class="suggest-btn extra-suggestion">Can I cancel my appointment?</button>
                    <button class="suggest-btn extra-suggestion">How can I leave a review?</button>
                    <button class="suggest-toggle" type="button">More questions</button>

                </div>

            </div>

            <!-- Input -->
            <div class="chat-input-area">
                <input 
                    type="text" 
                    id="chatInput" 
                    placeholder="Ask a FAQ question..."
                >

                <button id="sendBtn">➤</button>
            </div>

        </div>
    </div>

    <style>
    
    </style>

    <script>
        const chatToggle = document.getElementById("chatToggle");
        const chatBox = document.getElementById("chatBox");
        const closeChat = document.getElementById("closeChat");
        const resetChat = document.getElementById("resetChat");
        const sendBtn = document.getElementById("sendBtn");
        const chatInput = document.getElementById("chatInput");
        const chatMessages = document.getElementById("chatMessages");
        const defaultChatMessages = chatMessages.innerHTML;

        const chatStateKey = "nailGlamChatOpen";
        const chatMessagesKey = "nailGlamChatMessages";

        function setChatOpen(isOpen) {
            chatBox.style.display = isOpen ? "flex" : "none";
            chatToggle.style.display = isOpen ? "none" : "flex";
            localStorage.setItem(chatStateKey, isOpen ? "true" : "false");
        }

        setChatOpen(localStorage.getItem(chatStateKey) === "true");

        if (localStorage.getItem(chatMessagesKey)) {
            chatMessages.innerHTML = localStorage.getItem(chatMessagesKey);
            chatMessages.scrollTop = chatMessages.scrollHeight;
        }

        function saveChatMessages() {
            localStorage.setItem(chatMessagesKey, chatMessages.innerHTML);
        }

        function resetChatMessages() {
            localStorage.removeItem(chatMessagesKey);
            chatMessages.innerHTML = defaultChatMessages;
            chatMessages.scrollTop = chatMessages.scrollHeight;
        }

        /* OPEN CHAT */
        chatToggle.onclick = () => {
            setChatOpen(true);
        };

        /* CLOSE CHAT */
        closeChat.onclick = () => {
            setChatOpen(false);
        };

        resetChat.onclick = () => {
            resetChatMessages();
        };

        /* FAQ ANSWERS */
        const faqReplies = {

            "How do I book an appointment?":
            "Hi, happy to help you get that appointment polished. Start on the <a href='salons.php'>Salons page</a>, choose a salon or service you like, then click 'Book Now'. If you are not signed in yet, I will guide you through that before confirming.",

            "Can I cancel my appointment?":
            "No worries, plans change. For cancellations, the salon owner or branch handles the final changes, so it is best to contact the salon directly and let them help you adjust it properly.",

            "How do I become a partner salon?":
            "Love that. If you want to join the glam side, register as a salon owner and submit your salon details. Our team will review your application, and you can usually expect an update within 2 to 3 business days.",

            "Are the salons verified?":
            "Yes, they are. We check partner salons so customers can feel confident about quality, cleanliness, and professionalism. A little peace of mind before the polish.",

            "What payment methods are accepted?":
            "Good question. Payment options can vary by salon. Most accept cash, some accept cards, and others may offer online payments too, so it is worth checking before your visit.",

            "How can I leave a review?":
            "Yes, please do. After your appointment, you can leave feedback about your experience. Your review helps other customers choose their next nail day with confidence.",

            "How do I find a salon?":
            "Of course. Let us find your perfect match. Open the <a href='salons.php'>Salons page</a> to browse salons, then compare locations, services, and ratings until one catches your eye.",

            "Where can I see services?":
            "Absolutely. The <a href='services.php'>Services page</a> is your menu of nail possibilities, with available services, pricing, and salon information.",

            "How do I view my profile?":
            "Once you are signed in, look for your profile icon or name near the top of the page. That will take you to your profile, where you can review or update your information.",

            "How do I see my bookings?":
            "Sign in first, then open your dashboard. Your appointments should be listed there, so you can check upcoming bookings and review past ones.",

            "Where is the dashboard?":
            "Once you are signed in, choose 'Dashboard' from your account area. That is where your personal booking and account information is gathered.",

            "How do I search for salons?":
            "You can search by salon name, location, or service type. If you prefer browsing, the <a href='salons.php'>Salons page</a> is a good place to start.",

            "Can I filter by location?":
            "Yes, you can. On the <a href='salons.php'>Salons page</a>, use the filters to narrow results by location, services, price range, or ratings.",

            "How do I contact support?":
            "I can point you there. Visit the <a href='contact.php'>Contact page</a> and send your message through the form, or email us at support@nailglam.com. We will help smooth things out.",

            "Where can I see reviews?":
            "Sure thing. Head to the <a href='reviews.php'>Reviews page</a> to read customer feedback and ratings. It is a nice way to get the vibe before you book.",

            "How do I navigate the website?":
            "Absolutely, I have got the map. You can move around here: <a href='index.php'>Home</a>, <a href='salons.php'>Salons</a>, <a href='services.php'>Services</a>, <a href='reviews.php'>Reviews</a>, <a href='about.php'>About</a>, and <a href='contact.php'>Contact</a>. After signing in, your dashboard and profile join the lineup too.",

            "How do I go to the home page?":
            "Sure, you can return to the main page through the <a href='index.php'>Home page</a>.",

            "Where is the About page?":
            "You can visit the <a href='about.php'>About page</a> to learn more about Nail Glam Hub and what the platform is for.",

            "How do I reset my password?":
            "No worries. Go to 'Sign In', choose 'Forgot Password', then enter your email address. We will send you a reset link so you can create a new password.",

            "Can I change my booking date?":
            "Yes, you may be able to reschedule up to 24 hours before your appointment. Go to your dashboard, find the booking, and choose 'Reschedule' if that option is available.",

            "How do I sign up?":
            "To sign up, open the <a href='register.php'>Register page</a>, choose whether you are a customer or salon owner, then fill in your details to create your account.",

            "Where can I find salon details?":
            "Open the <a href='salons.php'>Salons page</a> and click a salon that interests you. I will take you to details like services, prices, location, photos, and customer reviews."
        };

        function normalizeFaqQuestion(question) {
            return question
                .toLowerCase()
                .replace(/[^a-z0-9\s]/g, "")
                .replace(/\s+/g, " ")
                .trim();
        }

        const normalizedFaqReplies = Object.keys(faqReplies).reduce((answers, question) => {
            answers[normalizeFaqQuestion(question)] = faqReplies[question];
            return answers;
        }, {});

        const faqKeywordReplies = {
            appointment: "How do I book an appointment?",
            booking: "How do I book an appointment?",
            cancel: "Can I cancel my appointment?",
            partner: "How do I become a partner salon?",
            verified: "Are the salons verified?",
            payment: "What payment methods are accepted?",
            review: "How can I leave a review?",
            salon: "How do I find a salon?",
            services: "Where can I see services?",
            profile: "How do I view my profile?",
            bookings: "How do I see my bookings?",
            dashboard: "Where is the dashboard?",
            search: "How do I search for salons?",
            location: "Can I filter by location?",
            support: "How do I contact support?",
            contact: "How do I contact support?",
            reviews: "Where can I see reviews?",
            navigate: "How do I navigate the website?",
            home: "How do I go to the home page?",
            about: "Where is the About page?",
            password: "How do I reset my password?",
            date: "Can I change my booking date?",
            signup: "How do I sign up?",
            register: "How do I sign up?",
            details: "Where can I find salon details?"
        };

        function getFaqReply(message) {
            const normalizedMessage = normalizeFaqQuestion(message);

            if (normalizedFaqReplies[normalizedMessage]) {
                return normalizedFaqReplies[normalizedMessage];
            }

            const words = normalizedMessage.split(" ");
            const matchedKeyword = words.find((word) => faqKeywordReplies[word]);

            return matchedKeyword ? faqReplies[faqKeywordReplies[matchedKeyword]] : null;
        }

        /* SEND MESSAGE */
        function sendMessage(question = null) {

        let userMessage = question || chatInput.value.trim();

        if (userMessage === "") return;

        chatMessages.querySelectorAll(".chat-suggestions").forEach((suggestions) => {
            suggestions.remove();
        });

        /* USER MESSAGE */
        chatMessages.insertAdjacentHTML("beforeend", `
            <div class="user-message">
                ${userMessage}
            </div>
        `);
        saveChatMessages();

        chatInput.value = "";

        /* FAQ ANSWERS */
        let botReply = "Sorry, I can only answer FAQ-related questions.";

        const faqReply = getFaqReply(userMessage);

        if (faqReply) {
            botReply = faqReply;
        }

        /* BOT REPLY */
        setTimeout(() => {

            chatMessages.insertAdjacentHTML("beforeend", `
                <div class="bot-message">
                    ${botReply}
                </div>

                <div class="chat-suggestions">
                    <button class="suggest-btn">How do I navigate the website?</button>
                    <button class="suggest-btn">How do I find a salon?</button>
                    <button class="suggest-btn">Where can I see services?</button>
                    <button class="suggest-btn">Where can I see reviews?</button>
                    <button class="suggest-btn extra-suggestion">How do I go to the home page?</button>
                    <button class="suggest-btn extra-suggestion">Where is the About page?</button>
                    <button class="suggest-btn extra-suggestion">How do I contact support?</button>
                    <button class="suggest-btn extra-suggestion">How do I book an appointment?</button>
                    <button class="suggest-btn extra-suggestion">Where can I find salon details?</button>
                    <button class="suggest-btn extra-suggestion">How do I sign up?</button>
                    <button class="suggest-btn extra-suggestion">How do I view my profile?</button>
                    <button class="suggest-btn extra-suggestion">Where is the dashboard?</button>
                    <button class="suggest-btn extra-suggestion">Can I cancel my appointment?</button>
                    <button class="suggest-btn extra-suggestion">How can I leave a review?</button>
                    <button class="suggest-toggle" type="button">More questions</button>
                </div>
            `);
            saveChatMessages();

            chatMessages.scrollTop = chatMessages.scrollHeight;

        }, 500);

        chatMessages.scrollTop = chatMessages.scrollHeight;
    }

        /* SEND BUTTON */
        sendBtn.onclick = () => {
            sendMessage();
        };

        /* ENTER KEY */
        chatInput.addEventListener("keypress", function(e) {

            if (e.key === "Enter") {
                sendMessage();
            }

        });
        chatMessages.addEventListener("click", function(e) {
            const toggle = e.target.closest(".suggest-toggle");
            const suggestion = e.target.closest(".suggest-btn");

            if (toggle) {
                const suggestions = toggle.closest(".chat-suggestions");
                suggestions.classList.toggle("show-all");
                toggle.textContent = suggestions.classList.contains("show-all") ? "Show less" : "More questions";
                saveChatMessages();
                chatMessages.scrollTop = chatMessages.scrollHeight;
                return;
            }

            if (suggestion) {
                sendMessage(suggestion.textContent.trim());
            }
        });
    </script>
</body>
</html>
