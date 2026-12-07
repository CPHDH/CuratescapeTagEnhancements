<?php
class CuratescapeTagEnhancements_TagController extends Omeka_Controller_AbstractActionController
{
    /**
     * Renders the active theme's tag browse page (items/browse?tags=…) at /tag/<slug>.
     */
    public function showAction()
    {
        $slug = $this->_getParam('slug');
        $record = get_db()->getTable('CuratescapeTagEnhancement')->findBySlug($slug);

        if (!$record) { // not found
            $tag = $this->_tagForSlug($slug); // check for corresponding tag
            if (!$tag) {
                throw new Omeka_Controller_Exception_404;
            }
            $this->_redirect('items/browse?' . http_build_query(['tags' => $tag->name]));
        }

        $tags = implode(get_option('tag_delimiter'), CuratescapeTagEnhancementsPlugin::storedTagNames($record->tag_name));

        $this->_forward('browse', 'items', 'default', ['tags' => $tags]);
    }

    /**
     * Finds the tag a slug names, as written or with hyphens read as spaces (e.g. historic-sites),
     * skipping tags with no items the current user can see (unused tags stay in Omeka's tags table).
     */
    private function _tagForSlug($slug)
    {
        $db = get_db();
        foreach (array_unique([$slug, str_replace('-', ' ', $slug)]) as $name) {
            $tag = $db->getTable('Tag')->findBySql('name = ?', [$name], true);
            if ($tag && $db->getTable('Item')->count(['tags' => $tag->name])) {
                return $tag;
            }
        }
        return null;
    }
}
