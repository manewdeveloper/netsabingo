    <?php
require_once __DIR__ . '/error_page_template.php';

renderErrorPage([
    'code' => '404',
    'title' => 'Page Not Found',
    'message' => 'The page you’re looking for isn’t available or has been moved.',
    'eyebrow' => 'Lost in the cards?',
    'illustration' => 'assets/images/404.svg',
    'cause_text' => 'This URL may be outdated, mistyped, or the content was removed during a recent update.',
    'guidance_text' => 'Use the buttons below to head back to a known area or explore the current list of games.',
    'team_text' => 'We log every missing-page request and use it to clean old links and keep navigation accurate.',
    'recommendations' => [
        'Refresh the page or re-enter the URL.',
        'Return to the dashboard to pick another section.',
        'Let support know if you reached this page from an in-app link.'
    ],
    'actions' => [
        ['label' => 'Back to Home', 'href' => 'home.php', 'primary' => true],
        ['label' => 'View Games', 'href' => 'betamount.php'],
        ['label' => 'Contact Support', 'href' => 'contact.php'],
    ]
]);

