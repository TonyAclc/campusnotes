<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Subjects
    |--------------------------------------------------------------------------
    |
    | Subject areas used to group study resources, keyed by a URL-safe slug.
    | CourseCatalogSeeder copies these into the subjects table. After that,
    | administrators manage subjects and courses from the admin area.
    |
    */

    'subjects' => [
        'computer-science' => 'Computer Science',
        'mathematics' => 'Mathematics',
        'biology' => 'Biology',
        'economics' => 'Economics',
        'psychology' => 'Psychology',
        'chemistry' => 'Chemistry',
    ],

    /*
    |--------------------------------------------------------------------------
    | Resource kinds
    |--------------------------------------------------------------------------
    |
    | The kinds of study material a student can share, keyed by the value that
    | is stored in the resources.kind column.
    |
    */

    'kinds' => [
        'lecture-notes' => 'Lecture notes',
        'reviewer' => 'Reviewer',
        'study-guide' => 'Study guide',
    ],

    /*
    |--------------------------------------------------------------------------
    | Uploads
    |--------------------------------------------------------------------------
    |
    | Which files can be uploaded, how large they may be, and which of them can
    | be previewed in the browser. Uploads are stored on the private "local"
    | disk and are only reachable through the authenticated note routes.
    |
    | Keep max_kilobytes below PHP's upload_max_filesize and post_max_size.
    |
    */

    'uploads' => [
        'disk' => env('CAMPUSNOTES_UPLOADS_DISK', 'local'),
        'directory' => 'resources',
        'extensions' => ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'txt', 'png', 'jpg', 'jpeg'],
        'previewable' => ['pdf', 'png', 'jpg', 'jpeg', 'txt'],
        'max_kilobytes' => 10240,
    ],

    /*
    |--------------------------------------------------------------------------
    | Report reasons
    |--------------------------------------------------------------------------
    |
    | The reasons a student can pick when reporting a note, keyed by the value
    | stored in reports.reason. "other" requires an explanation.
    |
    */

    'report_reasons' => [
        'copyright' => 'Copyright or plagiarism',
        'inappropriate' => 'Inappropriate or offensive',
        'spam' => 'Spam or misleading',
        'wrong-course' => 'Wrong course or subject',
        'broken-file' => 'File is broken or unreadable',
        'other' => 'Something else',
    ],

];
