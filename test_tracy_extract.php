<?php
$html = file_get_contents('tracy_output.html');
$text = strip_tags($html);
// Clean up excessive whitespace
$text = preg_replace('/\s+/', ' ', $text);
echo substr(trim($text), 0, 1500);
