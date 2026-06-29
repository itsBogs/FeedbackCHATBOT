<?php
session_start();
require 'db.php'; // Assuming db.php handles PDO connection and error handling

// Ensure error reporting for debugging
// $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

if (!array_key_exists('customer_id', $_SESSION)) {
    // If session variable is not even set, redirect
    header('Location: index.php');
    exit;
}

// Get customer_id from session.
$customer_id = $_SESSION['customer_id'];
// guest device identifier
$device_id = $_COOKIE['device_id'] ?? '';
// client IP
$ip_address = null;
if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
    $ip_address = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
} elseif (!empty($_SERVER['REMOTE_ADDR'])) {
    $ip_address = $_SERVER['REMOTE_ADDR'];
}

// Define the valid feedback codes
$valid_feedback_codes = ['qnteahouse', 'qnteafeedback']; 

// Fetch all flavors from the database
$stmt = $pdo->query("SELECT category, flavor_name, flavor_id, image_path FROM flavors ORDER BY category, flavor_name");
$flavors_by_category = []; 
$all_flavors_by_id = []; 

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $flavors_by_category[$row['category']][] = [
        'flavor_name' => $row['flavor_name'],
        'id' => $row['flavor_id'],
        'image_path' => $row['image_path']
    ];
    $all_flavors_by_id[$row['flavor_id']] = [
        'flavor_name' => $row['flavor_name'],
        'category' => $row['category'],
        'image_path' => $row['image_path']
    ];
}

