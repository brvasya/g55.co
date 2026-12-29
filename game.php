<?php require_once 'app/game_pre.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo h($title); ?></title>
<meta name="description" content="<?php echo h($metaDesc); ?>">
<link rel="canonical" href="<?php echo h($canonical); ?>">
<link rel="image_src" href="<?php echo h($imageSrc); ?>">
<?php include 'head.php'; ?>
</head>

<body>
<?php include 'header.php'; ?>
<main>
<article class="game">
<section class="description <?php echo rawurlencode($cid); ?>">
<h1><?php echo h($h1); ?><?php if (!empty($page['creator'])): ?><span> by <a href="/"><?php echo h($page['creator']); ?></a></span><?php endif; ?></h1>
<p><?php echo h($desc); ?></p>
</section>
<div class="embed">
<button class="embed-action" type="button" title="Copy embed URL">
<span class="copy-default">Copy embed URL</span><span class="copy-success">Copied!</span>
</button>
<span id="embed-status" role="status"></span>
<button class="fullscreen" onclick="document.querySelector('.embed iframe')?.requestFullscreen();" title="Fullscreen"></button>
<iframe src="<?php echo h($iframeSrc); ?>" scrolling="no" allow="fullscreen"></iframe>
</div>
<aside class="tower_r">
<div class="grid">
<?php foreach ($sidebarGames as $p): ?>
<?php $categoryName = $p['categories'][0] ?? ''; ?>
<a class="thumbnail" style="background-image: url(<?php echo h('/thumbs/' . substr($p['id'], 0, 2) . '/' . $p['id'] . '.webp'); ?>);" href="<?php echo h(game_path($p['id'])); ?>">
<span class="<?php echo h(category_id_from_name($categoryName)); ?>"><?php echo h($p['title']); ?> <small><?php echo h($categoryName); ?></small></span>
</a>
<?php endforeach; ?>
</div>
<a class="tag play" href="/">More Games</a>
</aside>
</article>
<nav class="pagination">
<?php if ($prevUrl): ?>
<a class="tag" href="<?php echo h($prevUrl); ?>">Prev: <?php echo h($prevTitle); ?></a>
<?php endif; ?>
<?php if ($nextUrl): ?>
<a class="tag" href="<?php echo h($nextUrl); ?>">Next: <?php echo h($nextTitle); ?></a>
<?php endif; ?>
</nav>
<?php if ($seriesLinks): ?>
<nav class="cluster">
<h2>More <a href="/?c=<?php echo rawurlencode($cid); ?>&t=<?php echo rawurlencode(series_cluster_key($currentSeriesCluster)); ?>"><?php echo h($currentSeriesTitle); ?> Games</a></h2>
<section class="grid">
<?php foreach ($seriesLinks as $p): ?>
<a class="thumbnail" style="background-image: url(<?php echo h('/thumbs/' . substr($p['id'], 0, 2) . '/' . $p['id'] . '.webp'); ?>);" href="<?php echo h(game_path($p['id'])); ?>"><span class="<?php echo rawurlencode($cid); ?>"><?php echo h($p['title']); ?></span></a>
<?php endforeach; ?>
</section>
</nav>
<?php endif; ?>
<?php if ($categoryLinks): ?>
<nav class="cluster">
<h2>More <a href="/?c=<?php echo rawurlencode($cid); ?>"><?php echo h($cat['name']); ?> Games</a></h2>
<section class="grid">
<?php foreach ($categoryLinks as $p): ?>
<a class="thumbnail" style="background-image: url(<?php echo h('/thumbs/' . substr($p['id'], 0, 2) . '/' . $p['id'] . '.webp'); ?>);" href="<?php echo h(game_path($p['id'])); ?>"><span class="<?php echo rawurlencode($cid); ?>"><?php echo h($p['title']); ?></span></a>
<?php endforeach; ?>
</section>
</nav>
<?php endif; ?>
<?php include 'footer.php'; ?>
</body>
</html>
