<?php
class CuratescapeTagEnhancements_View_Helper_CteHookPublicHead extends Zend_View_Helper_Abstract
{
    public function cteHookPublicHead($args)
    {
        echo $this->canonicalLink($args['record']);
        if (get_option('cte_hide_tag_nav')) echo $this->simplifyNavigationStyle();
    }

    private function simplifyNavigationStyle()
    {
        return '<style>
            /* attempt to hide default ui on slug/landing pages */
            .cte-slug .query-header,
            .cte-slug .secondary-nav .navigation,
            .cte-slug .cte-content + h1,
            .cte-slug .cte-content + h2 {
                display: none;
            }
        </style>' . "\n";
    }

    /**
     * Canonical URL for a slug page: /tag/<slug> incl. pagination, minus other params.
     */
    private function canonicalLink($record)
    {
        $url = absolute_url(['slug' => $record->slug], 'cte_tag_show', [], true);
        $page = (int) Zend_Controller_Front::getInstance()->getRequest()->getParam('page');
        if ($page > 1) {
            $url .= '?page=' . $page;
        }
        return '<link rel="canonical" href="' . html_escape($url) . '">' . "\n";
    }
}
