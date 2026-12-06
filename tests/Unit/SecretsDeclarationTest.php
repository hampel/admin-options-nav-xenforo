<?php

namespace Tests\Unit;

use Hampel\AdminOptionsNav\Listener;
use Tests\TestCase;

/**
 * Keeps the secrets declaration in step with the add-on's options.
 *
 * The add-on has no options today, so the declaration is empty and these pass trivially. They are
 * here for the day one is added: an option that reads like a credential fails the suite until it is
 * either declared as a secret or listed in NOT_SECRETS with a reason.
 *
 * Every test collects what is wrong and asserts once, outside any loop - a loop over an empty list
 * would otherwise assert nothing.
 */
class SecretsDeclarationTest extends TestCase
{
	/** Options or option.members that read like a credential and are not one, with each reason. */
	private const NOT_SECRETS = [];

	private const CREDENTIAL = '/key|token|secret|password|webhook/i';

	public function test_it_declares_this_add_on_only(): void
	{
		$this->assertSame(['Hampel/AdminOptionsNav'], array_keys($this->declarations()));
	}

	public function test_every_declared_secret_is_an_option_this_add_on_has(): void
	{
		$problems = [];

		foreach ($this->declared()['options'] as $path)
		{
			$parts = explode('.', $path);
			$file = $this->addOnRoot() . "/_output/options/{$parts[0]}.json";

			if (!is_file($file))
			{
				$problems[] = "{$path}: no such option";
				continue;
			}

			// a member must be one the option actually has
			$members = $this->subOptions($parts[0]);

			if (isset($parts[1]) && !in_array($parts[1], $members, true) && !in_array('*', $members, true))
			{
				$problems[] = "{$path}: not a member of {$parts[0]}";
			}
		}

		$this->assertSame([], $problems);
	}

	public function test_an_option_or_member_that_reads_like_a_credential_is_declared_or_decided(): void
	{
		$decided = array_merge(self::NOT_SECRETS, $this->declared()['options']);

		$undecided = [];

		foreach ($this->optionIds() as $optionId)
		{
			if (in_array($optionId, $decided, true))
			{
				continue;
			}

			if (preg_match(self::CREDENTIAL, $optionId))
			{
				$undecided[] = $optionId;
			}

			foreach ($this->subOptions($optionId) as $member)
			{
				$path = "{$optionId}.{$member}";

				if (preg_match(self::CREDENTIAL, $member) && !in_array($path, $decided, true))
				{
					$undecided[] = $path;
				}
			}
		}

		$this->assertSame([], $undecided, 'declare each as a secret, or add it to NOT_SECRETS');
	}

	public function test_it_claims_no_config_key(): void
	{
		$this->assertSame([], $this->declared()['config']);
	}

	/**
	 * The tests above call the method. This one has XenForo call it, so it fails if the listener
	 * is not registered for the event, or is registered with the wrong class or method.
	 */
	public function test_xenforo_calls_it_when_the_event_fires(): void
	{
		$registered = $this->app()->db()->fetchOne(
			"SELECT COUNT(*) FROM xf_code_event_listener
				WHERE event_id = 'hampel_admin_api_redaction' AND addon_id = 'Hampel/AdminOptionsNav' AND active = 1"
		);

		if (!$registered)
		{
			$this->markTestSkipped(
				'the listener is not in this install - run xf-dev:import for the add-on, or reinstall'
				. ' the add-on that defines the event, which removes its listeners when uninstalled'
			);
		}

		/** @var array<string, array{options?: list<string>, config?: array<string, list<string>>}> $declarations */
		$declarations = [];
		$this->app()->fire('hampel_admin_api_redaction', [&$declarations]);

		$this->assertArrayHasKey('Hampel/AdminOptionsNav', $declarations);
		$this->assertSame([], $declarations['Hampel/AdminOptionsNav']);
	}

	/**
	 * @return array<string, array{options?: list<string>, config?: array<string, list<string>>}>
	 */
	private function declarations(): array
	{
		$declarations = [];
		Listener::adminApiRedaction($declarations);

		return $declarations;
	}

	/**
	 * @return array{options: list<string>, config: array<string, list<string>>}
	 */
	private function declared(): array
	{
		return $this->declarations()['Hampel/AdminOptionsNav'] + ['options' => [], 'config' => []];
	}

	/**
	 * @return list<string>
	 */
	private function optionIds(): array
	{
		$ids = [];

		foreach (glob($this->addOnRoot() . '/_output/options/*.json') ?: [] as $file)
		{
			if (basename($file) != '_metadata.json')
			{
				$ids[] = basename($file, '.json');
			}
		}

		return $ids;
	}

	/**
	 * The members an option declares, from its exported definition.
	 *
	 * @return list<string>
	 */
	private function subOptions(string $optionId): array
	{
		$json = file_get_contents($this->addOnRoot() . "/_output/options/{$optionId}.json");
		$this->assertIsString($json);

		$option = json_decode($json, true);
		$this->assertIsArray($option);

		$members = $option['sub_options'] ?? [];
		$this->assertIsArray($members);
		$this->assertContainsOnlyString($members);

		return array_values($members);
	}

	private function addOnRoot(): string
	{
		return dirname(__DIR__, 2);
	}
}
