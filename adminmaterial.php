<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: index.html');
    exit;
}

$materialsXmlFile = 'materials.xml';

// Create materials.xml if it doesn't exist
if (!file_exists($materialsXmlFile)) {
    $xml = new SimpleXMLElement('<materials></materials>');
    $xml->asXML($materialsXmlFile);
}

$uploadError = '';
$uploadSuccess = '';
$deleteError = '';
$deleteSuccess = '';

// Handle material upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'upload') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $link = trim($_POST['link'] ?? '');

    if (empty($title) || empty($subject)) {
        $uploadError = 'Title and Subject are required fields.';
    } else {
        $folderFiles = $_FILES['folder_files'] ?? null;
        $coverImage = $_FILES['cover_image'] ?? null;

        $folderName = 'material_' . time();
        $folderPath = 'uploads/' . $folderName;

        if (!mkdir($folderPath, 0777, true)) {
            $uploadError = 'Failed to create material folder.';
        } else {
            $allFilesUploaded = true;
            if ($folderFiles && isset($folderFiles['name']) && count($folderFiles['name']) > 0) {
                for ($i = 0; $i < count($folderFiles['name']); $i++) {
                    if ($folderFiles['error'][$i] === UPLOAD_ERR_OK) {
                        $tmpName = $folderFiles['tmp_name'][$i];
                        $fileName = basename($folderFiles['name'][$i]);
                        if (!move_uploaded_file($tmpName, $folderPath . '/' . $fileName)) {
                            $allFilesUploaded = false;
                            break;
                        }
                    } else {
                        $allFilesUploaded = false;
                        break;
                    }
                }
            }

            $coverImageFilePath = '';
            if ($coverImage && $coverImage['error'] === UPLOAD_ERR_OK) {
                $coverImageName = 'cover_' . time() . '_' . basename($coverImage['name']);
                $coverImageFilePath = 'uploads/' . $coverImageName;
                if (!move_uploaded_file($coverImage['tmp_name'], $coverImageFilePath)) {
                    $uploadError = 'Failed to upload cover image.';
                }
            }

            if ($uploadError === '' && $allFilesUploaded) {
                $materialsXml = simplexml_load_file($materialsXmlFile);

                $material = $materialsXml->addChild('material');
                $material->addChild('folder', $folderName);
                $material->addChild('cover_image', $coverImageFilePath);
                $material->addChild('link', htmlspecialchars($link));
                $material->addChild('title', htmlspecialchars($title));
                $material->addChild('description', htmlspecialchars($description));
                $material->addChild('subject', htmlspecialchars($subject));
                $material->addChild('uploaded_at', date('Y-m-d H:i:s'));
                $material->addChild('downloads', 0);

                $materialsXml->asXML($materialsXmlFile);

                $uploadSuccess = 'Material uploaded successfully!';
            } else {
                if ($uploadError === '') {
                    $uploadError = 'Failed to upload one or more folder files.';
                }
            }
        }
    }
}

// Handle material delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $index = isset($_POST['index']) ? (int)$_POST['index'] : -1;
    if (file_exists($materialsXmlFile)) {
        $xml = simplexml_load_file($materialsXmlFile);
        if ($index >= 0 && $index < count($xml->material)) {
            // Remove material folder and files
            $folderName = (string)$xml->material[$index]->folder;
            $folderPath = 'uploads/' . $folderName;
            if (is_dir($folderPath)) {
                $files = glob($folderPath . '/*');
                foreach ($files as $file) {
                    if (is_file($file)) {
                        unlink($file);
                    }
                }
                rmdir($folderPath);
            }
            // Remove cover image if exists
            $coverImagePath = (string)$xml->material[$index]->cover_image;
            if ($coverImagePath && is_file($coverImagePath)) {
                unlink($coverImagePath);
            }

            unset($xml->material[$index]);

            $dom = new DOMDocument('1.0', 'UTF-8');
            $dom->preserveWhiteSpace = false;
            $dom->formatOutput = true;
            $dom->loadXML($xml->asXML());
            $dom->save($materialsXmlFile);

            $deleteSuccess = 'Material deleted successfully.';
        } else {
            $deleteError = 'Invalid material index.';
        }
    }
}

