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

		// the administrator is in simple mode, so the shortcuts lead to the nearest simple groups
		$index = 2;
		$current = $groups[$index];
		$previous = $this->nearestSimple($groups, $index, -1);
		$next = $this->nearestSimple($groups, $index, 1);
		$this->assertNotNull($previous, 'needs a simple group before the third');
		$this->assertNotNull($next, 'needs a simple group after the third');

		$this->actingAsAdministrator(['option' => true]);
		$reply = $this->dispatch("options/groups/{$current->group_id}/", 'admin');

		$this->assertReplyIsView($reply);
		$this->assertIsArray($this->replyParam($reply, 'hampelAdminOptionsNav'));

		$html = $this->renderReplyPage($reply);
		$buttons = $this->navButtons($html);

		// core's own classes, so the master style and its dark variation style them
		// one or two at the top, the same again in the save row: two where the modes disagree
		$buttonGroups = preg_match_all('#<div [^>]*class="buttonGroup\\b#', $html);
		$this->assertContains($buttonGroups, [2, 4], 'the same button groups at the top and in the save row');
		foreach ($buttons AS $button)
		{
			$this->assertStringContainsString('button--link', $button);
		}

		// the next buttons carry the class the add-on's CSS uses to put the arrow after the text, and
		// the page loads that CSS
		$this->assertSame(2, $this->countButtons($buttons, $next, 'hampelAdminOptionsNav-next'));
		$this->assertSame(0, $this->countButtons($buttons, $previous, 'hampelAdminOptionsNav-next'));
		$includedCss = $this->app()->templater()->getIncludedCss();
		$this->assertIsArray($includedCss);
		$this->assertContains('admin:hampel_adminoptionsnav.less', $includedCss);

		// one shortcut each way, on the top copy and the save-row copy, leading where simple mode goes
		$this->assertSame(2, substr_count($html, 'data-xf-key="['));
		$this->assertSame(2, substr_count($html, 'data-xf-key="]'));
		$this->assertSame(2, $this->countButtons($buttons, $previous, 'data-xf-key="['));
		$this->assertSame(2, $this->countButtons($buttons, $next, 'data-xf-key="]'));
		$this->assertSee($html, \XF::phrase('hampel_adminoptionsnav_previous')->render());
		$this->assertSee($html, \XF::phrase('hampel_adminoptionsnav_next')->render());

		// half the buttons are at the top, with their tooltips below them, where the sticky admin
		// header cannot cover them; the save row's keep core's default of above
		$this->assertSame(count($buttons) / 2, $this->countButtons($buttons, null, 'data-placement="bottom"'));

		// the save row holds the other half, in the wrapper the add-on's CSS floats to the right
		$this->assertSame(1, substr_count($html, 'class="hampelAdminOptionsNav-end"'));
		$saveRow = $this->saveRow($html);
		$this->assertStringContainsString('class="hampelAdminOptionsNav-end"', $saveRow);
		$this->assertSame(count($buttons) / 2, count($this->navButtons($saveRow)));
		$this->assertStringNotContainsString('data-placement', $saveRow);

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
	 * Core's page navigation picks its carets by text direction rather than mirroring them, and so
	 * does the buttons template: in a right-to-left language Previous points right and Next left.
	 */
	public function test_the_chevrons_point_the_other_way_in_a_right_to_left_language(): void
	{
		$this->fakesErrors();
		$groups = $this->groupList();
		$this->assertGreaterThan(2, count($groups), 'needs at least three option groups');
		[$first, $third] = [$groups[0], $groups[2]];

		$expected = [false => ['fa-chevron-left', 'fa-chevron-right'], true => ['fa-chevron-right', 'fa-chevron-left']];
		foreach ($expected AS $isRtl => [$previousIcon, $nextIcon])
		{
			$html = $this->renderTemplate('admin:hampel_adminoptionsnav_buttons', [
				'hampelAdminOptionsNav' => [['class' => '', 'shortcut' => true, 'prev' => $first, 'next' => $third]],
				'xf' => ['isRtl' => (bool) $isRtl],
			]);

			$this->assertCount(2, $this->navButtons($html));
			$this->assertSame(1, preg_match_all($this->iconPattern($first, $previousIcon), $html));
			$this->assertSame(1, preg_match_all($this->iconPattern($third, $nextIcon), $html));
		}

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

	/**
	 * @param list<OptionGroup> $groups
	 */
	private function nearestSimple(array $groups, int $index, int $step): ?OptionGroup
	{
		for ($i = $index + $step; isset($groups[$i]); $i += $step)
		{
			if (!$groups[$i]->advanced)
			{
				return $groups[$i];
			}
		}

		return null;
	}

	/**
	 * Every previous or next button in the HTML, as its opening tag.
	 *
	 * @return list<string>
	 */
	private function navButtons(string $html): array
	{
		preg_match_all('#<a [^>]*>(?=<i class="[^"]*fa-chevron-(?:left|right))#', $html, $matches);

		return $matches[0];
	}

	/**
	 * @param list<string> $buttons
	 */
	private function countButtons(array $buttons, ?OptionGroup $group, string $attribute): int
	{
		$count = 0;
		foreach ($buttons AS $button)
		{
			if (($group === null || str_contains($button, 'href="' . $this->href($group) . '"'))
				&& str_contains($button, $attribute))
			{
				$count++;
			}
		}

		return $count;
	}

	private function saveRow(string $html): string
	{
		$start = strpos($html, 'formSubmitRow-controls');
		$this->assertIsInt($start, 'the page has a save row');

		$end = strpos($html, '</dl>', $start);
		$this->assertIsInt($end);

		return substr($html, $start, $end - $start);
	}

	/**
	 * A link to the group whose own icon, its first child, is the one named.
	 */
	private function iconPattern(OptionGroup $group, string $icon): string
	{
		return '#href="' . preg_quote($this->href($group), '#') . '"[^>]*><i class="[^"]*\\b' . $icon . '\\b#';
	}

	private function href(OptionGroup $group): string
	{
		return htmlspecialchars($this->app()->router('admin')->buildLink('options/groups', $group));
	}
}
