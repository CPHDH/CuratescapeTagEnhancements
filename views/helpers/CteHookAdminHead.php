<?php
class CuratescapeTagEnhancements_View_Helper_CteHookAdminHead extends Zend_View_Helper_Abstract
{
    public function cteHookAdminHead($args)
    {
        $this->adminCss();
    }

    private function adminCss()
    {
        if (
            is_current_url('/plugins/config?name=CuratescapeTagEnhancements') ||
            is_current_url('/plugins/config/name/CuratescapeTagEnhancements')
        ) {
            queue_css_file('tag-enhancements-config', 'all', false, 'css', get_plugin_ini('CuratescapeTagEnhancements', 'version'));
        }
        if (
            is_current_url('/tag-enhancements') || 
            is_current_url('/curatescape-tag-enhancements')
        ) {
            queue_css_file('tag-enhancements-admin', 'all', false, 'css', get_plugin_ini('CuratescapeTagEnhancements', 'version'));
        }
    }
}
