<?php

return [
    'title' => env('SEO_TITLE', env('APP_NAME', 'DistoQA')),
    'description' => env(
        'SEO_DESCRIPTION',
        'DistoQA membantu tim membuat, mengelola, dan melacak quality assurance dengan lebih cepat dan akurat.'
    ),
    'keywords' => env('SEO_KEYWORDS', 'DistoQA, QA, quality assurance, testing, bug tracking'),
    'author' => env('SEO_AUTHOR', env('APP_NAME', 'DistoQA')),
    'type' => env('SEO_TYPE', 'website'),
    'twitter_site' => env('SEO_TWITTER_SITE'),
    'twitter_creator' => env('SEO_TWITTER_CREATOR'),
    'image' => env('SEO_IMAGE', env('APP_URL', 'http://localhost').'/images/og-default.png'),
];