$errors = [];
$success_message = '';
$selected_flavors_for_feedback = $_SESSION['selected_flavors_for_feedback'] ?? []; 
$feedback_code_entered = $_SESSION['feedback_code_entered'] ?? false; 

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // --- Process the checklist for selected flavors ---
    if (isset($_POST['selected_product_ids']) && !isset($_POST['feedback_submission']) && !isset($_POST['validate_code'])) {
        $selected_flavors_for_feedback = array_map('intval', $_POST['selected_product_ids']);
        $_SESSION['selected_flavors_for_feedback'] = $selected_flavors_for_feedback; 

        if (empty($selected_flavors_for_feedback)) {
            $errors[] = "Please select at least one product to provide feedback for.";
            unset($_SESSION['selected_flavors_for_feedback']); 
        }
    }

    // --- Process feedback code validation ---
    if (isset($_POST['validate_code'])) {
        $entered_code = trim($_POST['feedback_code'] ?? '');
        if (in_array(strtolower($entered_code), $valid_feedback_codes)) {
            $_SESSION['feedback_code_entered'] = true;
            $feedback_code_entered = true;
        } else {
            $errors[] = "Invalid feedback code. Please try again.";
            $_SESSION['feedback_code_entered'] = false; 
            $feedback_code_entered = false;
        }
    }

    // --- Process feedback submission ---
    if (isset($_POST['feedback_submission'])) {
        if (!$feedback_code_entered) {
            $errors[] = "Please enter and validate the feedback code first.";
        } elseif (empty($_SESSION['selected_flavors_for_feedback'])) {
            $errors[] = "No products were selected for feedback. Please go back and select some.";
        } else {
            $feedbacks_to_insert = [];
            $has_feedback = false; 

            foreach ($_SESSION['selected_flavors_for_feedback'] as $flavor_id) {
                $flavor_type = $_POST['flavor_type_' . $flavor_id] ?? ''; 
                $rating = intval($_POST['rating_' . $flavor_id] ?? 0);
                $comment = trim($_POST['comment_' . $flavor_id] ?? '');

                if ($flavor_type !== '' || $rating !== 0 || $comment !== '') {
                    $has_feedback = true;

                    if ($rating < 1 || $rating > 5) {
                        $errors[] = "Please provide a star rating between 1 and 5 for " . htmlspecialchars($all_flavors_by_id[$flavor_id]['flavor_name']) . ".";
                    }

                    // Duplicate check for guests
                    if (empty($errors) && $customer_id === null) {
                        try {
                            $dupStmt = $pdo->prepare('SELECT COUNT(*) FROM feedback WHERE flavor_id = ? AND (device_id = ? OR ip_address = ?)');
                            $dupStmt->execute([$flavor_id, $device_id, $ip_address]);
                            if ($dupStmt->fetchColumn() > 0) {
                                $errors[] = 'As a guest you may only rate "' . htmlspecialchars($all_flavors_by_id[$flavor_id]['flavor_name']) . '" once.';
                                continue;
                            }
                        } catch (Exception $e) {
                            error_log('Duplicate check error: ' . $e->getMessage());
                        }
                    }

                    if (empty($errors)) {
                        $feedbacks_to_insert[] = [
                            'flavor_id' => $flavor_id,
                            'rating' => $rating,
                            'comment' => $comment,
                        ];
                    }
                }
            } 

            if (empty($errors)) {
                if (!$has_feedback) {
                    $errors[] = 'Please provide feedback for at least one selected product.';
                } else {
                    // --- DATABASE INSERTION (No Blockchain) ---
                    try {
                        if (!isset($pdo) || !$pdo) {
                            throw new Exception('Database connection not available.');
                        }

                        $pdo->beginTransaction();

                        // Prepare the INSERT statement
                        $insertStmt = $pdo->prepare("INSERT INTO feedback (customer_id, flavor_id, rating, comment, device_id, ip_address, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");

                        foreach ($feedbacks_to_insert as $fb) {
                            $insertStmt->execute([
                                $customer_id,
                                $fb['flavor_id'],
                                $fb['rating'],
                                $fb['comment'],
                                (string)$device_id,
                                $ip_address
                            ]);
                        }
                        
                        $pdo->commit();
                        $success_message = "Thank you! Your feedback has been submitted successfully.";

                        // Clear session data
                        unset($_SESSION['selected_flavors_for_feedback']); 
                        unset($_SESSION['feedback_code_entered']); 

                    } catch (Exception $e) {
                        if (isset($pdo) && $pdo->inTransaction()) {
                            $pdo->rollBack();
                        }
                        error_log("Feedback submission error: " . $e->getMessage());
                        error_log("Feedback submission trace: " . $e->getTraceAsString());

                        // Friendly message for users; show technical details only to admins
                        if (isset($_SESSION['admin']) && $_SESSION['admin']) {
                            $errors[] = "An error occurred while submitting your feedback: " . $e->getMessage();
                        } else {
                            $errors[] = "An unexpected error occurred while submitting your feedback. Please try again later.";
                        }
                    }
                }
            }
        }
    }

    // --- Process suggestions ---
    if (isset($_POST['suggestion_text'])) {
        $suggestion_text = trim($_POST['suggestion_text']);
        if (!empty($suggestion_text)) {
            try {
                $stmt = $pdo->prepare("INSERT INTO suggestions (customer_id, suggestion_text) VALUES (?, ?)");
                $stmt->execute([$customer_id, $suggestion_text]);
                if (empty($success_message)) {
                    $success_message = "Your suggestion has been submitted.";
                } else {
                    $success_message .= " Your suggestion has also been submitted."; 
                }
            } catch (PDOException $e) {
                error_log("Suggestion submission error: " . $e->getMessage()); 
                $errors[] = "An error occurred while submitting your suggestion. Please try again.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Submit Feedback - Q'n Tea House</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <style>
        /* Modern Design Variables matching index.php */
:root {
    --primary: #d4a373;      /* Milk Tea Color */
    --primary-dark: #a93226; /* Accent Red */
    --secondary: #2c3e50;    /* Dark Text */
    --light: #fefae0;        /* Cream Background */
    --white: #ffffff;
    --glass-bg: rgba(255, 255, 255, 0.9);
    --glass-border: rgba(255, 255, 255, 0.4);
    --shadow-soft: 0 10px 30px rgba(0,0,0,0.05);
    --shadow-strong: 0 20px 40px rgba(0,0,0,0.2);
    --radius-card: 24px;
    --radius-pill: 50px;
    --error-bg: #ffebee;
    --error-text: #c62828;
    --success-bg: #e8f5e9;
    --success-text: #2e7d32;
}

* { margin: 0; padding: 0; box-sizing: border-box; }

body {
    margin: 0;
    padding: 0;
    background-image: url('main1.jpg');
    background-size: cover;
    background-position: center;
    background-attachment: fixed;
    background-color: var(--light);
    font-family: 'Inter', sans-serif;
    color: var(--secondary);
    display: flex;
    flex-direction: column;
    justify-content: flex-start;
    align-items: center;
    min-height: 100vh;
    padding: 30px 15px;
    box-sizing: border-box;
    line-height: 1.6;
}

body::before {
    content: '';
    position: fixed;
    top: 0; left: 0;
    width: 100%; height: 100%;
    background: rgba(44, 62, 80, 0.15);
    backdrop-filter: blur(2px);
    z-index: -1;
}

.container {
    width: 100%;
    max-width: 1200px;
    background: var(--glass-bg);
    backdrop-filter: blur(12px);
    -webkit-backdrop-filter: blur(12px);
    border-radius: var(--radius-card);
    padding: 40px;
    box-shadow: var(--shadow-strong);
    border: 1px solid var(--glass-border);
    animation: fadeIn 0.8s ease-out;
    display: flex;
    flex-direction: column;
    gap: 30px;
    box-sizing: border-box;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(30px); }
    to { opacity: 1; transform: translateY(0); }
}


h1, h2, h3 {
    font-family: 'Playfair Display', serif;
    text-align: center;
    font-weight: 700;
    color: var(--secondary);
    letter-spacing: -0.5px;
}

h1 {
    font-size: 2.8rem;
    margin-bottom: 30px;
    text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.1);
}

h2 {
    font-size: 2rem;
    margin-top: 30px;
    margin-bottom: 25px;
    position: relative;
}

h2::after {
    content: '';
    display: block;
    width: 80px;
    height: 3px;
    background: var(--primary);
    margin: 15px auto 0;
    border-radius: 2px;
}

h3.category {
    font-size: 1.6rem;
    margin-bottom: 20px;
    color: var(--primary-dark);
}

label {
    display: block;
    margin-bottom: 10px;
    font-weight: 600;
    font-size: 1rem;
    color: var(--secondary);
}

select, textarea, input[type="text"] {
    width: 100%;
    padding: 16px 20px;
    margin-bottom: 20px;
    border-radius: 12px;
    border: 2px solid transparent;
    background: rgba(255, 255, 255, 0.95);
    color: var(--secondary);
    font-size: 1rem;
    font-family: 'Inter', sans-serif;
    transition: all 0.3s ease;
    box-sizing: border-box;
    box-shadow: inset 0 2px 4px rgba(0,0,0,0.05);
}

select:focus, textarea:focus, input[type="text"]:focus {
    outline: none;
    border-color: var(--primary);
    background: var(--white);
    box-shadow: 0 0 0 4px rgba(212, 163, 115, 0.2);
}

textarea {
    resize: vertical;
    min-height: 120px;
    line-height: 1.6;
}

/* --- Product Selection Styles --- */
.product-selection-section {
    padding: 35px;
    background: var(--white);
    border-radius: var(--radius-card);
    margin-bottom: 30px;
    box-shadow: var(--shadow-soft);
    border: 1px solid rgba(0,0,0,0.05);
}

.product-checkboxes-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
    gap: 20px;
    margin-top: 30px;
}

