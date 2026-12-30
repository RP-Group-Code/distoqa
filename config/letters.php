<?php

return [
    'company_name' => env('LETTERS_COMPANY_NAME', env('APP_NAME', 'DistoQA')),
    'company_branch' => env('LETTERS_COMPANY_BRANCH', ''),
    'company_address' => env('LETTERS_COMPANY_ADDRESS', ''),
    'company_phone' => env('LETTERS_COMPANY_PHONE', ''),
    'company_fax' => env('LETTERS_COMPANY_FAX', ''),
    'company_website' => env('LETTERS_COMPANY_WEBSITE', ''),
    'form_code' => env('LETTERS_FORM_CODE', ''),
    'priority_label' => env('LETTERS_PRIORITY_LABEL', 'SEGERA'),
    'logo_path' => env('LETTERS_LOGO_PATH', 'images/logo-distoqa.png'),
];
