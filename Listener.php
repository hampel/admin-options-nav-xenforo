<?php namespace Hampel\AdminOptionsNav;

use Hampel\AdminOptionsNav\Helper\Neighbours;
use XF\Mvc\Controller;
use XF\Mvc\ParameterBag;
use XF\Mvc\Reply\AbstractReply;
use XF\Mvc\Reply\View;

class Listener
{
	/**
	 * Adds the previous and next groups to an option group page.
	 *
	 * Registered twice, hinted with the option controller's 2.2 name and its 2.3 name, because a
	 * listener's hint is matched against the controller's root class literally and XF 2.3 does not
	 * map the old name. The template test keeps it to the one page whichever registration fires.
	 *
	 * @param string $action
	 *
	 * @return void
	 */
	public static function optionControllerPostDispatch(Controller $controller, $action, ParameterBag $params, AbstractReply &$reply)
	{
		if (!$reply instanceof View || $reply->getTemplateName() !== 'option_list')
		{
			return;
		}

		$group = $reply->getParam('group');
		$groups = $reply->getParam('groups');
		if (!$group instanceof \XF\Entity\OptionGroup || !($groups instanceof \Traversable || is_array($groups)))
		{
			return;
		}

		$admin = \XF::visitor()->Admin;
		$advancedMode = $admin ? $admin->advanced : false;

		$reply->setParam('hampelAdminOptionsNav', Neighbours::buttonGroups($groups, $group->group_id, $advancedMode));
	}

	/**
	 * Tells the Admin API add-on, where one is installed, which of this add-on's settings are
	 * secrets: none. It has no options and reads no config.php key, so the entry is empty.
	 *
	 * Nothing here depends on that add-on. A forum without it never fires the event.
	 *
	 * @param array<string, array{options?: list<string>, config?: array<string, list<string>>}> $declarations
	 *
	 * @return void
	 */
	public static function adminApiRedaction(array &$declarations)
	{
		$declarations['Hampel/AdminOptionsNav'] = [];
	}
}
