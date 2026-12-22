# Curatescape Tag Enhancements
Adds the ability to create enhanced tag result pages, including custom landing pages.

## Overview
Curatescape Tag Enhancements allows admin users to associate text and other metadata with any existing tag, including text, featured items, related tags, related exhibits, related tours, and more. 

## Example Use Case
A repository of books contains hundreds of records for books, each having tags for any awards they won. Clicking on the tag shows all the books with that award, but nothing tells the user what the award signifies. With this plugin, a tag like "Booker Prize" can be given a description ("The Booker Prize is a literary award conferred each year for the best single work of sustained English fiction which was published in the United Kingdom or Ireland..."), a featured item (e.g. a record for _Never Let Me Go_ by Kazuo Ishiguro), a related exhibit ("Booker Prize Nominees, 2005"), a related tour ("The Homes of English Authors"), and related tags (e.g. "Pulitzer Prize", "Nobel Prize," "National Book Award"). This content can be displayed on a custom landing page (e.g. `/tag/booker-prize`) to serve as a hub for promotional campaigns, social media sharing, etc. If the repository also tags items using author names, they could use this same method for enhancing the tag for each author by adding a bio (e.g. "Kazuo Ishiguro was born in Nagasaki, Japan and moved to Britain at the age of five. His work has been translated into over 50 languages...") and other related tags ("Chevalier de l’Ordre des Arts et des Lettres").

## Requirements

