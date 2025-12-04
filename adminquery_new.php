<?php
$xmlFile = 'contact_queries.xml';

// Function to load queries
function loadQueries($xmlFile) {
    if (!file_exists($xmlFile)) {
        return [];
    }
    $xml = simplexml_load_file($xmlFile);
    return $xml;
}

// Handle delete action
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $index = isset($_POST['index']) ? (int)$_POST['index'] : -1;

    if (file_exists($xmlFile) && $action === 'delete') {
        $xml = simplexml_load_file($xmlFile);
        if ($index >= 0 && $index < count($xml->query)) {
            unset($xml->query[$index]);
            
            // Format XML
            $dom = new DOMDocument('1.0', 'UTF-8');
            $dom->preserveWhiteSpace = false;
            $dom->formatOutput = true;
            $dom->loadXML($xml->asXML());
            $dom->save($xmlFile);
        }
    }
    header('Location: adminquery.php');
    exit;
}

$queries = loadQueries($xmlFile);
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Admin - View Queries</title>
  <link rel="icon" type="image/svg+xml" href="favicon.ico" />

  <style>
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;900&family=Playfair+Display:wght@500;700&display=swap');

    body {
      margin: 0;
      background: #0e0e12;
      font-family: 'Inter', sans-serif;
      color: #fff;
      padding: 2rem;
      min-height: 100vh;
    }

    .container {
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
      text-align: center;
    }

    .query-grid {
      display: grid;
      gap: 1.5rem;
      margin-top: 2rem;
    }

    .query-card {
      background: #1e1e29;
      border-radius: 12px;
      padding: 1.5rem;
      border-left: 4px solid #977def;
      box-shadow: 0 4px 15px rgba(0, 0, 0, 0.3);
    }

    .query-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 1rem;
      flex-wrap: wrap;
      gap: 0.5rem;
    }

    .query-name {
      font-size: 1.2rem;
      font-weight: 700;
      color: #977def;
    }

    .query-type {
      background: linear-gradient(90deg, #977def, #0033ff);
      color: white;
      padding: 4px 12px;
      border-radius: 15px;
      font-size: 0.85rem;
      font-weight: 600;
    }

    .query-info {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
      gap: 1rem;
      margin-bottom: 1rem;
    }

    .info-item {
      font-size: 0.9rem;
    }

    .info-label {
      color: #888;
      font-weight: 600;
      margin-bottom: 0.2rem;
    }

    .info-value {
      color: #fff;
    }

    .query-description {
      background: #0e0e12;
      padding: 1rem;
      border-radius: 8px;
      margin: 1rem 0;
      line-height: 1.6;
      color: #ccc;
    }

    .attachment-link {
      display: inline-block;
      color: #977def;
      text-decoration: none;
      font-weight: 600;
      margin-top: 0.5rem;
    }

    .attachment-link:hover {
      text-decoration: underline;
    }

    .query-actions {
      display: flex;
      gap: 1rem;
      margin-top: 1rem;
    }

    .btn-delete {
      background: #f44336;
      color: white;
      border: none;
      padding: 8px 16px;
      border-radius: 6px;
      cursor: pointer;
      font-weight: 600;
      transition: all 0.3s ease;
    }

    .btn-delete:hover {
      background: #d32f2f;
      transform: scale(1.05);
    }

    .no-queries {
      text-align: center;
      padding: 3rem;
      color: #888;
      font-size: 1.1rem;
    }

    .back-link {
      text-align: center;
      margin-top: 2rem;
    }

    .back-link a {
      color: #977def;
      text-decoration: none;
      font-weight: 600;
      font-size: 1rem;
    }

    .back-link a:hover {
      text-decoration: underline;
    }

    .header-nav {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 20px;
      margin-bottom: 20px;
      position: relative;
    }

    .nav-arrow {
      width: 35px;
      height: 35px;
      border-radius: 50%;
      border: none;
      background: transparent;
      color: #fff;
      font-size: 1.2rem;
      display: flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      transition: all 0.3s ease;
      text-decoration: none;
      user-select: none;
    }

    .nav-arrow:hover {
      background: rgba(255, 255, 255, 0.1);
      transform: scale(1.1);
    }

    .logout-btn {
      position: absolute;
      top: 25px;
      right: 5%;
      padding: 8px 20px;
      font-weight: 600;
      border-radius: 25px;
      border: 1px solid #f2e6ee;
      background: transparent;
      color: #f2e6ee;
      cursor: pointer;
      transition: 0.2s;
      text-decoration: none;
      user-select: none;
    }

    .logout-btn:hover {
      background: rgba(255,255,255,0.1);
    }



  </style>
</head>
<body>
  <div class="container">
    <a href="admin_logout.php" class="logout-btn" aria-label="Logout">Logout</a>
    
    <div class="header-nav">
      <a href="admin.php" class="nav-arrow" aria-label="Go to Results" title="View Results">←</a>
      <h1>Contact Queries</h1>
    </div>


    <?php if (empty($queries) || count($queries->query) === 0): ?>
      <div class="no-queries">No queries submitted yet.</div>
    <?php else: ?>
      <div class="query-grid">
        <?php foreach ($queries->query as $index => $query): ?>
          <div class="query-card">
            <div class="query-header">
              <div class="query-name"><?php echo htmlspecialchars($query->name); ?></div>
              <div class="query-type"><?php echo htmlspecialchars($query->query_type); ?></div>
            </div>

            <div class="query-info">
              <div class="info-item">
                <div class="info-label">Phone Number</div>
                <div class="info-value"><?php echo htmlspecialchars($query->phone); ?></div>
              </div>
              <div class="info-item">
                <div class="info-label">Date Submitted</div>
                <div class="info-value"><?php echo htmlspecialchars($query->date); ?></div>
              </div>
            </div>

            <div class="query-description">
              <div class="info-label">Description</div>
              <?php echo nl2br(htmlspecialchars($query->description)); ?>
            </div>

            <?php if (!empty($query->attachment)): ?>
              <div>
                <a href="<?php echo htmlspecialchars($query->attachment); ?>" target="_blank" class="attachment-link">
                  📎 View Attachment
                </a>
              </div>
            <?php endif; ?>

            <div class="query-actions">
              <form method="POST" style="display: inline;">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="index" value="<?php echo $index; ?>">
                <button type="submit" class="btn-delete" onclick="return confirm('Are you sure you want to delete this query?')">Delete</button>
              </form>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <div class="back-link">
      <a href="index.html">← Back to Home</a>
    </div>
  </div>
</body>
</html>