### CHANGE LOG:

**1.4.3 December 24, 2026:**
- README: add a link to Laravel Media File Uploader.

**1.4.2 December 1, 2026:**
- LICENSE: copyright years 2020-2026.

**1.4.1 November 30, 2026:**
- Scrutinizer: update the checksum of the Composer installer (Composer changed the installer).

**1.4.0 November 29, 2026:**
- Add `ArrayDataProvider`: a grid from an array or a collection, without a database. Sorting, filtering and pagination are made in memory.
- Add `useSerialColumn` option to hide the first column with a row serial number ("#").
- Add `rowOptions` option: html attributes of a table row, an array or a callback function.
- Add `rowUrl` option: a click on a row opens the url (clicks on links, buttons and form fields inside a row work as before).
- README: an example of a custom action button.

**1.3.1 November 28, 2026:**
- The main checkbox (select all) is centered in its column, as the row checkboxes.
- Mouse cursor is a pointer (hand) over the grid checkboxes.

**1.3.0 November 28, 2026:**
- Add Bootstrap 5 support. Bootstrap 4 is supported as before: views have classes for both versions.
- Grid JavaScript is rewritten without jQuery. jQuery is not needed anymore.
- Wrap the table in `table-responsive`, so on narrow screens the table scrolls inside the grid, but does not go out of it.
- Remove negative side margins of `row` blocks inside the table (checkbox, actions and footer cells), else they made the table a few pixels wider and a horizontal scroll bar appeared.
- Checkboxes use `form-check-input` class instead of `form-control`, because in Bootstrap 5 `form-control` hides a checkbox.

**1.2.0 November 28, 2026:**
- Only filters and sorts of the grid columns are accepted from the url now. Before, any table column could be used for filtering and sorting, just changing the url.
- Add `allowedFilters` and `allowedSorts` options to allow filters and sorts by columns, which are not in the grid.
- **Note!** If your links use filters or sorts by columns, which are not in the grid, add them to `allowedFilters` / `allowedSorts` after the update.

**1.1.11 November 28, 2026:**
- Fix `UrlFormatter`: the link was not rendered because of a wrong operator precedence.
- Fix error 500 for wrong request parameters: not numeric `page`, array in `sort`, not array `filters`, array as a filter value. Such values are ignored now.
- Escape `%` and `_` in a `like` filter value for MySQL, MariaDB and PostgreSQL, so they are searched literally.
- Escape output: `TextFormatter` (default formatter, already escaped entities are not escaped twice), values of `ImageFormatter` and `UrlFormatter`, options of `DropdownFilter`.
- Add tests (PHPUnit + Orchestra Testbench) for all supported PHP and Laravel versions.
- Add GitHub Actions workflow to run tests and a tests badge to README.
- Add `.gitattributes` to exclude tests from the package archive.
- Add "Tests" section to README.

**1.1.10 June 14, 2026:**
- Remove prefer source from scrutinizer.

**1.1.9 June 14, 2026:**
- Add Laravel 13 support.

**1.1.8 October 23, 2025:**
- Improve scrutinizer config to run with composer 2.

**1.1.7 February 28, 2025:**
- Small README fix.

**1.1.6 February 26, 2025:**
- Add Laravel 12 support.

**1.1.5 August 8, 2024:**
- Add info to Readme where this package is already used in **itstructure** packages.

**1.1.4 July 15, 2024:**
- Fix README.

**1.1.3 July 14, 2024:**
- Small text fix.

**1.1.2 July 14, 2024:**
- Small fix for describing text in PublishCommand.

**1.1.1 March 20, 2024:**
- Add support for Laravel 11

**1.1.0 February 04, 2024**
- Change from `col-xl-...` to `col-lg-...` in `tfoot` paginator and buttons containers.

**1.0.12 January 03, 2024**
- Bug fix for showing pagination page totals.

**1.0.11 February 18, 2023:**
- Add support for Laravel 10

**1.0.10 January 23, 2023:**
- Upgrade copyright year.

**1.0.9 March 6, 2022:**
- Add support for Laravel 9

**1.0.8 January 10, 2022:**
- Readme fixes.
- Add `filtersFormAction` attribute with empty default value.

**1.0.7 April 22, 2021:**
- Make possibility to publish views and translations.

**1.0.6 February 23, 2021:**
- Upgrade copyright year.

**1.0.5 September 10, 2020:**
- Add support for Laravel 8

**1.0.4 July 10, 2020:**
- Added grid attributes with default **true** value:
    - `tableBordered`
    - `tableStriped`
    - `tableHover`
    - `tableSmall`

**1.0.3 July 10, 2020:**
- Container changes for `.card` bootstrap css style.

**1.0.2 July 09, 2020:**
- Ability to set filter's `name` by custom.
- Add `sort` attribute and `getSort()` method to `BaseColumn`. Modify depended blocks.
- Add `display` attribute to `CheckboxColumn` to set rule condition for displaying checkbox item.
- Add `csrf_token` to `grid_view_rows_form`.

**1.0.1 July 04, 2020:**
- Readme fixes.
- Change readme images to png.

**1.0.0 July 03, 2020:**
- Create extension with the first release.
