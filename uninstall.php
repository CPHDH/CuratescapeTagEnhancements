<?php
$db = get_db();
$db->query("DROP TABLE IF EXISTS `{$db->prefix}curatescape_tag_enhancements`");