.product-checkbox-card {
    display: flex;
    flex-direction: column;
    align-items: center;
    cursor: pointer;
    padding: 20px 15px;
    background-color: var(--light);
    border-radius: var(--radius-card);
    transition: all 0.3s ease;
    box-shadow: 0 4px 10px rgba(0,0,0,0.05);
    border: 2px solid transparent;
    text-align: center;
    position: relative;
}

.product-checkbox-card:hover {
    background-color: var(--white);
    transform: translateY(-5px);
    box-shadow: 0 8px 20px rgba(212, 163, 115, 0.3);
    border-color: var(--primary);
}

.product-checkbox-card img {
    max-width: 120px;
    height: 120px;
    object-fit: cover;
    border-radius: 12px;
    margin-bottom: 15px;
    border: 3px solid var(--primary);
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
}

.product-checkbox-card input[type="checkbox"] {
    position: absolute;
    top: 12px;
    right: 12px;
    width: 26px;
    height: 26px;
    appearance: none;
    border: 2px solid var(--secondary);
    border-radius: 6px;
    background-color: var(--white);
    cursor: pointer;
    transition: all 0.3s ease;
    z-index: 1;
}

.product-checkbox-card input[type="checkbox"]:checked {
    background-color: var(--primary-dark);
    border-color: var(--primary-dark);
    transform: scale(1.1);
}

.product-checkbox-card input[type="checkbox"]:checked::after {
    content: '\2713';
    font-size: 18px;
    color: var(--white);
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    font-weight: bold;
}

.product-checkbox-card .product-name {
    font-size: 1.1rem;
    font-weight: 600;
    color: var(--secondary);
    margin-bottom: 5px;
}

