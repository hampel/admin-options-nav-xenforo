<?php namespace Hampel\AdminOptionsNav\Helper;

use XF\Entity\OptionGroup;

class Neighbours
{
	/**
	 * The groups either side of the current one, as button groups to render: each a previous and a
	 * next button, either of which may be missing at the ends of the list.
	 *
	 * Core's group menu hides an advanced group in simple mode with the acp--advanced class, and the
	 * mode can be switched without a reload, so both answers are computed. Where the two modes agree
	 * there is one button group with no class; where they differ there is a whole group per mode,
	 * carrying acp--simple or acp--advanced so that core's CSS shows the right one. A whole group,
	 * not a button per mode inside one, because core rounds a button group's outer corners by
	 * :first-child and :last-child, which a hidden button would still occupy.
	 *
	 * A keyboard shortcut can only be bound to one element, and core fires it whether or not that
	 * element is visible, so exactly one group is marked as the shortcut: the one for the mode the
	 * page is rendered in.
	 *
	 * @param iterable<OptionGroup> $groups - in display order, as findOptionGroupList() fetches them
	 * @param string $currentId
	 * @param bool $advancedMode - whether the visitor has advanced mode on
	 *
	 * @return list<array{class: string, shortcut: bool, prev: OptionGroup|null, next: OptionGroup|null}>
	 */
	public static function buttonGroups($groups, $currentId, $advancedMode = false)
	{
		$list = [];
		foreach ($groups AS $group)
		{
			$list[] = $group;
		}

		$index = null;
		foreach ($list AS $i => $group)
		{
			if ($group->group_id === $currentId)
			{
				$index = $i;
				break;
			}
		}

		if ($index === null)
		{
			return [];
		}

		$simplePrev = self::nearestSimple($list, $index, -1);
		$simpleNext = self::nearestSimple($list, $index, 1);
		$advancedPrev = $list[$index - 1] ?? null;
		$advancedNext = $list[$index + 1] ?? null;

		if ($simplePrev === $advancedPrev && $simpleNext === $advancedNext)
		{
			return self::group('', true, $simplePrev, $simpleNext);
		}

		return array_merge(
			self::group('acp--simple', !$advancedMode, $simplePrev, $simpleNext),
			self::group('acp--advanced', $advancedMode, $advancedPrev, $advancedNext)
		);
	}

	/**
	 * @param list<OptionGroup> $list
	 * @param int $index
	 * @param int $step
	 *
	 * @return OptionGroup|null
	 */
	protected static function nearestSimple(array $list, $index, $step)
	{
		for ($i = $index + $step; isset($list[$i]); $i += $step)
		{
			if (!$list[$i]->advanced)
			{
				return $list[$i];
			}
		}

		return null;
	}

	/**
	 * @param string $class
	 * @param bool $shortcut
	 * @param OptionGroup|null $prev
	 * @param OptionGroup|null $next
	 *
	 * @return list<array{class: string, shortcut: bool, prev: OptionGroup|null, next: OptionGroup|null}>
	 */
	protected static function group($class, $shortcut, $prev, $next)
	{
		if (!$prev && !$next)
		{
			return [];
		}

		return [['class' => $class, 'shortcut' => $shortcut, 'prev' => $prev, 'next' => $next]];
	}
}
