<?php

namespace Tests\Feature;

use Tests\TestCase;
use XF\Entity\OptionGroup;

/**
 * The option group page reached through XenForo's own dispatcher, so these fail if the listener stops
 * firing for the option controller, or if either template modification stops applying.
 *
 * The forum's real groups are used. The expected neighbours are read straight from the list core
 * fetches, not from the add-on's helper.
 */
class OptionGroupNavigationTest extends TestCase
{
	public function test_a_middle_group_links_to_the_groups_either_side(): void
	{
		$this->fakesErrors();
		$groups = $this->groupList();
		$this->assertGreaterThan(2, count($groups), 'needs at least three option groups');

		[$previous, $current, $next] = array_slice($groups, 1, 3);

		$this->actingAsAdministrator(['option' => true]);
		$reply = $this->dispatch("options/groups/{$current->group_id}/", 'admin');

		$this->assertReplyIsView($reply);
		$this->assertIsArray($this->replyParam($reply, 'hampelAdminOptionsNav'));

		$html = $this->renderReplyPage($reply);

		// each neighbour is a button twice: once beside the page actions, once below the form; the
		// group menu in the page heading links every group too, but not as a button
		$this->assertSame(2, substr_count($html, $this->buttonHref($previous)));
		$this->assertSame(2, substr_count($html, $this->buttonHref($next)));
		$this->assertSee($html, \XF::phrase('hampel_adminoptionsnav_previous')->render());
		$this->assertSee($html, \XF::phrase('hampel_adminoptionsnav_next')->render());
		$this->assertNoTemplateErrors();
	}

	public function test_the_first_group_has_no_previous_button(): void
	{
		$this->fakesErrors();
		$first = $this->groupList()[0];

		$this->actingAsAdministrator(['option' => true]);
		$reply = $this->dispatch("options/groups/{$first->group_id}/", 'admin');

		$this->assertReplyIsView($reply);
		$html = $this->renderReplyPage($reply);

		$this->assertDontSee($html, 'fa-chevron-left');
		$this->assertNoTemplateErrors();
	}

	/**
	 * @return list<OptionGroup>
	 */
	private function groupList(): array
	{
		$groups = [];
		foreach ($this->app()->repository('XF:Option')->findOptionGroupList()->fetch() AS $group)
		{
			$this->assertInstanceOf(OptionGroup::class, $group);
			$groups[] = $group;
		}

		return $groups;
	}

	private function buttonHref(OptionGroup $group): string
	{
		$href = htmlspecialchars($this->app()->router('admin')->buildLink('options/groups', $group));

		return 'href="' . $href . '" class="button';
	}
}
