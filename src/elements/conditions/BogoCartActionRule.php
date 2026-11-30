<?php

declare(strict_types=1);

namespace fostercommerce\advanceddiscounts\elements\conditions;

use Craft;
use craft\base\conditions\BaseConditionRule;
use craft\base\ElementInterface;
use craft\commerce\base\PurchasableInterface;
use craft\commerce\elements\Order;
use craft\commerce\elements\Variant;
use craft\commerce\models\LineItem;
use craft\elements\conditions\ElementConditionInterface;
use craft\elements\conditions\ElementConditionRuleInterface;
use craft\elements\db\ElementQueryInterface;
use craft\helpers\Cp;
use craft\helpers\Html;
use fostercommerce\advanceddiscounts\helpers\NestedConditionConfig;
use fostercommerce\advanceddiscounts\helpers\Purchasables;

class BogoCartActionRule extends BaseConditionRule implements ElementConditionRuleInterface
{
	use DiscountValueTrait;

	public ?int $buyQuantity = null;

	public ?int $discountedQuantity = null;

	public bool $repeat = true;

	public string $discountType = 'percentage';

	public ?float $discountValue = 100;

	private ?BuyXGetYProductCondition $_buyCondition = null;

	private ?BuyXGetYProductCondition $_discountedCondition = null;

	/**
	 * @var array{buy: class-string<ElementInterface>, discounted: class-string<ElementInterface>}
	 */
	private array $_deprecatedPurchasableTypes = [
		'buy' => Variant::class,
		'discounted' => Variant::class,
	];

	public function __construct($config = [])
	{
		// Leave out a missing condition, so the deprecated list keys can set it
		foreach (['buyCondition', 'discountedCondition'] as $conditionKey) {
			$condition = NestedConditionConfig::extract($config, $conditionKey);
			if ($condition === []) {
				unset($config[$conditionKey]);
			} else {
				$config[$conditionKey] = $condition;
			}
		}

		parent::__construct($config);
	}

	/**
	 * @deprecated in 1.4.0. Use `getBuyCondition()` instead.
	 * @return class-string<ElementInterface>
	 */
	public function getBuyPurchasableType(): string
	{
		$this->logDeprecation('buyPurchasableType', 'getBuyCondition()');

		return $this->pickType('buy');
	}

	/**
	 * @deprecated in 1.4.0. Use `setBuyCondition()` instead.
	 * @param class-string<ElementInterface> $purchasableType
	 */
	public function setBuyPurchasableType(string $purchasableType): void
	{
		$this->logDeprecation('buyPurchasableType', 'setBuyCondition()');
		$this->setPick('buy', $purchasableType, $this->getBuyCondition()->firstPick()[1] ?? []);
	}

	/**
	 * @deprecated in 1.4.0. Use `getBuyCondition()` instead.
	 * @return int[]
	 */
	public function getBuyPurchasableIds(): array
	{
		$this->logDeprecation('buyPurchasableIds', 'getBuyCondition()');

		return $this->getBuyCondition()->firstPick()[1] ?? [];
	}

	/**
	 * @deprecated in 1.4.0. Use `setBuyCondition()` instead.
	 * @param array<int, int|string> $purchasableIds
	 */
	public function setBuyPurchasableIds(array $purchasableIds): void
	{
		$this->logDeprecation('buyPurchasableIds', 'setBuyCondition()');
		$this->setPick('buy', $this->pickType('buy'), $purchasableIds);
	}

	/**
	 * @deprecated in 1.4.0. Use `getDiscountedCondition()` instead.
	 * @return class-string<ElementInterface>
	 */
	public function getDiscountedPurchasableType(): string
	{
		$this->logDeprecation('discountedPurchasableType', 'getDiscountedCondition()');

		return $this->pickType('discounted');
	}

