<?php
$html = file_get_contents('ngrok_tracy.html');
$doc = new DOMDocument();
@$doc->loadHTML($html);
$xpath = new DOMXPath($doc);
$nodes = $xpath->query('//div[@id="tracy-error"] | //h1 | //h2 | //p');
foreach($nodes as $n){
    echo substr(trim($n->textContent), 0, 300) . "\n";
}
