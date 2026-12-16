# Changelog

Breaking changes in Swat, and what to do about them when upgrading. Versions follow [Semantic Versioning](https://semver.org/).

## 8.0.0 (unreleased)

Changes since 7.10.0.

### Breaking changes

#### JavaScript widget events are native DOM events ([#184](https://github.com/silverorange/swat/pull/184))

The widgets below no longer have YUI `CustomEvent` properties. They extend `EventTarget` and dispatch native events instead. The old properties are gone, so calling `.subscribe()` on one throws a `TypeError`.

| Class | Removed property | New event | `event.detail` |
| --- | --- | --- | --- |
| `SwatAccordion` | `pageChangeEvent` | `change-page` | `{ newPage, oldPage }` |
| `SwatAccordion` | `postInitEvent` | `post-init` | none |
| `SwatChangeOrder` | `orderChangeEvent` | `change-order` | the new order, as a comma-separated string |
| `SwatImagePreviewDisplay` | `onOpen` | `open` | `'thumbnail'` |
| `SwatImagePreviewDisplay` | `onClose` | `close` | `'overlayMask'`, `'container'` or `'keyboard'` |
| `SwatProgressBar` | `changeValueEvent` | `change` | `{ value }` |
| `SwatProgressBar` | `pulseEvent` | `pulse` | none |
| `SwatSimpleColorEntry` | `colorChangeEvent` | `change` | the color with a leading `#`, or `null` |

Handlers now receive a single event object instead of YUI's `(type, args)`:

```js
// Before
progress_bar.changeValueEvent.subscribe((type, args) => update(args[0]));

// After
progress_bar.addEventListener('change', (e) => update(e.detail.value));
```

#### Most widgets no longer load YUI ([#184](https://github.com/silverorange/swat/pull/184))

These widgets, and classes that extend them, no longer add any YUI files to the page:

- `SwatActions`
- `SwatButton`, `SwatConfirmationButton` and `SwatImageButton`
- `SwatCascadeFlydown`
- `SwatChangeOrder`
- `SwatCheckAll`
- `SwatCheckboxCellRenderer`
- `SwatCheckboxList`, `SwatCheckboxEntryList`, `SwatCheckboxTree` and `SwatSelectList`
- `SwatDateEntry`, when it doesn't show the calendar, and `SwatTimeEntry`
- `SwatFieldset`
- `SwatForm`, when `connection_close_uri` is set
- `SwatImagePreviewDisplay`
- `SwatProgressBar`
- `SwatRadioNoteBook`
- `SwatSearchEntry`
- `SwatView`, `SwatTableView` and `SwatTileView`

`SwatAccordion` still loads YUI, but no longer loads its `animation` module.

`SwatDateEntry` shows the calendar by default, and the calendar still loads YUI.

Code that uses `YAHOO` and relied on one of these widgets to load it must now load the modules it needs. In a widget's constructor, for example:

```php
$yui = new SwatYUI(['dom', 'event']);
$this->html_head_entry_set->addEntrySet($yui->getHtmlHeadEntrySet());
```

#### Some widget properties are typed as `bool` ([#184](https://github.com/silverorange/swat/pull/184))

- `SwatAccordion::$animate`
- `SwatAccordion::$always_open`
- `SwatButton::$show_processing_throbber`
- `SwatButton::$clicked` (protected)

A subclass that redeclares one of these without the `bool` type causes a fatal error. Assigning `null` throws a `TypeError`.

#### `SwatString::quoteJavaScriptString()` is typed ([#184](https://github.com/silverorange/swat/pull/184))

The signature is now `quoteJavaScriptString(?string $string): string`. Passing an array throws a `TypeError`, as does passing a number or boolean from a file that uses `strict_types`. A subclass that overrides the method must use a compatible signature.

#### `SwatButton` trims its title ([#184](https://github.com/silverorange/swat/pull/184))

Whitespace at the start and end of `SwatButton::$title` is no longer included in the button's `value`. Update any code or test that compares the submitted or displayed value with an untrimmed title.

#### Replacing a record in an indexed recordset keeps the new record's own index value ([#187](https://github.com/silverorange/swat/pull/187))

`$recordset[$id] = $record` on a `SwatDBRecordsetWrapper` with an index field no longer copies `$id` to the new record. If the new record has not been saved, its index field stays `null` until it is. Saving the recordset now deletes the old row and inserts the new record; before, it deleted the old row and then tried to update it.

To change a row and keep its id, edit the existing record instead of replacing it.

#### Composer packages leave out development files ([#183](https://github.com/silverorange/swat/pull/183))

Packages that Composer installs from a ZIP archive, which is its default for releases, no longer contain `demo/`, `resources/`, `tests/`, `package.json`, `pnpm-lock.yaml` or the configuration files for development tools. Copy anything you use from these into your own project, or install Swat with `--prefer-source`.

### Other changes to check

#### `SwatException` keeps the exception it wraps ([#188](https://github.com/silverorange/swat/pull/188))

`getPrevious()` on a `SwatException` that wraps another `Throwable` now returns that `Throwable` instead of `null`. Error trackers can now report where the error was thrown, but they also receive its trace, which the `@sensitive` tag does not filter.

Set `zend.exception_ignore_args = On` in production, and mark sensitive parameters with PHP's `#[\SensitiveParameter]` attribute.

## 7.10.0 (2026-07-15)

Changes since 7.9.4. Swat's own PHP, JavaScript and CSS did not change.

### Breaking changes

#### Swat requires Concentrate 3 ([#182](https://github.com/silverorange/swat/pull/182))

The required version of `silverorange/concentrate` is now `^3.1.0`; it was `^2.0.0`. Concentrate 3 requires `symfony/yaml` `^7.1` instead of `^5.4`, and renames its compiler classes: for example, `Concentrate_CompilerLess` is now `Concentrate_Compiler_Less`.

Update any project or package that requires Concentrate 2 or an older `symfony/yaml` at the same time as Swat.
