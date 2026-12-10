<?php

return [
    // The largest upload, in kilobytes. The server must allow it too:
    // PHP's upload_max_filesize and post_max_size, and nginx's client_max_body_size.
    'max_upload_kb' => (int) env('TESTAPP_MAX_UPLOAD_KB', 65536),
];
