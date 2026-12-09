<p align="center">
    <a href="https://devinthehood.com"><img src="https://github.com/jul6art/symfony-skeleton-generator/blob/master/public/img/logo.png?raw=true" alt="logo dev in the hood" width="400"></a>
</p>

Symfony UI bundle
=================

<p align="left">
    <a href="https://opensource.org/licenses/MIT" target="_blank"><img src="https://img.shields.io/badge/License-MIT-yellow.svg" alt="License"></a>
    <img src="https://img.shields.io/static/v1?label=stable&message=v2&color=0ea5e9" alt="Version">
</p>

Symfony UI bundle

Requirements
------------

- PHP ^8.6
- Symfony ^7.4 || ^8.0

Installation
------------

```shell
composer require jul6art/ui-bundle
```

Then register it in `config/bundles.php` (Flex does this for you):

```php
Jul6Art\UiBundle\UiBundle::class => ['all' => true],
```

Configuration
-------------

```yaml
# config/packages/ui.yaml
ui:
    # Leaves the bundle installed and inert when false.
    enabled: true
```

`ui.enabled` is also exposed as a container parameter.

Usage
-----

Fifteen form types and the Twig theme that renders them. Extracted from an application that runs
all of it.

### Register the form theme — nothing renders without it

```yaml
# config/packages/twig.yaml
twig:
    form_themes:
        - '@Ui/form/input_group_addon.html.twig'
```

> ⚠️ **This is the step that fails silently.** The types set view variables; the theme is what
> turns them into markup. Skip it and every field still renders — as a plain input, with the icon
> gone, nothing in any log and no test failing. Assert on rendered HTML somewhere in the project,
> not on `view.vars`.

The shipped markup is Tailwind-flavoured, because a form theme *is* markup and a bundle shipping
one has to pick a vocabulary. A project on another framework registers its own theme **after** this
one and redeclares `input_group_addon_widget`; Symfony takes the last definition.

### The twelve icon types

```php
$builder
    ->add('email', CustomEmailType::class)
    ->add('phone', CustomPhoneType::class)
    ->add('website', CustomUrlType::class)
    ->add('q', CustomSearchType::class);       // magnifier on the left
```

`CustomAddressType`, `CustomCityType`, `CustomEmailType`, `CustomKeyType`,
`CustomLicensePlateType`, `CustomPasswordType`, `CustomPhoneType`, `CustomSearchType`,
`CustomSiretType`, `CustomUrlType`, `CustomVatNumberType`, `CustomZipCodeType`. Each builds on the
right HTML input — `EmailType`, `TelType`, `UrlType`, `SearchType` — so browser-side keyboard and
validation come for free.

Every add-on is **decoration**. Nothing here validates a SIRET, a VAT number or a phone number:
validation belongs on the entity, where an import and an API write go through it too.

### The icons are yours, not the bundle's

The types ask for a logical name (`email`), never for markup. Font Awesome 6 ships as the default,
so a project already using it configures nothing:

```yaml
# config/packages/ui.yaml
ui:
    icons:
        email: '<svg class="icon"><use href="#mail"/></svg>'   # override one
        phone: ''                                              # remove one
```

Overriding one key **keeps** the other eleven — the bundle re-merges the defaults, because a
prototype config node otherwise replaces the whole map and eleven add-ons vanish at once.

The available names: `address`, `city`, `email`, `key`, `license_plate`, `password`, `phone`,
`search`, `siret`, `url`, `vat_number`, `zip_code`.

### Amounts and quantities

```php
$builder
    ->add('total', CustomMoneyType::class, ['currency' => 'CHF', 'scale' => 2])
    ->add('duration', CustomUnitType::class, ['unit' => 'h'])
    ->add('responseTimeHours', CustomCountType::class, ['unit' => 'h']);
```

`CustomMoneyType` builds on `NumberType`, not Symfony's `MoneyType`: `MoneyType` divides by 100 and
stores integer cents, while this keeps the scalar a `decimal` column maps to.

An amount stored as **integer cents** passes `divisor` (2.7): the field shows `12.34` and submits
`1234`, rounded, and an empty field stays `null` — with the currency add-on that `MoneyType`, which
writes its sign as text around the input, never had.

```php
$builder->add('priceCents', CustomMoneyType::class, ['currency' => 'EUR', 'divisor' => 100]);
```

