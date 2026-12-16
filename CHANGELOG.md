# Changelog

Breaking changes in Swat, and what to do about them when upgrading. Versions follow [Semantic Versioning](https://semver.org/).

## 8.0.0 (2026-12-16)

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

#### Document what a `SwatDBRecordsetWrapper` subclass wraps ([#187](https://github.com/silverorange/swat/pull/187))

`SwatDBRecordsetWrapper` is now a generic class, `@template TRow of SwatDBDataObject|stdClass`, so static analysis can tell what its records are. This has no effect at runtime. A subclass should say which class it wraps with an `@extends` tag in its class docblock, using the same class it sets as `row_wrapper_class`:

```php
/**
 * @extends SwatDBRecordsetWrapper<Product>
 */
class ProductWrapper extends SwatDBRecordsetWrapper
{
    protected function init()
    {
        parent::init();
        $this->row_wrapper_class = Product::class;
        $this->index_field = 'id';
    }
}
```

Without the tag, PHPStan can't tell what type the records are, and it reports errors in code that iterates or indexes the recordset, or reports the missing generic type itself at higher rule levels. A wrapper that has no `row_wrapper_class` and returns plain `stdClass` rows is `@extends SwatDBRecordsetWrapper<stdClass>`.

#### `SwatDBRecordsetWrapper::serialize()` and `unserialize()` are deprecated ([#187](https://github.com/silverorange/swat/pull/187))

Both methods are marked `@deprecated`. PHP uses `__serialize()` and `__unserialize()`, which the class already implements, so calling `serialize()` and `unserialize()` on the object directly is the only thing that needs changing. Subclasses that override the old methods should override the magic ones instead.

#### `SwatDBRecordsetWrapper::key()` can return a string ([#187](https://github.com/silverorange/swat/pull/187))

The return type is now `int|string`; it was `int`. An indexed recordset whose index field holds non-numeric strings used to fail with a `TypeError` when iterated with `foreach ($recordset as $key => $record)`, and now returns the string. Subclasses that override `key(): int` still work, but code that assumes an `int` key from a string-indexed recordset should check.

#### `SwatException` keeps the exception it wraps ([#188](https://github.com/silverorange/swat/pull/188))

`getPrevious()` on a `SwatException` that wraps another `Throwable` now returns that `Throwable` instead of `null`. Error trackers can now report where the error was thrown, but they also receive its trace, which the `@sensitive` tag does not filter.

Set `zend.exception_ignore_args = On` in production, and mark sensitive parameters with PHP's `#[\SensitiveParameter]` attribute.

#### `SwatNumber::roundUp()` ignores floating-point noise ([#189](https://github.com/silverorange/swat/pull/189))

`roundUp()` is a ceiling, not round-half-up as its old docblock said, and that has not changed. It now removes floating-point noise before taking the ceiling, so a value that already has no more than the requested number of fractional digits is returned unchanged. For example, `SwatNumber::roundUp(0.07, 2)` returns `0.07`; before, it returned `0.08`. Check any code or test that depended on the old result.

#### `roundToEven()` is deprecated and now rounds correctly ([#189](https://github.com/silverorange/swat/pull/189))

`SwatNumber::roundToEven()` and the protected `SwatI18NLocale::roundToEven()` now call PHP's `round()` with `PHP_ROUND_HALF_EVEN`. The old implementations returned wrong results for some values, so results can change. Both methods are deprecated and will be removed in a future release. Call `round($value, $fractional_digits, PHP_ROUND_HALF_EVEN)` instead. `SwatI18NLocale::formatCurrency()` still calls the protected `roundToEven()`, so a subclass that overrides it keeps working for now. Once the method is removed, `formatCurrency()` will call `round()` directly and an override will no longer have any effect.

#### `SwatI18NLocale::formatCurrency()` output changes ([#189](https://github.com/silverorange/swat/pull/189))

- When a locale doesn't define whether the currency symbol precedes the value, the symbol now precedes it. Before, a typo meant this default was never applied.
- For a negative value with sign position `2` and the symbol following the value, the sign now comes last (`1.00€-`) instead of first (`-1.00€`).
- A sign position outside `0` to `4` throws a `SwatException`. Before, the method returned the unformatted number.

#### `SwatI18NLocale` handles locale errors and parsing differently ([#189](https://github.com/silverorange/swat/pull/189))

- `get()` with an array of locales returns the first one that is valid for the operating system and caches only that one. Before, every identifier in the array was cached, valid or not, as the same locale. If none are valid, it throws a `SwatException`.
- `set()` throws a `SwatException` if the system locale cannot be set. Before, the failure was ignored.
- `reset()` without a matching call to `set()` does nothing. Before, it passed `null` to `setlocale()`.
- `parseFloat()`, `parseInteger()` and `parseCurrency()` always accept a hyphen as a negative sign, along with the locale's own, such as the Unicode minus sign U+2212 used by `sv_SE` and `fi_FI`. Negative signs of more than one character are now recognized.
- The fractional precision of a number no longer depends on the current locale's decimal point.
- The exception message for an invalid locale now lists every identifier that was tried.

New method: `SwatI18NLocale::clearLocaleCache()` empties the cache of locale objects. It is mostly useful in tests.

#### `SwatNavBar::popEntries()` throws a useful message ([#189](https://github.com/silverorange/swat/pull/189))

When asked to pop more entries than the nav bar holds, `SwatNavBar` now throws a `SwatException` with a message. Before, the message was the number of characters that `printf()` had written.

## 7.10.0 (2026-07-15)

Changes since 7.9.4. Swat's own PHP, JavaScript and CSS did not change.

### Breaking changes

#### Swat requires Concentrate 3 ([#182](https://github.com/silverorange/swat/pull/182))

The required version of `silverorange/concentrate` is now `^3.1.0`; it was `^2.0.0`. Concentrate 3 requires `symfony/yaml` `^7.1` instead of `^5.4`, and renames its compiler classes: for example, `Concentrate_CompilerLess` is now `Concentrate_Compiler_Less`.

Update any project or package that requires Concentrate 2 or an older `symfony/yaml` at the same time as Swat.
