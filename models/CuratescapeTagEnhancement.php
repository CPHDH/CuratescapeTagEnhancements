<?php
class CuratescapeTagEnhancement extends Omeka_Record_AbstractRecord
{
    public $id;
    public $tag_name;
    public $display_title;
    public $content;
    public $slug;
    public $featured_item_id;
    public $related_tags;
    public $is_published = 0;

    protected function _validate()
    {
        // Omeka saves with INSERT … ON DUPLICATE KEY UPDATE, so a duplicate would overwrite the existing record.
        $table = $this->getTable();
        $id = (int) $this->id;

        if (empty($this->tag_name)) {
            $this->addError('tag_name', __('Tag is required.'));
        } elseif ($table->findBySql('tag_name = ? AND id != ?', [$this->tag_name, $id], true)) {
            $this->addError('tag_name', __('An Enhanced Tag already exists for this tag selection.'));
        }

        if (!empty($this->slug)
            && !preg_match('/^[a-z0-9][a-z0-9_-]*$/', $this->slug)
        ) {
            $this->addError('slug', __('Landing page slug may only contain lowercase letters, numbers, underscores, and dashes.'));
        } elseif (!empty($this->slug) && $table->findBySql('slug = ? AND id != ?', [$this->slug, $id], true)) {
            $this->addError('slug', __('This landing page slug is already in use.'));
        }

        if (!empty($this->featured_item_id)) {
            $itemId = (int) $this->featured_item_id;
            $tags = CuratescapeTagEnhancementsPlugin::normalizeTags($this->tag_name);
            if (!get_record_by_id('Item', $itemId)) {
                $this->addError('featured_item_id', __('Featured item not found.'));
            } elseif ($tags !== '' && !get_records('Item', ['tags' => $tags, 'range' => (string) $itemId], 1)) {
                $this->addError('featured_item_id', __('The featured item must have the tag(s) being enhanced.'));
            }
        }

        if (!empty($this->related_tags)) {
            $delimiter = get_option('tag_delimiter');
            $primary = explode($delimiter, CuratescapeTagEnhancementsPlugin::normalizeTags($this->tag_name));
            $related = explode($delimiter, CuratescapeTagEnhancementsPlugin::normalizeTags($this->related_tags));
            $overlap = array_unique(array_intersect($related, $primary));
            if ($overlap) {
                $this->addError('related_tags', __('Related tags cannot include the tag being enhanced: %s', implode($delimiter . ' ', $overlap)));
            }
        }
    }
}
