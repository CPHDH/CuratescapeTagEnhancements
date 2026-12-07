<?php
class CuratescapeTagEnhancementsPlugin extends Omeka_Plugin_AbstractPlugin
{
    protected $_hooks = [
        'install',
        'uninstall',
        'uninstall_message',
        'upgrade',
        'initialize',
        'define_acl',
        'define_routes',
        'config_form',
        'config',
        'admin_head',
        'public_head',
        'public_items_browse',
        'public_footer',
        'before_save_tag',
        'after_save_tag',
        'items_browse_sql',
    ];

    protected $_filters = [
        'admin_navigation_main',
        'body_tag_attributes',
        'items_browse_default_sort',
    ];

    protected $_options = [
        'cte_insert_selector' => '[role="main"], main, #content',
        'cte_slug_only' => 0,
        'cte_hide_tag_nav' => 1,
        'cte_featured_first' => 1,
        'cte_tag_landing_links' => 1,
        'cte_show_exhibits' => 1,
        'cte_show_tours' => 1,
    ];

    /** Cached result of _matchCurrentBrowse(); false until looked up. */
    private $_currentBrowse = false;

    /** Whether the theme fired public_items_browse, so public_footer knows to add the block itself. */
    private $_blockRendered = false;

    /** Previous names of tags being renamed, by tag id, from before_save_tag to after_save_tag. */
    private $_tagRenames = [];

    public function hookInstall()
    {
        $this->_installOptions();
        require dirname(__FILE__) . '/install.php';
    }

    public function hookUninstall()
    {
        $this->_uninstallOptions();
        require dirname(__FILE__) . '/uninstall.php';
    }

    public function hookUninstallMessage()
    {
        echo '<p>' . __('Uninstalling permanently deletes all Enhanced Tags, including their landing pages, and the plugin settings.') . '</p>';
    }

    public function hookUpgrade($args)
    {
        // $args['old_version'], $args['new_version']
    }

    public function hookInitialize()
    {
        add_translation_source(dirname(__FILE__) . '/languages');
    }

    public function hookDefineAcl($args)
    {
        $acl = $args['acl'];
        $acl->addResource('CuratescapeTagEnhancements_Index');
        $acl->allow(['super', 'admin'], 'CuratescapeTagEnhancements_Index');
    }

    public function hookDefineRoutes($args)
    {
        $router = $args['router'];

        $router->addRoute('cte_tag_show',
            new Zend_Controller_Router_Route(
                'tag/:slug',
                ['module' => 'curatescape-tag-enhancements',
                 'controller' => 'tag', 'action' => 'show'],
                ['slug' => '[a-z0-9][a-z0-9_\-]*']
            )
        );

        $router->addRoute('cte_admin_index',
            new Zend_Controller_Router_Route(
                'tag-enhancements',
                ['module' => 'curatescape-tag-enhancements',
                 'controller' => 'index', 'action' => 'index']
            )
        );

        $router->addRoute('cte_admin_add',
            new Zend_Controller_Router_Route(
                'tag-enhancements/add',
                ['module' => 'curatescape-tag-enhancements',
                 'controller' => 'index', 'action' => 'add']
            )
        );

        $router->addRoute('cte_admin_edit',
            new Zend_Controller_Router_Route(
                'tag-enhancements/edit/:id',
                ['module' => 'curatescape-tag-enhancements',
                 'controller' => 'index', 'action' => 'edit'],
                ['id' => '\d+']
            )
        );

        $router->addRoute('cte_admin_delete',
            new Zend_Controller_Router_Route(
                'tag-enhancements/delete/:id',
                ['module' => 'curatescape-tag-enhancements',
                 'controller' => 'index', 'action' => 'delete'],
                ['id' => '\d+']
            )
        );

        $router->addRoute('cte_admin_item_search',
            new Zend_Controller_Router_Route(
                'tag-enhancements/item-search',
                ['module' => 'curatescape-tag-enhancements',
                 'controller' => 'index', 'action' => 'item-search']
            )
        );

        $router->addRoute('cte_admin_delete_confirm',
            new Zend_Controller_Router_Route(
                'tag-enhancements/delete-confirm/:id',
                ['module' => 'curatescape-tag-enhancements',
                 'controller' => 'index', 'action' => 'delete-confirm'],
                ['id' => '\d+']
            )
        );
    }

