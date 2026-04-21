<?php
$html = file_get_contents('tracy_output.html');
if (preg_match('/<title>(.*?)<\/title>/', $html, $m)) echo "TITLE: " . $m[1] . "\n";
if (preg_match('/<h1[^>]*>(.*?)<\/h1>/s', $html, $m)) echo "H1: " . trim(strip_tags($m[1])) . "\n";
