<?php

declare(strict_types=1);

namespace fostercommerce\advanceddiscounts\migrations;

use craft\commerce\elements\Product;
use craft\commerce\elements\Variant;
use craft\db\Migration;
use craft\db\Query;
use craft\helpers\Json;
use craft\helpers\StringHelper;
use fostercommerce\advanceddiscounts\elements\conditions\BogoCartActionRule;
use fostercommerce\advanceddiscounts\elements\conditions\BuyXGetYProductCondition;
use fostercommerce\advanceddiscounts\elements\conditions\DiscountProductCondition;
use fostercommerce\advanceddiscounts\elements\conditions\DiscountVariantCondition;
use fostercommerce\advanceddiscounts\elements\conditions\ProductsConditionRule;
use fostercommerce\advanceddiscounts\elements\conditions\PurchasablesConditionRule;
use fostercommerce\advanceddiscounts\elements\conditions\SelectedElementsConditionRule;
use fostercommerce\advanceddiscounts\elements\conditions\VariantsConditionRule;
use fostercommerce\advanceddiscounts\records\Discount;

/**
 * Converts Buy X, Get Y buy and get lists into hand-picked product rows.
 */
class m261130_173409_convert_buy_x_get_y_products extends Migration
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
			if (! is_array($settings)) {
				continue;
			}

			$migrated = $this->migrateRules($settings);
			if ($migrated === $settings) {
				continue;
			}

			$this->update(Discount::TABLE_NAME, [
				'settings' => $migrated,
			], [
				'id' => $row['id'],
			], [], false);
		}

		return true;
	}

	/**
	 * @param array<mixed> $config
	 * @return array<mixed>
	 */
	private function migrateRules(array $config): array
	{
		foreach ($config as $key => $value) {
			if (is_array($value)) {
				$config[$key] = $this->migrateRules($value);
			}
		}

		if (($config['class'] ?? null) !== BogoCartActionRule::class || array_key_exists('buyCondition', $config)) {
			return $config;
		}

		$config['buyCondition'] = $this->productCondition($config['buyPurchasableType'] ?? Variant::class, $config['buyPurchasableIds'] ?? []);
		$config['discountedCondition'] = $this->productCondition($config['discountedPurchasableType'] ?? Variant::class, $config['discountedPurchasableIds'] ?? []);
		unset($config['buyPurchasableType'], $config['buyPurchasableIds'], $config['discountedPurchasableType'], $config['discountedPurchasableIds']);

		return $config;
	}

	/**
	 * @param array<int, int|string> $purchasableIds
	 * @return array<string, mixed>
	 */
	private function productCondition(string $purchasableType, array $purchasableIds): array
	{
		// Leave an empty list without rows, so the side still doesn't match a line item
		$conditionRules = $purchasableIds === [] ? [] : [$this->pickedRow($purchasableType, array_values($purchasableIds))];

		return [
			'class' => BuyXGetYProductCondition::class,
			'elementType' => null,
			'fieldContext' => 'global',
			'conditionRules' => $conditionRules,
		];
	}

	/**
	 * @param array<int, int|string> $purchasableIds
	 * @return array<string, mixed>
	 */
	private function pickedRow(string $purchasableType, array $purchasableIds): array
	{
		if (! in_array($purchasableType, [Product::class, Variant::class], true)) {
			return [
				'uid' => StringHelper::UUID(),
				'class' => PurchasablesConditionRule::class,
				'purchasableType' => $purchasableType,
				'purchasableIds' => $purchasableIds,
			];
		}

		$isProduct = $purchasableType === Product::class;

		return [
			'uid' => StringHelper::UUID(),
			'class' => $isProduct ? ProductsConditionRule::class : VariantsConditionRule::class,
			'elementCondition' => [
				'class' => $isProduct ? DiscountProductCondition::class : DiscountVariantCondition::class,
				'elementType' => $purchasableType,
				'fieldContext' => 'global',
				'conditionRules' => [[
					'uid' => StringHelper::UUID(),
					'class' => SelectedElementsConditionRule::class,
					'elementIds' => array_map(intval(...), $purchasableIds),
				]],
			],
		];
	}
}
