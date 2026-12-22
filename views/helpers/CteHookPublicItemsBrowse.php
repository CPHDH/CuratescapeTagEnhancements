<?php
class CuratescapeTagEnhancements_View_Helper_CteHookPublicItemsBrowse extends Zend_View_Helper_Abstract
{
    public function cteHookPublicItemsBrowse($args, $html = null)
    {
        $cte_record = $args['record'];
        if(!$cte_record) return;

        // make sure slug/landing pages load theme template overrides
        $paths = $this->view->getScriptPaths();
        $theme = PUBLIC_THEME_DIR . '/' . Theme::getCurrentThemeName('public') . '/';
        $this->view->setScriptPath(array_reverse(array_merge(array($theme), array_diff($paths, array($theme)))));

        $block = $this->view->partial('curatescape-tag-enhancements/tag/show.php',
            array(
                'cte' => $cte_record,
                'title' => $this->get_title($cte_record),
                'content' => $this->get_content($cte_record['content']),
                'related_tags' => $this->get_related_tags($cte_record['related_tags']),
                'featured_item' => $this->get_featured_item(intval($cte_record['featured_item_id'])),
                'related_exhibits' => $this->get_related_exhibits($cte_record['tag_name']),
                'related_tours' => $this->get_related_tours($cte_record['tag_name']),
            )
        );
        $this->view->setScriptPath(array_reverse($paths));
        // w/o selector, the block stays where the theme fired the hook (when present)
        if($this->selector() === '') {
            return empty($args['fallback']) ? $html . $block : $html;
        }
        if(!empty($args['fallback'])) {
            return $html . '<template>' . $block . '</template>' . $this->fallback_script();
        }
        return $html . '<!--cte-block-->' . $block . $this->insert_script();
    }

    private function selector()
    {
        return trim((string) get_option('cte_insert_selector'));
    }

