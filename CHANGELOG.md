# Changelog
## 3.1
- Added Image Carousel widget support (patches the shared link field and sets link_to to 'custom')
- Added Replace Existing Links option — overwrite any real URL, not just # and empty links
- Inspector renamed to Dump Widget JSON — now shows image carousel, icon list, and other widget types

## 3.0
- Inspector updated to dump all relevant widget types (not just buttons)

## 2.9
- Added Replace Existing Links checkbox — when checked, replaces all links regardless of current value
- Icon List items also respect the Replace Existing Links setting

## 2.8
- Fixed needs_sync to only fire when primary URL already matches the target URL — prevents overwriting real different URLs

## 2.7
- Fixed 500 error by reverting to direct DB write + files_manager cache clear
- Added Icon List widget support (patches per-item links inside icon_list array)
## 2.6
- Preserves `_elementor_page_settings` (background color, page-level settings) before and after `Document->save()` to prevent side effects
- Removed Hide Titles feature — no longer needed as page settings are now fully preserved

## 2.5
- Added Hide All Page Titles utility (later removed in 2.6)
- Fixed hide titles to only update `hide_title` meta key without triggering document save

## 2.4
- Added Hide All Page Titles feature

## 2.3
- Added sync logic: detects buttons where `url` is already correct but `link` key is missing, and writes both
- This fixed the root cause of buttons not updating on the front end after previous runs

## 2.2
- Switched save mechanism to Elementor's `Document->save()` API for proper cache flushing
- Fallback to direct DB write if Elementor API unavailable

## 2.1
- Replacement URL is now a configurable input field (no longer hardcoded)
- Added widget type checkboxes — select which widget types to target
- Added scope selector — all pages or a specific post/page ID
- Fixed results not displaying after running the fixer
- All three inspector tools restored on one page

## 2.0
- Buttons now write to both `url` and `link` keys — fixes Elementor rendering `href="#"` on front end despite correct DB value

## 1.9
- Discovered Elementor button widgets require both `url` and `link` keys to be set (manual save writes both; automated saves only wrote `url`)

## 1.8
- Added revision inspector tool
- Fixer now includes WordPress revisions and autosaves in scope

## 1.7
- Added all Elementor meta keys inspector

## 1.6
- Added raw JSON inspector for a specific post ID
- Improved JSON decode — handles both slashed and unslashed storage formats

## 1.5
- Added debug inspector showing all widget types and raw link field values per page

## 1.4
- Fixed button link key from `link` to `url` for button widgets
- Added image widget support

## 1.3
- Added debug inspector tool

## 1.2
- Switched from `wpdb->update()` to direct SQL `UPDATE` to prevent WordPress double-escaping JSON
- Used `JSON_UNESCAPED_SLASHES` on encode to keep JSON clean

## 1.1
- Added image, image box, call-to-action, and icon box widget support
- PHP 8.3 compatibility improvements

## 1.0
- Initial release: bulk replace `#` links in Elementor button widgets
