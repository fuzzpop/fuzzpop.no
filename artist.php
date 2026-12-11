<?php
require_once __DIR__ . '/functions.php';
$slug = $_GET['a'] ?? '';
$artist = is_string($slug) ? findArtist($slug) : null;
if ($artist === null) {
    http_response_code(404);
    $pageTitle = 'Artist not found';
} else {
    $pageTitle = $artist['name'];
    $artistSwipeUrls = array_map('artistPageUrl', loadArtists());
    $canonicalUrl = 'https://fuzzpop.no' . artistPageUrl($artist);
    $releaseCount = count(array_filter(loadReleases(), fn(array $release): bool => $release['artist'] === $artist['name']));
    $logoUrl = $artist['image'] === null ? null : $artist['image'] . '?v=' . filemtime(__DIR__ . $artist['image']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <?php require __DIR__ . '/head.php'; ?>
</head>
<body>
  <?php require __DIR__ . '/toc.php'; ?>
  <?php if ($artist === null): ?>
  <section class="standard colored prose content-frame"><h1>Artist not found</h1><p><a href="/artists">Show artists</a></p></section>
  <?php else: ?>
  <div class="top-line" id="artist-heading"><svg class="icons" aria-hidden="true"><use href="/icons.svg#person"></use></svg><h1><?php echo escapeHtml($artist['name']); ?></h1><svg class="icons" aria-hidden="true"><use href="/icons.svg#person"></use></svg></div>
  <article class="artist-card colored">
    <?php if ($logoUrl !== null): ?>
    <div class="artist-logo"><img src="<?php echo escapeHtml($logoUrl); ?>" alt="<?php echo escapeHtml($artist['name']); ?>"></div>
    <?php endif; ?>
    <div class="artist-links">
      <?php if (!empty($artist['url'])): ?>
      <a class="artist-link" href="<?php echo escapeHtml($artist['url']); ?>"><svg class="icons" aria-hidden="true"><use href="/icons.svg#world"></use></svg>Website</a>
      <?php endif; ?>
      <?php if (!empty($artist['soundcloud'])): ?>
      <a class="artist-link" href="<?php echo escapeHtml($artist['soundcloud']); ?>" title="SoundCloud"><svg class="icons" aria-hidden="true"><use href="/icons.svg#soundcloud"></use></svg>SoundCloud</a>
      <?php endif; ?>
      <?php if ($releaseCount > 0): ?>
      <a class="artist-link" href="/releases?artist=<?php echo rawurlencode($artist['name']); ?>"><svg class="icons" aria-hidden="true"><use href="/icons.svg#lp"></use></svg><?php echo $releaseCount; ?> <?php echo $releaseCount === 1 ? 'release' : 'releases'; ?></a>
      <?php else: ?>
      <span>No releases yet.</span>
      <?php endif; ?>
    </div>
  </article>
  <?php endif; ?>
  <?php if ($artist !== null): ?>
  <div hidden id="artist-swipe-pages"><?php foreach ($artistSwipeUrls as $url): ?><a href="<?php echo escapeHtml($url); ?>"<?php if ($url === artistPageUrl($artist)): ?> aria-current="page"<?php endif; ?>></a><?php endforeach; ?></div>
  <?php endif; ?>
  <?php require __DIR__ . '/footer.php'; ?>
</body>
</html>