	/**
	 * @deprecated in 1.4.0. Use `setDiscountedCondition()` instead.
	 * @param class-string<ElementInterface> $purchasableType
	 */
	public function setDiscountedPurchasableType(string $purchasableType): void
	{
		$this->logDeprecation('discountedPurchasableType', 'setDiscountedCondition()');
		$this->setPick('discounted', $purchasableType, $this->getDiscountedCondition()->firstPick()[1] ?? []);
	}

	/**
	 * @deprecated in 1.4.0. Use `getDiscountedCondition()` instead.
	 * @return int[]
	 */
	public function getDiscountedPurchasableIds(): array
	{
		$this->logDeprecation('discountedPurchasableIds', 'getDiscountedCondition()');

		return $this->getDiscountedCondition()->firstPick()[1] ?? [];
	}

	/**
	 * @deprecated in 1.4.0. Use `setDiscountedCondition()` instead.
	 * @param array<int, int|string> $purchasableIds
	 */
	public function setDiscountedPurchasableIds(array $purchasableIds): void
	{
		$this->logDeprecation('discountedPurchasableIds', 'setDiscountedCondition()');
		$this->setPick('discounted', $this->pickType('discounted'), $purchasableIds);
	}

	public function getLabel(): string
	{
		return Craft::t('advanced-discounts', 'rules.buyXGetY');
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
		return true;
	}

	public function getBuyCondition(): BuyXGetYProductCondition
	{
		return $this->productCondition($this->_buyCondition, 'buyCondition');
	}

	/**
	 * @param ElementConditionInterface|string|array<string, mixed>|null $condition
	 */
	public function setBuyCondition(ElementConditionInterface|string|array|null $condition): void
	{
		/** @var BuyXGetYProductCondition $productCondition */
		$productCondition = NestedConditionConfig::build($condition, BuyXGetYProductCondition::class);
		$this->_buyCondition = $productCondition;
	}

	public function getDiscountedCondition(): BuyXGetYProductCondition
	{
		return $this->productCondition($this->_discountedCondition, 'discountedCondition');
	}

	/**
	 * @param ElementConditionInterface|string|array<string, mixed>|null $condition
	 */
	public function setDiscountedCondition(ElementConditionInterface|string|array|null $condition): void
	{
		/** @var BuyXGetYProductCondition $productCondition */
		$productCondition = NestedConditionConfig::build($condition, BuyXGetYProductCondition::class);
		$this->_discountedCondition = $productCondition;
	}

	public function matchesBuy(LineItem $lineItem): bool
	{
		return $this->matchesLineItem($this->getBuyCondition(), $lineItem);
	}

	public function matchesDiscounted(LineItem $lineItem): bool
	{
		return $this->matchesLineItem($this->getDiscountedCondition(), $lineItem);
	}

	public function earnedQuantity(Order $order): int
	{
		if (($this->buyQuantity ?? 0) < 1 || ($this->discountedQuantity ?? 0) < 1) {
			return 0;
		}

		$bundleSize = $this->bundleSize($order);
		$buyQty = $this->buyCartQuantity($order);

		return $this->repeat
			? intdiv($buyQty, $bundleSize) * $this->discountedQuantity
			: ($buyQty >= $bundleSize ? $this->discountedQuantity : 0);
	}

	public function buyQuantityRemaining(Order $order): int
	{
		if (($this->buyQuantity ?? 0) < 1 || ($this->discountedQuantity ?? 0) < 1) {
			return 0;
		}

		$bundleSize = $this->bundleSize($order);
		$buyQuantity = $this->buyCartQuantity($order);

		// Without repeating there is no next reward to count towards once the first is earned.
		if (! $this->repeat && $buyQuantity >= $bundleSize) {
			return 0;
		}

		$remainder = $buyQuantity % $bundleSize;

		return $remainder === 0 ? $bundleSize : $bundleSize - $remainder;
	}

