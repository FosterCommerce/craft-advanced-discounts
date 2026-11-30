<?php

declare(strict_types=1);

namespace fostercommerce\advanceddiscounts\elements\conditions;

use Craft;
use craft\base\conditions\BaseConditionRule;
use craft\base\ElementInterface;
use craft\commerce\elements\Variant;
use craft\commerce\Plugin as CommercePlugin;
use craft\elements\conditions\ElementConditionRuleInterface;
use craft\elements\db\ElementQueryInterface;
use craft\helpers\Cp;
use craft\helpers\Html;
use craft\helpers\UrlHelper;

/**
 * A Buy X, Get Y row that hand-picks another plugin's purchasables, such as bundles.
 */
class PurchasablesConditionRule extends BaseConditionRule implements ElementConditionRuleInterface
{
	/**
	 * @var class-string<ElementInterface>|null
	 */
	public ?string $purchasableType = null;

	/**
	 * @var int[]
	 */
	public array $purchasableIds = [];

	/**
	 * Get the purchasable types other than products and variants, as select options.
	 *
	 * @return array<int, array{value: string, label: string}>
	 */
	public static function typeOptions(): array
	{
		/** @var CommercePlugin $commerce */
		$commerce = CommercePlugin::getInstance();

		$options = [];
		foreach ($commerce->getPurchasables()->getAllPurchasableElementTypes() as $purchasableType) {
			/** @var class-string<ElementInterface> $purchasableType */
			if ($purchasableType !== Variant::class) {
				$options[] = [
					'value' => $purchasableType,
					'label' => $purchasableType::displayName(),
				];
			}
		}

		return $options;
	}

	public function getLabel(): string
	{
		return Craft::t('advanced-discounts', 'conditions.limitTo.purchasables');
	}

	public function getExclusiveQueryParams(): array
	{
		return [];
	}

	public function modifyQuery(ElementQueryInterface $query): void
	{
	}

	public function matchElement(ElementInterface $element): bool
	{
		return $element instanceof $this->purchasableType
			&& in_array((int) $element->id, array_map('intval', $this->purchasableIds), true);
	}

	/**
	 * @return array<string, mixed>
	 */
	public function getConfig(): array
	{
		return array_merge(parent::getConfig(), [
			'purchasableType' => $this->purchasableType() ?? $this->purchasableType,
			'purchasableIds' => $this->purchasableIds,
		]);
	}

	protected function inputHtml(): string
	{
		$purchasableType = $this->purchasableType();
		if ($purchasableType === null) {
			return '';
		}

		return Html::hiddenLabel(Craft::t('advanced-discounts', 'conditions.limitTo.purchasables'), 'purchasableType') .
			Cp::selectHtml([
				'id' => 'purchasableType',
				'name' => 'purchasableType',
				'options' => self::typeOptions(),
				'value' => $purchasableType,
				'inputAttributes' => [
					'hx' => [
						'post' => UrlHelper::actionUrl('conditions/render'),
					],
				],
			]) .
			Cp::elementSelectHtml([
				'elementType' => $purchasableType,
				'id' => 'purchasableIds',
				'name' => 'purchasableIds',
				'elements' => $this->purchasableIds === [] ? [] : $purchasableType::find()->id($this->purchasableIds)->status(null)->all(),
				'limit' => null,
			]);
	}

	/**
	 * @return array<int, mixed>
	 */
	protected function defineRules(): array
	{
		return array_merge(parent::defineRules(), [
			[['purchasableType', 'purchasableIds'], 'safe'],
		]);
	}

	/**
	 * @return class-string<ElementInterface>|null
	 */
	private function purchasableType(): ?string
	{
		$typeValues = array_column(self::typeOptions(), 'value');
		if ($this->purchasableType === null) {
			/** @var class-string<ElementInterface>|null $firstType */
			$firstType = $typeValues[0] ?? null;

			return $firstType;
		}

		// Keep an uninstalled plugin's type in the config, and render it without inputs
		return in_array($this->purchasableType, $typeValues, true) ? $this->purchasableType : null;
	}
}