Any server that meets the [Omeka system requirements](https://omeka.org/classic/docs/Installation/System_Requirements/) should be fine. If you have server compatibility issues, please let us know on the [Curatescape Forum](https://forum.curatescape.org/).

## Theme Compatibility

Enhanced Tag content is displayed where the theme fires the `public_items_browse` hook in its 'items/browse.php' file. If the theme doesn't fire it, the content is added at the end of the page load instead, using the Content Insert Selector (see below). For best results, add the hook at the start of the main content area, so the content is part of the page from the start and doesn't need JavaScript to appear:

```
<?php fire_plugin_hook('public_items_browse', ['items' => $items, 'view' => $this]); ?>
```

If your theme fires the hook exactly where you want the content, you can leave the Content Insert Selector blank so the block is never moved.

If a theme still does not display Enhanced Tag content, check that the Content Insert Selector matches an element on the theme's browse page.

Some themes may also benefit from the use of [custom CSS](https://omeka.org/classic/plugins/CSSEditor/) to improve the appearance of Enhanced Tag content, which ships with minimal styling.

If you have other questions or issues relating to theme compatibility, please let us know on the [Curatescape Forum](https://forum.curatescape.org/). 

## Plugin Settings

### Display Options

- **Content Insert Selector**: CSS selector for the page element that should contain the Enhanced Tag content block. Defaults to `[role="main"], main, #content`, which works for most themes. If the content block appears where you want it with this field blank, leave it blank to skip unnecessary JavaScript.
  - **Selector(s)**: One or more selectors, comma-separated, as in a standard CSS selector list. The block goes at the start of the first matching element.
  - **No match, or an invalid selector**: The block stays where the theme fires the `public_items_browse` hook. Themes without the hook won't show the block.
  - **Blank**: The block always stays where the theme fires the `public_items_browse` hook, with no JavaScript involved. Themes without the hook won't show the block.
- **Simplify Navigation**: On landing pages, hides the theme's default results heading and secondary navigation so the Enhanced Tag content serves as the page header. This relies on common theme markup (e.g. `.query-header`, `.secondary-nav`), so results vary by theme.
- **Featured Items**: On tag and landing pages, items marked as featured in Omeka are listed before other items. A tag enhancement's own Featured Item is always listed first, whether or not this option is on. Either way, the order only applies until a visitor chooses a different sort.
- **Link to Landing Pages**: Tag links that point to an items browse page (e.g. in tag clouds and on item pages) are pointed to the tag's landing page instead, when it has one. Theme support varies (see [Developer Info](#developer-info)).
- **Landing Pages Only**: Enhanced Tag content appears only on landing pages (e.g. `/tag/booker-prize`), not on the matching items browse page (e.g. `/items/browse?tags=booker+prize`). Tag enhancements without a landing page will not appear on the public site when this option is enabled.

### Related Content Options

- **Related Exhibits**: Links to Exhibit Builder exhibits that have the same tag(s), featured exhibits first, then the most recently modified. Requires the Exhibit Builder plugin.
- **Related Tours**: Links to Curatescape tours that have the same tag(s), featured tours first, then the most recently modified. Requires the Curatescape Stories & Tours plugin, version 1.1 or later.

## Tag Enhancements

Tag enhancements are managed under **Enhanced Tags** in the admin navigation. Each one has the following fields:

- **Tag**: The tag the enhancement applies to. Enter several tags, separated by the site's tag delimiter, to match only items that have all of them. Each tag selection can have only one enhancement. Required.
- **Title**: A heading shown above the text. If left blank, the tag name(s) are used.
- **Text**: Plain text describing the tag. Separate paragraphs with a blank line.
- **Landing Page**: Optional. A slug that creates a landing page at `/tag/<slug>` (e.g. `/tag/booker-prize`). Lowercase letters, numbers, underscores, and dashes only. Each slug can be used only once.
- **Featured Item**: Optional. An item that has the tag(s), listed first in the results.
- **Related Tags**: Optional. Other tags to link to from the content block. Tags with no items are skipped.
- **Published**: Enhancements are only shown on the public site once published.

Some other behavior to be aware of:

- When a tag is renamed in Omeka (Items > Tags), tag enhancements using it are updated to match, including Related Tags.
- When a tag is deleted or merged, its tag enhancements are kept but no longer match any items. They are marked "No matching items" in the list of Enhanced Tags and should be updated or deleted.
- Visiting `/tag/<slug>` for a tag that has no published enhancement redirects to that tag's items browse page, if the tag has items. Dashes in the slug are read as spaces (e.g. `/tag/booker-prize` finds the tag "Booker Prize").
- Landing pages include a canonical link. If the Curatescape SEO plugin is installed, landing pages are also listed in its sitemap.

## Permissions

Only Super and Admin users can manage Enhanced Tags.

## Developer Info

### Template Overrides

The Enhanced Tag content block is rendered from `views/public/curatescape-tag-enhancements/tag/show.php`. To customize it, copy that file into your theme at `curatescape-tag-enhancements/tag/show.php`. The theme's copy is used on both tag and landing pages.

The template receives the following variables. Values are already escaped for HTML unless noted otherwise.

- `$cte`: The tag enhancement record (`tag_name`, `display_title`, `content`, `slug`, `featured_item_id`, `related_tags`). These are raw values; escape them with `html_escape()`.
- `$title`: The heading: the Title, or the tag name(s) if no Title was entered.
- `$content`: The text as HTML paragraphs, or `null` if empty.
- `$featured_item`: `record`, `record_url`, `display_title`, and `label`, or `null`. The default template does not display the featured item, since it is listed first in the results.
- `$related_exhibits`: `records` (each with `record`, `record_url`, `display_title`, and `link`), `display` (the links separated by commas), and `label`, or `null`.
- `$related_tours`: `records` (each with `record`, `record_url`, `display_title`, and `link`), `display` (the links separated by commas), and `label`, or `null`.
- `$related_tags`: `records` (each with `tag_name`, `tag_count`, `tag_url`, and `tag_link`), `tag_display` (the links joined by the tag delimiter), and `label`, or `null`.

### Customizing the Output Location
The block is output where the theme fires the `public_items_browse` hook, followed by a short script that moves it into the Content Insert Selector's element (optional; see Display Options above). The script runs as soon as the block is output if a matching element is already on the page, or otherwise once the page has loaded. If the hook already fires at the start of the matching element, as in the Curatescape themes, the block doesn't visibly move. When the Content Insert Selector is blank, no script is output.

If the theme doesn't fire `public_items_browse`, the block is output by the `public_footer` hook instead, inside a `<template>` element, and added to the Content Insert Selector's element. The `public_footer` hook is required in either case.

### Body Classes

Pages showing Enhanced Tag content have the `cte-enhanced` class on the `body` element. Landing pages also have `cte-slug`.

### Tag Links

Links to a single tag's items browse page (`items/browse?tags=…`, with no other parameters) are given the `cte-tag-has-enhancement` class and a title ending in "(Enhanced Tag)" when the page they lead to will show Enhanced Tag content. When Link to Landing Pages is on, they are also pointed to the tag's landing page, if it has one. Enhancements for multiple tags are not matched, since tag links lead to one tag at a time.

This happens in the browser after the page loads, so the original links remain in the page source. Any theme that links tags this way is supported, including Omeka's `tag_cloud()` and `tag_string()`.

### Sort Links

When a tag or landing page lists the Featured Item or featured items first, its default sort is `cte_featured` rather than core's Date Added. As a result, `browse_sort_links()` does not mark Title or Date Added as the current sort. To let visitors return to this order after choosing another, add it to your sort links:

```
<?php echo browse_sort_links([__('Featured') => 'cte_featured', __('Title') => 'Dublin Core,Title', __('Date Added') => 'added']); ?>
```

Ascending (the default) lists the Featured Item, then featured items, then newest items first. Descending reverses this. On pages without Enhanced Tag content, `cte_featured` is ignored and items are listed oldest first, so only show this link on tag and landing pages that have it.