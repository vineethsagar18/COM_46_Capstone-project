<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['username'])) {
    header('Location: login.html');
    exit();
}

$username = $_SESSION['username'];
$isAdmin = isset($_SESSION['is_admin']) && $_SESSION['is_admin'] === true;

// Load materials
$materialsFile = 'materials.xml';
$materials = [];

if (file_exists($materialsFile)) {
    $xml = simplexml_load_file($materialsFile);
    foreach ($xml->material as $material) {
        $materials[] = [
            'folder' => (string)$material->folder,
            'cover_image' => (string)$material->cover_image,
            'title' => (string)$material->title,
            'description' => (string)$material->description,
            'subject' => (string)$material->subject,
            'link' => (string)$material->link,
            'uploaded_at' => (string)$material->uploaded_at,
            'downloads' => (string)$material->downloads
        ];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Study Materials - Rural Education Platform</title>
    <link rel="icon" type="image/svg+xml" href="favicon.ico">
    
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;900&family=Playfair+Display:wght@500;700&display=swap" rel="stylesheet">

    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;900&family=Playfair+Display:wght@500;700&display=swap');

        body {
            margin: 0;
            background: #0e0e12;
            font-family: 'Inter', sans-serif;
            color: #fff;
            min-height: 100vh;
            padding: 2rem;
        }

        .container {
            position: relative;
            padding: 30px;
            max-width: 1200px;
            margin: 0 auto;
        }

        h1 {
            font-family: 'Playfair Display', serif;
            font-style: italic;
            font-size: 2.5rem;
            font-weight: 400;
            color: #ffffff;
            margin-bottom: 30px;
            opacity: 0.85;
            text-align: center;
        }

        .user-info-top {
            text-align: center;
            margin-bottom: 20px;
            font-size: 0.9rem;
            opacity: 0.7;
        }

        .user-info-top .admin-badge {
            background: linear-gradient(90deg,#977def,#0033ff);
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 700;
            margin-left: 8px;
        }

        /* Admin Panel */
        .admin-panel {
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(151,125,239,0.35);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 30px;
            text-align: center;
        }

        .admin-panel p {
            margin: 0 0 15px;
            font-size: 0.9rem;
            opacity: 0.8;
        }

        .btn-primary {
            background: linear-gradient(90deg,#977def,#0033ff);
            color: #fff;
            border: none;
            padding: 12px 26px;
            border-radius: 30px;
            font-weight: 600;
            font-size: 1rem;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            box-shadow: 0 0 10px rgba(120,120,255,0.4);
            transition: all 0.3s ease;
        }

        .btn-primary:hover { transform: scale(1.05); }

        /* Materials Grid */
        .materials-grid {
            display: flex;
            gap: 25px;
            flex-wrap: wrap;
            justify-content: center;
            margin-bottom: 30px;
        }

        .material-card {
            width: 300px;
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(255,255,255,0.08);
            padding: 28px;
            border-radius: 15px;
            box-shadow: 0 0 30px rgba(0,0,0,0.25);
            backdrop-filter: blur(6px);
            transition: 0.2s;
            display: flex;
            flex-direction: column;
        }

        .material-card:hover {
            border-color: #f2e6ee;
            transform: translateY(-5px);
        }

        .material-cover {
            width: 100%;
            height: 160px;
            background-size: cover;
            background-position: center;
            border-radius: 10px;
            margin-bottom: 15px;
            position: relative;
            overflow: hidden;
        }

        .subject-badge {
            margin: 0 0 10px;
            font-size: 1.3rem;
            font-weight: 550;
            background: linear-gradient(90deg,#f2edf0,#977def);
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .material-description {
            opacity: 0.6;
            font-weight: 300;
            font-size: 0.9rem;
            line-height: 1.6;
            margin: 0 0 15px;
            flex-grow: 1;
        }

        .material-meta {
            opacity: 0.6;
            font-size: 0.8rem;
            margin-bottom: 15px;
        }

        .material-meta .meta-item {
            display: flex;
            align-items: center;
            gap: 6px;
            margin-bottom: 6px;
        }

        .btn-download {
            margin-top: auto;
            background: transparent;
            border: 1px solid #f2e6ee;
            color: #f2e6ee;
            padding: 10px 18px;
            border-radius: 25px;
            cursor: pointer;
            font-size: 0.9rem;
            font-weight: 600;
            transition: 0.2s;
            text-align: center;
            text-decoration: none;
            display: inline-block;
        }

        .btn-download:hover { background: rgba(255,255,255,0.06); }

        .no-materials {
            width: 100%;
            max-width: 500px;
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(255,255,255,0.08);
            padding: 40px;
            border-radius: 15px;
            text-align: center;
            box-shadow: 0 0 30px rgba(0,0,0,0.25);
            margin: 0 auto;
        }

        .no-materials-icon {
            font-size: 4rem;
            margin-bottom: 15px;
            opacity: 0.5;
            filter: grayscale(1);
        }

        .no-materials h2 {
            margin: 0 0 10px;
            font-size: 1.5rem;
            font-weight: 600;
            color: #ffffff;
        }

        .no-materials p {
            margin: 0;
            font-size: 0.95rem;
            opacity: 0.7;
        }

        .back-link {
            text-align: center;
            margin-top: 30px;
        }

        .back-link a {
            color: #977def;
            text-decoration: none;
            font-weight: 600;
        }

        .back-link a:hover {
            text-decoration: underline;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .materials-grid {
                flex-direction: column;
                align-items: center;
            }

            .material-card {
                width: 90%;
                max-width: 400px;
            }

            h1 {
                font-size: 2rem;
            }
        }

        @media (max-width: 480px) {
            body {
                padding: 1rem;
            }

            .container {
                padding: 15px;
            }

            h1 {
                font-size: 1.8rem;
            }

            .material-card {
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Study Materials</h1>
        
        <div class="user-info-top">
            Welcome, <?php echo htmlspecialchars($username); ?>
            <?php if ($isAdmin): ?>
                <span class="admin-badge">ADMIN</span>
            <?php endif; ?>
        </div>

        <!-- Admin Panel -->
        <?php if ($isAdmin): ?>
        <div class="admin-panel">
            <p>Upload new study materials for students</p>
            <a href="adminmaterial.php" class="btn-primary">Upload Material</a>
        </div>
        <?php endif; ?>

        <!-- Materials Grid -->
        <div class="materials-grid">
            <?php if (empty($materials)): ?>
                <div class="no-materials">
                    <div class="no-materials-icon">📚</div>
                    <h2>No Materials Available Yet</h2>
                    <p>Study materials will appear here once uploaded. Check back soon!</p>
                </div>
            <?php else: ?>
                <?php foreach ($materials as $material): ?>
                    <div class="material-card">
                        <div class="material-cover" style="background-image: url('<?php echo htmlspecialchars($material['cover_image'] ?: '80599.jpg'); ?>');"></div>
                        <h3 class="material-title"><?php echo htmlspecialchars($material['title']); ?></h3>
                        <p class="material-description"><?php echo htmlspecialchars($material['description']); ?></p>
                        <div class="material-meta">
                            <div class="meta-item">
                                <span>Uploaded by Admin</span>
                            </div>
                            <div class="meta-item">
                                <span>Date: <strong><?php echo htmlspecialchars($material['uploaded_at']); ?></strong></span>
                            </div>
                        </div>
                        <a href="download_material.php?folder=<?php echo urlencode($material['folder']); ?>" 
                           class="btn-download">
                            Download Material
                        </a>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div class="back-link">
            <a href="index.html">← Back to Home</a>
        </div>
    </div>
</body>
</html>
