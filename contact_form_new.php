<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Contact Form - Ruro</title>
  <style>
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;900&family=Playfair+Display:wght@500;700&display=swap');

    body {
      margin: 0;
      background: #0e0e12;
      font-family: 'Inter', sans-serif;
      color: #fff;
      display: flex;
      justify-content: center;
      align-items: center;
      min-height: 100vh;
      padding: 2rem;
    }

    .container {
      position: relative;
      padding: 30px;
      max-width: 450px;
      width: 100%;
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

    form {
      display: flex;
      flex-direction: column;
      gap: 0.9rem;
    }

    label {
      font-weight: 600;
      margin-bottom: 0.1rem;
    }

    input[type="text"],
    input[type="tel"],
    select,
    textarea {
      background-color: #0e0e12;
      border: 1px solid #ffffff;
      color: #ffffff;
      padding: 12px;
      border-radius: 8px;
      font-size: 1rem;
      font-family: 'Inter', sans-serif;
    }

    select {
      cursor: pointer;
    }

    textarea {
      resize: vertical;
      min-height: 120px;
    }

    input[type="file"] {
      color: #fff;
      background-color: transparent;
      border: 1px solid #ffffff;
      padding: 10px;
      border-radius: 8px;
      cursor: pointer;
    }

    input[type="file"]::file-selector-button {
      background: linear-gradient(90deg, #977def, #0033ff);
      color: white;
      border: none;
      padding: 8px 16px;
      border-radius: 6px;
      cursor: pointer;
      font-weight: 600;
      margin-right: 10px;
    }

    .btn {
      padding: 12px;
      font-size: 1rem;
      border-radius: 30px;
      cursor: pointer;
      border: none;
      background: linear-gradient(90deg, #977def, #0033ff);
      color: white;
      box-shadow: 0 0 10px rgba(120, 120, 255, 0.4);
      font-weight: 600;
      transition: all 0.3s ease;
      margin-top: 20px;
    }

    .btn:hover {
      transform: scale(1.05);
    }

    .error {
      background: #ff4d4d;
      padding: 10px;
      border-radius: 8px;
      margin-bottom: 20px;
      font-weight: 600;
      color: white;
    }

    .success {
      background: #3cba54;
      padding: 10px;
      border-radius: 8px;
      margin-bottom: 20px;
      font-weight: 600;
      color: white;
      text-align: center;
    }

    .back-link {
      text-align: center;
      margin-top: 20px;
    }

    .back-link a {
      color: #977def;
      text-decoration: none;
      font-weight: 600;
    }

    .back-link a:hover {
      text-decoration: underline;
    }
  </style>
</head>
<body>
  <div class="container">
    <h1>Contact Form</h1>

    <?php
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
      $name = trim($_POST['name'] ?? '');
      $phone = trim($_POST['phone'] ?? '');
      $query_type = $_POST['query_type'] ?? '';
      $description = trim($_POST['description'] ?? '');
      $errors = [];

      // Validation
      if (empty($name)) $errors[] = "Name is required.";
      if (empty($phone)) $errors[] = "Phone number is required.";
      if (empty($query_type)) $errors[] = "Query type is required.";
      if (empty($description)) $errors[] = "Description is required.";

      // Handle file upload
      $file_path = '';
      if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/jpg', 'application/pdf'];
        $max_size = 5 * 1024 * 1024; // 5MB

        if (!in_array($_FILES['attachment']['type'], $allowed_types)) {
          $errors[] = "Only JPG, PNG, and PDF files are allowed.";
        } elseif ($_FILES['attachment']['size'] > $max_size) {
          $errors[] = "File size must not exceed 5MB.";
        } else {
          $upload_dir = 'uploads/';
          if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
          }
          $file_name = time() . '_' . basename($_FILES['attachment']['name']);
          $file_path = $upload_dir . $file_name;
          move_uploaded_file($_FILES['attachment']['tmp_name'], $file_path);
        }
      }

      if (empty($errors)) {
        // Save to XML
        $xmlFile = 'contact_queries.xml';
        if (!file_exists($xmlFile)) {
          $xml = new SimpleXMLElement('<queries></queries>');
        } else {
          $xml = simplexml_load_file($xmlFile);
        }

        $query = $xml->addChild('query');
        $query->addChild('name', htmlspecialchars($name));
        $query->addChild('phone', htmlspecialchars($phone));
        $query->addChild('query_type', htmlspecialchars($query_type));
        $query->addChild('description', htmlspecialchars($description));
        $query->addChild('attachment', htmlspecialchars($file_path));
        $query->addChild('date', date('Y-m-d H:i:s'));

        // Format XML
        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->preserveWhiteSpace = false;
        $dom->formatOutput = true;
        $dom->loadXML($xml->asXML());
        $dom->save($xmlFile);

        echo '<div class="success">Your query has been submitted successfully!</div>';
        $name = $phone = $query_type = $description = '';
      } else {
        echo '<div class="error">' . implode('<br>', $errors) . '</div>';
      }
    }
    ?>

    <form method="POST" enctype="multipart/form-data">
      <label for="name">Name:</label>
      <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($name ?? ''); ?>" required>

      <label for="phone">Phone Number:</label>
      <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($phone ?? ''); ?>" required>

      <label for="query_type">Query Type:</label>
      <select id="query_type" name="query_type" required>
        <option value="" disabled <?php echo empty($query_type) ? 'selected' : ''; ?>>Choose query type</option>
        <option value="Technical" <?php echo (isset($query_type) && $query_type === 'Technical') ? 'selected' : ''; ?>>Technical</option>
        <option value="Theory-wise" <?php echo (isset($query_type) && $query_type === 'Theory-wise') ? 'selected' : ''; ?>>Theory-wise</option>
        <option value="Question wise" <?php echo (isset($query_type) && $query_type === 'Question wise') ? 'selected' : ''; ?>>Question wise</option>
        <option value="Subject" <?php echo (isset($query_type) && $query_type === 'Subject') ? 'selected' : ''; ?>>Subject</option>
        <option value="Exams related or others" <?php echo (isset($query_type) && $query_type === 'Exams related or others') ? 'selected' : ''; ?>>Exams related or others</option>
      </select>

      <label for="attachment">Upload Image or PDF (Optional):</label>
      <input type="file" id="attachment" name="attachment" accept=".jpg,.jpeg,.png,.pdf">

      <label for="description">Description:</label>
      <textarea id="description" name="description" required><?php echo htmlspecialchars($description ?? ''); ?></textarea>

      <button type="submit" class="btn">Submit Query</button>
    </form>

    <div class="back-link">
      <a href="index.html">← Back to Home</a>
    </div>
  </div>
</body>
</html>