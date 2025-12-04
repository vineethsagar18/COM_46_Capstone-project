<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $indexToDelete = isset($_POST['index']) ? intval($_POST['index']) : -1;
    $xmlFile = 'result.xml';

    if ($indexToDelete >= 0 && file_exists($xmlFile)) {
        $xml = simplexml_load_file($xmlFile);

        // Check if the index exists
        if (isset($xml->result[$indexToDelete])) {
            // Remove the result node
            $dom = new DOMDocument();
            $dom->preserveWhiteSpace = false;
            $dom->formatOutput = true;
            $dom->loadXML($xml->asXML());

            $xpath = new DOMXPath($dom);
            $resultNodes = $xpath->query('/results/result');

            if ($resultNodes->length > $indexToDelete) {
                $nodeToRemove = $resultNodes->item($indexToDelete);
                $nodeToRemove->parentNode->removeChild($nodeToRemove);

                // Save updated XML
                $dom->save($xmlFile);
            }
        }
    }

    // Redirect back to admin.php
    header('Location: admin.php');
    exit;
} else {
    echo 'Invalid request method.';
}
?>