	/**
	 * @return array<string, mixed>
	 */
	public function getConfig(): array
	{
		return array_merge(parent::getConfig(), [
			'buyCondition' => $this->getBuyCondition()->getConfig(),
			'buyQuantity' => $this->buyQuantity,
			'discountedCondition' => $this->getDiscountedCondition()->getConfig(),
			'discountedQuantity' => $this->discountedQuantity,
			'repeat' => $this->repeat,
			'discountType' => $this->discountType,
			'discountValue' => $this->discountValue,
		]);
	}

	public function validateProductCondition(string $attribute): void
	{
		/** @var BuyXGetYProductCondition $condition */
		$condition = $this->{$attribute};

		if ($condition->getConditionRules() === []) {
			$this->addError($attribute, Craft::t('advanced-discounts', $attribute === 'buyCondition' ? 'rules.error.bogoBuyEmpty' : 'rules.error.bogoGetEmpty'));
			return;
		}

		$rowsError = $condition->rowsError();
		if ($rowsError !== null) {
			$this->addError($attribute, $rowsError);
		}
	}

	protected function inputHtml(): string
	{
		$buyRow = Html::tag(
			'div',
			Html::hiddenLabel(Craft::t('advanced-discounts', 'rules.bogo.buyQuantity'), 'buyQuantity') .
			Cp::textHtml([
				'type' => 'number',
				'min' => 1,
				'id' => 'buyQuantity',
				'name' => 'buyQuantity',
				'value' => $this->buyQuantity,
				'autocomplete' => false,
				'placeholder' => Craft::t('advanced-discounts', 'rules.quantity'),
				'class' => 'advanced-discount-qty-input',
			]) .
			Html::tag('div', $this->getBuyCondition()->getBuilderHtml(), [
				'class' => 'flex-grow',
			]),
			[
				'class' => ['flex', 'flex-start', 'gap-s'],
			]
		);

		$discountedRow = Html::tag(
			'div',
			Html::hiddenLabel(Craft::t('advanced-discounts', 'rules.bogo.getQuantity'), 'discountedQuantity') .
			Cp::textHtml([
				'type' => 'number',
				'min' => 1,
				'id' => 'discountedQuantity',
				'name' => 'discountedQuantity',
				'value' => $this->discountedQuantity,
				'autocomplete' => false,
				'placeholder' => Craft::t('advanced-discounts', 'rules.quantity'),
				'class' => 'advanced-discount-qty-input',
			]) .
			Html::tag('div', $this->getDiscountedCondition()->getBuilderHtml(), [
				'class' => 'flex-grow',
			]),
			[
				'class' => ['flex', 'flex-start', 'gap-s'],
			]
		);

		$discountRow = Html::tag(
			'div',
			$this->discountValueInputHtml(),
			[
				'class' => ['flex', 'flex-start', 'gap-s'],
			]
		);

		$repeatRow = Html::tag(
			'div',
			Cp::lightswitchHtml([
				'id' => 'repeat',
				'name' => 'repeat',
				'label' => Craft::t('advanced-discounts', 'rules.bogo.applyRepeatedly'),
				'on' => $this->repeat,
			]),
			[
				'class' => ['flex', 'flex-start', 'gap-s'],
			]
		);

		$buyHeading = Html::tag('div', Craft::t('advanced-discounts', 'rules.bogo.customerBuys'), [
			'class' => 'advanced-discount-bundle-heading',
		]);

		$discountedHeading = Html::tag('div', Craft::t('advanced-discounts', 'rules.bogo.customerGets'), [
			'class' => 'advanced-discount-bundle-heading',
		]);

		return Html::tag(
			'div',
			$buyHeading . $buyRow . $discountedHeading . $discountedRow . $discountRow . $repeatRow,
			[
				'class' => ['flex', 'flex-start', 'flex-grow', 'advanced-discount-bundle-inner'],
			]
		);
	}

