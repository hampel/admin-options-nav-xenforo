# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

Admin Options Navigation is a XenForo add-on (`Hampel/AdminOptionsNav`) that adds Previous and Next
buttons to each option group page in the admin control panel. The repository root is the add-on
directory, `src/addons/Hampel/AdminOptionsNav/` inside a XenForo install. There are no runtime
Composer dependencies, no options and no schema: **the add-on is one listener, one helper, two
templates and four template modifications.**

## The neighbours are worked out in PHP, after core has built the page

Core's `actionGroup()` already passes `groups` — `findOptionGroupList()`, in display order, with
debug-only and disabled-add-on groups filtered as the group menu filters them — so the add-on adds
nothing to the query. `Listener::optionControllerPostDispatch()` answers `controller_post_dispatch`,
and for a `View` reply on the `option_list` template sets `hampelAdminOptionsNav` from
`Helper\Neighbours::buttonGroups()`. Anything else passes through.

**Both the simple-mode and the advanced-mode answer are computed, because the mode is switched in
the browser without a reload.** Core hides advanced groups with the `acp--advanced` class and shows
simple-only content with `acp--simple`; `buttonGroups()` returns one unclassed button group
where the two modes agree and one of each class where they differ, so core's CSS picks the right
one. Do not replace this with a server-side check of `$xf.visitor.Admin.advanced` — that is only
true at render time.

## The buttons are core's `button--link` in a `buttonGroup`, so the master style styles them

**The admin area always renders with the master style's properties** (`style.fallback` in
`XF\Admin\App::preRender()`), never a forum style, and on 2.3 its colour properties compile to CSS
variables that the admin's light or dark variation switches. Core's classes follow both, which is
why the look is chosen from them rather than written: `button--link` is the quieter outlined
button, distinct from the default Add option and Edit group and from the primary Save, and
`buttonGroup` joins Previous and Next into one control. Both exist on 2.2 and 2.3. Simon chose the
pair on 2026-12-06. Any rule the add-on does add uses `@xf-` properties, never a literal colour.

**Where the modes disagree there is a whole button group per mode, not a hidden button inside one.**
Core rounds a group's outer corners by `:first-child` and `:last-child`, which a hidden button still
occupies, so a mode's group must contain only its own buttons. A neighbour both modes share is
therefore repeated in each group.

**Next's arrow comes after its text, as in core's own page navigation** ("◂ Prev", "Next ▸"),
which Simon chose on 2026-12-06. Core styles a button's icon only as its first child, with the gap
after it, so the Next button keeps `fa=` and the icon where core renders it, and
`hampel_adminoptionsnav.less` moves it to the end with flex `order` and moves the 6px gap to its
other side, through the `hampelAdminOptionsNav-next` class. That keeps core's icon size and
vertical alignment, which differ between 2.2's font icons and 2.3's SVGs.

**It is `order`, not `float`, because a button is `inline-flex` on 2.2 and 2.3 alike**, and a float
is ignored on a flex item. The first version floated the icon, which compiled, passed every test
and did nothing on screen; Simon saw the icon still leading on 2026-12-06. No test here renders
layout, so a CSS change is checked against the compiled core CSS it has to work with, not only
against its own output. `order` follows the text direction, so the arrow lands at the end of the
text in a right-to-left language too, and XF's CSS renderer flips the margins to match.

**The chevrons are chosen by `$xf.isRtl`, not mirrored**, as core's page navigation picks its caret
per direction and core's own templates pick `fa-arrow-left` or `fa-arrow-right` the same way: in a
right-to-left language Previous points right and Next left. `$xf.isRtl` is global template data on
2.2 and 2.3 alike.

## The listener is registered twice, and that is deliberate

**A code event hint is matched against the controller's root class name literally**
(`XF\Extension::fire()`), and XF 2.3 renamed the controller from `XF\Admin\Controller\Option` to
`OptionController` without mapping hints. So there is one registration per name; on any one
version, only one of them can fire. The `option_list` template test inside the callback keeps it to
the one page whichever does. Drop the 2.2 registration only alongside a raised XF 2.3 floor.

## The template modifications

| key | template | does |
|---|---|---|
| `hampel_adminoptionsnav_option_list_top` | `option_list` | includes the buttons after core's page actions, with their tooltips placed below |
| `hampel_adminoptionsnav_option_list_pass` | `option_list` | passes `hampelAdminOptionsNav` to the `option_form_block` macro |
| `hampel_adminoptionsnav_option_macros_arg` | `option_macros` | declares that argument on the macro, defaulting to empty |
| `hampel_adminoptionsnav_option_macros_submit` | `option_macros` | adds the buttons to the macro's sticky save row as `<xf:html>`, in a div the add-on's CSS floats right |

All of them render `hampel_adminoptionsnav_buttons`, which renders nothing without the listener's
param.

