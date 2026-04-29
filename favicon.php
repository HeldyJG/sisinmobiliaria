<?php
header('Content-Type: image/svg+xml');
header('Cache-Control: public, max-age=86400');
readfile(__DIR__ . '/public/assets/img/favicon.svg');
