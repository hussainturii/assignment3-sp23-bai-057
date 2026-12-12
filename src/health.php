<?php
require 'db.php';
try { database()->query('SELECT 1'); echo 'ok'; }
catch (Throwable $error) { http_response_code(503); echo 'unavailable'; }
