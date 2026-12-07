<?php
class CuratescapeTagEnhancements_View_Helper_CteHookPublicFooter extends Zend_View_Helper_Abstract
{
    public function cteHookPublicFooter()
    {
        $this->tagCloudScript();
    }

    /**
     * attempt to add "cte-tag-has-enhancement" class to tag cloud and items/show tag links, and points them at landing page if any. @todo: pr for tag_cloud() and tag_string() filters?
     */
    private function tagCloudScript()
    {
        $landingLinks = (bool) get_option('cte_tag_landing_links');
        $slugOnly = (bool) get_option('cte_slug_only');
        // Unchanged links go to tag browse pages, which only show the content when Landing Pages Only is off.
        if (!$landingLinks && $slugOnly) return;
        $slugs = get_db()->getTable('CuratescapeTagEnhancement')->getPublishedTagSlugs($slugOnly);
        if (!$slugs) return;
        $tags = array();
        foreach ($slugs as $name => $slug) {
            $tags[$name] = $landingLinks && $slug ? url(array('slug' => $slug), 'cte_tag_show') : null;
        }
        $tags = json_encode($tags, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        $title = json_encode(__('Enhanced Tag'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        ?>
        <script>
            (() => {
                const cteTags = new Map(Object.entries(<?php echo $tags; ?>).map(([tag, landing]) => [tag.toLowerCase(), landing]));
                addEventListener("DOMContentLoaded", () => {
                    const cteTitle = <?php echo $title; ?>;
                    // Substring match: themes link tags with absolute or relative URLs.
                    document.querySelectorAll('a[href*="items/browse?tags="]').forEach((link) => {
                        const url = new URL(link.href);
                        if (!url.pathname.endsWith("/items/browse") || [...url.searchParams.keys()].some((key) => key !== "tags")) return;
                        const name = (url.searchParams.get("tags") || "").trim();
                        const tag = name.toLowerCase();
                        if (!cteTags.has(tag)) return;
                        link.classList.add("cte-tag-has-enhancement");
                        link.title = `${link.title || name} (${cteTitle})`;
                        if (cteTags.get(tag)) link.href = cteTags.get(tag);
                    });
                });
            })();
        </script>
        <?php
    }
}
