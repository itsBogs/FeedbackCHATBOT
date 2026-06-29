<?php
session_start();
require 'db.php'; // Ensure this file exists and connects to your DB

// Admin plaintext (only used to generate a hash for verification)
// In production, store a hashed password in a secure location.
define('ADMIN_PLAIN_PASSWORD', 'admin123');

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname = trim($_POST['fullname'] ?? '');
    $telephone = trim($_POST['telephone'] ?? '');

    if ($fullname === '') $errors[] = 'Fullname is required.';
    if ($telephone === '') $errors[] = 'Telephone (password) is required.';

    if (empty($errors)) {
       // Check for admin login first (fullname 'admin') using a hashed password verify
       if (strtolower($fullname) === 'admin') {
         // Generate a hash from the admin plain password and verify the submitted password
         $adminHash = password_hash(ADMIN_PLAIN_PASSWORD, PASSWORD_DEFAULT);
         if (password_verify($telephone, $adminHash)) {
           // Mark admin session and redirect to admin panel
           $_SESSION['admin_logged_in'] = true;
           header('Location: admin.php');
           exit;
         } else {
           $errors[] = 'Invalid admin credentials.';
         }
       } else {
         // Regular customer login
         $stmt = $pdo->prepare('SELECT customer_id FROM customers WHERE fullname = ? AND telephone = ? LIMIT 1');
         $stmt->execute([$fullname, $telephone]);
         $user = $stmt->fetch();

         if ($user) {
           $_SESSION['customer_id'] = $user['customer_id'];
           header('Location: main.php');
           exit;
         } else {
           $errors[] = 'Invalid fullname or telephone number.';
         }
       }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Login - Q'n Tea House</title>
  
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">

  <style>
    /* --- Shared Theme Variables --- */
    :root {
        --primary: #d4a373;      /* Milk Tea Color */
        --primary-dark: #a93226; /* Accent Red */
        --secondary: #2c3e50;    /* Dark Text */
        --light: #fefae0;        /* Cream Background */
        --white: #ffffff;
        --glass-bg: rgba(255, 255, 255, 0.85);
        --glass-border: rgba(255, 255, 255, 0.4);
        --shadow-strong: 0 20px 40px rgba(0,0,0,0.2);
        --radius-card: 24px;
        --radius-pill: 50px;
        --error-bg: #ffebee;
        --error-text: #c62828;
    }

    * { margin: 0; padding: 0; box-sizing: border-box; }

    body {
        margin: 0;
        min-height: 100vh;
        font-family: 'Inter', sans-serif;
        color: var(--secondary);
        
        /* Background Image Logic */
        background-image: url('main1.jpg'); 
        background-size: cover;
        background-position: center;
        background-attachment: fixed;
        background-color: var(--secondary); /* Fallback */
        
        display: flex;
        justify-content: center;
        align-items: center;
        padding: 20px;
    }

    /* Dark Overlay to make text readable on top of image */
    body::before {
        content: '';
        position: absolute;
        top: 0; left: 0; width: 100%; height: 100%;
        background: rgba(0, 0, 0, 0.4); /* Dark overlay */
        backdrop-filter: blur(3px); /* Subtle blur of background image */
        z-index: -1;
    }

    /* --- Glass Card Container --- */
    .container {
        width: 100%;
        max-width: 420px;
        background: var(--glass-bg);
        backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px);
        border: 1px solid var(--glass-border);
        border-radius: var(--radius-card);
        padding: 50px 40px;
        box-shadow: var(--shadow-strong);
        animation: slideUp 0.6s cubic-bezier(0.16, 1, 0.3, 1);
    }

    @keyframes slideUp {
        from { transform: translateY(40px); opacity: 0; }
        to { transform: translateY(0); opacity: 1; }
    }

    /* --- Typography --- */
    h1 {
        font-family: 'Playfair Display', serif;
        text-align: center;
        font-weight: 700;
        font-size: 2.8rem;
        color: var(--secondary);
        margin-bottom: 30px;
        letter-spacing: -0.5px;
    }

    label {
        display: block;
        margin-bottom: 8px;
        font-weight: 600;
        font-size: 0.95rem;
        color: var(--secondary);
        margin-left: 5px;
    }

    /* --- Inputs --- */
    input[type="text"],
    input[type="password"] {
        width: 100%;
        padding: 16px 20px;
        margin-bottom: 20px;
        border-radius: 12px;
        border: 2px solid transparent;
        background: rgba(255, 255, 255, 0.9);
        color: var(--secondary);
        font-size: 1rem;
        transition: all 0.3s ease;
        font-family: 'Inter', sans-serif;
        box-shadow: inset 0 2px 4px rgba(0,0,0,0.05);
    }

    input[type="text"]:focus,
    input[type="password"]:focus {
        outline: none;
        border-color: var(--primary);
        background: #fff;
        box-shadow: 0 0 0 4px rgba(212, 163, 115, 0.2);
    }

    /* --- Buttons --- */
    button[type="submit"] {
        width: 100%;
        padding: 16px;
        margin-top: 10px;
        background-color: var(--primary-dark); /* Red Accent */
        color: white;
        font-weight: 600;
        font-size: 1.1rem;
        border: none;
        border-radius: var(--radius-pill);
        cursor: pointer;
        transition: all 0.3s ease;
        box-shadow: 0 4px 15px rgba(169, 50, 38, 0.3);
        letter-spacing: 0.5px;
    }

    button[type="submit"]:hover {
        background-color: #922b21;
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(169, 50, 38, 0.4);
    }

    .back-btn {
        width: 100%;
        margin-top: 15px;
        background: transparent;
        color: #666;
        border: none;
        cursor: pointer;
        font-size: 0.9rem;
        text-decoration: underline;
        transition: color 0.2s;
    }
    
    .back-btn:hover { color: var(--secondary); }

    /* --- Alerts --- */
    .errors {
        background-color: var(--error-bg);
        color: var(--error-text);
        padding: 15px;
        border-radius: 12px;
        margin-bottom: 25px;
        font-size: 0.95rem;
        border: 1px solid rgba(198, 40, 40, 0.1);
    }
    .errors ul { list-style: none; text-align: center; }
    
  </style>
</head>
<body>

  <div class="container">
    <h1>Login</h1>

    <?php if ($errors): ?>
      <div class="errors">
        <ul>
          <?php foreach ($errors as $err): ?>
            <li><?=htmlspecialchars($err)?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <form method="post" novalidate>
      <div>
          <label for="fullname">Full Name</label>
          <input type="text" id="fullname" name="fullname" required placeholder="Enter your full name" value="<?=htmlspecialchars($_POST['fullname'] ?? '')?>" />
      </div>

      <div>
          <label for="telephone">Telephone</label>
          <input type="password" id="telephone" name="telephone" required placeholder="Enter your number" />
      </div>

      <button type="submit">Sign In</button>
    </form>

    <button class="back-btn" onclick="window.location.href='index.php'">Return to Home</button>
  </div>

</body>
</html>