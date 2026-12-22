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
		<?php if($related_tags || $related_exhibits || $related_tours): ?>
			<ul>
				<!-- exhibits -->
				<?php if($related_exhibits): ?>
				<li><span><?php echo $related_exhibits['label'];?>:</span>
					<?php echo $related_exhibits['display'];?>
				</li>
				<?php endif; ?>
				<!-- tours -->
				<?php if($related_tours): ?>
				<li><span><?php echo $related_tours['label'];?>:</span>
					<?php echo $related_tours['display'];?>
				</li>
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