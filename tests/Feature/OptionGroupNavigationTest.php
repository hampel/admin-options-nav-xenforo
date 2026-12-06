<?php

namespace Tests\Feature;

use Tests\TestCase;
use XF\Entity\OptionGroup;

/**
 * The option group page reached through XenForo's own dispatcher, so these fail if the listener stops
 * firing for the option controller, or if any template modification stops applying.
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

		// each neighbour is a button twice: once beside the page actions, once in the sticky save
		// row; the group menu in the page heading links every group too, but not as a button
		$this->assertSame(2, substr_count($html, $this->buttonHref($previous)));
		$this->assertSame(2, substr_count($html, $this->buttonHref($next)));

		$saveRow = preg_match('#<div class="formSubmitRow-controls">(.*?)</div>#s', $html, $match)
			? $match[1]
			: '';
		$this->assertStringContainsString($this->buttonHref($previous), $saveRow);
		$this->assertStringContainsString($this->buttonHref($next), $saveRow);

		// the keyboard shortcuts are on those buttons, top and bottom; the admin is in simple mode,
		// and if a neighbour is advanced the shortcut goes to the nearest simple group instead
		$this->assertSame(2, substr_count($html, 'data-xf-key="['));
		$this->assertSame(2, substr_count($html, 'data-xf-key="]'));
		if (!$previous->advanced)
		{
			$this->assertSame(2, preg_match_all(
				'#<a [^>]*href="' . preg_quote($this->href($previous), '#') . '"[^>]*data-xf-key="\[#', $html
			));
		}
		if (!$next->advanced)
		{
			$this->assertSame(2, preg_match_all(
				'#<a [^>]*href="' . preg_quote($this->href($next), '#') . '"[^>]*data-xf-key="\]#', $html
			));
		}

		// the top buttons put their tooltip below them, where the sticky admin header cannot cover it;
		// the save row's keep core's default of above
		foreach ([$previous, $next] AS $neighbour)
		{
			$this->assertSame(1, preg_match_all(
				'#<a [^>]*href="' . preg_quote($this->href($neighbour), '#') . '"[^>]*data-placement="bottom"#', $html
			));
		}

		// in the save row they sit in the wrapper the add-on's CSS floats to the right
		$this->assertSame(1, substr_count($html, 'class="hampelAdminOptionsNav-end"'));
		$this->assertStringContainsString('class="hampelAdminOptionsNav-end"', $saveRow);
		$this->assertStringNotContainsString('data-placement', $saveRow);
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
	 * The macro the save row lives in is shared with other admin pages, which show a few options
	 * above their own list and do not pass the argument the add-on declares.
	 */
	public function test_another_page_using_the_options_macro_has_no_buttons(): void
	{
		$this->fakesErrors();

		$this->actingAsAdministrator(['notice' => true]);
		$reply = $this->dispatch('notices/', 'admin');

		$this->assertReplyIsView($reply);
		$html = $this->renderReplyPage($reply);

		$this->assertSee($html, 'formSubmitRow-controls', false, 'the page shows the options form');
		$this->assertDontSee($html, 'fa-chevron-left');
		$this->assertDontSee($html, 'fa-chevron-right');
		$this->assertDontSee($html, 'hampelAdminOptionsNav-end');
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
		return 'href="' . $this->href($group) . '" class="button';
	}

	private function href(OptionGroup $group): string
	{
		return htmlspecialchars($this->app()->router('admin')->buildLink('options/groups', $group));
	}
}
