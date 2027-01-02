<?php if (!empty($seriesCategories)): ?>
<nav class="cluster">
<h2><?php echo h($seriesHeading); ?></h2>
<ul class="series">
<?php foreach ($seriesCategories as $series): ?>
<li><a class="tag" href="<?php echo h($series['url']); ?>"><?php echo h($series['title'] . $series['byline']); ?></a></li>
<?php endforeach; ?>
</ul>
</nav>
<?php endif; ?>
</main>
<footer>
<span>&#169; <?php echo date('Y'); ?> G55.CO</span>
<a href="/privacy-policy.php">Privacy &amp; Contact</a>
</footer>
