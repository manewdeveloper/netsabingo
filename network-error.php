<?php
require_once __DIR__ . '/error_page_template.php';

renderErrorPage([
    'code' => 'Network',
    'title' => 'Connection Interrupted',
    'message' => 'We can’t reach the NetSa Bingo servers right now. Check your connection and try again.',
    'eyebrow' => 'Uh oh, offline',
    'illustration' => 'assets/images/network-error.svg',
    'cause_text' => 'Your browser lost contact with our servers. This usually stems from a weak connection, restrictive firewall, or a VPN/proxy blocking requests.',
    'guidance_text' => 'Confirm you are online and, if possible, switch to a more stable network before retrying.',
    'team_text' => 'We continuously monitor regional connectivity, so if an ISP or data center has an outage we will reroute and post an update on the status page.',
    'recommendations' => [
        'Toggle Wi‑Fi or mobile data off and on, then reload.',
        'Pause VPNs or ad blockers that might filter requests.',
        'Visit the status page to see if we announced maintenance.'
    ],
    'actions' => [
        ['label' => 'Retry Connection', 'href' => 'javascript:location.reload();', 'primary' => true],
        ['label' => 'Status Page', 'href' => 'status.php'],
        ['label' => 'Contact Support', 'href' => 'contact.php'],
    ],
    'show_retry' => true,
    'retry_label' => 'Reload Page',
    'retry_href' => 'javascript:location.reload();'
]);
