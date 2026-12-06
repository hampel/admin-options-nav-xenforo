<?php

namespace Tests\Unit;

use Hampel\AdminOptionsNav\Helper\Neighbours;
use Tests\TestCase;
use XF\Entity\OptionGroup;

/**
 * The groups are built in memory and never saved, so the order and the advanced flags are exactly
 * what each test says, whatever groups the forum has.
 */
class NeighboursTest extends TestCase
{
	public function test_a_middle_group_has_one_button_each_way(): void
	{
		$groups = $this->makeGroups(['a' => false, 'b' => false, 'c' => false]);

		$this->assertSame(
			['prev' => [['a', '']], 'next' => [['c', '']]],
			$this->summarise(Neighbours::buttons($groups, 'b'))
		);
	}

	public function test_the_first_group_has_no_previous_and_the_last_no_next(): void
	{
		$groups = $this->makeGroups(['a' => false, 'b' => false]);

		$this->assertSame(['prev' => [], 'next' => [['b', '']]], $this->summarise(Neighbours::buttons($groups, 'a')));
		$this->assertSame(['prev' => [['a', '']], 'next' => []], $this->summarise(Neighbours::buttons($groups, 'b')));
	}

	public function test_an_advanced_neighbour_is_skipped_in_simple_mode_only(): void
	{
		$groups = $this->makeGroups(['a' => false, 'b' => true, 'c' => false, 'd' => true, 'e' => false]);

		$this->assertSame(
			[
				'prev' => [['a', 'acp--simple'], ['b', 'acp--advanced']],
				'next' => [['e', 'acp--simple'], ['d', 'acp--advanced']],
			],
			$this->summarise(Neighbours::buttons($groups, 'c'))
		);
	}

	public function test_simple_mode_has_no_button_where_only_advanced_groups_remain(): void
	{
		$groups = $this->makeGroups(['a' => false, 'b' => true]);

		$this->assertSame(
			['prev' => [], 'next' => [['b', 'acp--advanced']]],
			$this->summarise(Neighbours::buttons($groups, 'a'))
		);
	}

	public function test_an_advanced_current_group_still_steps_to_its_neighbours(): void
	{
		$groups = $this->makeGroups(['a' => false, 'b' => true, 'c' => false]);

		$this->assertSame(
			['prev' => [['a', '']], 'next' => [['c', '']]],
			$this->summarise(Neighbours::buttons($groups, 'b'))
		);
	}

	public function test_a_button_both_modes_share_is_the_shortcut_in_either_mode(): void
	{
		$groups = $this->makeGroups(['a' => false, 'b' => false, 'c' => false]);

		foreach ([false, true] AS $advancedMode)
		{
			$this->assertSame(
				['prev' => ['a'], 'next' => ['c']],
				$this->shortcuts(Neighbours::buttons($groups, 'b', $advancedMode))
			);
		}
	}

	public function test_the_shortcut_follows_the_mode_where_the_modes_differ(): void
	{
		$groups = $this->makeGroups(['a' => false, 'b' => true, 'c' => false, 'd' => true, 'e' => false]);

		$this->assertSame(
			['prev' => ['a'], 'next' => ['e']],
			$this->shortcuts(Neighbours::buttons($groups, 'c', false))
		);
		$this->assertSame(
			['prev' => ['b'], 'next' => ['d']],
			$this->shortcuts(Neighbours::buttons($groups, 'c', true))
		);
	}

	public function test_simple_mode_has_no_shortcut_where_only_advanced_groups_remain(): void
	{
		$groups = $this->makeGroups(['a' => false, 'b' => true]);

		$this->assertSame(['prev' => [], 'next' => []], $this->shortcuts(Neighbours::buttons($groups, 'a', false)));
		$this->assertSame(['prev' => [], 'next' => ['b']], $this->shortcuts(Neighbours::buttons($groups, 'a', true)));
	}

	public function test_a_group_not_in_the_list_gets_no_buttons(): void
	{
		$groups = $this->makeGroups(['a' => false, 'b' => false]);

		$this->assertSame(['prev' => [], 'next' => []], Neighbours::buttons($groups, 'missing'));
	}

	/**
	 * The ids of the buttons marked as the shortcut, each way.
	 *
	 * @param array{prev: list<array{group: OptionGroup, class: string, shortcut: bool}>, next: list<array{group: OptionGroup, class: string, shortcut: bool}>} $buttons
	 *
	 * @return array{prev: list<string>, next: list<string>}
	 */
	private function shortcuts(array $buttons): array
	{
		$ids = ['prev' => [], 'next' => []];
		foreach ($buttons AS $direction => $list)
		{
			foreach ($list AS $button)
			{
				if ($button['shortcut'])
				{
					$ids[$direction][] = $button['group']->group_id;
				}
			}
		}

		return $ids;
	}

	/**
	 * @param array<string, bool> $advanced - group id => advanced, in display order
	 *
	 * @return list<OptionGroup>
	 */
	private function makeGroups(array $advanced): array
	{
		$groups = [];
		foreach ($advanced AS $id => $isAdvanced)
		{
			/** @var OptionGroup $group */
			$group = $this->app()->em()->create('XF:OptionGroup');
			$group->group_id = $id;
			$group->advanced = $isAdvanced;
			$groups[] = $group;
		}

		return $groups;
	}

	/**
	 * @param array{prev: list<array{group: OptionGroup, class: string, shortcut: bool}>, next: list<array{group: OptionGroup, class: string, shortcut: bool}>} $buttons
	 *
	 * @return array{prev: list<array{string, string}>, next: list<array{string, string}>}
	 */
	private function summarise(array $buttons): array
	{
		$summary = ['prev' => [], 'next' => []];
		foreach ($buttons AS $direction => $list)
		{
			foreach ($list AS $button)
			{
				$summary[$direction][] = [$button['group']->group_id, $button['class']];
			}
		}

		return $summary;
	}
}
