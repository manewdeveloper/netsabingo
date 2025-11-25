<?php
require_once __DIR__ . '/error_page_template.php';

renderErrorPage([
    'code' => '403',
    'title' => 'Access Denied',
    'message' => 'You tried to open an area that requires additional permissions.',
    'eyebrow' => 'Permission restricted',
    'illustration' => 'assets/images/access-denial.svg',
    'cause_text' => 'Your account is signed in, but this page is limited to moderators, admins, or the owner of the requested resource.',
    'guidance_text' => 'Double-check that you are using the correct account or return to the dashboard to continue playing.',
    'team_text' => 'If you need access, reach out to support and we will confirm your role, then unlock the feature if appropriate.',
    'recommendations' => [
        'Make sure you are logged in to the right profile.',
        'Ask your team lead to grant the relevant permission.',
        'Contact support if you believe this block is in error.'
    ],
    'actions' => [
        ['label' => 'Back to Home', 'href' => 'home.php', 'primary' => true],
        ['label' => 'Switch Account', 'href' => 'logout.php'],
        ['label' => 'Contact Support', 'href' => 'contact.php'],
    ]
]);