    public function hookConfigForm($args)
    {
        echo get_view()->cteHookConfigForm();
    }

    public function hookConfig($args)
    {
        $post = $args['post'];
        $selector = trim($post['cte_insert_selector'] ?? '');

        // `<`, `{`, and `}` never appear in a valid selector; quotes and `>` do.
        if (preg_match('/[<{}]/', $selector)) {
            throw new Omeka_Validate_Exception(__('The query selector contains characters that are not valid.'));
        }

        set_option('cte_insert_selector', $selector);
        set_option('cte_show_exhibits', (int) !empty($post['cte_show_exhibits']));
        set_option('cte_show_tours', (int) !empty($post['cte_show_tours']));
        set_option('cte_hide_tag_nav', (int) !empty($post['cte_hide_tag_nav']));
        set_option('cte_featured_first', (int) !empty($post['cte_featured_first']));
        set_option('cte_slug_only', (int) !empty($post['cte_slug_only']));
        set_option('cte_tag_landing_links', (int) !empty($post['cte_tag_landing_links']));
    }

    public function hookAdminHead($args)
    {
        get_view()->cteHookAdminHead($args);
    }

    public function hookPublicHead($args)
    {
        $record = $this->_matchCurrentBrowse();
        if ($record && $this->_isSlugRoute()) {
            echo get_view()->cteHookPublicHead(['record' => $record]);
        }
    }

    public function hookPublicItemsBrowse($args)
    {
        $record = $this->_matchCurrentBrowse();
        if(!$record) return;
        $this->_blockRendered = true;
        echo get_view()->cteHookPublicItemsBrowse(['record' => $record]);

    }

    public function hookItemsBrowseSql($args)
    {
        $params = $args['params'];
        if (($params['sort_field'] ?? null) !== 'cte_featured' || !$this->_hasFeaturedSort()) {
            return;
        }
        $record = $this->_matchCurrentBrowse();
        if (self::normalizeTags($params['tags'] ?? '') !== $record->tag_name) {
            return;
        }
        $dir = ($params['sort_dir'] ?? 'a') === 'd' ? 'ASC' : 'DESC';
        $select = $args['select'];
        $order = $select->getPart(Zend_Db_Select::ORDER);
        $select->reset(Zend_Db_Select::ORDER);
        if ($pinnedId = (int) $record->featured_item_id) {
            $select->order(new Zend_Db_Expr("items.id = $pinnedId $dir"));
        }
        if (get_option('cte_featured_first')) {
            $select->order("items.featured $dir");
        }
        $select->order("items.added $dir");
        foreach ($order as $part) {
            $select->order(is_array($part) ? $part[0] . ' ' . $part[1] : $part);
        }
    }

    public function hookBeforeSaveTag($args)
    {
        $tag = $args['record'];
        if ($args['insert'] || !$tag->id) {
            return;
        }
        $oldName = $this->_db->fetchOne("SELECT name FROM {$this->_db->Tag} WHERE id = ?", [$tag->id]);
        if ($oldName !== false && $oldName !== $tag->name) {
            $this->_tagRenames[$tag->id] = $oldName;
        }
    }

    public function hookAfterSaveTag($args)
    {
        $tag = $args['record'];
        if (!isset($this->_tagRenames[$tag->id])) {
            return;
        }
        $oldName = $this->_tagRenames[$tag->id];
        unset($this->_tagRenames[$tag->id]);
        $this->_db->getTable('CuratescapeTagEnhancement')->renameTag($oldName, $tag->name);
    }

    public function hookPublicFooter($args)
    {
        $record = $this->_matchCurrentBrowse();
        if ($record && !$this->_blockRendered) {
            echo get_view()->cteHookPublicItemsBrowse(['record' => $record, 'fallback' => true]);
        }
        echo get_view()->cteHookPublicFooter();
    }

