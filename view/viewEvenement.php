<?php
require_once __DIR__ . '/../model/event-calendar.php';
require_once __DIR__ . '/../model/events-feed.php';
require_once __DIR__ . '/../components/projects.php';

function renderEventPoster(array $event): void
{
    $escape = static fn($value) => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    ?>
    <picture>
        <?php if (isset($event['mobile_thumbnail'])): ?>
            <source media="(max-width: 700px)" srcset="<?= $escape($event['mobile_thumbnail']) ?>">
        <?php endif; ?>
        <img src="<?= $escape($event['thumbnail'] ?? $event['image']) ?>" alt="" loading="lazy" decoding="async">
    </picture>
    <?php
}

function renderEventArchiveCard(array $event, bool $past): string
{
    $escape = static fn($value) => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    $statusLabel = ['cancelled' => 'Annulé', 'postponed' => 'Reporté', 'rescheduled' => 'Date modifiée'][$event['status'] ?? 'scheduled'] ?? null;
    $name = $event['project'] . ' · ' . $event['title'];
    $sourceLabel = dfrShotgunEventUrl($event['url']) !== null ? 'Voir sur Shotgun' : 'Voir l’annonce';
    $source = [$sourceLabel => $event['url']];
    $media = $event['media'] ?? [];
    $hasProgramme = $event['description'] !== '' || $event['lineup'] !== '' || $media;
    $programmeLinks = $past ? $source + $media : $media;
    ob_start(); ?>
    <article class="dfrEventCard" data-project="<?= $escape($event['project']) ?>"
        aria-label="<?= $escape(($past ? 'Archive' : 'Agenda') . ' · ' . $name) ?>">
        <a class="dfrEventPoster" href="<?= $escape($event['image']) ?>" target="_blank" rel="noopener noreferrer" aria-label="Voir l’affiche de <?= $escape($name) ?>">
            <?php renderEventPoster($event); ?>
        </a>
        <div class="dfrEventContent">
            <div>
                <p class="dfrEyebrow"><?= $escape($event['project']) ?><?php if ($statusLabel !== null): ?> · <strong><?= $statusLabel ?></strong><?php endif; ?></p>
                <h3><?= $escape($event['title']) ?></h3>
            </div>
            <div>
                <p class="dfrEventDate"><time datetime="<?= $escape($event['start']) ?>"><?= $escape($event['date']) ?></time></p>
                <p class="dfrEventVenue"><?= $escape($event['venue']) ?></p>
            </div>
            <?php if (!$past || !$hasProgramme) { renderProjectLinks($source, $name); } ?>
        </div>
        <?php if ($hasProgramme): ?>
            <details class="dfrEventDetails"<?= $past ? '' : ' open' ?>>
                <summary>
                    <?= $media ? 'Programme et images' : 'Programme' ?>
                    <i class="fas fa-plus" aria-hidden="true"></i>
                    <i class="fas fa-minus" aria-hidden="true"></i>
                </summary>
                <div class="dfrEventDetailsBody">
                    <?php if ($event['description'] !== ''): ?>
                        <p><?= $escape($event['description']) ?></p>
                    <?php endif; ?>
                    <?php if ($event['lineup'] !== ''): ?>
                        <p class="dfrEventLineup"><strong>À l’affiche</strong> · <?= $escape($event['lineup']) ?></p>
                    <?php endif; ?>
                    <?php if ($programmeLinks) { renderProjectLinks($programmeLinks, $name); } ?>
                </div>
            </details>
        <?php endif; ?>
    </article>
    <?php return ob_get_clean();
}

function renderEvenement()
{
    $calendar = dfrEventCalendar(dfrEvents());
    $projects = require __DIR__ . '/../model/projects.php';
    $shotgunProjects = array_filter($projects, static fn(array $project) => isset($project['links']['Shotgun']));
    $escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    ob_start(); ?>
    <main class="mainEvent editorialPage" id="main-content" tabindex="-1">
        <header class="editorialHeader">
            <h1>Événements</h1>
            <nav class="dfrEventJump" aria-label="Sur cette page">
                <?php foreach ($shotgunProjects as $id => $project): ?>
                    <a href="#<?= $escape($id) ?>"><?= $escape($project['name']) ?></a>
                <?php endforeach; ?>
                <a href="#past-events-title">Archives</a>
            </nav>
        </header>
        <section class="dfrEventSection" aria-labelledby="next-events-title">
            <div class="editorialSectionHeading">
                <h2 id="next-events-title"><?= $calendar['upcoming'] ? 'Prochaines dates' : 'Agenda' ?></h2>
            </div>
            <?php if ($calendar['upcoming']): ?>
                <div class="dfrEventGrid">
                    <?php foreach ($calendar['upcoming'] as $event) { echo renderEventArchiveCard($event, false); } ?>
                </div>
            <?php endif; ?>
            <div class="dfrEventGrid dfrShotgunGrid">
                <?php foreach ($shotgunProjects as $id => $project): ?>
                    <?php
                    $shotgun = $project['links']['Shotgun'];
                    $links = ['Voir sur Shotgun' => $shotgun] + array_diff_key($project['links'], ['Shotgun' => true]);
                    ?>
                    <article class="dfrProject--<?= $escape($id) ?> dfrEventConcept" id="<?= $escape($id) ?>" aria-labelledby="<?= $escape($id) ?>-title">
                        <div class="dfrEventConceptIntro">
                            <?php if (isset($project['scene'])): ?>
                                <img class="dfrEventScene" src="<?= $escape($project['scene']) ?>" alt="" decoding="async">
                            <?php endif; ?>
                            <div class="dfrEventConceptText">
                                <h3 id="<?= $escape($id) ?>-title"><?= $escape($project['name']) ?></h3>
                                <p class="dfrProjectDescription"><?= $escape($project['description']) ?></p>
                                <?php renderProjectLinks($links, $project['name']); ?>
                            </div>
                        </div>
                        <div class="dfrShotgunAgenda">
                            <iframe src="<?= $escape($shotgun . '?embedded=1&ui=dark') ?>"
                                title="Agenda Shotgun de <?= $escape($project['name']) ?>" loading="lazy"
                                sandbox="allow-scripts allow-same-origin allow-forms allow-popups allow-popups-to-escape-sandbox allow-top-navigation-by-user-activation"></iframe>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
        <section class="dfrEventSection" aria-labelledby="past-events-title">
            <div class="editorialSectionHeading">
                <h2 id="past-events-title">Archives</h2>
            </div>
            <div class="dfrEventGrid dfrEventArchiveGrid">
                <?php foreach ($calendar['past'] as $event) { echo renderEventArchiveCard($event, true); } ?>
            </div>
        </section>
    </main>
    <?php return ob_get_clean();
}
