<section class="cte-content">
	<style>
		.cte-content {
			padding: 0.5lh;
		}
		.cte-content h2{
			margin: 0.5lh 0;
		}
		.cte-content p{
			margin-bottom: 0.5lh;
		}
		.cte-content ul{
			list-style-type: none;
			list-style-position: inside;
			padding: 0 0 1lh;
		}
		.cte-content ul > li > span {
			font-weight: bold;
		}
	</style>
	<div>
		<?php if($title): ?>
		<h2><?php echo $title; ?></h2>
		<?php endif; ?>
		<?php if($content): ?>
		<div>
			<?php echo $content; ?>
		</div>
		<?php endif; ?>
		<?php if($related_tags || $related_exhibit || $related_tour): ?>
			<ul>
				<!-- exhibits -->
				<?php if($related_exhibit): ?>
				<li><span><?php echo $related_exhibit['label'];?>:</span>
				<a href="<?php echo html_escape($related_exhibit['record_url']); ?>">
					<?php echo $related_exhibit['display_title'];?>
				</a></li>
				<?php endif; ?>
				<!-- tours -->
				<?php if($related_tour): ?>
				<li><span><?php echo $related_tour['label'];?>:</span>
				<a href="<?php echo html_escape($related_tour['record_url']); ?>">
					<?php echo $related_tour['display_title'];?>
				</a></li>
				<?php endif; ?>
				<!-- tags -->
				<?php if($related_tags): ?>
				<li><span><?php echo $related_tags['label'];?>:</span>
					<?php echo $related_tags['tag_display'];?>
				</li>
				<?php endif; ?>
			</ul>
		<?php endif; ?>	
	</div>
</section>