    /* JS: return the first element on the page matching the selector list (null if invalid) */
    private function target_function()
    {
        $selector = json_encode(
            $this->selector(),
            JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
        ); // hex flags prevent breaking out of the script block
        return 'const cteTarget = () => {
                    try {
                        return document.querySelector('.$selector.');
                    } catch (e) {}
                };';
    }

    /* Moves the block to the start of the Content Insert Selector's element, right away if it has
    been parsed, else once the page has loaded. Without a match, the block stays where the hook fired. */
    private function insert_script()
    {
        return '<script>
            (() => {
                '.$this->target_function().'
                const nodes = [];
                for (let node = document.currentScript.previousSibling; node && !(node.nodeType === Node.COMMENT_NODE && node.data === "cte-block"); node = node.previousSibling) {
                    nodes.unshift(node);
                }
                const insert = () => cteTarget()?.prepend(...nodes);
                cteTarget() ? insert() : addEventListener("DOMContentLoaded", insert);
            })();
        </script>';
    }

    /* for themes without the public_items_browse hook, add from public_footer */
    private function fallback_script()
    {
        return '<script>
            (() => {
                '.$this->target_function().'
                const template = document.currentScript.previousElementSibling;
                cteTarget()?.prepend(template.content);
                template.remove();
            })();
        </script>';
    }

    /* Escaped heading: the record's title, or its tag names as entered. */
    private function get_title($cte_record)
    {
        $title = trim((string) $cte_record['display_title']);
        if($title === '') {
            $title = implode(get_option('tag_delimiter').' ', CuratescapeTagEnhancementsPlugin::storedTagNames($cte_record['tag_name']));
        }
        return html_escape($title);
    }

    /* Escaped content as paragraphs: blank lines separate paragraphs, single line breaks are kept. */
    private function get_content($text = null)
    {
        $text = trim((string) $text);
        if($text === '') return;
        $paragraphs = preg_split('/\R\s*\R/', $text);
        return implode('', array_map(function($paragraph){
            return '<p>'.nl2br(html_escape(trim($paragraph))).'</p>';
        }, $paragraphs));
    }

    private function get_related_tags($tagstring = null)
    {
        if(!$tagstring) return;
        $itemTable = get_db()->getTable('Item');
        $tags = array();
        foreach(explode(get_option('tag_delimiter'), $tagstring) as $name){
            $name = trim($name);
            $count = $itemTable->count(array('tags' => $name));
            if($name && $count) {
                $tags[] = array(
                    'tag_name' => $name,
                    'tag_count' => $count,
                    'tag_url' => url('items/browse', array('tags' => $name)),
                    'tag_link' =>  link_to('items', 'browse', html_escape($name), array(), array('tags' => $name))
                );
            }
        }
        if(!$tags) return;
        $arr = array(
            'records' => $tags, // add'l data here for theme devs if they want it
            'tag_display' => implode(get_option('tag_delimiter').' ', 
                array_map(function($tag){
                    return $tag['tag_link'];
                }, $tags)
            ),
            'label' => html_escape(__(plural('Related Tag', 'Related Tags', count($tags))))
        );
        return $arr;
    }

    private function get_featured_item($id = null)
    {
        if(!$id || !is_numeric($id)) return;
        $cte_featured_item = get_record_by_id('Item', $id);
        if(!$cte_featured_item) return;
        $arr = array(
            'record'=> $cte_featured_item,  // add'l data here for theme devs if they want it
            'record_url' => record_url($cte_featured_item),
            'display_title' => metadata($cte_featured_item, array('Dublin Core','Title')),
            'label' => html_escape(($alt = get_option('curatescape_alt_item_type_name')) ? __('Featured %s', $alt) : __('Featured Item')),
        );
        return $arr;
    }

    private function get_related_exhibits($tag_name = null)
    {
        if(
            !get_option('cte_show_exhibits') || 
            !plugin_is_active('ExhibitBuilder') || 
            !$tag_name
        ) return;
        $records = $this->get_related_records('Exhibit', $tag_name);
        if(!$records) return;
        $rows = array_map(function($exhibit){
            $title = metadata($exhibit, 'Title');
            return array(
                'record' => $exhibit,
                'record_url' => record_url($exhibit),
                'display_title' => $title,
                'link' => link_to($exhibit, null, $title),
            );
        }, $records);
        return array(
            'records' => $rows, // add'l data here for theme devs if they want it
            'display' => implode(', ', array_column($rows, 'link')),
            'label' => html_escape(__(plural('Related Exhibit', 'Related Exhibits', count($records)))),
        );
    }

    private function get_related_tours($tag_name = null)
    {
        if(
            !get_option('cte_show_tours') || 
            !plugin_is_active('Curatescape', '1.1') || 
            !$tag_name
        ) return;
        $records = $this->get_related_records('CuratescapeTour', $tag_name);
        if(!$records) return;
        $alt = get_option(count($records) === 1 ? 'curatescape_alt_tour_name' : 'curatescape_alt_tour_name_p');
        $rows = array_map(function($tour){
            $title = metadata($tour, 'Title');
            return array(
                'record' => $tour,
                'record_url' => record_url($tour),
                'display_title' => $title,
                'link' => link_to($tour, null, $title),
            );
        }, $records);
        return array(
            'records' => $rows, // add'l data here for theme devs if they want it
            'display' => implode(', ', array_column($rows, 'link')),
            'label' => html_escape($alt ? __('Related %s', $alt) : __(plural('Related Tour', 'Related Tours', count($records)))),
        );
    }

    private function get_related_records($model, $tag_name)
    {
        $table = get_db()->getTable($model);
        $alias = $table->getTableAlias();
        $select = $table->getSelectForFindBy(array('tags' => $tag_name))
            ->reset(Zend_Db_Select::ORDER)
            ->order("$alias.featured DESC")
            ->order("$alias.modified DESC");
        return $table->fetchObjects($select);
    }
}