A configured currency shows its symbol; one without shows its **ISO code as text**. That fallback
is correct for a good third of the world's currencies (CHF, PLN, SEK…) and is deliberately not
approximated — a euro sign beside a Swiss-franc amount is a reporting error, not a cosmetic one.
Add symbols with `ui.currency_icons`, keyed by ISO code.

`CustomUnitType` with an empty `unit` renders no add-on at all, so a field whose unit comes from
data degrades to a plain number input rather than an empty box.

**`CustomCountType` is the WHOLE-NUMBER one**, and it exists because the other two cannot do the
job. `CustomUnitType` is parented on `NumberType` and submits a **float**: on a property typed
`?int` — an SLA in hours, a service interval in months — that hands a float to an int setter and
raises a `TypeError` in strict mode, which is a 500 on a perfectly ordinary entry. The workaround
people reach for next, `InputGroupAddOnType` directly, is parented on `TextType` and submits a
**string**, which fails the same way for the same reason. So "12 h" in the box had three options and
all three were wrong.

It attaches **no** decimal controller: that controller formats a scale, and a whole number has
none — `IntegerType` already sets `inputmode="numeric"` for the keypad.

A unit **chosen in the same form** — kilometres, hours or cycles, picked a few fields away — is
named with `unit_from` (2.8): the add-on shows the label of the sibling's chosen option, and hides
while none is. The page carries the sibling's HTML name; the `form--unit-from` Stimulus controller,
shipped by `jul6art/admin-bundle` ≥ 1.52, writes the label at load and on every change. `unit`, when
given, is the starting value.

```php
$builder
    ->add('intervalUsage', CustomCountType::class, ['unit_from' => 'usageUnit'])
    ->add('usageUnit', EnumType::class, ['class' => UsageUnit::class]);
```

> ⚠️ **The two DECIMAL types attach a `form--decimal` Stimulus controller that this bundle does not ship.**
> Exposing Stimulus controllers would mean choosing AssetMapper or Encore for every consumer. Write
> the controller in the project — thousands separator, decimal comma, keystroke filtering — reading
> `data-form--decimal-decimals-value`. Without it the field is a plain, unformatted number input,
> which works but is not what the type promises. Same for `form--password`, which the reveal button
> in the theme is wired to.
>
> The attachment appends to `data-controller` rather than replacing it, so a field that already
> carries a project controller keeps it.

### A tabular import upload

```php
$builder->add('file', TabularFileType::class);
```

`TabularFileType` is a plain `FileType` with an `accept=".csv,.xlsx"` hint on the picker — nothing
more. It carries **no `mimeTypes` constraint**: a browser sends `application/vnd.ms-excel` for a
real binary `.xls` *and* for a `.csv` saved out of Excel, so a MIME allow list strict enough to
admit the second admits the first too. `jul6art/dataflow-bundle` settled this by reading the
file's own bytes once it reaches the server (`SpreadsheetSignature`, and each reader's
`supports()`); a constraint here would be a second, weaker gate that disagrees with that one on
the exact files that matter. The `accept` attribute is a convenience for the file picker, not a
security boundary — validate by content, downstream, as that bundle does.

An explicit `accept` (or any other `attr`) passed to the field is kept and takes precedence.

### An entity picker searched through the API

```php
$builder->add('technician', AutocompleteEntityType::class, [
    'class' => User::class,
    'choice_label' => 'fullName',
    'autocomplete_url' => '/api/users?roles=ROLE_TECHNICIAN&isActive=true',
    'text_key' => 'fullName',                 // the API field shown in the results (default: name)
    'query_builder' => static fn (UserRepository $r) => $r->activeTechniciansQuery(),
    // 'search_key' => 'search',              // the term's query key (default: search)
    // 'secondary_key' => 'sku',              // appended in parentheses to each result
    // 'depends_on' => '#work_order_customer', 'depends_param' => 'customer',
    // 'order_key' => 'lastName',             // the sort key (default: text_key; 'none' = no order)
]);
```

The page carries the **current value and nothing else**; the list comes from the API as the user
types, through the Select2 controller of `jul6art/datatable-bundle` (`ui--select2`). A plain
`EntityType` with a Select2 URL only looks lazy: Symfony still loads and writes every row the
query builder allows — 801 options on one picker, growing with the data.

> ⚠️ **The `query_builder` still decides what may be posted.** It no longer lists, but the posted
> id is resolved THROUGH it (`BoundedLazyChoiceLoader`, an `IN (:ids)` added to that query): a row
> that exists but that the query excludes — an inactive account, another customer's site — is
> refused exactly as before. A bare `findBy(['id' => $ids])` would accept it. Keep the URL and the
> query builder saying the same thing: a URL wider than the query offers rows the form refuses.

