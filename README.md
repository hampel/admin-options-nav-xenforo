# Previous and next buttons for XenForo admin options

A XenForo add-on that puts **Previous** and **Next** buttons on every option group page in the admin
control panel, so an administrator can step through all of the options in order without going back
to the list of groups each time.

The buttons appear twice: beside the page's own actions at the top, and below the options form, so
a long group can be left from whichever end you finished reading it at. Hovering a button names the
group it leads to.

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

## Configuration

None. There are no options; once installed, the buttons appear.
