<?php
require_once __DIR__ . '/functions.php';
$releaseView = $releaseView ?? ($_GET['view'] ?? 'grid');
$artistFilter = $_GET['artist'] ?? '';
if (!is_string($releaseView) || !in_array($releaseView, ['grid', 'list', 'table'], true) || !is_string($artistFilter)) {
    http_response_code(400);
    $pageTitle = 'Invalid release view';
} else {
    $pageTitle = 'Releases';
}
$releases = loadReleases();
if ($artistFilter !== '' && is_string($artistFilter)) {
    $releases = array_filter($releases, fn(array $release): bool => $release['artist'] === $artistFilter);
}
if ($releaseView === 'list') {
    uasort($releases, function (array $a, array $b): int {
        $dateKey = fn(string $date): string => implode('-', array_reverse(explode('-', $date)));
        return strcmp($dateKey($b['date']), $dateKey($a['date']));
    });
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <?php require __DIR__ . '/head.php'; ?>
  <?php if ($releaseView === 'table'): ?>
  <script src="/sort_table.js" defer></script>
  <?php endif; ?>
</head>
<body>
  <?php require __DIR__ . '/toc.php'; ?>
  <?php if (http_response_code() === 400): ?>
  <section class="standard colored prose content-frame"><h1>Invalid release view</h1><p><a href="/releases">Show releases</a></p></section>
  <?php else: ?>
  <?php require __DIR__ . '/releases_toc.php'; ?>
  <div class="release-summary content-frame">
    <p class="page-summary"><?php echo count($releases); ?> releases<?php if ($artistFilter !== ''): ?> by <?php echo artistNameLink($artistFilter); ?>. <a href="/releases">Show all releases</a><?php endif; ?></p>
    <nav class="view-links" aria-label="Release views">
      <?php foreach (['grid' => 'Grid', 'list' => 'List', 'table' => 'Table'] as $view => $label):
          $query = ['view' => $view];
          if ($artistFilter !== '') { $query['artist'] = $artistFilter; }
      ?>
      <a data-view-control href="/releases?<?php echo escapeHtml(http_build_query($query, '', '&', PHP_QUERY_RFC3986)); ?>" title="<?php echo $label; ?>" aria-label="<?php echo $label; ?>"<?php if (($releaseView ?? '') === $view): ?> aria-current="page"<?php endif; ?>><svg class="icons" aria-hidden="true"><use href="/icons.svg#<?php echo 'view_' . $view; ?>"></use></svg></a>
      <?php endforeach; ?>
    </nav>
  </div>
  <?php if ($releaseView === 'table'): ?>
  <div class="table-scroll">
    <table class="sortable release-table">
      <thead><tr>
        <?php foreach (['Cover' => 'lp', 'Artist' => 'person', 'Title' => 'text', 'Catalogue number' => 'hash', 'Format' => 'tag', 'Release date' => 'calendar', 'Spotify' => 'spotify'] as $label => $icon): ?>
        <th<?php if ($label === 'Cover'): ?> data-table-photo-column="large"<?php endif; ?>><svg class="entry-metadata-icon" aria-hidden="true"><use href="/icons.svg#<?php echo $icon; ?>"></use></svg><?php echo $label; ?></th>
        <?php endforeach; ?>
      </tr></thead>
      <tbody>
      <?php foreach ($releases as $release): ?>
      <tr>
        <td data-table-photo><a href="/release?a=<?php echo escapeHtml($release['slug']); ?>"><img class="table-cover" src="<?php echo escapeHtml($release['thumbnail']); ?>" alt="<?php echo escapeHtml($release['title']); ?>"></a></td>
        <td><?php echo artistNameLink($release['artist']); ?></td>
        <td><a href="/release?a=<?php echo escapeHtml($release['slug']); ?>"><?php echo escapeHtml($release['title']); ?></a></td>
        <td><?php echo escapeHtml($release['catalogue']); ?></td>
        <td><?php echo escapeHtml($release['format']); ?></td>
        <td><?php echo escapeHtml($release['date']); ?></td>
        <td><?php if ($release['spotify'] !== ''): ?><a href="<?php echo escapeHtml($release['spotify']); ?>" title="Spotify" aria-label="Spotify"><svg class="icons" aria-hidden="true"><use href="/icons.svg#spotify"></use></svg></a><?php endif; ?></td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php else: ?>
  <div class="release-grid<?php if ($releaseView === 'list'): ?> release-list<?php endif; ?>">
    <?php foreach ($releases as $release): ?>
    <article class="release-card colored">
      <a class="release-cover" href="/release?a=<?php echo escapeHtml($release['slug']); ?>"><picture><source media="(max-width: 799px)" srcset="<?php echo escapeHtml($release['cover']); ?>"><img src="<?php echo escapeHtml($release['thumbnail']); ?>" alt="<?php echo escapeHtml($release['title']); ?>"></picture></a>
      <div class="entry-text">
        <h2><a href="/release?a=<?php echo escapeHtml($release['slug']); ?>"><?php echo escapeHtml($release['title']); ?></a></h2>
        <p><?php echo artistNameLink($release['artist']); ?></p>
        <?php if ($releaseView === 'list'): ?>
        <dl>
          <?php foreach (['catalogue' => ['Catalogue number', 'hash'], 'format' => ['Format', 'tag'], 'duration' => ['Duration', 'clock'], 'date' => ['Release date', 'calendar']] as $field => [$label, $icon]): if ($release[$field] === '') { continue; } ?>
          <div><dt><svg class="entry-metadata-icon" aria-hidden="true"><use href="/icons.svg#<?php echo $icon; ?>"></use></svg><?php echo $label; ?></dt><dd><?php echo escapeHtml($release[$field]); ?></dd></div>
          <?php endforeach; ?>
        </dl>
        <?php endif; ?>
      </div>
    </article>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
  <?php if ($releases === []): ?><p class="prose content-frame">No releases found.</p><?php endif; ?>
  <?php endif; ?>
  <?php require __DIR__ . '/footer.php'; ?>
</body>
</html>
