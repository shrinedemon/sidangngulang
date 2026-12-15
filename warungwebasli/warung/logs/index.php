<?php
// Proteksi ganda jika modul Apache mod_authz_core tidak aktif
http_response_code(403);
header('HTTP/1.1 403 Forbidden');
exit('403 Forbidden - Access Denied');
