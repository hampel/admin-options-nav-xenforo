<?php namespace Hampel\AdminOptionsNav\Helper;

use XF\Entity\OptionGroup;

class Neighbours
{
	/**
	 * The groups either side of the current one, as buttons to render.
	 *
	 * Core's group menu hides an advanced group in simple mode with the acp--advanced class, and the
	 * mode can be switched without a reload, so both answers are computed. Where the two modes agree
	 * there is one button with no class; where they differ there is one per mode, carrying
	 * acp--simple or acp--advanced so that core's CSS shows the right one.
	 *
	 * A keyboard shortcut can only be bound to one element, and core fires it whether or not that
	 * element is visible, so exactly one button each way is marked as the shortcut: the one for the
	 * mode the page is rendered in.
	 *
	 * @param iterable<OptionGroup> $groups - in display order, as findOptionGroupList() fetches them
	 * @param string $currentId
	 * @param bool $advancedMode - whether the visitor has advanced mode on
	 *
	 * @return array{prev: list<array{group: OptionGroup, class: string, shortcut: bool}>, next: list<array{group: OptionGroup, class: string, shortcut: bool}>}
	 */
	public static function buttons($groups, $currentId, $advancedMode = false)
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
			return ['prev' => [], 'next' => []];
		}

		return [
			'prev' => self::forDirection($list, $index, -1, $advancedMode),
			'next' => self::forDirection($list, $index, 1, $advancedMode),
		];
	}

	/**
	 * @param list<OptionGroup> $list
	 * @param int $index
	 * @param int $step
	 * @param bool $advancedMode
	 *
	 * @return list<array{group: OptionGroup, class: string, shortcut: bool}>
	 */
	protected static function forDirection(array $list, $index, $step, $advancedMode)
	{
		$advanced = $list[$index + $step] ?? null;

		$simple = null;
		for ($i = $index + $step; isset($list[$i]); $i += $step)
		{
			if (!$list[$i]->advanced)
			{
				$simple = $list[$i];
				break;
			}
		}

		if ($simple === $advanced)
		{
			return $simple ? [['group' => $simple, 'class' => '', 'shortcut' => true]] : [];
		}

		$buttons = [];
		if ($simple)
		{
			$buttons[] = ['group' => $simple, 'class' => 'acp--simple', 'shortcut' => !$advancedMode];
		}
		if ($advanced)
		{
			$buttons[] = ['group' => $advanced, 'class' => 'acp--advanced', 'shortcut' => $advancedMode];
		}

		return $buttons;
	}
}
