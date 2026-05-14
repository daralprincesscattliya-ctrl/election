<?php
// Generate a simple SVG default avatar as PNG placeholder
header('Content-Type: image/svg+xml');
echo '<svg xmlns="http://www.w3.org/2000/svg" width="80" height="80" viewBox="0 0 80 80">
  <circle cx="40" cy="40" r="40" fill="#333"/>
  <circle cx="40" cy="30" r="14" fill="#666"/>
  <ellipse cx="40" cy="70" rx="22" ry="16" fill="#666"/>
</svg>';