.product-checkbox-card .product-category {
    font-size: 0.9rem;
    color: #666;
    font-style: italic;
}

/* --- End Product Selection Styles --- */

.star-rating {
    font-size: 40px;
    display: flex;
    flex-direction: row-reverse;
    justify-content: center;
    margin-bottom: 30px;
    gap: 10px;
}

.star-rating input[type="radio"] {
    display: none;
}

.star-rating label {
    color: #ddd;
    padding: 0 5px;
    cursor: pointer;
    transition: all 0.3s ease;
    text-shadow: 1px 1px 3px rgba(0,0,0,0.1);
}

.star-rating label:hover {
    transform: scale(1.2);
    color: var(--primary);
}

.star-rating input[type="radio"]:checked ~ label,
.star-rating label:hover,
.star-rating label:hover ~ label {
    color: var(--primary);
}

.star-rating input[type="radio"]:checked + label,
.star-rating input[type="radio"]:checked + label ~ label {
    color: var(--primary);
}

/* General Button Styling */
button {
    width: fit-content;
    padding: 16px 32px;
    margin: 20px auto 10px;
    display: block;
    background-color: var(--primary-dark);
    color: white;
    font-weight: 600;
    font-size: 1rem;
    font-family: 'Inter', sans-serif;
    border: none;
    border-radius: var(--radius-pill);
    cursor: pointer;
    transition: all 0.3s ease;
    box-shadow: 0 4px 15px rgba(169, 50, 38, 0.3);
    letter-spacing: 0.5px;
}

button:hover {
    background-color: #922b21;
    transform: translateY(-3px);
    box-shadow: 0 8px 20px rgba(169, 50, 38, 0.4);
}

.errors, .success {
    margin-bottom: 25px;
    padding: 18px 20px;
    border-radius: 12px;
    font-weight: 600;
    text-align: center;
    animation: slideIn 0.5s ease-out;
    width: 100%;
    box-sizing: border-box;
    line-height: 1.6;
    font-size: 1rem;
}

@keyframes slideIn {
    from { opacity: 0; transform: translateY(-20px); }
    to { opacity: 1; transform: translateY(0); }
}

.errors {
    background-color: var(--error-bg);
    color: var(--error-text);
    border: 1px solid rgba(198, 40, 40, 0.1);
}

.errors ul {
    list-style: none;
    padding: 0;
}

.success {
    background-color: var(--success-bg);
    color: var(--success-text);
    border: 1px solid rgba(46, 125, 50, 0.1);
}

.success-dialogue button {
    width: auto;
    padding: 14px 28px;
    margin-top: 20px;
    font-size: 1rem;
    display: inline-block;
}

.selected-items-display {
    background-color: rgba(212, 163, 115, 0.1);
    padding: 20px;
    border-radius: 12px;
    margin-bottom: 30px;
    text-align: center;
    font-style: italic;
    border: 2px solid var(--primary);
    font-size: 1.05rem;
    color: var(--secondary);
}

.suggestion-box {
    background-color: var(--white);
    padding: 30px;
    border-radius: var(--radius-card);
    margin-top: 30px;
    box-shadow: var(--shadow-soft);
    border: 1px solid rgba(0,0,0,0.05);
}

.feedback-item-container {
    background: var(--white);
    padding: 30px;
    border-radius: var(--radius-card);
    margin-bottom: 30px;
    box-shadow: var(--shadow-soft);
    border: 1px solid rgba(0,0,0,0.05);
}

.flavor-image {
    max-width: 200px;
    height: auto;
    border-radius: 12px;
    margin: 20px auto;
    display: block;
    border: 3px solid var(--primary);
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}

/* Admin Section Styles */
.admin-section {
    margin-top: 50px;
    padding: 35px;
    background: var(--secondary);
    border-radius: var(--radius-card);
    box-shadow: var(--shadow-strong);
    border: 1px solid rgba(255, 255, 255, 0.1);
    color: var(--white);
}

.admin-section h2 {
    color: var(--primary);
    margin-bottom: 25px;
    border-bottom: 2px solid var(--primary);
    padding-bottom: 12px;
    font-size: 2rem;
}

.feedback-code-section {
    background: var(--white);
    padding: 30px;
    border-radius: var(--radius-card);
    box-shadow: var(--shadow-soft);
    text-align: center;
    border: 1px solid rgba(0,0,0,0.05);
}

