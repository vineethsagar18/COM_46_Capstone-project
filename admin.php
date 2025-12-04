<?php
// Check admin authentication
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: index.html');
    exit;
}

// Load results XML
$xmlFile = 'result.xml';
$results = simplexml_load_file($xmlFile);

// Function to determine verdict based on score
function getVerdict($score) {
    if ($score >= 75) return 'Good';
    elseif ($score >= 50) return 'Avg';
    else return 'Bad';
}

// Calculate stats: total tests, average score, overall verdict
$totalTests = count($results->result);
$totalScore = 0;
foreach ($results->result as $result) {
    $totalScore += (int)$result->score;
}
$avgScore = $totalTests > 0 ? round($totalScore / $totalTests, 2) : 0;
$overallVerdict = getVerdict($avgScore);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Admin - Quiz Results</title>
  <link rel="icon" type="image/svg+xml" href="favicon.ico">

  <style>
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;900&amp;family=Playfair+Display:wght@500;700&amp;display=swap');

    body {
      margin: 0;
      background: #0e0e12;
      font-family: 'Inter', sans-serif;
      color: #fff;
      overflow-x: hidden;
    }

    .grid-bg {
      position: absolute;
      inset: 0;
      background: radial-gradient(circle at center, rgba(255,255,255,0.06) 0%, transparent 70%);
      mask-image: url("80599.jpg");
      opacity: 0.2;
      pointer-events: none;
    }

    .container {
      position: relative;
      padding: 80px 5%;
      text-align: center;
      max-width: 1000px;
      margin: auto;
    }

    h1 {
      font-family: 'Playfair Display', serif;
      font-style: italic;
      font-size: 2.5rem;
      font-weight: 10;
      color: #ffffff;
      margin-bottom: 20px;
      opacity: 0.85;
    }

    /* New styles for stats display */
    .stats-container {
      display: flex;
      justify-content: space-between;
      margin-bottom: 30px;
      gap: 20px;
      flex-wrap: wrap;
    }
    .stat-card {
      background: linear-gradient(135deg, #4a00e0, #8e2de2);
      flex: 1;
      min-width: 150px;
      padding: 20px;
      border-radius: 12px;
      box-shadow: 0 4px 12px rgba(0,0,0,0.3);
      color: #fff;
      font-weight: 600;
      font-size: 1.2rem;
      display: flex;
      flex-direction: column;
      justify-content: center;
      align-items: center;
      user-select: none;
      transition: transform 0.2s ease-in-out;
    }
    .stat-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 8px 20px rgba(0,0,0,0.5);
    }
    .stat-title {
      font-size: 0.85rem;
      opacity: 0.78;
      margin-bottom: 8px;
    }
    .stat-value {
      font-size: 2.2rem;
      font-weight: 700;
      letter-spacing: 0.04em;
    }

    table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 0; /* reduced margin to align stats nicely */
      font-size: 1rem;
    }

    th, td {
      padding: 12px 15px;
      border-bottom: 1px solid rgba(255, 255, 255, 0.2);
      text-align: center;
    }

    th {
      background: linear-gradient(90deg, #f2e6ee, #9773ff,#0033ff);
      -webkit-background-clip: text;
      background-clip: text;
      -webkit-text-fill-color: transparent;
      font-weight: 700;
    }

    tbody tr:hover {
      background: rgba(255, 255, 255, 0.1);
    }

    .btn {
      padding: 8px 16px;
      font-size: 0.9rem;
      border-radius: 25px;
      cursor: pointer;
      border: none;
      transition: 0.2s;
      font-weight: 600;
    }

    .delete-btn {
      background: transparent;
      border: 1px solid #f2e6ee;
      color: #f2e6ee;
    }

    .delete-btn:hover {
      background: rgba(255,255,255,0.1);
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

  <div class="grid-bg"></div>

  <div class="container">

    <a href="admin_logout.php" class="logout-btn" aria-label="Logout">Logout</a>
    
    <div class="header-nav">
      <a href="adminmaterial.php" class="nav-arrow" aria-label="Go to Materials" title="Materials Management">←</a>
      <h1>Admin - Quiz Results</h1>
      <a href="adminquery_new.php" class="nav-arrow" aria-label="Go to Queries" title="View Queries">→</a>
    </div>

    <div class="stats-container" aria-label="Quiz statistics summary">
      <div class="stat-card" title="Total Tests Taken">
        <div class="stat-title">Total Tests Taken</div>
        <div class="stat-value"><?php echo $totalTests; ?></div>
      </div>
      <div class="stat-card" title="Average Score">
        <div class="stat-title">Average Score</div>
        <div class="stat-value"><?php echo $avgScore; ?></div>
      </div>
      <div class="stat-card" title="Overall Verdict">
        <div class="stat-title">Overall Verdict</div>
        <div class="stat-value"><?php echo htmlspecialchars($overallVerdict); ?></div>
      </div>
    </div>

    <table>
      <thead>
        <tr>
          <th>User Name</th>
          <th>Score</th>
          <th>Verdict</th>
          <th>Date</th>
          <th>Delete</th>
        </tr>
      </thead>
      <tbody>
    
  
        <?php
        foreach ($results->result as $index => $result) {
            $name = htmlspecialchars((string)$result->name);
            $score = (int)$result->score;
            $date = htmlspecialchars((string)$result->date);
            $verdict = getVerdict($score);
            ?>
            <tr>
              <td><?php echo $name; ?></td>
              <td><?php echo $score; ?></td>
              <td><?php echo $verdict; ?></td>
              <td><?php echo $date; ?></td>
              <td>
                <form method="POST" action="delete_result.php" onsubmit="return confirm('Are you sure you want to delete this record?');">
                  <input type="hidden" name="index" value="<?php echo $index; ?>" />
                  <button type="submit" class="btn delete-btn">Delete</button>
                </form>
              </td>
            </tr>
            <?php
        }
        ?>
      </tbody>
    </table>
  </div>

</body>
</html>
