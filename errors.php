<?php
require_once __DIR__ . '/error_page_template.php';

$code = filter_input(INPUT_GET, 'code', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?: 'Error';
$title = filter_input(INPUT_GET, 'title', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?: 'Something went wrong';
$message = filter_input(INPUT_GET, 'message', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?: 'An unexpected error occurred.';
$illustration = filter_input(INPUT_GET, 'art', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?: 'assets/images/errors.svg';
$cause = filter_input(INPUT_GET, 'cause', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?: 'The system blocked this request because it did not receive the data it expected.';
$guidance = filter_input(INPUT_GET, 'do', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?: 'Repeat the last action after refreshing or sign out and back in to refresh your session.';
$team = filter_input(INPUT_GET, 'team', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?: 'Our support engineers are reviewing the error logs and will reach out if more details are needed.';

$recommendations = [
    'Reload the page or navigate back to the previous screen.',
    'Confirm your internet connection before re-submitting forms.',
    'Share the exact time and action with support if you need assistance.'
];

renderErrorPage([
    'code' => $code,
    'title' => $title,
    'message' => $message,
    'eyebrow' => 'NetSa Bingo',
    'illustration' => $illustration,
    'cause_text' => $cause,
    'guidance_text' => $guidance,
    'team_text' => $team,
    'recommendations' => $recommendations,
    'actions' => [
        ['label' => 'Back to Home', 'href' => 'home.php', 'primary' => true],
        ['label' => 'Try Again', 'href' => 'javascript:history.back();'],
        ['label' => 'Contact Support', 'href' => 'contact.php'],
    ]
]);

