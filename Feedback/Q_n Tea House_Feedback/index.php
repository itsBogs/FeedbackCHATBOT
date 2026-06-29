<?php
// Enable error display for debugging on remote host (remove in production)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

// Load DB connection
$dbFile = __DIR__ . '/db.php';
if (!file_exists($dbFile)) {
    http_response_code(500);
    echo "<h1>Configuration error</h1><p>Missing <strong>db.php</strong>. Please upload <code>db.php</code> to the site root (same folder as <code>index.php</code>).</p>";
    error_log('Missing db.php at ' . $dbFile);
    exit;
}
require_once $dbFile;

$errors = [];
$show_register_form = false;

// If user clicked the "Create Account" button (opens modal)
if (isset($_GET['register'])) {
    $show_register_form = true;
}

// If user chose to skip registration and leave feedback anonymously
if (isset($_GET['skip'])) {
    $_SESSION['customer_id'] = null;
    header('Location: main.php');
    exit;
}

// Handle registration form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register_submit'])) {
    $fullname = trim($_POST['fullname'] ?? '');
    $age = intval($_POST['age'] ?? 0);
    $gender = $_POST['gender'] ?? '';
    $telephone = trim($_POST['telephone'] ?? '');
    // capture device and IP (device_id comes from hidden input populated by JS or cookie)
    $device_id = trim($_POST['device_id'] ?? $_COOKIE['device_id'] ?? '');
    $ip_address = null;
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        // may contain comma-separated list
        $ip_address = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
    } elseif (!empty($_SERVER['REMOTE_ADDR'])) {
        $ip_address = $_SERVER['REMOTE_ADDR'];
    }

    if ($fullname === '') $errors[] = 'Fullname is required';
    if ($age < 1) $errors[] = 'Valid age is required';
    if (!in_array($gender, ['Male', 'Female', 'Other'])) $errors[] = 'Select a valid gender';
    if ($telephone === '') $errors[] = 'Telephone is required';
    if (strlen($telephone) != 11 || substr($telephone, 0, 2) != '09') {
        $errors[] = 'Telephone number must be 11 digits and start with 09';
    }

    // Check for existing telephone
    if (empty($errors)) {
        $stmt_check = $pdo->prepare('SELECT COUNT(*) FROM customers WHERE telephone = ?');
        $stmt_check->execute([$telephone]);
        if ($stmt_check->fetchColumn() > 0) {
            $errors[] = 'An account with this telephone number already exists.';
            $show_register_form = true;
        }
    }

    // Enforce single account per device/IP if device or ip provided
    if (empty($errors) && ($device_id !== '' || $ip_address !== null)) {
        if ($device_id !== '') {
            $stmt_dev = $pdo->prepare('SELECT COUNT(*) FROM customers WHERE device_id = ?');
            $stmt_dev->execute([$device_id]);
            if ($stmt_dev->fetchColumn() > 0) {
                $errors[] = 'An account for this device already exists.';
                $show_register_form = true;
            }
        }
        if (empty($errors) && $ip_address !== null) {
            $stmt_ip = $pdo->prepare('SELECT COUNT(*) FROM customers WHERE ip_address = ?');
            $stmt_ip->execute([$ip_address]);
            if ($stmt_ip->fetchColumn() > 0) {
                $errors[] = 'An account from this IP address already exists.';
                $show_register_form = true;
            }
        }
    }

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare('INSERT INTO customers (fullname, age, gender, telephone, ip_address, device_id) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$fullname, $age, $gender, $telephone, $ip_address, $device_id]);
            $_SESSION['customer_id'] = $pdo->lastInsertId();
            header('Location: main.php');
            exit;
        } catch (PDOException $e) {
            error_log('Registration error: ' . $e->getMessage());
            $errors[] = 'An error occurred while creating your account. Please try again.';
            $show_register_form = true;
        }
    } else {
        $show_register_form = true;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Q'n Tea House</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600&family=Playfair+Display:wght@700&display=swap" rel="stylesheet" />
    
    <style>
        :root {
            --primary: #d4a373;      /* Milk Tea Color */
            --primary-dark: #a93226; /* Accent Red */
            --secondary: #2c3e50;    /* Dark Text */
            --light: #fefae0;        /* Cream Background */
            --white: #ffffff;
            --shadow-soft: 0 10px 30px rgba(0,0,0,0.05);
            --shadow-hover: 0 15px 35px rgba(212, 163, 115, 0.2);
            --radius-pill: 50px;     /* Fully rounded buttons */
            --radius-card: 24px;     /* Soft card corners */
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            background-color: var(--light);
            font-family: 'Inter', sans-serif;
            color: var(--secondary);
            overflow-x: hidden;
            line-height: 1.6;
        }

        /* Default page zoom ~90% for a slightly compact view */
        html { zoom: 0.9; }
        /* Firefox fallback: use transform + adjust body width */
        @-moz-document url-prefix() {
            html { transform: scale(0.9); transform-origin: 0 0; }
            body { width: calc(100% / 0.9); }
        }

        /* --- Glass Header --- */
        .header {
            padding: 15px 5%;
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(12px);
            position: sticky;
            top: 0;
            z-index: 100;
            border-bottom: 1px solid rgba(0,0,0,0.05);
        }

        .header_content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            max-width: 1200px;
            margin: 0 auto;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            color: var(--secondary);
            font-weight: 700;
            font-size: 1.1rem;
        }
        .logo-icon { height: 45px; width: auto; }
        
        .menu-button { background: transparent; border: none; cursor: pointer; }
        .menu-icon { height: 24px; }

        /* --- Hero Section --- */
        .content {
            padding: 40px 5%;
            max-width: 1200px;
            margin: 0 auto;
            min-height: 85vh;
            display: flex;
            align-items: center;
        }

        .main_section {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 60px;
            width: 100%;
        }

        .content_left { flex: 1; z-index: 2; }
        .content_right { flex: 1; position: relative; display: flex; justify-content: center; }

        .section_label {
            display: inline-block;
            background: rgba(169, 50, 38, 0.1);
            color: var(--primary-dark);
            font-weight: 700;
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            padding: 8px 16px;
            border-radius: 30px;
            margin-bottom: 20px;
        }

        .section_title {
            font-family: 'Playfair Display', serif;
            font-size: 3.5rem;
            line-height: 1.1;
            margin-bottom: 20px;
            color: var(--secondary);
        }

        .highlight-text {
            color: var(--primary-dark);
            position: relative;
            display: inline-block;
        }
        
        .highlight-text::after {
            content: '';
            position: absolute;
            bottom: 5px; left: 0; width: 100%; height: 12px;
            background: rgba(212, 163, 115, 0.4);
            z-index: -1;
            border-radius: 4px;
        }

        .section_description {
            font-size: 1.15rem;
            color: #555;
            margin-bottom: 40px;
            max-width: 480px;
        }

        /* --- Buttons --- */
        .button-group {
            display: flex;
            flex-direction: column;
            gap: 15px;
            max-width: 450px;
        }
        .top-buttons { display: flex; gap: 15px; }

        .button-group button {
            padding: 16px 28px;
            border: none;
            border-radius: var(--radius-pill);
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background-color: var(--secondary);
            color: white;
            flex: 1;
            box-shadow: 0 4px 15px rgba(44, 62, 80, 0.2);
        }
        .btn-primary:hover {
            transform: translateY(-3px);
            background-color: #1a252f;
        }

        .btn-outline {
            background: transparent;
            border: 2px solid var(--secondary) !important;
            color: var(--secondary);
            width: 100%;
        }
        .btn-outline:hover {
            background: var(--secondary);
            color: white;
        }

        /* --- Image Animation --- */
        .image-container { position: relative; }
        .blob-bg {
            position: absolute; top: 50%; left: 50%;
            transform: translate(-50%, -50%);
            width: 110%; height: 110%;
            background: #e8dcc8;
            border-radius: 40% 60% 70% 30% / 40% 50% 60% 50%;
            z-index: -1;
            animation: blob-bounce 8s infinite alternate ease-in-out;
        }
        .section-Image {
            max-width: 400px; width: 100%;
            border-radius: 30px;
            box-shadow: var(--shadow-soft);
            animation: float 6s ease-in-out infinite;
            border: 8px solid white;
        }

        @keyframes float { 0% { transform: translateY(0px); } 50% { transform: translateY(-20px); } 100% { transform: translateY(0px); } }
        @keyframes blob-bounce { 0% { border-radius: 40% 60% 70% 30% / 40% 50% 60% 50%; } 100% { border-radius: 60% 40% 30% 70% / 60% 30% 70% 40%; } }

        /* --- FEATURES SECTION (The "Below Part") --- */
        .feature-container {
            padding: 100px 5%;
            background: var(--white);
            border-radius: 40px 40px 0 0; /* Rounded top for modern look */
            margin-top: -40px; /* Slight overlap with hero */
            position: relative;
            z-index: 5;
        }

        .main-info { text-align: center; margin-bottom: 60px; }
        .main-title {
            font-family: 'Playfair Display', serif;
            font-size: 2.5rem;
            margin-bottom: 15px;
            color: var(--secondary);
        }
        .main-description { max-width: 600px; margin: 0 auto; color: #666; }

        .feature-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 30px;
            max-width: 1200px;
            margin: 0 auto;
        }

        .feature-card {
            background: var(--light);
            padding: 40px 30px;
            border-radius: var(--radius-card);
            text-align: center;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .feature-card:hover {
            transform: translateY(-10px);
            box-shadow: var(--shadow-hover);
            background: white;
        }

        .feature-svg { height: 60px; margin-bottom: 20px; object-fit: contain; }
        .feature-title { font-size: 1.25rem; font-weight: 700; margin-bottom: 15px; color: var(--secondary); }
        .feature-description { font-size: 0.95rem; color: #666; line-height: 1.6; }

        /* --- FOOTER --- */
        .footer-container {
            background-color: var(--secondary);
            color: white;
            padding: 80px 5% 30px;
        }

        .footer-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 40px;
            max-width: 1200px;
            margin: 0 auto;
        }

        .footer-grid-heading {
            font-family: 'Playfair Display', serif;
            font-size: 1.2rem;
            margin-bottom: 25px;
            color: var(--primary);
        }

        .footer-links-list { list-style: none; }
        .footer-link {
            color: #ccc; text-decoration: none; display: block; margin-bottom: 12px; transition: color 0.2s;
        }
        .footer-link:hover { color: white; transform: translateX(5px); display: inline-block; }

        .footer-copyright {
            text-align: center; margin-top: 60px;
            border-top: 1px solid rgba(255,255,255,0.1);
            padding-top: 20px; font-size: 0.85rem; color: #888;
        }

        /* --- REGISTER MODAL --- */
        .register-backdrop {
            display: none;
            position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(44, 62, 80, 0.6);
            backdrop-filter: blur(5px);
            z-index: 1000;
            justify-content: center; align-items: center;
            padding: 20px;
        }
        .register-backdrop.show { display: flex; }

        .register-form {
            background: white;
            padding: 40px;
            border-radius: var(--radius-card);
            width: 100%; max-width: 450px;
            box-shadow: 0 20px 50px rgba(0,0,0,0.2);
            animation: slideUp 0.3s ease;
        }
        @keyframes slideUp { from { transform: translateY(50px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }

        .register-form h1 {
            color: var(--secondary); margin-bottom: 25px; text-align: center; font-family: 'Playfair Display', serif;
        }
        .register-form input, .register-form select {
            width: 100%; padding: 14px; margin-bottom: 15px;
            border: 1px solid #ddd; border-radius: 12px; font-size: 1rem; background: #fafafa;
        }
        .register-form button[type="submit"] {
            width: 100%; padding: 14px; background: var(--primary-dark);
            color: white; border: none; border-radius: 12px; font-size: 1rem; cursor: pointer;
        }
        .register-form-bottom-links { text-align: center; margin-top: 20px; }
        .register-form-bottom-links a { color: var(--primary-dark); text-decoration: none; font-weight: 600; }
        
        /* Chatbot & Blockchain widget styles */
        .chat-toggle {
            position: fixed;
            right: 24px;
            bottom: 24px;
            width: 64px;
            height: 64px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            cursor: pointer;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            z-index: 1100;
        }
        .chat-toggle:hover { transform: translateY(-4px); }

        .chat-box {
            position: fixed;
            right: 24px;
            bottom: 100px;
            width: 340px;
            max-width: 92vw;
            height: 480px;
            border-radius: 16px;
            background: var(--white);
            box-shadow: 0 20px 50px rgba(0,0,0,0.2);
            overflow: hidden;
            display: none;
            flex-direction: column;
            z-index: 1100;
        }
        .chat-header { background: linear-gradient(90deg,var(--primary),var(--primary-dark)); color: white; padding: 12px 16px; display:flex; justify-content:space-between; align-items:center; }
        .chat-messages { flex:1; padding:12px; overflow:auto; background:#f6f7f9; }
        .chat-input { display:flex; padding:10px; border-top:1px solid #eee; }
        .chat-input input { flex:1; padding:10px; border-radius:8px; border:1px solid #ddd; margin-right:8px; }
        .chat-input button { padding:10px 14px; border-radius:8px; background:var(--primary-dark); color:white; border:none; cursor:pointer; }

        .blockchain-actions { position: fixed; right: 24px; bottom: 100px; z-index: 1090; display: flex; flex-direction: column; gap: 8px; }
        .blockchain-actions .block-btn { padding: 8px 12px; border-radius: 12px; font-size: 0.95rem; text-decoration: none; color: white; display:inline-block; }
        .blockchain-actions .block-btn.dashboard { background: linear-gradient(135deg, var(--primary), var(--primary-dark)); }
        .blockchain-actions .block-btn.verify { background: transparent; border: 2px solid var(--secondary); color: var(--secondary); }

        /* Mobile Tweaks */
        @media (max-width: 900px) {
            .main_section { flex-direction: column-reverse; text-align: center; padding-top: 20px; }
            .content_right { margin-bottom: 40px; }
            .section_title { font-size: 2.5rem; }
            .button-group { width: 100%; }
            .feature-container { margin-top: 0; border-radius: 0; }
        }
    </style>
    
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const registerBackdrop = document.querySelector('.register-backdrop');
            const closeBtn = document.querySelector('.close-modal-btn');

            function toggleModal(show) {
                registerBackdrop.style.display = show ? 'flex' : 'none';
            }

            // PHP logic controls this via inline style, but this helps closes it
            if (registerBackdrop) {
                registerBackdrop.addEventListener('click', (e) => {
                    if (e.target === registerBackdrop) toggleModal(false);
                });
            }
            if(closeBtn) {
                closeBtn.addEventListener('click', () => toggleModal(false));
            }
        });
    </script>
</head>
<body>

    <div class="header">
        <header class="header_content">
            <a href="#logo" class="logo">
                <img src="mainlogo.png" alt="logo" class="logo-icon" />
                <span class="logo-text">Q'n Tea House</span>
            </a>
            
               
            </button>
        </header>
    </div>
    <!-- removed misplaced chatbot/blockchain block; widget will be injected at end of body to avoid overlap -->

    <div class="content">
        <section class="main_section">
            <div class="content_left">
                <span class="section_label">Very proud to introduce</span>
                
                <h1 class="section_title">
                    Brewed for You: <br> 
                    <span class="highlight-text">Help Us Make</span> <br> 
                    Every Sip Perfect
                </h1>
                
                <p class="section_description">
                    At Q’n Tea House, your taste matters. Share your feedback and let us know how we can make your milk tea experience even more enjoyable.
                </p>

                <div class="button-group">
                    <div class="top-buttons">
                        <button class="btn-primary" onclick="window.location.href='login.php'">Login</button>
                        <button class="btn-primary" onclick="window.location.href='?register=1'" style="background-color: var(--primary-dark);">Create Account</button>
                    </div>
                    <button class="btn-outline" onclick="window.location.href='?skip=1'">Leave Feedback Without Account</button>
                </div>
            </div>

            <div class="content_right">
                <div class="image-container">
                    <div class="blob-bg"></div>
                    <img src="main.jpg" alt="Q'n Tea House Milk Tea" class="section-Image" onerror="this.style.display='none'" />
                </div>
            </div>
        </section>
    </div>

    <div class="feature-container">
        <div class="feature-content">
            <div class="main-info">
                <h2 class="main-title">Our Competitive Advantage</h2>
                <p class="main-description">
                    Gather around our table for hearty meals and warm smiles! At our family cafeteria, every dish is made with love.
                </p>
            </div>

            <div class="feature-grid">
                <div class="feature-card">
                    <img src="Innovation_in_Logo_Design__Future-Ready-removebg-preview.png" alt="" class="feature-svg" />
                    <div class="feature-title">Personalized</div>
                    <div class="feature-description">
                        Customizable food items to enhance enjoyment, cater to dietary needs, and reflect individual tastes.
                    </div>
                </div>
                <div class="feature-card">
                    <img src="Premium_Vector___Costs_reduction__costs_cut__costs_optimization_business_concept-removebg-preview.png" alt="" class="feature-svg" />
                    <div class="feature-title">Affordable</div>
                    <div class="feature-description">
                        Nutritious meals accessible to everyone, promoting family dining without breaking the bank.
                    </div>
                </div>
                <div class="feature-card">
                    <img src="Premium_Vector___Chef_logo_design_vector_template_restaurant_logo_silhouette_chef_vector_cooking_logo-removebg-preview.png" alt="" class="feature-svg" />
                    <div class="feature-title">Experienced Chef</div>
                    <div class="feature-description">
                        Our chefs craft delicious, home-style meals with passion, expertise, and love.
                    </div>
                </div>
                <div class="feature-card">
                    <img src="Premium_Quality_Label__Quality__Label__Premium_PNG_and_Vector_with_Transparent_Background_for_Free_Download-removebg-preview.png" alt="" class="feature-svg" />
                    <div class="feature-title">Quality</div>
                    <div class="feature-description">
                        We take pride in serving high-quality, fresh ingredients in every single dish we serve.
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="register-backdrop <?php echo $show_register_form ? 'show' : ''; ?>">
        <section class="register-form">
            <h1>Create Account</h1>
            
            <?php if (!empty($errors)): ?>
                <div style="background:#ffebee; color:#c62828; padding:10px; border-radius:8px; margin-bottom:15px;">
                    <ul><?php foreach ($errors as $error): ?><li><?php echo htmlspecialchars($error); ?></li><?php endforeach; ?></ul>
                </div>
            <?php endif; ?>

            <form method="post" action="index.php?register=1">
                <input type="text" name="fullname" placeholder="Full Name" required value="<?php echo htmlspecialchars($_POST['fullname'] ?? ''); ?>">
                <input type="number" name="age" placeholder="Age" min="1" required value="<?php echo htmlspecialchars($_POST['age'] ?? ''); ?>">
                <select name="gender" required>
                    <option value="">Select Gender</option>
                    <option value="Male">Male</option>
                    <option value="Female">Female</option>
                    <option value="Other">Other</option>
                </select>
                <input type="tel" name="telephone" placeholder="Telephone (09xxxxxxxxx)" required value="<?php echo htmlspecialchars($_POST['telephone'] ?? ''); ?>">
                <input type="hidden" name="device_id" value="">
                <button type="submit" name="register_submit">Sign Up</button>
            </form>
            
            <div class="register-form-bottom-links">
                <p>Already have an account? <a href="login.php">Sign in</a></p>
                <button type="button" class="close-modal-btn" style="background:none; border:none; text-decoration:underline; cursor:pointer; color:#777; margin-top:10px;">Close</button>
            </div>
        </section>
    </div>

    <div class="footer-container">
        <div class="footer-grid">
            <div class="footer-col">
                <h3 class="footer-grid-heading">Explore</h3>
                <ul class="footer-links-list">
                    <li><a href="#" class="footer-link">Home</a></li>
                    <li><a href="#" class="footer-link">Menu</a></li>
                    <li><a href="#" class="footer-link">Pricing</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h3 class="footer-grid-heading">Visit</h3>
                <ul class="footer-links-list">
                    <li><a href="#" class="footer-link">Our Locations</a></li>
                    <li><a href="#" class="footer-link">Catering Services</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h3 class="footer-grid-heading">Support</h3>
                <ul class="footer-links-list">
                    <li><a href="#" class="footer-link">FAQ</a></li>
                    <li><a href="#" class="footer-link">Privacy Policy</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h3 class="footer-grid-heading">Connect</h3>
                <ul class="footer-links-list">
                    <li><a href="#" class="footer-link">Newsletter</a></li>
                    <li><a href="#" class="footer-link">Social Media</a></li>
                </ul>
            </div>
        </div>
        <p class="footer-copyright">&copy; 2025 Q'n Tea House. All rights reserved.</p>
    </div>

    <!-- Chatbot widget (blockchain actions moved to admin panel) -->

    <div class="chat-box" id="chatBox" aria-hidden="true">
        <div class="chat-header">
            <div>Chat with Q'n Tea</div>
            <button id="closeChat" aria-label="Close chat" style="background:none;border:none;color:white;font-size:20px;cursor:pointer">&times;</button>
        </div>
        <div class="chat-messages" id="chatMessages">
            <div style="text-align:center;color:#777;padding-top:20px;">Welcome! Ask us about our menu or leave feedback.</div>
        </div>
        <div class="chat-input">
            <input id="chatInput" type="text" placeholder="Type your message..." aria-label="Chat message">
            <button id="sendChat">Send</button>
        </div>
    </div>
    <button class="chat-toggle" id="chatToggle" aria-label="Open chat">💬</button>

    <script src="chatbot.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const chatToggle = document.getElementById('chatToggle');
            const chatBox = document.getElementById('chatBox');
            const closeChat = document.ge
            tElementById('closeChat');
            const sendChat = document.getElementById('sendChat');
            const chatInput = document.getElementById('chatInput');
            const chatMessages = document.getElementById('chatMessages');

            const blockchainActions = document.querySelector('.blockchain-actions');
            function openChat() { 
                chatBox.style.display = 'flex'; 
                chatBox.setAttribute('aria-hidden', 'false'); 
                if (blockchainActions) blockchainActions.style.display = 'none';
            }
            function closeChatBox() { 
                chatBox.style.display = 'none'; 
                chatBox.setAttribute('aria-hidden', 'true'); 
                if (blockchainActions) blockchainActions.style.display = 'flex';
            }

            if (chatToggle) chatToggle.addEventListener('click', () => {
                // If the external chatbot script created its own UI, delegate to it
                try {
                    if (window.qnTeaChatbot && typeof window.qnTeaChatbot.toggleChat === 'function') {
                        window.qnTeaChatbot.toggleChat();
                        return;
                    }
                    // Some builds expose a DOM toggle button (chatbotToggle)
                    const injectedToggle = document.getElementById('chatbotToggle');
                    if (injectedToggle) { injectedToggle.click(); return; }
                } catch (e) { console.warn('Delegating to injected chatbot failed', e); }
                // Fallback to the inline chat box implementation
                openChat();
            });
            if (closeChat) closeChat.addEventListener('click', closeChatBox);

            function appendMessage(text, from = 'user', quickReplies = []){
                const wrapper = document.createElement('div');
                wrapper.style.marginBottom = '10px';
                if (from === 'user') {
                    wrapper.innerHTML = `<div style="text-align:right;color:#333;font-size:0.95rem"><strong>You:</strong> ${text}</div>`;
                } else {
                    wrapper.innerHTML = `<div style="text-align:left;color:#222;font-size:0.95rem"><strong>Bot:</strong> ${text}</div>`;
                    if (quickReplies && quickReplies.length > 0) {
                        const repliesContainer = document.createElement('div');
                        repliesContainer.style.marginTop = '8px';
                        quickReplies.forEach(r => {
                            const btn = document.createElement('button');
                            btn.textContent = r;
                            btn.style.marginRight = '6px';
                            btn.style.padding = '6px 10px';
                            btn.style.borderRadius = '18px';
                            btn.style.border = '1px solid #ccc';
                            btn.style.background = '#fff';
                            btn.style.cursor = 'pointer';
                            btn.className = 'bot-suggestion';
                            btn.addEventListener('click', () => {
                                chatInput.value = r;
                                sendChat.click();
                            });
                            repliesContainer.appendChild(btn);
                        });
                        wrapper.querySelector('div').appendChild(repliesContainer);
                    }
                }
                chatMessages.appendChild(wrapper);
                chatMessages.scrollTop = chatMessages.scrollHeight;
            }

            if (sendChat) sendChat.addEventListener('click', () => {
                const msg = chatInput.value.trim();
                if (!msg) return;
                appendMessage(msg, 'user');
                chatInput.value = '';
                if (typeof window.chatbotSendMessage === 'function') {
                    window.chatbotSendMessage(msg).then(response => {
                        if (response && typeof response === 'object') {
                            appendMessage(response.text || 'Sorry, no response.', 'bot', response.quickReplies || []);
                        } else {
                            appendMessage(String(response || 'Sorry, no response.'), 'bot');
                        }
                    }).catch(err => {
                        appendMessage('Chat service unavailable.', 'bot');
                        console.error(err);
                    });
                } else {
                    setTimeout(() => appendMessage('Thanks! We received your message. Try the feedback form to submit reviews.', 'bot'), 600);
                }
            });

            if (chatInput) chatInput.addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); sendChat.click(); } });

            // Blockchain verify moved to admin panel; index no longer exposes verify button here.
        });
    </script>

    <script>
        // Ensure a persistent device identifier exists (localStorage) and mirror to cookie
        (function(){
            function ensureDeviceId(){
                try{
                    var id = localStorage.getItem('device_id');
                    if(!id){
                        if(window.crypto && crypto.randomUUID) id = crypto.randomUUID();
                        else id = 'dev-'+Date.now()+'-'+Math.random().toString(36).slice(2,10);
                        localStorage.setItem('device_id', id);
                    }
                    // set cookie for server reads
                    document.cookie = 'device_id=' + encodeURIComponent(id) + '; path=/; max-age=' + (60*60*24*365);
                    // populate any hidden inputs
                    var inputs = document.querySelectorAll('input[name="device_id"]');
                    for(var i=0;i<inputs.length;i++) inputs[i].value = id;
                }catch(e){ console.error('device id error', e); }
            }
            if(document.readyState === 'loading') document.addEventListener('DOMContentLoaded', ensureDeviceId); else ensureDeviceId();
        })();
    </script>

</body>
</html>