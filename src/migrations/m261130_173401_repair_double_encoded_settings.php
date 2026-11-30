<?php

declare(strict_types=1);

namespace fostercommerce\advanceddiscounts\migrations;

use craft\db\Migration;
use craft\db\Query;
use craft\helpers\Json;
use fostercommerce\advanceddiscounts\records\Discount;

/**
 * Decodes discount settings that an earlier migration stored as a JSON string.
 */
class m261130_173401_repair_double_encoded_settings extends Migration
{
	public function safeUp(): bool
	{
		/** @var array<int, array{id: int, settings: ?string}> $rows */
		$rows = (new Query())
			->select(['id', 'settings'])
			->from(Discount::TABLE_NAME)
			->all();

		foreach ($rows as $row) {
			$settings = Json::decodeIfJson($row['settings'] ?? '');
			if (! is_string($settings)) {
				continue;
			}

			$decodedSettings = Json::decodeIfJson($settings);
			if (! is_array($decodedSettings)) {
				continue;
			}

			$this->update(Discount::TABLE_NAME, [
				'settings' => $decodedSettings,
			], [
				'id' => $row['id'],
			], [], false);
		}

		return true;
	}
}
