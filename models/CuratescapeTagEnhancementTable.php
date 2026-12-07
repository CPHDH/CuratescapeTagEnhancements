<?php
class CuratescapeTagEnhancementTable extends Omeka_Db_Table
{
    protected $_name = 'curatescape_tag_enhancements';

    public function getSelect()
    {
        return parent::getSelect()->order('tag_name ASC');
    }

    /**
     * Swaps a renamed tag into every enhancement's tag selection and related tags. A selection is
     * left as is if the swap would match another enhancement's selection.
     */
    public function renameTag($oldName, $newName)
    {
        $delimiter = get_option('tag_delimiter');
        $old = strtolower(trim($oldName));
        $swap = function ($tagString) use ($delimiter, $old, $newName) {
            return implode($delimiter, array_map(function ($name) use ($old, $newName) {
                return strtolower(trim($name)) === $old ? $newName : $name;
            }, explode($delimiter, $tagString)));
        };

        foreach ($this->findAll() as $record) {
            $data = [];
            $tagName = CuratescapeTagEnhancementsPlugin::normalizeTags($swap($record->tag_name));
            if ($tagName !== $record->tag_name
                && !$this->findBySql('tag_name = ? AND id != ?', [$tagName, $record->id], true)
            ) {
                $data['tag_name'] = $tagName;
            }
            if ((string) $record->related_tags !== '') {
                $related = CuratescapeTagEnhancementsPlugin::cleanTags($swap($record->related_tags));
                if ($related !== $record->related_tags) {
                    $data['related_tags'] = $related;
                }
            }
            // A direct update, so a stale featured item or other invalid field can't block the rename.
            if ($data) {
                $this->getDb()->update($this->getTableName(), $data, ['id = ?' => $record->id]);
            }
        }
    }

    public function findBySlug($slug)
    {
        return $this->findBySql(
            'slug = ? AND is_published = 1',
            [$slug],
            true
        );
    }

    public function findByTagName($tagName)
    {
        return $this->findBySql(
            'tag_name = ? AND is_published = 1',
            [CuratescapeTagEnhancementsPlugin::normalizeTags($tagName)],
            true
        );
    }

    /**
     * Returns tag_name => slug (or null) for published single-tag records, for marking tag clouds.
     * Multi-tag records are left out because a tag cloud links to one tag at a time.
     */
    public function getPublishedTagSlugs($requireSlug = false)
    {
        $select = $this->getSelect()
            ->reset(Zend_Db_Select::COLUMNS)
            ->columns(['tag_name', 'slug'])
            ->where('is_published = 1');
        if ($requireSlug) {
            $select->where("slug IS NOT NULL AND slug != ''");
        }
        $delimiter = get_option('tag_delimiter');
        return array_filter($this->getDb()->fetchPairs($select), function ($name) use ($delimiter) {
            return strpos($name, $delimiter) === false;
        }, ARRAY_FILTER_USE_KEY);
    }
}