**The top buttons' tooltips open below, because core's sticky admin header covers one that opens
above.** Core's tooltip flips only when it would leave the viewport, and the header is inside it.
The top modification sets `$hampelAdminOptionsNavPlacement` to `bottom` before the include, and the
template passes it as `data-placement`, a tooltip option on 2.2 and 2.3 alike. The save row's
include is inside the macro, which cannot see that variable, so its attribute is empty, XF drops
it, and those tooltips keep core's default of above.

**The bottom buttons go into the save row because that row is sticky** — it stays pinned to the
bottom of the window on a long page, so the buttons are always visible. `<xf:submitrow>` takes an
`<xf:html>` child and renders it after the submit button, in `formSubmitRow-controls`, on 2.2 and
2.3 alike.

**They float right because core lays that row out as a block, not flexbox.** The `<xf:html>` wraps
them in `div.hampelAdminOptionsNav-end` — a `div`, because it holds the `buttonGroup` `div` — and
`hampel_adminoptionsnav.less`, pulled in with `<xf:css>` by the buttons template, floats it.
Below `@xf-formResponsive` core centres the Save button, so the wrapper becomes an unfloated
`inline-block` there and centres beside it. The top buttons are not wrapped and are unaffected.

**A macro sees only its arguments, not the calling template's params**, which is why the param is
passed and declared rather than read. The macro is shared with other admin pages — notices,
trophies, advertising and others show a few options above their own list — and those pass no
argument, so they get the empty default and no buttons. A feature test covers the notices page.

The `option_macros` finds are regexes because the two versions differ: the macro tag says
`name="option_form_block"` on 2.2 and `id=` on 2.3, and the template has two sticky save rows. The
submit pattern requires `</xf:foreach>` then `</div>` before the row, which only
`option_form_block`'s has; `option_form`'s follows the `</xf:foreach>` directly.

## Keyboard shortcuts use core's `data-xf-key`, on one button group

`[` and `]` are `data-xf-key` attributes on the buttons, so there is no JavaScript of our own:
core's `XF.KeyboardShortcuts` registers them on page activation on 2.2 and 2.3 alike. The keys are
the phrases `hampel_adminoptionsnav_shortcut_previous` and `_next`, as core's own are
`shortcut.*`.

**Core keeps one element per key — the last registered — and clicks it whether or not it is
visible**, so the hidden mode's button must not carry the key or the shortcut goes to a group the
admin cannot see. `Neighbours::buttonGroups()` therefore marks exactly one group as the
`shortcut`, for the mode the visitor is in when the page renders, and the template emits the
attribute only on that group's buttons; XF drops an attribute whose value is empty. The top and
save-row copies both carry it and point at the same group, so which registers last does not matter.

**Two limits follow, and both were accepted rather than fixed with JavaScript:**

- toggling advanced mode in the browser moves the buttons at once but not the shortcut, which
  follows the mode the page was rendered in until the next load;
- core fires a shortcut while a checkbox or radio has focus, so a key pressed after changing one
  leaves the page unsaved. That is also why the keys are not the arrow keys, which a focused radio
  group uses to change its selection.

## The listener declares no secrets, and is not a dependency

`Listener::adminApiRedaction()` answers `hampel_admin_api_redaction` with an empty entry. A forum
without the Admin API add-on never fires the event, so nothing goes in `require`. If the add-on
ever gains an option or reads a `config.php` key, update the entry in the same commit.

## `_output/` metadata is in the NDJSON format

The artifacts were scaffolded on XF 2.3.13, whose `xf-make:*` writes `_metadata.jsonl` rather than
the legacy `_metadata.json` the older add-ons carry. `xf-dev:metadata-migrate` converts between the
two. Releases are unaffected: they ship `_data/*.xml`.

## Commands

Run from the XenForo install root; `cmd.php` resolves the install from its own location, so a path
to it works from this directory too.

```bash
php cmd.php xf-dev:import --addon=Hampel/AdminOptionsNav       # after hand-editing _output/
php cmd.php xf-dev:lint-templates --addon=Hampel/AdminOptionsNav
php cmd.php xf-addon:export Hampel/AdminOptionsNav             # DB -> _output/, this add-on only
php cmd.php xf-addon:build-release Hampel/AdminOptionsNav      # release zip into _releases/
```

**Never run `xf-dev:export`** — its `--addon` defaults to every add-on on the install, and it
overwrites `_output/` from the database. `xf-addon:export` above is the scoped equivalent.

## Tests

`composer.json` is dev-only; `vendor/` never ships, and `build.json` strips the test and analysis
files from the release.

```bash
composer install
vendor/bin/phpunit                                # unit: neighbour logic; feature: the real page
vendor/bin/phpstan analyse                        # level max
vendor/bin/phpstan analyse -c phpstan.floor.neon  # syntax at the PHP floor
```

The feature tests dispatch `options/groups/<id>/` as an administrator and render the whole page, so
they fail if the listener stops firing or any template modification stops applying. They use the
forum's real option groups and need at least three.