    public function filterAdminNavigationMain($nav)
    {
        $nav[] = [
            'label' => __('Enhanced Tags'),
            'uri' => url('tag-enhancements'),
            'resource' => 'CuratescapeTagEnhancements_Index',
        ];
        return $nav;
    }

    public function filterItemsBrowseDefaultSort($sort, $args)
    {
        return $this->_hasFeaturedSort() ? ['cte_featured', 'a'] : $sort;
    }

    public function filterBodyTagAttributes($attrs, $args = [])
    {
        if (is_admin_theme() || !$this->_matchCurrentBrowse()) {
            return $attrs;
        }
        $classes = $this->_isSlugRoute() ? 'cte-enhanced cte-slug' : 'cte-enhanced';
        $attrs['class'] = isset($attrs['class']) ? $attrs['class'] . ' ' . $classes : $classes;
        return $attrs;
    }

    /**
     * Sorts and lowercases a delimited tag string for consistent storage and lookup.
     * Uses Omeka's tag_delimiter so stored values match how core splits the `tags` browse param.
     */
    public static function normalizeTags($tagString)
    {
        $delimiter = get_option('tag_delimiter');
        $tags = array_unique(array_filter(array_map('trim', explode($delimiter, strtolower($tagString)))));
        sort($tags);
        return implode($delimiter, $tags);
    }

    /**
     * The tag names in a stored (lowercase) tag selection, with the casing from Omeka's tags table
     * so they display as entered. Unknown names are passed through.
     */
    public static function storedTagNames($tagString)
    {
        $tagTable = get_db()->getTable('Tag');
        $names = [];
        foreach (explode(get_option('tag_delimiter'), $tagString) as $name) {
            $tag = $tagTable->findBySql('name = ?', [$name], true);
            $names[] = $tag ? $tag->name : $name;
        }
        return $names;
    }

    /**
     * Plain-text item label used by the featured item search and its prefilled value.
     * Goes through metadata() so display_title filters apply (e.g. Curatescape's appended subtitles).
     */
    public static function itemLabel(Item $item)
    {
        return sprintf('%s (#%d)', trim(metadata($item, 'display_title', ['no_escape' => true])), $item->id);
    }

    /**
     * Trims and de-duplicates a delimited tag string, keeping the entered order and casing for display.
     */
    public static function cleanTags($tagString)
    {
        $delimiter = get_option('tag_delimiter');
        $tags = [];
        foreach (explode($delimiter, $tagString) as $tag) {
            $tag = trim($tag);
            $key = strtolower($tag);
            if ($tag !== '' && !isset($tags[$key])) {
                $tags[$key] = $tag;
            }
        }
        return implode($delimiter, $tags);
    }

    /**
     * Returns the published tag enhancement for the current items browse, or null.
     * Reads the request param, which slug pages set when forwarding to items/browse.
     */
    private function _matchCurrentBrowse()
    {
        if ($this->_currentBrowse !== false) {
            return $this->_currentBrowse;
        }
        $this->_currentBrowse = null;
        $request = Zend_Controller_Front::getInstance()->getRequest();
        if (!$request
            || $request->getModuleName() !== 'default'
            || $request->getControllerName() !== 'items'
            || $request->getActionName() !== 'browse'
        ) {
            return null;
        }
        if (get_option('cte_slug_only') && !$this->_isSlugRoute()) {
            return null;
        }
        $tags = $request->getParam('tags');
        if (is_string($tags) && trim($tags) !== '') {
            $this->_currentBrowse = $this->_db->getTable('CuratescapeTagEnhancement')->findByTagName($tags);
        }
        return $this->_currentBrowse;
    }

    /**
     * Whether the current tag page has an order to offer: a pinned item, or the Featured Items option.
     */
    private function _hasFeaturedSort()
    {
        $record = $this->_matchCurrentBrowse();
        return $record && ($record->featured_item_id || get_option('cte_featured_first'));
    }

    /**
     * Whether the request came in through the /tag/<slug> route.
     */
    private function _isSlugRoute()
    {
        try {
            return Zend_Controller_Front::getInstance()->getRouter()->getCurrentRouteName() === 'cte_tag_show';
        } catch (Zend_Controller_Router_Exception $e) {
            return false;
        }
    }
}
