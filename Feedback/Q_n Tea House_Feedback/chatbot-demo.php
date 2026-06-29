<?php
// Enable error display for debugging on remote host (remove in production)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$title = "Q'n Tea House Chatbot Demo";
$chatScript = 'chatbot.js';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($title, ENT_QUOTES); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="<?php echo $chatScript; ?>" defer></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .demo-container {
            max-width: 800px;
            width: 100%;
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
        }

        .demo-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .demo-logo {
            font-size: 60px;
            margin-bottom: 10px;
        }

        .demo-title {
            font-size: 32px;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 10px;
        }

        .demo-subtitle {
            font-size: 16px;
            color: #7f8c8d;
        }

        .demo-section {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 20px;
        }

        .demo-section h2 {
            font-size: 20px;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .demo-section ul {
            list-style: none;
            padding: 0;
        }

        .demo-section li {
            padding: 10px 0;
            color: #555;
            display: flex;
            align-items: flex-start;
            gap: 10px;
        }

        .demo-section li::before {
            content: "✓";
            color: #28a745;
            font-weight: bold;
            font-size: 18px;
            flex-shrink: 0;
        }

        .demo-features {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 20px;
        }

        .demo-feature-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }

        .demo-feature-card .icon {
            font-size: 30px;
            margin-bottom: 10px;
        }

        .demo-feature-card h3 {
            font-size: 14px;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 5px;
        }

        .demo-feature-card p {
            font-size: 12px;
            color: #7f8c8d;
        }

        .demo-cta {
            background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
            color: white;
            padding: 20px;
            border-radius: 12px;
            text-align: center;
        }

        .demo-cta h2 {
            font-size: 24px;
            margin-bottom: 10px;
        }

        .demo-cta p {
            font-size: 14px;
            opacity: 0.9;
            margin-bottom: 15px;
        }

        .demo-cta-arrow {
            font-size: 40px;
            animation: bounce 2s infinite;
        }

        @keyframes bounce {
            0%, 20%, 50%, 80%, 100% {
                transform: translateY(0);
            }
            40% {
                transform: translateY(-10px);
            }
            60% {
                transform: translateY(-5px);
            }
        }

        .demo-examples {
            background: #fff;
            border-left: 4px solid #007bff;
            padding: 15px 20px;
            margin-top: 15px;
            border-radius: 4px;
        }

        .demo-examples h3 {
            font-size: 14px;
            font-weight: 600;
            color: #007bff;
            margin-bottom: 10px;
        }

        .demo-examples ul {
            list-style: none;
            padding: 0;
        }

        .demo-examples li {
            padding: 5px 0;
            color: #666;
            font-size: 13px;
        }

        .demo-examples li::before {
            content: "💬";
            margin-right: 8px;
        }

        .demo-badge {
            display: inline-block;
            background: #28a745;
            color: white;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            margin-left: 10px;
        }

        @media (max-width: 600px) {
            .demo-container {
                padding: 25px;
            }

            .demo-title {
                font-size: 24px;
            }

            .demo-features {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="demo-container">
        <div class="demo-header">
            <div class="demo-logo">🧋</div>
            <h1 class="demo-title">Q'n Tea House AI Chatbot</h1>
            <p class="demo-subtitle">Your intelligent assistant for the feedback system</p>
        </div>

        <div class="demo-section">
            <h2>
                <span>🎯</span>
                What Can the Chatbot Help With?
            </h2>
            <ul>
                <li>Creating and managing accounts</li>
                <li>Logging in and password assistance</li>
                <li>Step-by-step feedback submission guide</li>
                <li>Understanding feedback codes</li>
                <li>Product information and menu</li>
                <li>System navigation assistance</li>
                <li>General Q'n Tea House information</li>
            </ul>
        </div>

        <div class="demo-section">
            <h2>
                <span>✨</span>
                Key Features
                <span class="demo-badge">NEW</span>
            </h2>
            <div class="demo-features">
                <div class="demo-feature-card">
                    <div class="icon">🤖</div>
                    <h3>Smart AI</h3>
                    <p>Understands natural language</p>
                </div>
                <div class="demo-feature-card">
                    <div class="icon">⚡</div>
                    <h3>Instant Help</h3>
                    <p>Get answers immediately</p>
                </div>
                <div class="demo-feature-card">
                    <div class="icon">🎨</div>
                    <h3>Beautiful UI</h3>
                    <p>Modern & responsive design</p>
                </div>
                <div class="demo-feature-card">
                    <div class="icon">📱</div>
                    <h3>Mobile Ready</h3>
                    <p>Works on all devices</p>
                </div>
            </div>
        </div>

        <div class="demo-section">
            <h2>
                <span>💡</span>
                Try These Questions
            </h2>
            <div class="demo-examples">
                <h3>Account Questions:</h3>
                <ul>
                    <li>"How do I create an account?"</li>
                    <li>"I forgot my password"</li>
                    <li>"Can I leave feedback without an account?"</li>
                </ul>
            </div>
            <div class="demo-examples">
                <h3>Feedback Questions:</h3>
                <ul>
                    <li>"How do I leave feedback?"</li>
                    <li>"What are the feedback codes?"</li>
                    <li>"How does the rating system work?"</li>
                </ul>
            </div>
            <div class="demo-examples">
                <h3>General Questions:</h3>
                <ul>
                    <li>"Tell me about Q'n Tea House"</li>
                    <li>"What products can I review?"</li>
                    <li>"Where am I on the site?"</li>
                </ul>
            </div>
        </div>

        <div class="demo-cta">
            <h2>Ready to Chat?</h2>
            <p>Click the blue chat button in the bottom-right corner to start! ↓</p>
            <div class="demo-cta-arrow">👇</div>
        </div>
    </div>

    <script>
        // Add some demo-specific logging
        console.log('%c🧋 Q\'n Tea House Chatbot Demo', 'color: #007bff; font-size: 20px; font-weight: bold;');
        console.log('%cChatbot is ready! Click the button in the bottom-right corner.', 'color: #28a745; font-size: 14px;');
        
        // Wait for chatbot to load
        window.addEventListener('load', () => {
            setTimeout(() => {
                if (typeof qnTeaChatbot !== 'undefined') {
                    console.log('%c✓ Chatbot loaded successfully!', 'color: #28a745; font-weight: bold;');
                } else {
                    console.error('Chatbot failed to load. Check if chatbot.js is in the correct location.');
                }
            }, 1000);
        });
    </script>
</body>
</html>
