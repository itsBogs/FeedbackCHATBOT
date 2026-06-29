<?php
/**
 * Review Lookup Page
 * * This page allows users to look up specific reviews and view recent feedback.
 */

session_start();
require 'db.php';

$review_data = null;
$error_message = null;

// Handle lookup request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['feedback_id'])) {
    $feedback_id = intval($_POST['feedback_id']);
    
    // Fetch the review from database
    $stmt = $pdo->prepare("
        SELECT 
            f.feedback_id,
            f.rating,
            f.comment,
            f.created_at,
            fl.flavor_name,
            c.fullname
        FROM feedback f
        LEFT JOIN flavors fl ON f.flavor_id = fl.flavor_id
        LEFT JOIN customers c ON f.customer_id = c.customer_id
        WHERE f.feedback_id = ?
    ");
    $stmt->execute([$feedback_id]);
    $review_data = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$review_data) {
        $error_message = "Review not found.";
    }
}

// Get recent reviews for display
$stmt = $pdo->query("
    SELECT 
        f.feedback_id,
        f.rating,
        f.comment,
        f.created_at,
        fl.flavor_name,
        c.fullname
    FROM feedback f
    LEFT JOIN flavors fl ON f.flavor_id = fl.flavor_id
    LEFT JOIN customers c ON f.customer_id = c.customer_id
    ORDER BY f.created_at DESC
    LIMIT 50
");
$recent_reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reviews - Q'n Tea House</title>
    <link rel="stylesheet" href="web.css">
    <style>
        body {
            font-family: 'Inter', Arial, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            max-width: 1000px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            overflow: hidden;
        }
        
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .header h1 {
            margin: 0;
            font-size: 2.5em;
        }
        
        .header p {
            margin: 10px 0 0 0;
            opacity: 0.9;
        }
        
        .content {
            padding: 40px;
        }
        
        .lookup-form {
            background: #f8f9fa;
            padding: 30px;
            border-radius: 10px;
            margin-bottom: 30px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            font-weight: 600;
            margin-bottom: 8px;
            color: #333;
        }
        
        .form-group input {
            width: 100%;
            padding: 12px;
            border: 2px solid #ddd;
            border-radius: 8px;
            font-size: 16px;
            box-sizing: border-box;
        }
        
        .btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        
        .result-box {
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 30px;
            border: 1px solid #ddd;
            background: white;
        }
        
        .result-box.error {
            background: #f8d7da;
            border: 2px solid #dc3545;
            color: #721c24;
        }
        
        .review-card {
            background: white;
            border: 1px solid #ddd;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 15px;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        
        .review-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .stars {
            color: #ffd700;
            font-size: 18px;
        }
        
        .review-details {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-top: 15px;
        }
        
        .review-details dt {
            font-weight: 600;
            margin-top: 10px;
            color: #555;
        }
        
        .review-details dd {
            margin-left: 0;
            margin-bottom: 5px;
            color: #333;
        }
        
        .back-link {
            display: inline-block;
            margin-top: 20px;
            color: #667eea;
            text-decoration: none;
        }
        
        .back-link:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>⭐ Customer Reviews</h1>
            <p>Browse and look up customer feedback</p>
        </div>
        
        <div class="content">
            <div class="lookup-form">
                <h2>Find a Review</h2>
                <p>Enter a review ID to view details</p>
                
                <form method="POST">
                    <div class="form-group">
                        <label for="feedback_id">Review ID:</label>
                        <input 
                            type="number" 
                            id="feedback_id" 
                            name="feedback_id" 
                            required 
                            placeholder="Enter review ID (e.g., 123)"
                            value="<?= isset($_POST['feedback_id']) ? htmlspecialchars($_POST['feedback_id']) : '' ?>"
                        >
                    </div>
                    <button type="submit" class="btn">Search</button>
                </form>
            </div>
            
            <?php if ($error_message): ?>
                <div class="result-box error">
                    <h3>Review Not Found</h3>
                    <p><?= htmlspecialchars($error_message) ?></p>
                </div>
            <?php endif; ?>
            
            <?php if ($review_data): ?>
                <div class="result-box">
                    <h3>Review Details #<?= htmlspecialchars($review_data['feedback_id']) ?></h3>
                    
                    <div class="review-details">
                        <dl>
                            <dt>Customer:</dt>
                            <dd><?= htmlspecialchars($review_data['fullname']) ?></dd>

                            <dt>Product:</dt>
                            <dd><?= htmlspecialchars($review_data['flavor_name']) ?></dd>
                            
                            <dt>Rating:</dt>
                            <dd class="stars"><?= str_repeat('★', $review_data['rating']) . str_repeat('☆', 5 - $review_data['rating']) ?></dd>
                            
                            <dt>Comment:</dt>
                            <dd><?= htmlspecialchars($review_data['comment']) ?></dd>
                            
                            <dt>Submitted:</dt>
                            <dd><?= htmlspecialchars($review_data['created_at']) ?></dd>
                        </dl>
                    </div>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($recent_reviews)): ?>
                <h2>Recent Reviews</h2>
                
                <?php foreach ($recent_reviews as $review): ?>
                    <div class="review-card">
                        <div>
                            <strong><?= htmlspecialchars($review['flavor_name']) ?></strong>
                            <span style="float: right; color: #666;">
                                ID: <?= $review['feedback_id'] ?>
                            </span>
                        </div>
                        
                        <div class="stars">
                            <?= str_repeat('★', $review['rating']) . str_repeat('☆', 5 - $review['rating']) ?>
                        </div>
                        
                        <p><?= htmlspecialchars($review['comment']) ?></p>
                        
                        <small style="color: #666;">
                            By <?= htmlspecialchars($review['fullname']) ?> on <?= htmlspecialchars($review['created_at']) ?>
                        </small>
                        
                        <form method="POST" style="display: inline; float: right;">
                            <input type="hidden" name="feedback_id" value="<?= $review['feedback_id'] ?>">
                            <button type="submit" style="background:none; border:none; color:#667eea; cursor:pointer; text-decoration:underline;">
                                View Details
                            </button>
                        </form>
                        <div style="clear:both;"></div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
            
            <a href="main.php" class="back-link">← Back to Feedback</a>
        </div>
    </div>
</body>
</html>