The suggestions come back in **ascending order on `text_key`** (datatable-bundle ≥ 2.7 asks for
`order[<key>]=asc`). Name another key with `order_key` when the displayed one is computed and the
resource cannot sort on it, or `'none'` to keep the server's order. ⚠️ API Platform silently ignores
an order on a property the resource does not expose: the sort key must be declared there.

`placeholder` defaults to `''`: that empty option is what the Select2 clear button restores
(datatable-bundle ≥ 2.4.4 offers no button without one). Requires `doctrine/orm` and an entity with
a single identifier.

### Every list of choices is a Select2 (2.5)

No native `<select>` reaches the screen: every `ChoiceType` rendered as a list — `EntityType`,
`EnumType`, `CountryType` and the others inherit from it — receives the application's Select2
controller, without a field having to remember it.

```yaml
# config/packages/ui.yaml — the default, nothing to write
ui:
    select2_identifier: 'ui--select2'   # the controller re-exported from datatable-bundle; '' = native selects
    select2_minimum_results_for_search: 8   # below this many options, no search field
```

- The « clear » button is offered on an **optional** field only (`data-ui--select2-allow-clear-value`);
  a field that sets it itself keeps its value.
- A controller the field already declares (`attr: {'data-controller': …}`) is kept, Select2 is
  appended.
- Expanded choices (checkboxes, radios) are left alone: they are not a `<select>`.
- A list shorter than `select2_minimum_results_for_search` (8 by default, 2.7) opens without a search
  field: on a phone, the keyboard no longer jumps up for three choices. `0` = always a search field,
  a negative number = never; a field sets its own with
  `data-ui--select2-minimum-results-for-search-value`.

A `<select>` written by hand in a template is the template's business: put
`data-controller="ui--select2"` on it.

### A field with an add-on of your own

```php
$builder->add('reference', InputGroupAddOnType::class, [
    'right_addon' => '<i class="fa-solid fa-hashtag"></i>',
    'right_type'  => 'button',    // icon | button | text — only `button` is focusable
    'right_clickable' => true,
    'right_label' => 'reference.copy', // the button's name: a translation key or a TranslatableInterface
]);
```

A `button` add-on is an icon alone: `left_label` / `right_label` give it the name assistive technology
reads (2.4.2 — without one, axe reports `button-name`, critical). The password reveal button names
itself — « Show or hide the password » — from the bundle's own `UiBundle` catalogue (English and
French shipped); a project overrides `password.reveal` in its own `UiBundle` catalogue.

> **Les datatables ont déménagé.** `AbstractDataTableConfigProvider` et `AdminDataTableConfig`
> vivent désormais dans **`jul6art/datatable-bundle`** depuis la v2.0.0 de ce bundle. Elles
> n'avaient de sens qu'au-dessus d'une collection API Platform, dont `ui-bundle` ne dépend pas —
> et ce bundle-ci reste utile à une application qui n'expose aucune API. Le remplacement est un
> changement de namespace :
>
> ```diff
> -use Jul6Art\UiBundle\DataTable\AbstractDataTableConfigProvider;
> +use Jul6Art\DatatableBundle\DataTable\AbstractDataTableConfigProvider;
> ```
>
> La configuration passe de `ui.datatable.tenant_*` à `datatable.tenant.*`.


Quality assurance
-----------------

```shell
composer qa            # cs-check + rector-check + twigcs + phpstan (level max) + phpunit
```

Run `composer qa`, not the single tool you have in mind: the CI's "Coding standards" job runs
Rector and twigcs too, and its `lowest deps` job installs the minimum of every constraint —
which is where this ecosystem has repeatedly found what a local run could not.

`extra.symfony.require` states which Symfony line this bundle targets; the CI enforces it with
`SYMFONY_REQUIRE` on both the highest and the lowest job. A local `composer install` may still
resolve a newer Symfony, which broadens what you exercise rather than narrowing it — but it means
the toolchain can propose something that only makes sense on one branch. `rector.php` skips one
such rule already, with the reason written next to it.

Whatever you do, keep the code free of classes that exist on only one of the declared branches.
A bundle promising `^7.4 || ^8.0` has to hold both.

License
-------

The UI bundle is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

&copy; 2026 [jul6art](https://devinthehood.com)
