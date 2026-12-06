# Previous and next buttons for XenForo admin options

A XenForo add-on that puts **Previous** and **Next** buttons on every option group page in the admin
control panel, so an administrator can step through all of the options in order without going back
to the list of groups each time.

The buttons appear twice: beside the page's own actions at the top, and at the right-hand end of
the Save bar at the bottom. On a long group the Save bar stays pinned to the bottom of the window as you scroll, so
the buttons are always in reach. Hovering a button names the group it leads to.

By [Simon Hampel](https://xenforo.com/community/members/sim.4264/).

## Requirements

- XenForo 2.2.0 or later

## Behaviour

**The order is the one XenForo's own list of option groups uses**, and the buttons follow the same
visibility rules:

- **groups marked advanced are skipped in simple mode** and included in advanced mode, and the
  buttons change when the mode is switched, without a reload;
- debug-only groups are included only when debug mode is on;
- groups belonging to a disabled add-on are left out.

The first group has no Previous button and the last has no Next.

**Moving to another group does not save the one you are on.** Save first if you have changed
anything.

## Keyboard shortcuts

| key | goes to |
|---|---|
| `[` | the previous option group |
| `]` | the next option group |

They use XenForo's own keyboard shortcut handling, so they do nothing while you are typing in a
text box or a drop-down has focus. They still work after you have ticked a checkbox or picked a
radio button, so **save before pressing one if you have changed anything**. The buttons' tooltips
show the keys.

The keys are the phrases `hampel_adminoptionsnav_shortcut_previous` and
`hampel_adminoptionsnav_shortcut_next`, and can be changed per language.

## Configuration

None. There are no options; once installed, the buttons appear.