.add-product-form {
    display: flex;
    flex-direction: column;
    gap: 20px; /* Increased gap */
    margin-bottom: 40px;
}

.add-product-form {
    display: grid;
    gap: 15px;
    margin-bottom: 30px;
}

.add-product-form label {
    color: var(--white);
    font-weight: 500;
}

.add-product-form input[type="text"] {
    background-color: rgba(255, 255, 255, 0.95);
    border: 2px solid transparent;
    color: var(--secondary);
}

.add-product-form input[type="text"]:focus {
    background-color: var(--white);
    border-color: var(--primary);
}

.add-product-form button {
    max-width: 250px;
    margin: 20px auto 0;
}

.product-list {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0;
    margin-top: 25px;
    background-color: rgba(255, 255, 255, 0.05);
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 4px 12px rgba(0,0,0,0.3);
}

.product-list th, .product-list td {
    padding: 15px 20px;
    text-align: left;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    color: var(--white);
    font-size: 0.95rem;
}

.product-list th {
    background-color: rgba(212, 163, 115, 0.2);
    font-weight: bold;
    text-transform: uppercase;
    letter-spacing: 0.8px;
    color: var(--primary);
}

.product-list tr:nth-child(even) {
    background-color: rgba(0,0,0,0.1);
}

.product-list tr:hover {
    background-color: rgba(212, 163, 115, 0.1);
    cursor: pointer;
}

.product-list .delete-btn {
    background-color: #e74c3c;
    color: white;
    padding: 8px 16px;
    border-radius: var(--radius-pill);
    text-decoration: none;
    font-size: 0.85rem;
    transition: all 0.3s ease;
    display: inline-block;
    box-shadow: 0 2px 8px rgba(0,0,0,0.2);
}

.product-list .delete-btn:hover {
    background-color: #c0392b;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.3);
}

/* Responsive Design */
@media (max-width: 768px) {
    h1 { font-size: 2.2rem; }
    h2 { font-size: 1.6rem; }
    .container { padding: 25px 20px; }
    .product-checkboxes-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 15px;
    }
    .star-rating {
        font-size: 32px;
        gap: 6px;
    }
    button {
        padding: 14px 24px;
        font-size: 0.95rem;
    }
}

@media (max-width: 480px) {
    .product-checkboxes-grid {
        grid-template-columns: 1fr;
    }
    h1 { font-size: 1.8rem; }
    .section_title { font-size: 2.5rem; }
}

.admin-btn {
    position: fixed;
    top: 20px;
    right: 20px;
    background: var(--primary-dark);
    color: white;
    padding: 10px 20px;
    border-radius: var(--radius-pill);
    text-decoration: none;
    font-weight: 600;
    box-shadow: 0 4px 12px rgba(169, 50, 38, 0.3);
    transition: all 0.3s ease;
    z-index: 1000;
}

.admin-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(169, 50, 38, 0.4);
}
    </style>

