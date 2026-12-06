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
	public function test_a_middle_group_has_one_button_group_with_both_neighbours(): void
	{
		$groups = $this->makeGroups(['a' => false, 'b' => false, 'c' => false]);

		$this->assertSame(
			[['', true, 'a', 'c']],
			$this->summarise(Neighbours::buttonGroups($groups, 'b'))
		);
	}

	public function test_the_first_group_has_no_previous_and_the_last_no_next(): void
	{
		$groups = $this->makeGroups(['a' => false, 'b' => false]);

		$this->assertSame([['', true, null, 'b']], $this->summarise(Neighbours::buttonGroups($groups, 'a')));
		$this->assertSame([['', true, 'a', null]], $this->summarise(Neighbours::buttonGroups($groups, 'b')));
	}

	public function test_the_only_group_has_no_buttons(): void
	{
		$groups = $this->makeGroups(['a' => false]);

		$this->assertSame([], Neighbours::buttonGroups($groups, 'a'));
	}

	public function test_where_the_modes_differ_each_has_a_whole_group_of_its_own(): void
	{
		$groups = $this->makeGroups(['a' => false, 'b' => true, 'c' => false, 'd' => true, 'e' => false]);

		$this->assertSame(
			[
				['acp--simple', true, 'a', 'e'],
				['acp--advanced', false, 'b', 'd'],
			],
			$this->summarise(Neighbours::buttonGroups($groups, 'c', false))
		);
	}

	public function test_a_neighbour_the_modes_share_is_repeated_in_both_groups(): void
	{
		$groups = $this->makeGroups(['a' => false, 'b' => false, 'c' => true, 'd' => false]);

		$this->assertSame(
			[
				['acp--simple', true, 'a', 'd'],
				['acp--advanced', false, 'a', 'c'],
			],
			$this->summarise(Neighbours::buttonGroups($groups, 'b', false))
		);
	}

	public function test_the_shortcut_follows_the_mode_the_page_is_rendered_in(): void
	{
		$groups = $this->makeGroups(['a' => false, 'b' => true, 'c' => false]);

		$this->assertSame(
			[
				['acp--simple', false, null, 'c'],
				['acp--advanced', true, null, 'b'],
			],
			$this->summarise(Neighbours::buttonGroups($groups, 'a', true))
		);
	}

	public function test_simple_mode_has_no_group_where_only_advanced_groups_remain(): void
	{
		$groups = $this->makeGroups(['a' => false, 'b' => true]);

		$this->assertSame(
			[['acp--advanced', false, null, 'b']],
			$this->summarise(Neighbours::buttonGroups($groups, 'a', false))
		);
	}

	public function test_an_advanced_current_group_still_steps_to_its_neighbours(): void
	{
		$groups = $this->makeGroups(['a' => false, 'b' => true, 'c' => false]);

		$this->assertSame(
			[['', true, 'a', 'c']],
			$this->summarise(Neighbours::buttonGroups($groups, 'b'))
		);
	}

	public function test_a_group_not_in_the_list_gets_no_buttons(): void
	{
		$groups = $this->makeGroups(['a' => false, 'b' => false]);

		$this->assertSame([], Neighbours::buttonGroups($groups, 'missing'));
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
	 * Each button group as [class, shortcut, previous id, next id].
	 *
	 * @param list<array{class: string, shortcut: bool, prev: OptionGroup|null, next: OptionGroup|null}> $buttonGroups
	 *
	 * @return list<array{string, bool, string|null, string|null}>
	 */
	private function summarise(array $buttonGroups): array
	{
		$summary = [];
		foreach ($buttonGroups AS $buttonGroup)
		{
			$summary[] = [
				$buttonGroup['class'],
				$buttonGroup['shortcut'],
				$buttonGroup['prev'] ? $buttonGroup['prev']->group_id : null,
				$buttonGroup['next'] ? $buttonGroup['next']->group_id : null,
			];
		}

		return $summary;
	}
}