	/**
	 * @return array<int, mixed>
	 */
	protected function defineRules(): array
	{
		return array_merge(parent::defineRules(), [
			[['repeat', 'buyPurchasableType', 'buyPurchasableIds', 'discountedPurchasableType', 'discountedPurchasableIds'], 'safe'],
			[['buyCondition', 'discountedCondition'], 'validateProductCondition'],
			[['buyQuantity', 'discountedQuantity'],
				'integer',
				'min' => 1,
				'tooSmall' => Craft::t('advanced-discounts', 'rules.error.quantityMin')],
		], $this->discountValueRules());
	}

	private function productCondition(?BuyXGetYProductCondition $condition, string $name): BuyXGetYProductCondition
	{
		$condition ??= new BuyXGetYProductCondition();
		$condition->mainTag = 'div';
		$condition->name = $name;

		return $condition;
	}

	private function matchesLineItem(BuyXGetYProductCondition $condition, LineItem $lineItem): bool
	{
		$purchasable = Purchasables::lineItemPurchasable($lineItem);

		return $purchasable instanceof PurchasableInterface && $condition->matchElement($purchasable);
	}

	/**
	 * Count the units one reward needs, including the reward units when both sides cover the same products.
	 */
	private function bundleSize(Order $order): int
	{
		return (int) $this->buyQuantity + ($this->sidesOverlap($order) ? (int) $this->discountedQuantity : 0);
	}

	/**
	 * Compare the sides' rules too, so an empty cart reports the full count for "buy 1, get 1" on one product.
	 */
	private function sidesOverlap(Order $order): bool
	{
		if (self::withoutUids($this->getBuyCondition()->getConfig()) === self::withoutUids($this->getDiscountedCondition()->getConfig())) {
			return true;
		}

		foreach ($order->getLineItems() as $lineItem) {
			if ($lineItem->getIsPromotable() && $this->matchesBuy($lineItem) && $this->matchesDiscounted($lineItem)) {
				return true;
			}
		}

		return false;
	}

	private function buyCartQuantity(Order $order): int
	{
		$totalQty = 0;

		foreach ($order->getLineItems() as $lineItem) {
			if ($lineItem->getIsPromotable() && $this->matchesBuy($lineItem)) {
				$totalQty += $lineItem->qty;
			}
		}

		return $totalQty;
	}

	/**
	 * @param 'buy'|'discounted' $side
	 * @return class-string<ElementInterface>
	 */
	private function pickType(string $side): string
	{
		$condition = $side === 'buy' ? $this->getBuyCondition() : $this->getDiscountedCondition();

		return $condition->firstPick()[0] ?? $this->_deprecatedPurchasableTypes[$side];
	}

	/**
	 * Replace a side with one hand-picked row, for the deprecated list properties.
	 *
	 * @param 'buy'|'discounted' $side
	 * @param class-string<ElementInterface> $purchasableType
	 * @param array<int, int|string> $purchasableIds
	 */
	private function setPick(string $side, string $purchasableType, array $purchasableIds): void
	{
		// Remember the type, since an empty pick builds a side without rows
		$this->_deprecatedPurchasableTypes[$side] = $purchasableType;
		$condition = BuyXGetYProductCondition::fromPick($purchasableType, $purchasableIds);

		if ($side === 'buy') {
			$this->_buyCondition = $condition;
		} else {
			$this->_discountedCondition = $condition;
		}
	}

	private function logDeprecation(string $property, string $replacement): void
	{
		Craft::$app->getDeprecator()->log(self::class . '::$' . $property, '`' . self::class . '::$' . $property . "` is deprecated. Use `{$replacement}` instead.");
	}

	/**
	 * Drop each rule's random UID, so two sides with the same rules compare equal.
	 *
	 * @param array<mixed> $config
	 * @return array<mixed>
	 */
	private static function withoutUids(array $config): array
	{
		unset($config['uid']);

		return array_map(static fn (mixed $value): mixed => is_array($value) ? self::withoutUids($value) : $value, $config);
	}
}
