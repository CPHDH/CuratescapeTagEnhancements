<?php
$is_edit = isset($record) && $record->id;
$tag_name = $is_edit ? $record->tag_name : '';
$title = $is_edit ? $record->display_title : '';
$content = $is_edit ? $record->content : '';
$slug = $is_edit ? $record->slug : '';
$featured = $is_edit && $record->featured_item_id ? (int) $record->featured_item_id : '';
$featured_item = $featured ? get_record_by_id('Item', $featured) : null;
$featured_label = $featured_item ? CuratescapeTagEnhancementsPlugin::itemLabel($featured_item) : ($featured ? __('Item #%d (not found)', $featured) : '');
$rel_tags = $is_edit ? $record->related_tags : '';
$published = $is_edit ? (bool) $record->is_published : false;
$delimiter = '<code>' . html_escape(get_option('tag_delimiter')) . '</code>';
?>

<section class="edit-group seven columns alpha">

<div class="field required">
    <div class="two columns alpha">
        <label for="tag_name"><?php echo __('Tag'); ?></label>
    </div>
    <div class="inputs five columns omega">
        <input type="text" name="tag_name" id="tag_name"
               value="<?php echo html_escape($tag_name); ?>" required>
        <p class="explanation"><?php echo __('Enter the tag name(s). Tags separated by %s will match records having all listed tags (i.e. both rather than either).', $delimiter); ?></p>
    </div>
</div>

<div class="field">
    <div class="two columns alpha">
        <label for="display_title"><?php echo __('Title'); ?></label>
    </div>
    <div class="inputs five columns omega">
        <input type="text" name="display_title" id="display_title"
               value="<?php echo html_escape($title); ?>">
        <p class="explanation"><?php echo __('Enter a heading to display above the main text. Defaults to the tag name if left blank.'); ?></p>
    </div>
</div>

<div class="field">
    <div class="two columns alpha">
        <label for="enhancement_content"><?php echo __('Text'); ?></label>
    </div>
    <div class="inputs five columns omega">
        <p class="explanation">
            <?php echo __('Add text to provide context or other information related to the configured tag.'); ?>
        </p>
        <textarea name="content" id="enhancement_content" cols="50" rows="25"><?php echo html_escape($content); ?></textarea>
    </div>
</div>

<div class="field">
    <div class="two columns alpha">
        <label for="slug"><?php echo __('Landing Page'); ?></label>
    </div>
    <div class="inputs five columns omega">
        <input type="text" name="slug" id="slug"
               value="<?php echo html_escape($slug); ?>"
               placeholder="e.g. labor-movement">
        <p class="explanation">
            <?php echo __('Optional. Enter a slug to create a landing page at <code>/tag/&lt;slug&gt;</code>. Lowercase letters, numbers, underscores, and dashes only.'); ?>
        </p>
    </div>
</div>

<div class="field">
    <div class="two columns alpha">
        <label for="featured_item_search"><?php echo __('Featured Item'); ?></label>
    </div>
    <div class="inputs five columns omega">
        <input type="hidden" name="featured_item_id" id="featured_item_id" value="<?php echo html_escape($featured); ?>">
        <input type="text" id="featured_item_search" autocomplete="off"
               value="<?php echo html_escape($featured_label); ?>"
               placeholder="<?php echo html_escape(__('Search by title or item ID')); ?>">
        <p class="explanation"><?php echo __('Choose an item to appear first in the items list. Begin typing the title or ID of an item to highlight for this tag selection. Limited to items matching the tag selection entered above. Type a single space to list available items. Clear the field to remove the selection.'); ?></p>
    </div>
</div>

<div class="field">
    <div class="two columns alpha">
        <label for="related_tags"><?php echo __('Related Tags'); ?></label>
    </div>
    <div class="inputs five columns omega">
        <input type="text" name="related_tags" id="related_tags"
               value="<?php echo html_escape($rel_tags); ?>"
               placeholder="e.g. labor, strikes">
        <p class="explanation"><?php echo __('List of related tags separated by %s to display on the theme page.', $delimiter); ?></p>
    </div>
</div>

</section>

<section id="save" class="save-group three columns omega">
    <div class="panel">
        <input type="submit" name="submit" id="save-changes" class="submit big green button" value="<?php echo __('Save Changes'); ?>">
        <?php if ($is_edit): ?>
            <a class="big red button delete-confirm" href="<?php echo url('tag-enhancements/delete-confirm/' . $record->id); ?>"><?php echo __('Delete'); ?></a>
        <?php endif; ?>

        <div class="field">
            <div class="two columns alpha">
                <label for="is_published"><?php echo __('Published'); ?></label>
            </div>
            <div class="inputs">
                <input type="checkbox" name="is_published" id="is_published" value="1" <?php echo $published ? 'checked="checked"' : ''; ?>>
                <p class="explanation"><?php echo __('Checking this box will make this enhancement public'); ?></p>
            </div>
        </div>
    </div>
</section>

<!-- Tags Auto-complete -->
<?php echo js_tag('items'); ?>
<script>
    jQuery(document).ready(function () {
        Omeka.Items.tagDelimiter = <?php echo js_escape(get_option('tag_delimiter')); ?>;
        Omeka.Items.tagChoices('#tag_name, #related_tags',<?php echo js_escape(url(['controller' => 'tags', 'action' => 'autocomplete'], 'default', [], true)); ?>);

        // Featured item: the visible field only searches; the hidden field holds the chosen ID.
        var $featuredSearch = jQuery('#featured_item_search');
        var $featuredId = jQuery('#featured_item_id');
        var featuredLabel = $featuredSearch.val();
        $featuredSearch.autocomplete({
            // One character so a lone space can request the full list.
            minLength: 1,
            // Sends the Tag field as typed, so suggestions follow unsaved edits.
            source: function (request, response) {
                jQuery.getJSON(<?php echo js_escape(url('tag-enhancements/item-search')); ?>, {
                    term: request.term,
                    tags: jQuery('#tag_name').val()
                }, response);
            },
            focus: function () {
                return false;
            },
            select: function (event, ui) {
                $featuredId.val(ui.item.id);
                featuredLabel = ui.item.label;
                $featuredSearch.val(featuredLabel);
                return false;
            }
        }).on('focus', function () {
            // Select the current label so typing (or a space) replaces it instead of appending.
            var input = this;
            setTimeout(function () {
                input.select();
            }, 0);
        }).on('blur', function () {
            // Typing alone never changes the selection: a truly empty field clears it; anything else,
            // including the space used to list all items, reverts to the current label.
            if ($featuredSearch.val() === '') {
                $featuredId.val('');
                featuredLabel = '';
            } else {
                $featuredSearch.val(featuredLabel);
            }
        });
        // The full list can be long; keep it scrollable instead of running down the page.
        $featuredSearch.autocomplete('widget').css({maxHeight: '20em', overflowY: 'auto', overflowX: 'hidden'});
    });
</script>
