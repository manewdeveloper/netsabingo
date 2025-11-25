<?php
require_once __DIR__ . '/error_page_template.php';

renderErrorPage([
    'code' => '500',
    'title' => 'Internal Server Error',
    'message' => 'We ran into an unexpected issue processing your request. Our team has been notified.',
    'eyebrow' => 'Something broke',
    'illustration' => 'assets/images/500.svg',
    'cause_text' => 'A server-side task hit an unexpected condition, often due to heavy traffic, a timeout, or a bug we are already tracking.',
    'guidance_text' => 'It’s usually safe to retry the action in a few seconds or return to the dashboard and start again.',
    'team_text' => 'Error reports are streamed to our monitoring tool in real time, so an engineer will review this spike and push a fix if needed.',
    'recommendations' => [
        'Refresh the page to retry the last action.',
        'If the issue repeats, capture the time and steps and share them with support.',
        'Avoid repeating wallet transactions until the page loads successfully.'
    ],
    'actions' => [
        ['label' => 'Return to Dashboard', 'href' => 'home.php', 'primary' => true],
        ['label' => 'Try Again', 'href' => 'javascript:location.reload();'],
        ['label' => 'Contact Support', 'href' => 'contact.php'],
    ]
]);