$materialsXml = simplexml_load_file($materialsXmlFile);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Admin - Materials Management</title>
<link rel="icon" type="image/svg+xml" href="favicon.ico" />
<style>
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;900&amp;family=Playfair+Display:wght@500;700&amp;display=swap');

    body {
        margin: 0;
        background: #0e0e12;
        font-family: 'Inter', sans-serif;
        color: #fff;
        overflow-x: hidden;
    }

    .container {
        position: relative;
        padding: 80px 5%;
        max-width: 1000px;
        margin: auto;
    }

    h1 {
        font-family: 'Playfair Display', serif;
        font-style: italic;
        color: #ffffff;
        font-size: 2.5rem;
        font-weight: 10;
        margin-bottom: 20px;
        opacity: 0.85;
        text-align: center;
    }

    table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 30px;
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
        padding: 10px 20px;
        font-size: 1rem;
        border-radius: 25px;
        cursor: pointer;
        border: none;
        transition: 0.3s;
        font-weight: 600;
        color: #fff;
        background: linear-gradient(90deg, #977def, #0033ff);
        box-shadow: 0 0 8px rgba(151, 125, 239, 0.7);
    }

    .btn:hover {
        transform: scale(1.05);
    }

    .delete-btn {
        background: transparent;
        border: 1px solid #f2e6ee;
        color: #f2e6ee;
        padding: 6px 14px;
        border-radius: 25px;
        font-size: 0.9rem;
    }

    .delete-btn:hover {
        background: rgba(255,255,255,0.1);
        border-color: #977def;
        color: #977def;
    }

    .header-nav {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 20px;
      margin-bottom: 20px;
      position: relative;
    }

    .header-nav h1 {
        margin: 0;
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

    .message {
        padding: 10px 15px;
        border-radius: 5px;
        margin-bottom: 20px;
        max-width: 600px;
        text-align: center;
        margin-left: auto;
        margin-right: auto;
    }

    .error {
        background-color: #f44336;
        color: white;
    }

    .success {
        background-color: #4CAF50;
        color: white;
    }

    /* Popup overlay and modal */
    .overlay {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0,0,0,0.5);
        z-index: 999;
    }

    .overlay.active {
        display: block;
    }

    .popup {
        display: none;
        position: fixed;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        background: #1e1e29;
        color: #fff;
        padding: 2rem;
        border-radius: 12px;
        box-shadow: 0 0 10px rgba(151, 125, 239, 0.5);
        z-index: 1000;
        max-width: 600px;
        width: 90%;
        overflow-y: auto;
        max-height: 90vh;
    }

    .popup.active {
        display: block;
    }

    .popup h2 {
        margin-top: 0;
        margin-bottom: 1.5rem;
        text-align: center;
    }

    form {
        display: flex;
        flex-direction: column;
        gap: 15px;
    }

    input[type="text"], textarea {
        width: 100%;
        padding: 10px;
        font-size: 1rem;
        border-radius: 5px;
        border: 1px solid #444;
        background: #222;
        color: #fff;
        font-family: 'Inter', sans-serif;
        box-sizing: border-box;
    }

    input[type="file"] {
        border: none;
        color: #fff;
    }

    label {
        font-weight: 600;
        margin-bottom: 5px;
    }

    .popup-btns {
        display: flex;
        justify-content: flex-end;
        gap: 10px;
        margin-top: 15px;
    }

    .popup-btns button {
        padding: 10px 20px;
        font-weight: 600;
        border-radius: 25px;
        font-size: 1rem;
        cursor: pointer;
        border: none;
        transition: 0.3s;
    }

    .cancel-btn {
        background: transparent;
        border: 1px solid #f2e6ee;
        color: #f2e6ee;
    }

    .cancel-btn:hover {
        background: rgba(255,255,255,0.1);
        border-color: #977def;
        color: #977def;
    }

    .submit-btn {
        background: linear-gradient(90deg, #977def, #0033ff);
        color: white;
        box-shadow: 0 0 8px rgba(151, 125, 239, 0.7);
    }

    .submit-btn:hover {
        transform: scale(1.05);
    }
</style>

</head>

<body>

<div class="container">
    <a href="admin_logout.php" class="logout-btn" aria-label="Logout">Logout</a>
    <div class="header-nav">
      <h1>Admin - Material Management</h1>
      <a href="admin.php" class="nav-arrow" aria-label="Go to Queries" title="View Queries">→</a>
    </div>

    <?php if ($uploadError): ?>
        <div class="message error"><?php echo htmlspecialchars($uploadError); ?></div>
    <?php elseif ($uploadSuccess): ?>
        <div class="message success"><?php echo htmlspecialchars($uploadSuccess); ?></div>
    <?php endif; ?>

    <?php if ($deleteError): ?>
        <div class="message error"><?php echo htmlspecialchars($deleteError); ?></div>
    <?php elseif ($deleteSuccess): ?>
        <div class="message success"><?php echo htmlspecialchars($deleteSuccess); ?></div>
    <?php endif; ?>

    <button id="upload-btn" class="btn" type="button">Upload New Material</button>

    <table aria-label="List of materials">
        <thead>
        <tr>
            <th>Title</th>
            <th>Subject</th>
            <th>Number of Downloads</th>
            <th>Actions</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($materialsXml->material as $index => $material): ?>
            <tr>
                <td><?php echo htmlspecialchars($material->title); ?></td>
                <td><?php echo htmlspecialchars($material->subject); ?></td>
                <td><?php echo intval($material->downloads); ?></td>
                <td>
                    <form method="POST" onsubmit="return confirm('Are you sure you want to delete this material?');" style="margin:0;">
                        <input type="hidden" name="action" value="delete" />
                        <input type="hidden" name="index" value="<?php echo $index; ?>" />
                        <button type="submit" class="delete-btn">Delete</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div class="overlay" id="overlay"></div>
<div class="popup" id="upload-popup">
    <h2>Upload New Material</h2>
    <form method="POST" enctype="multipart/form-data" id="upload-form">
        <input type="hidden" name="action" value="upload" />
        <label for="title">Title (required):</label>
        <input type="text" id="title" name="title" required />

        <label for="subject">Subject (required):</label>
        <input type="text" id="subject" name="subject" required />

        <label for="description">Description (optional):</label>
        <textarea id="description" name="description" rows="3"></textarea>

        <label for="link">Link (optional):</label>
        <input type="text" id="link" name="link" placeholder="http://example.com" />

        <label for="folder_files">Select files for material folder (multiple allowed, required):</label>
        <input type="file" id="folder_files" name="folder_files[]" multiple required />

        <label for="cover_image">Cover Image (optional):</label>
        <input type="file" id="cover_image" name="cover_image" accept="image/*" />

        <div class="popup-btns">
            <button type="button" class="cancel-btn" id="cancel-upload-btn">Cancel</button>
            <button type="submit" class="submit-btn">Upload Material</button>
        </div>
    </form>
</div>

<script>
    const uploadBtn = document.getElementById('upload-btn');
    const uploadPopup = document.getElementById('upload-popup');
    const overlay = document.getElementById('overlay');
    const cancelUploadBtn = document.getElementById('cancel-upload-btn');

    uploadBtn.addEventListener('click', () => {
        uploadPopup.classList.add('active');
        overlay.classList.add('active');
    });

    cancelUploadBtn.addEventListener('click', () => {
        uploadPopup.classList.remove('active');
        overlay.classList.remove('active');
    });

    overlay.addEventListener('click', () => {
        uploadPopup.classList.remove('active');
        overlay.classList.remove('active');
    });
</script>

</body>
</html>
