<?php

declare(strict_types=1);

namespace fostercommerce\advanceddiscounts\elements\conditions;

use Craft;
use craft\base\ElementInterface;
use craft\commerce\elements\Product;
use craft\commerce\elements\Variant;
use fostercommerce\advanceddiscounts\helpers\Purchasables;

/**
 * The products a Buy X, Get Y customer buys or gets.
 */
class BuyXGetYProductCondition extends GlobalProductCondition
{
	/**
	 * Build a condition with one hand-picked row, for the deprecated list properties.
	 *
	 * @param class-string<ElementInterface> $purchasableType
	 * @param array<int, int|string> $purchasableIds
	 */
	public static function fromPick(string $purchasableType, array $purchasableIds): self
	{
		$condition = new self();
		if ($purchasableIds === []) {
			return $condition;
		}

		$purchasableIds = array_values(array_map(intval(...), $purchasableIds));

		if (! in_array($purchasableType, [Product::class, Variant::class], true)) {
			$condition->setConditionRules([new PurchasablesConditionRule([
				'purchasableType' => $purchasableType,
				'purchasableIds' => $purchasableIds,
			])]);

			return $condition;
		}

		$isProduct = $purchasableType === Product::class;
		$condition->setConditionRules([[
			'class' => $isProduct ? ProductsConditionRule::class : VariantsConditionRule::class,
			'elementCondition' => [
				'class' => $isProduct ? DiscountProductCondition::class : DiscountVariantCondition::class,
				'elementType' => $purchasableType,
				'conditionRules' => [[
					'class' => SelectedElementsConditionRule::class,
					'elementIds' => $purchasableIds,
				]],
			],
		]]);

		return $condition;
	}

	/**
	 * Get the type and IDs of the first hand-picked row, for the deprecated list properties.
	 *
	 * @return array{0: class-string<ElementInterface>, 1: int[]}|null
	 */
	public function firstPick(): ?array
	{
		foreach ($this->getConditionRules() as $conditionRule) {
			if ($conditionRule instanceof PurchasablesConditionRule && $conditionRule->purchasableType !== null) {
				return [$conditionRule->purchasableType, array_map(intval(...), $conditionRule->purchasableIds)];
			}

			if ($conditionRule instanceof NestedElementConditionRule) {
				foreach ($conditionRule->getElementCondition()->getConditionRules() as $elementRule) {
					if ($elementRule instanceof SelectedElementsConditionRule) {
						return [
							$conditionRule instanceof ProductsConditionRule ? Product::class : Variant::class,
							array_map(intval(...), (array) $elementRule->getElementIds()),
						];
					}
				}
			}
		}

		return null;
	}

	/**
	 * Get the variants chosen by hand in Products and Variants rows, leaving out rule matches.
	 *
	 * @return int[]
	 */
	public function pickedVariantIds(): array
	{
		$variantIds = [];

		foreach ($this->getConditionRules() as $conditionRule) {
			if (! $conditionRule instanceof NestedElementConditionRule) {
				continue;
			}

			$elementType = $conditionRule instanceof ProductsConditionRule ? Product::class : Variant::class;
			foreach ($conditionRule->getElementCondition()->getConditionRules() as $elementRule) {
				if ($elementRule instanceof SelectedElementsConditionRule) {
					array_push($variantIds, ...Purchasables::expandToVariantIds($elementType, array_map('intval', (array) $elementRule->getElementIds())));
				}
			}
		}

		return $variantIds;
	}

	public function rowsError(): ?string
	{
		foreach ($this->getConditionRules() as $conditionRule) {
			if ($conditionRule instanceof PurchasablesConditionRule && $conditionRule->purchasableIds === []) {
				return Craft::t('advanced-discounts', 'edit.error.productConditionPickEmpty');
			}
		}

		return parent::rowsError();
	}

	/**
	 * @return array<int, class-string>
	 */
	protected function selectableConditionRules(): array
	{
		$conditionRules = parent::selectableConditionRules();

		if (PurchasablesConditionRule::typeOptions() !== []) {
			$conditionRules[] = PurchasablesConditionRule::class;
		}

		return $conditionRules;
	}
}
