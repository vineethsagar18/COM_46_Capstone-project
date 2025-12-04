<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['username'])) {
    header('Location: login.html');
    exit();
}

$folder = $_GET['folder'] ?? '';

if (empty($folder)) {
    die('Invalid request');
}

// Sanitize folder name
$folder = basename($folder);
$folderPath = 'uploads/' . $folder;

if (!is_dir($folderPath)) {
    die('Material not found');
}

// Simple function to download folder contents directly
// If only one file exists, download it directly
// If multiple files, try to create archive or download first file
$files = glob($folderPath . '/*');
$files = array_filter($files, 'is_file'); // Only get files, not directories

if (empty($files)) {
    die('No files found in this material');
}

// If only one file, download it directly
if (count($files) === 1) {
    $singleFile = $files[0];
    $fileName = basename($singleFile);
    
    // Update download count
    $materialsXmlFile = 'materials.xml';
    if (file_exists($materialsXmlFile)) {
        $xml = simplexml_load_file($materialsXmlFile);
        foreach ($xml->material as $material) {
            if ((string)$material->folder === $folder) {
                $material->downloads = (int)$material->downloads + 1;
                break;
            }
        }
        $xml->asXML($materialsXmlFile);
    }
    
    // Send file
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . $fileName . '"');
    header('Content-Length: ' . filesize($singleFile));
    header('Pragma: no-cache');
    header('Expires: 0');
    
    readfile($singleFile);
    exit();
}

// Multiple files - try to create zip
$zipFileName = $folder . '.zip';
$zipFilePath = 'uploads/' . $zipFileName;

// Try to create zip
if (class_exists('ZipArchive')) {
    $zip = new ZipArchive();
    if ($zip->open($zipFilePath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === TRUE) {
        foreach ($files as $file) {
            $fileName = basename($file);
            $zip->addFile($file, $fileName);
        }
        $zip->close();
        
        $createdFile = $zipFilePath;
    } else {
        // If zip creation fails, download first file
        $firstFile = $files[0];
        $fileName = basename($firstFile);
        
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $fileName . '"');
        header('Content-Length: ' . filesize($firstFile));
        readfile($firstFile);
        exit();
    }
} else {
    // ZipArchive not available, download first file
    $firstFile = $files[0];
    $fileName = basename($firstFile);
    
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . $fileName . '"');
    header('Content-Length: ' . filesize($firstFile));
    readfile($firstFile);
    exit();
}

if (!isset($createdFile) || !file_exists($createdFile)) {
    die('Failed to create archive. Downloading first file instead.');
}

// Update download count in XML
$materialsXmlFile = 'materials.xml';
if (file_exists($materialsXmlFile)) {
    $xml = simplexml_load_file($materialsXmlFile);
    foreach ($xml->material as $material) {
        if ((string)$material->folder === $folder) {
            $material->downloads = (int)$material->downloads + 1;
            break;
        }
    }
    $xml->asXML($materialsXmlFile);
}

// Send the zip file to the browser
header('Content-Type: application/zip');
header('Content-Disposition: attachment; filename="' . $zipFileName . '"');
header('Content-Length: ' . filesize($createdFile));
header('Pragma: no-cache');
header('Expires: 0');

readfile($createdFile);

// Delete the zip file after download
if (file_exists($createdFile)) {
    unlink($createdFile);
}

exit();