</head>
<body>
    <?php if (isset($_SESSION['admin'])): ?>
        <a href="admin.php" class="admin-btn">Admin Dashboard</a>
    <?php endif; ?>

    <div class="container">
        <h1>Submit Feedback</h1>
        <?php if ($errors): ?>
            <div class="errors">
                <ul>
                    <?php foreach ($errors as $e): ?>
                        <li><?=htmlspecialchars($e)?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php elseif ($success_message): ?>
            <div class="success success-dialogue">
                <?=htmlspecialchars($success_message)?>
                <button onclick="window.location.href='index.php'">Okay</button>
            </div>
        <?php endif; ?>

        <?php
        // Logic to decide which form to show:
        // 1. If success_message is shown, don't show any form.
        // 2. If no products are selected for feedback, show the product selection form.
        // 3. If products are selected but the code is not entered, show the code validation form.
        // 4. Otherwise, show the feedback submission form for selected products.
        if (!$success_message):
            if (empty($selected_flavors_for_feedback)): // Show initial product selection
        ?>
            <form method="post" novalidate>
                <div class="product-selection-section">
                    <h2>Select Products to Provide Feedback For</h2>
                    <?php if (empty($flavors_by_category)): ?>
                        <p style="text-align: center; font-style: italic;">No products available for feedback yet.</p>
                    <?php else: ?>
                        <div class="product-checkboxes-grid">
                            <?php foreach ($flavors_by_category as $category => $categoryFlavors): ?>
                                <?php foreach ($categoryFlavors as $flavor): ?>
                                    <label class="product-checkbox-card">
                                        <input type="checkbox" name="selected_product_ids[]" value="<?=htmlspecialchars($flavor['id'])?>"
                                               <?= in_array($flavor['id'], $selected_flavors_for_feedback) ? 'checked' : '' ?>>
                                        <?php if (!empty($flavor['image_path'])): ?>
                                            <img src="<?=htmlspecialchars($flavor['image_path'])?>" alt="<?=htmlspecialchars($flavor['flavor_name'])?>">
                                        <?php else: ?>
                                            <div style="width: 100px; height: 100px; background-color: #ccc; border-radius: 8px; display: flex; align-items: center; justify-content: center; text-align: center; font-size: 0.8em; color: #555; margin-bottom: 10px;">No Image</div>
                                        <?php endif; ?>
                                        <span class="product-name"><?=htmlspecialchars($flavor['flavor_name'])?></span>
                                        <span class="product-category">(<?=htmlspecialchars($category)?>)</span>
                                    </label>
                                <?php endforeach; ?>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <button type="submit">Continue to Feedback</button>
                    <button type="button" class="back-from-register-btn" onclick="window.history.back()">Back</button>
                    <style>
                      .back-from-register-btn {
                        background-color:#82D1D1; /* Blue background */
                        color: white; /* White text */
                        padding: 10px 20px; /* Adjust padding for size */
                        font-size: 18px; /* Set font size */
                        border: none;
                        border-radius: 5px;
                        cursor: pointer;
                      }

                      .back-from-register-btn:hover {
                        background-color:rgb(38, 73, 73); /* Darker blue on hover */
                      }
                    </style>

                </div>
            </form>
        <?php elseif (!$feedback_code_entered): // Show code validation form if products selected but code not entered ?>
            <form method="post" novalidate>
                <div class="feedback-code-section">
                    <h2>Enter Feedback Code</h2>

                    <p>To ensure genuine feedback, please enter the feedback code provided by the establishment.</p>
                    <label for="feedback_code">Feedback Code:</label>
                    <input type="text" id="feedback_code" name="feedback_code" required placeholder="e.g., qnteahouse">
                    <button type="submit" name="validate_code">Validate Code</button>
                    <small><a href="?clear_selection=1" style="color: var(--accent-gold); text-decoration: none; display: block; margin-top: 15px;">(Change product selection)</a></small>
                </div>
            </form>
        <?php else: // Show feedback form for selected products if code is validated ?>
            <form method="post">
                <h2>Provide Feedback for Selected Products</h2>
                <div class="selected-items-display">
                    You are providing feedback for: **
                    <?php
                    $displayedProducts = [];
                    foreach ($selected_flavors_for_feedback as $f_id) {
                        if (isset($all_flavors_by_id[$f_id])) {
                            $displayedProducts[] = htmlspecialchars($all_flavors_by_id[$f_id]['flavor_name']);
                        }
                    }
                    echo implode(', ', $displayedProducts);
                    ?>**
                    <br><small><a href="?clear_selection=1" style="color: var(--accent-gold); text-decoration: none;">(Change selection)</a></small>
                </div>

                <?php
                // Loop through selected flavor IDs to generate feedback fields
                foreach ($selected_flavors_for_feedback as $flavor_id):
                    if (isset($all_flavors_by_id[$flavor_id])):
                        $flavor_data = $all_flavors_by_id[$flavor_id];
                        $unique_id = htmlspecialchars($flavor_id); // Use flavor_id for unique IDs
                ?>
                    <div class="feedback-item-container">
                        <h3 class="category"><?=htmlspecialchars($flavor_data['flavor_name'])?> (<?=htmlspecialchars($flavor_data['category'])?>)</h3>
                        <?php if (!empty($flavor_data['image_path'])): ?>
                            <img src="<?=htmlspecialchars($flavor_data['image_path'])?>" alt="<?=htmlspecialchars($flavor_data['flavor_name'])?>" class="flavor-image">
                        <?php else: ?>
                            <p>No image available for <?=htmlspecialchars($flavor_data['flavor_name'])?></p>
                        <?php endif; ?>

                        <label>Star Rating *</label>
                        <div class="star-rating" aria-label="Star Rating for <?=htmlspecialchars($flavor_data['flavor_name'])?>">
                            <?php for ($i = 5; $i >= 1; $i--):
                                $checked = (isset($_POST['rating_'.$unique_id]) && intval($_POST['rating_'.$unique_id]) === $i) ? 'checked' : '';
                            ?>
                                <input type="radio" id="star_<?=$unique_id?>_<?=$i?>" name="rating_<?=$unique_id?>" value="<?=$i?>" <?=$checked?> required>
                                <label for="star_<?=$unique_id?>_<?=$i?>" title="<?=$i?> stars">&#9733;</label>
                            <?php endfor; ?>
                        </div>

                        <label for="comment_<?=$unique_id?>">Comment (optional)</label>
                        <textarea id="comment_<?=$unique_id?>" name="comment_<?=$unique_id?>" placeholder="Your detailed comments about this product..."><?=htmlspecialchars($_POST['comment_'.$unique_id] ?? '')?></textarea>
                    </div>
                <?php
                    endif; // End if flavor_data exists
                endforeach; // End foreach selected_flavors_for_feedback
                ?>

                <div class="suggestion-box">
                    <label for="suggestion_text">Suggestions or Additional Comments:</label>
                    <textarea id="suggestion_text" name="suggestion_text" placeholder="Enter any general suggestions or additional comments here..."></textarea>
                    <button type="submit" name="feedback_submission">Submit Feedback</button>
                </div>
            </form>
        <?php
            endif; // End if/else for showing product selection, code validation, or feedback form
        endif; // End if not success_message
        ?>

        <?php
        // This part handles clearing the selection if the "Change selection" link is clicked
        if (isset($_GET['clear_selection']) && $_GET['clear_selection'] == 1) {
            unset($_SESSION['selected_flavors_for_feedback']);
            unset($_SESSION['feedback_code_entered']); // Also clear the code validation flag
            echo '<script>window.location.href = "main.php";</script>'; // Redirect to main.php
            exit;
        }
        ?>

        <?php if (isset($_SESSION['admin'])): ?>
            <div class="admin-section">
                <h2>Manage Products</h2>

                <form method="POST" action="add_flavor.php" class="add-product-form">
                    <label for="category">Category:</label>
                    <input type="text" id="category" name="category" required placeholder="e.g., Coffee, Ice Cream">
                    <label for="flavor_name">Flavor Name:</label>
                    <input type="text" id="flavor_name" name="flavor_name" required placeholder="e.g., Espresso, Vanilla Bean">
                     <label for="image_path">Image Path (e.g., images/chickennuggets.jpg):</label>
                    <input type="text" id="image_path" name="image_path" placeholder="e.g., images/product_name.jpg">
                    <button type="submit">Add Product</button>
                </form>

                <?php if (!empty($all_flavors_by_id)): ?>
                    <table class="product-list">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Category</th>
                                <th>Flavor Name</th>
                                <th>Image Path</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($all_flavors_by_id as $flavor_id => $flavor): ?>
                                <tr>
                                    <td><?= htmlspecialchars($flavor_id) ?></td>
                                    <td><?= htmlspecialchars($flavor['category']) ?></td>
                                    <td><?= htmlspecialchars($flavor['flavor_name']) ?></td>
                                    <td><?= htmlspecialchars($flavor['image_path']) ?></td>
                                    <td>
                                        <a href="delete_flavor.php?id=<?= htmlspecialchars($flavor_id) ?>" class="delete-btn" onclick="return confirm('Are you sure you want to delete this flavor?');">Delete</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p>No flavors found in the database.</p>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
    </div>
        <script>
            // Ensure device id exists for guest rating enforcement
            (function(){
                function ensureDeviceId(){
                    try{
                        var id = localStorage.getItem('device_id');
                        if(!id){
                            if(window.crypto && crypto.randomUUID) id = crypto.randomUUID();
                            else id = 'dev-'+Date.now()+'-'+Math.random().toString(36).slice(2,10);
                            localStorage.setItem('device_id', id);
                        }
                        document.cookie = 'device_id=' + encodeURIComponent(id) + '; path=/; max-age=' + (60*60*24*365);
                    }catch(e){ console.error('device id error', e); }
                }
                if(document.readyState === 'loading') document.addEventListener('DOMContentLoaded', ensureDeviceId); else ensureDeviceId();
            })();
        </script>
    </body>
</html>