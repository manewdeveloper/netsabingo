<?php
/**
 * Shared template for NetSa Bingo error pages.
 *
 * Usage:
 *   require_once __DIR__ . '/error_page_template.php';
 *   renderErrorPage([
 *       'code' => '404',
 *       'title' => 'Page Not Found',
 *       'message' => '...',
 *       'illustration' => 'assets/errors/404.svg',
 *       'actions' => [
 *           ['label' => 'Go Home', 'href' => 'home.php', 'primary' => true],
 *           ['label' => 'Contact Support', 'href' => 'contact.php']
 *       ],
 *   ]);
 */

if (!function_exists('renderErrorPage')) {
    function renderErrorPage(array $options = []): void
    {
        $code = htmlspecialchars($options['code'] ?? 'Error');
        $title = htmlspecialchars($options['title'] ?? 'Something went wrong');
        $message = htmlspecialchars($options['message'] ?? 'An unexpected issue occurred. Please try again.');
        $eyebrow = htmlspecialchars($options['eyebrow'] ?? 'NetSa Bingo');
        $illustration = htmlspecialchars($options['illustration'] ?? 'assets/images/errors.svg');
        $causeHeading = htmlspecialchars($options['cause_heading'] ?? 'Why this happened');
        $causeText = htmlspecialchars($options['cause_text'] ?? '');
        $guidanceHeading = htmlspecialchars($options['guidance_heading'] ?? 'What you can do');
        $guidanceText = htmlspecialchars($options['guidance_text'] ?? '');
        $teamHeading = htmlspecialchars($options['team_heading'] ?? 'What we’re doing');
        $teamText = htmlspecialchars($options['team_text'] ?? '');
        $recommendations = $options['recommendations'] ?? [];
        $supportEmail = htmlspecialchars($options['support_email'] ?? 'support@netsabingo.et');
        $actions = $options['actions'] ?? [
            ['label' => 'Go Home', 'href' => 'home.php', 'primary' => true],
            ['label' => 'Contact Support', 'href' => 'contact.php']
        ];
        $showRetry = $options['show_retry'] ?? false;
        $retryLabel = htmlspecialchars($options['retry_label'] ?? 'Try Again');
        $retryLink = htmlspecialchars($options['retry_href'] ?? 'javascript:location.reload();');

        ?>
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title><?= $code ?> – <?= $title ?> | NetSa Bingo</title>
            <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
            <style>
                :root {
                    --bg-primary: #0a192f;
                    --bg-secondary: #172a45;
                    --bg-card: rgba(23, 42, 69, 0.85);
                    --text-primary: #ffffff;
                    --text-secondary: #8892b0;
                    --text-muted: #94a3b8;
                    --accent-green: #22c55e;
                    --accent-gold: #fbbf24;
                    --accent-red: #f87171;
                    --border-color: rgba(255, 255, 255, 0.1);
                }

                * {
                    margin: 0;
                    padding: 0;
                    box-sizing: border-box;
                }

                body {
                    font-family: 'Inter', sans-serif;
                    background: radial-gradient(circle at top, #102a52, #050c16 60%);
                    color: var(--text-primary);
                    min-height: 100vh;
                    display: flex;
                    flex-direction: column;
                }

                header {
                    padding: 24px 32px;
                    display: flex;
                    align-items: center;
                    justify-content: space-between;
                }

                .logo {
                    display: flex;
                    align-items: center;
                    gap: 12px;
                }

                .logo-circle {
                    width: 40px;
                    height: 40px;
                    border-radius: 12px;
                    background: var(--accent-green);
                    color: var(--bg-primary);
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    font-weight: 700;
                    font-size: 20px;
                    border: 2px solid rgba(255, 255, 255, 0.2);
                }

                .logo span {
                    font-weight: 700;
                    font-size: 18px;
                    letter-spacing: 0.08em;
                    color: var(--text-primary);
                }

                main {
                    flex: 1;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    padding: 40px 16px 80px;
                }

                .error-layout {
                    width: 100%;
                    max-width: 960px;
                    display: grid;
                    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
                    gap: 40px;
                    padding: 20px;
                }

                .error-panel {
                    background: var(--bg-card);
                    border: 1px solid var(--border-color);
                    border-radius: 24px;
                    padding: 40px;
                    display: flex;
                    flex-direction: column;
                    gap: 24px;
                }

                .error-info .eyebrow {
                    text-transform: uppercase;
                    letter-spacing: 0.35em;
                    font-size: 12px;
                    font-weight: 600;
                    color: var(--accent-gold);
                }

                .error-code {
                    font-size: 64px;
                    font-weight: 700;
                    color: var(--accent-green);
                    margin: 16px 0 8px;
                }

                .error-title {
                    font-size: 32px;
                    font-weight: 700;
                    margin-bottom: 12px;
                }

                .error-message {
                    color: var(--text-secondary);
                    font-size: 16px;
                    line-height: 1.6;
                    margin-bottom: 24px;
                }

                .action-buttons {
                    display: flex;
                    flex-wrap: wrap;
                    gap: 12px;
                }

                .action-buttons a {
                    text-decoration: none;
                    border-radius: 10px;
                    padding: 12px 20px;
                    font-weight: 600;
                    border: 1px solid var(--border-color);
                    color: var(--text-primary);
                    background: transparent;
                }

                .action-buttons a.primary {
                    background: var(--accent-green);
                    border-color: var(--accent-green);
                    color: #041221;
                }

                .action-buttons a:hover {
                    opacity: 0.9;
                }

                .error-visual {
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    background: #0f274a;
                    border-radius: 18px;
                    border: 1px solid rgba(255, 255, 255, 0.05);
                    padding: 24px;
                }

                .error-visual img {
                    width: 100%;
                    max-width: 320px;
                    height: auto;
                }

                .detail-block {
                    display: flex;
                    flex-direction: column;
                    gap: 12px;
                }

                .detail-block h2 {
                    font-size: 15px;
                    text-transform: uppercase;
                    letter-spacing: 0.15em;
                    color: var(--text-muted);
                }

                .detail-block p {
                    color: var(--text-secondary);
                    line-height: 1.6;
                }

                .recommendations {
                    list-style: disc;
                    margin-left: 20px;
                    color: var(--text-secondary);
                    line-height: 1.5;
                }

                .support-note {
                    margin-top: 32px;
                    font-size: 14px;
                    color: var(--text-muted);
                }

                .support-note a {
                    color: var(--accent-green);
                    text-decoration: none;
                    font-weight: 600;
                }

                @media (max-width: 768px) {
                    header {
                        flex-direction: column;
                        gap: 12px;
                        text-align: center;
                    }

                    .error-layout {
                        padding: 0;
                        gap: 20px;
                    }

                    .error-code {
                        font-size: 48px;
                    }

                    .error-title {
                        font-size: 24px;
                    }

                    .action-buttons {
                        flex-direction: column;
                    }

                    .action-buttons a {
                        width: 100%;
                        text-align: center;
                    }

                    .error-visual {
                        order: -1;
                        border-top-left-radius: 24px;
                        border-top-right-radius: 24px;
                    }

                    .error-panel {
                        padding: 28px 24px;
                    }
                }
            </style>
        </head>
        <body>
            <header>
                <div class="logo">
                    <div class="logo-circle">N</div>
                    <span>NetSa Bingo</span>
                </div>
            </header>
            <main>
                <section class="error-layout">
                    <div class="error-panel">
                        <div class="error-info">
                            <p class="eyebrow"><?= $eyebrow ?></p>
                            <div class="error-code"><?= $code ?></div>
                            <h1 class="error-title"><?= $title ?></h1>
                            <p class="error-message"><?= $message ?></p>
                        </div>

                        <div class="detail-block">
                            <?php if ($causeText): ?>
                                <div>
                                    <h2><?= $causeHeading ?></h2>
                                    <p><?= $causeText ?></p>
                                </div>
                            <?php endif; ?>

                            <?php if ($guidanceText): ?>
                                <div>
                                    <h2><?= $guidanceHeading ?></h2>
                                    <p><?= $guidanceText ?></p>
                                </div>
                            <?php endif; ?>

                            <?php if (!empty($recommendations)): ?>
                                <ul class="recommendations">
                                    <?php foreach ($recommendations as $item): ?>
                                        <li><?= htmlspecialchars($item) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>

                            <?php if ($teamText): ?>
                                <div>
                                    <h2><?= $teamHeading ?></h2>
                                    <p><?= $teamText ?></p>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="action-buttons">
                            <?php foreach ($actions as $action): ?>
                                <?php
                                $label = htmlspecialchars($action['label']);
                                $href = htmlspecialchars($action['href']);
                                $isPrimary = !empty($action['primary']);
                                ?>
                                <a href="<?= $href ?>" class="<?= $isPrimary ? 'primary' : '' ?>"><?= $label ?></a>
                            <?php endforeach; ?>
                            <?php if ($showRetry): ?>
                                <a href="<?= $retryLink ?>"><?= $retryLabel ?></a>
                            <?php endif; ?>
                        </div>

                        <p class="support-note">
                            Need help? Email <a href="mailto:<?= $supportEmail ?>"><?= $supportEmail ?></a>.
                        </p>
                    </div>

                    <div class="error-visual">
                        <img src="<?= $illustration ?>" alt="<?= $title ?>">
                    </div>
                </section>
            </main>
        </body>
        </html>
        <?php
    }
}

