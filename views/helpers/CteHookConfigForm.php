<?php
class CuratescapeTagEnhancements_View_Helper_CteHookConfigForm extends Zend_View_Helper_Abstract
{
    public function cteHookConfigForm()
    {
        ?>
        <p class="intro"><?php echo __('To learn about Curatescape mobile apps for iOS and Android, visit %1s. For support, create an account at %2s.', '<a href="https://curatescape.org" target="_blank">curatescape.org</a>', '<a href="https://forum.curatescape.org" target="_blank">forum.curatescape.org</a>'); ?></p>

        <fieldset>
            <legend><?php echo __('Display Settings'); ?></legend>
            <p><?php echo __('Use the following options to control how content appears on tag and landing pages.'); ?></p>

            <!-- Content Insert Selector -->
            <?php $this->configFormText(
                'cte_insert_selector',
                __('Content Insert Selector'),
                __('CSS selector for the element that displays the Enhanced Tag content block. A comma-separated list will use the first match. The default list works for most themes: <code>[role="main"], main, #content</code>. Leave blank to use the location set by your theme. See <a href="https://omeka.org/classic/plugins/CuratescapeTagEnhancements/">plugin documentation</a> for additional information.')
            ); ?>
            <!-- Tag Nav -->
            <?php $this->configFormCheckBox(
                'cte_hide_tag_nav',
                __('Simplify Navigation'),
                __('Hide secondary navigation and other page elements on landing pages. Theme support varies.')
            ); ?>
            <!-- Featured Items -->
            <?php $this->configFormCheckBox(
                'cte_featured_first',
                __('Featured Items'),
                __('Tag and landing pages display featured items first by default.')
            ); ?>
            <!-- Tag Links -->
            <?php $this->configFormCheckBox(
                'cte_tag_landing_links',
                __('Link to Landing Pages'),
                __('Point tag links to landing pages when available. Theme support varies.')
            ); ?>
            <!-- Landing Pages -->
            <?php $this->configFormCheckBox(
                'cte_slug_only',
                __('Landing Pages Only'),
                __('Enhanced Tag content will only be visible on landing pages.')
            ); ?>
        </fieldset>

        <fieldset>
            <legend><?php echo __('Related Content'); ?></legend>
            <p><?php echo __('Use the following options to display other records that share the tag on tag and landing pages.'); ?></p>

            <!-- Show Exhibits -->
            <?php $this->configFormCheckBox(
                'cte_show_exhibits',
                __('Related Exhibits'),
                __('Display Exhibit Builder exhibits that share the tag. Requires <a href="https://omeka.org/classic/plugins/ExhibitBuilder">Exhibit Builder</a> plugin.')
            ); ?>
            <!-- Show Tours -->
            <?php $this->configFormCheckBox(
                'cte_show_tours',
                __('Related Tours'),
                __('Display Curatescape tours that share the tag. Requires <a href="https://omeka.org/classic/plugins/Curatescape">Curatescape Stories & Tours</a> plugin.')
            ); ?>
        </fieldset>
        <?php
    }

    private function configFormText($optionName, $labelName, $helperText, $placeholder = null)
    {
        if (!$optionName || !$labelName || !$helperText) {
            return;
        }
        ?>
        <div class="field">
            <div class="two columns alpha">
                <label for="<?php echo $optionName; ?>"><?php echo $labelName; ?></label>
            </div>
            <div class="inputs five columns omega">
                <p class="explanation"><?php echo $helperText; ?></p>
                <?php echo get_view()->formText($optionName, get_option($optionName), ['placeholder' => $placeholder]); ?>
            </div>
        </div>
        <?php
    }

    private function configFormCheckBox($optionName, $labelName, $helperText)
    {
        if (!$optionName || !$labelName || !$helperText) {
            return;
        }
        ?>
        <div class="field">
            <div class="two columns alpha">
                <label for="<?php echo $optionName; ?>"><?php echo $labelName; ?></label>
            </div>
            <div class="inputs five columns omega">
                <p class="explanation"><?php echo $helperText; ?></p>
                <?php echo get_view()->formCheckbox($optionName, true, ['checked' => (bool) get_option($optionName)]); ?>
            </div>
        </div>
        <?php
    }

    private function configFormSelect($optionName, $labelName, $helperText, $options = [])
    {
        if (!$optionName || !$labelName || !$helperText || !count($options)) {
            return;
        }
        ?>
        <div class="field">
            <div class="two columns alpha">
                <label for="<?php echo $optionName; ?>"><?php echo $labelName; ?></label>
            </div>
            <div class="inputs five columns omega">
                <p class="explanation"><?php echo $helperText; ?></p>
                <?php echo get_view()->formSelect($optionName, get_option($optionName), null, $options); ?>
            </div>
        </div>
        <?php
    }
}
