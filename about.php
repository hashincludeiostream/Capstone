<?php
require_once 'config.php';

$message = get_message();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us - Nail Glam Hub</title>
    <link rel="stylesheet" href="css/base.css">
    <link rel="stylesheet" href="css/about.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=Dancing+Script:wght@400;700&display=swap" rel="stylesheet">
</head>
<body>
    <?php require_once 'navigation.php'; ?>

    <main class="about-container">
        <?php if ($message): ?>
            <div class="message <?php echo $message['type']; ?>" style="background-color: <?php echo $message['type'] === 'error' ? '#f8d7da' : ($message['type'] === 'success' ? '#d4edda' : '#d1ecf1'); ?>; color: <?php echo $message['type'] === 'error' ? '#721c24' : ($message['type'] === 'success' ? '#155724' : '#0c5460'); ?>; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                <?php echo htmlspecialchars($message['text']); ?>
            </div>
        <?php endif; ?>

        <div class="about-header">
            <h1>About Nail Glam Hub</h1>
            <p style="font-size: 20px; color: #666;">Your Premier Destination for Nail Care Excellence in Davao City</p>
        </div>

        <div class="about-content">
            <div class="about-section">
                <h2>Our Story</h2>
                <p>Founded in 2020, Nail Glam Hub started as a simple idea to connect nail enthusiasts with the best salons in Davao City. What began as a small startup has now grown into the city's most trusted platform for nail care services.</p>
                <p>We understand that finding the right nail salon can be challenging. That's why we've created a comprehensive platform that makes it easy to discover, compare, and book appointments with the best nail technicians in the city.</p>
                <p>Our mission is to elevate the nail care experience by providing transparency, convenience, and quality assurance for both customers and salon owners.</p>
            </div>

            <div class="about-section">
                <h2>Our Mission</h2>
                <p>To revolutionize the nail care industry in Davao City by creating a seamless bridge between customers and premium nail salons through technology and innovation.</p>
                <p>We strive to:</p>
                <ul style="color: #666; line-height: 1.8;">
                    <li>Provide easy access to quality nail care services</li>
                    <li>Support local salon businesses and technicians</li>
                    <li>Maintain high standards of service and hygiene</li>
                    <li>Create a community of nail care enthusiasts</li>
                    <li>Continuously innovate and improve our platform</li>
                </ul>
            </div>
        </div>

        <div class="stats-section">
            <h2 style="color: #8B008B; font-size: 36px; margin-bottom: 20px;">Our Impact</h2>
            <div class="stats-grid">
                <div class="stat-item">
                    <span class="stat-number">50+</span>
                    <span class="stat-label">Partner Salons</span>
                </div>
                <div class="stat-item">
                    <span class="stat-number">10,000+</span>
                    <span class="stat-label">Happy Customers</span>
                </div>
                <div class="stat-item">
                    <span class="stat-number">25,000+</span>
                    <span class="stat-label">Appointments Booked</span>
                </div>
                <div class="stat-item">
                    <span class="stat-number">4.8</span>
                    <span class="stat-label">Average Rating</span>
                </div>
            </div>
        </div>

        <div class="features-grid">
            <div class="feature-card">
                <div class="feature-icon">🎯</div>
                <h3>Easy Booking</h3>
                <p>Book appointments online 24/7 with real-time availability and instant confirmation.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">⭐</div>
                <h3>Verified Reviews</h3>
                <p>Read authentic reviews from real customers to make informed decisions.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">💎</div>
                <h3>Premium Services</h3>
                <p>Access a wide range of nail care services from basic manicures to premium nail art.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">🏆</div>
                <h3>Quality Assured</h3>
                <p>All partner salons are verified for quality, hygiene, and professional service.</p>
            </div>
        </div>

        <div class="team-section">
            <h2 style="color: #8B008B; font-size: 36px; margin-bottom: 20px;">Meet Our Team</h2>
            <div class="team-grid">
                <div class="team-member">
                    <div style="width: 100px; height: 100px; background-color: #FFE4E1; border-radius: 50%; margin: 0 auto 15px;"></div>
                    <h3 style="color: #8B008B;">Sarah Martinez</h3>
                    <p style="color: #666;">Founder & CEO</p>
                </div>
                <div class="team-member">
                    <div style="width: 100px; height: 100px; background-color: #FFE4E1; border-radius: 50%; margin: 0 auto 15px;"></div>
                    <h3 style="color: #8B008B;">John Reyes</h3>
                    <p style="color: #666;">Technical Lead</p>
                </div>
                <div class="team-member">
                    <div style="width: 100px; height: 100px; background-color: #FFE4E1; border-radius: 50%; margin: 0 auto 15px;"></div>
                    <h3 style="color: #8B008B;">Maria Santos</h3>
                    <p style="color: #666;">Customer Success</p>
                </div>
                <div class="team-member">
                    <div style="width: 100px; height: 100px; background-color: #FFE4E1; border-radius: 50%; margin: 0 auto 15px;"></div>
                    <h3 style="color: #8B008B;">David Chen</h3>
                    <p style="color: #666;">Marketing Head</p>
                </div>
            </div>
        </div>
    </main>

    <script>
        // Add smooth scrolling for navigation
        document.addEventListener('DOMContentLoaded', function() {
            // Auto-hide messages
            const messages = document.querySelectorAll('.message');
            messages.forEach(message => {
                setTimeout(() => {
                    message.style.opacity = '0';
                    setTimeout(() => message.remove(), 300);
                }, 3000);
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

    <footer>
        <div class="footer-container">
            <div class="footer-section">
                <h3>About Nail Glam Hub</h3>
                <p>Your premier destination for finding and booking the best nail salon services in Davao City. Experience luxury, convenience, and style all in one place.</p>
                <div class="social-links">
                    <a href="#" class="social-link">
                        <img src="facebook.png" alt="Facebook">
                    </a>
                    <a href="#" class="social-link">
                        <img src="instagram.png" alt="Instagram">
                    </a>
                    <a href="#" class="social-link">
                        <img src="tiktok.png" alt="TikTok">
                    </a>
                </div>
            </div>
            
            <div class="footer-section">
                <h3>Quick Links</h3>
                <ul>
                    <li><a href="index.php">Home</a></li>
                    <li><a href="about.php">About Us</a></li>
                    <li><a href="salons.php">Find Salons</a></li>
                    <li><a href="services.php">Services</a></li>
                    <li><a href="reviews.php">Reviews</a></li>
                    <li><a href="contact.php">Contact</a></li>
                </ul>
            </div>
            
            <div class="footer-section">
                <h3>For Salons</h3>
                <ul>
                    <li><a href="register.php">Register Your Salon</a></li>
                    <li><a href="signin.php">Salon Login</a></li>
                    <li><a href="owner-dashboard.php">Owner Dashboard</a></li>
                    <li><a href="manage-services.php">Manage Services</a></li>
                </ul>
            </div>
            
            <div class="footer-section">
                <h3>Contact Info</h3>
                <p><strong>Phone:</strong> +63 123 456 7890</p>
                <p><strong>Email:</strong> info@nailglamhub.com</p>
                <p><strong>Address:</strong> Davao City, Philippines</p>
                <p><strong>Hours:</strong> Mon-Sat: 9AM-8PM</p>
            </div>
        </div>
        
        <div class="footer-bottom">
            <p>&copy; 2026 Nail Glam Hub. All rights reserved. | Designed with 💅 in Davao City</p>
        </div>
    </footer>
</body>
</html>
