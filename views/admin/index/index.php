<?php
echo head(['title' => __('Enhanced Tags'), 'bodyclass' => 'enhanced-tags']);
?>

<?php echo flash(); ?>

<a class="full-width-mobile button green" href="<?php echo url('tag-enhancements/add'); ?>">
    <?php echo __('Add Tag Enhancement'); ?>
</a>

<?php if ($total_results): ?>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th scope="col"><?php echo __('Title'); ?></th>
                    <th scope="col"><?php echo __('Tag'); ?></th>
                    <th scope="col"><?php echo __('Landing Page'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($records as $record): ?>
                <?php $editUrl = url('tag-enhancements/edit/' . $record->id); ?>
                <tr>
                    <td class="record-info">
                        <span class="title">
                            <a href="<?php echo $editUrl; ?>"><?php echo html_escape($record->display_title ?: $record->tag_name); ?></a>
                        </span>
                        <?php if (!$record->is_published || in_array($record, $without_items, true)): ?>
                        <div class="labels">
                            <?php if (!$record->is_published): ?>
                            <span class="private label"><?php echo __('Private'); ?></span>
                            <?php endif; ?>
                            <?php if (in_array($record, $without_items, true)): ?>
                            <span class="label cte-no-items"><?php echo __('No matching items'); ?></span>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                        <ul class="action-links group">
                            <li><a class="edit" href="<?php echo $editUrl; ?>"><?php echo __('Edit'); ?></a></li>
                            <li><a class="delete-confirm" href="<?php echo url('tag-enhancements/delete-confirm/' . $record->id); ?>"><?php echo __('Delete'); ?></a></li>
                        </ul>
                    </td>
                    <td><a href="<?php echo html_escape(WEB_ROOT . '/items/browse?tags=' . urlencode($record->tag_name)); ?>"><?php echo html_escape($record->tag_name); ?></a></td>
                    <td>
                        <?php if ($record->slug): ?>
                        <a href="<?php echo WEB_ROOT . '/tag/' . html_escape($record->slug); ?>"><?php echo 'tag/'.html_escape($record->slug); ?></a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php echo pagination_links(); ?>

<?php elseif (isset($search_params)): ?>

    <p><?php echo __('The query returned no results.'); ?></p>

<?php else: ?>

    <p><?php echo __('You have no enhanced tags.'); ?></p>

<?php endif; ?>

<?php echo foot(); ?>
