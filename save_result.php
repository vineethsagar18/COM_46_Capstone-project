<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'] ?? 'Guest';
    $score = $_POST['score'] ?? 0;
    $type = $_POST['type'] ?? 'guest';

    $xmlFile = 'result.xml';

    if (!file_exists($xmlFile)) {
        $xml = new SimpleXMLElement('<results></results>');
    } else {
        $xml = simplexml_load_file($xmlFile);
    }

    $result = $xml->addChild('result');
    $result->addChild('name', htmlspecialchars($name));
    $result->addChild('score', htmlspecialchars($score));
    $result->addChild('type', htmlspecialchars($type));
    $result->addChild('date', date('Y-m-d H:i:s'));

    // Format the XML with proper indentation
    $dom = new DOMDocument('1.0', 'UTF-8');
    $dom->preserveWhiteSpace = false;
    $dom->formatOutput = true;
    $dom->loadXML($xml->asXML());
    $dom->save($xmlFile);

    echo 'Result saved successfully';
} else {
    echo 'Invalid request';
}
?>