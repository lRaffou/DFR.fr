<?php
function renderProjectLinks(array $links, string $name): void
{
    $icons = ['Instagram' => 'fa-instagram', 'TikTok' => 'fa-tiktok'];
    ?>
    <div class="dfrProjectLinks">
        <?php foreach ($links as $label => $url): ?>
            <?php $icon = $icons[$label] ?? null; ?>
            <a href="<?= htmlspecialchars($url) ?>" target="_blank" rel="noopener noreferrer"
                aria-label="<?= htmlspecialchars($label . ' — ' . $name) ?>"<?= $icon ? ' class="dfrProjectSocial" title="' . htmlspecialchars($label) . '"' : '' ?>>
                <?php if ($icon): ?>
                    <i class="fab <?= $icon ?>" aria-hidden="true"></i>
                <?php else: ?>
                    <?= htmlspecialchars($label) ?> <i class="fas fa-arrow-up-right-from-square" aria-hidden="true"></i>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
    </div>
    <?php
}

function renderHomeProjects(array $projects): string
{
    ob_start(); ?>
    <section class="homeSection homeNights" aria-labelledby="projects-title">
        <div class="homeSectionHeading">
            <h2 id="projects-title">Les soirées</h2>
            <a href="/controller/evenement.php#past-events-title">Archives <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
        </div>
        <div class="dfrProjectGrid">
            <?php foreach ($projects as $id => $project): ?>
                <?php if (!isset($project['summary'])) { continue; } ?>
                <a class="homeNight" id="<?= htmlspecialchars($id) ?>" href="/controller/evenement.php#<?= rawurlencode($id) ?>">
                    <img src="<?= htmlspecialchars($project['photo']) ?>" alt="" loading="lazy" decoding="async">
                    <div>
                        <h3><?= htmlspecialchars($project['name']) ?> <i class="fas fa-arrow-right" aria-hidden="true"></i></h3>
                        <p><?= htmlspecialchars($project['summary']) ?></p>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </section>
    <?php return ob_get_clean();
}
