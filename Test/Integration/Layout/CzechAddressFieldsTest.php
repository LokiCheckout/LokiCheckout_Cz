<?php
declare(strict_types=1);

namespace LokiCheckout\Cz\Test\Integration\Layout;

use Loki\Components\Util\Controller\LayoutLoader;
use LokiCheckout\Core\Config\Config;
use LokiCheckout\Core\ViewModel\CheckoutState;
use LokiCheckout\Cz\Test\Integration\ObjectManagerTrait;
use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Directory\Model\Country\Postcode\ConfigInterface as PostcodeConfigInterface;
use Magento\Framework\DataObject;
use Magento\Framework\View\Element\AbstractBlock;
use Magento\Framework\View\LayoutInterface;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Test\Fixture\GuestCart as GuestCartFixture;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config as ConfigFixture;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use PHPUnit\Framework\TestCase;

#[DataFixture(GuestCartFixture::class, as: 'cart')]
#[AppArea('frontend')]
class CzechAddressFieldsTest extends TestCase
{
    use ObjectManagerTrait;

    #[ConfigFixture('loki_checkout/general/theme', 'default', 'store', 'default')]
    public function testCzechFieldsWithDefaultSkin(): void
    {
        $layout = $this->getLayout('CZ', 'CZ');
        foreach (['shipping', 'billing'] as $addressType) {
            $this->assertCzechFields($layout, $addressType);
            $this->assertHouseNumberAndAdditionSideBySide($layout, $addressType);
        }
    }

    #[ConfigFixture('loki_checkout/general/theme', 'onestep', 'store', 'default')]
    public function testCzechFieldsWithOnestepSkin(): void
    {
        $layout = $this->getLayout('CZ', 'CZ');
        foreach (['shipping', 'billing'] as $addressType) {
            $this->assertCzechFields($layout, $addressType);
            $this->assertHouseNumberAndAdditionNotSideBySide($layout, $addressType);
        }
    }

    #[ConfigFixture('loki_checkout/general/theme', 'default', 'store', 'default')]
    public function testMixedCountriesWithCzechBillingAddress(): void
    {
        $layout = $this->getLayout('DE', 'CZ');
        $this->assertCzechFields($layout, 'billing');
        $this->assertHouseNumberAndAdditionSideBySide($layout, 'billing');
        $this->assertNotCzechFields($layout, 'shipping');
        $this->assertHouseNumberAndAdditionNotSideBySide($layout, 'shipping');
        $this->assertGridNames($layout, 'czech', 'billing', 'shipping');
    }

    #[ConfigFixture('loki_checkout/general/theme', 'default', 'store', 'default')]
    public function testMixedCountriesWithCzechShippingAddress(): void
    {
        $layout = $this->getLayout('CZ', 'DE');
        $this->assertCzechFields($layout, 'shipping');
        $this->assertHouseNumberAndAdditionSideBySide($layout, 'shipping');
        $this->assertNotCzechFields($layout, 'billing');
        $this->assertHouseNumberAndAdditionNotSideBySide($layout, 'billing');
        $this->assertGridNames($layout, 'czech', 'shipping', 'billing');
    }

    private function assertCzechFields(LayoutInterface $layout, string $addressType): void
    {
        foreach ($this->getExpectedLabels() as $field => $expectedLabel) {
            $block = $this->getBlock($layout, $addressType, $field);
            $this->assertEquals($expectedLabel, (string)$block->getFieldLabel(), $block->getNameInLayout());
        }

        $postcode = $this->getBlock($layout, $addressType, 'postcode');
        $this->assertEquals('123 45', $postcode->getPlaceholder());
        $this->assertEquals('999 99', $postcode->getFieldAttributes()['x-mask'] ?? null);
        $this->assertPlaceholderMatchesMagentoPattern((string)$postcode->getPlaceholder());
    }

    private function assertPlaceholderMatchesMagentoPattern(string $placeholder): void
    {
        $patterns = $this->get(PostcodeConfigInterface::class)->getPostCodes()['CZ'] ?? [];
        $this->assertNotEmpty($patterns);
        $matches = array_filter($patterns, fn ($pattern) => preg_match('/'.$pattern['pattern'].'/', $placeholder) === 1);
        $this->assertNotEmpty($matches, 'Placeholder "'.$placeholder.'" does not match the Czech postcode format');
    }

    private function assertNotCzechFields(LayoutInterface $layout, string $addressType): void
    {
        foreach (['street1' => 'Housenumber', 'street2' => 'Addition', 'region' => 'Region'] as $field => $label) {
            $block = $this->getBlock($layout, $addressType, $field);
            $this->assertNotEquals($label, (string)$block->getFieldLabel(), $block->getNameInLayout());
        }

        $postcode = $this->getBlock($layout, $addressType, 'postcode');
        $this->assertNotEquals('123 45', (string)$postcode->getPlaceholder());
        $this->assertNotEquals('999 99', $postcode->getFieldAttributes()['x-mask'] ?? null);
    }

    private function assertHouseNumberAndAdditionSideBySide(LayoutInterface $layout, string $addressType): void
    {
        foreach (['street1', 'street2'] as $field) {
            $block = $this->getBlock($layout, $addressType, $field);
            $this->assertEquals(6, (int)$block->getColSpan(), $block->getNameInLayout().' col_span');
            $this->assertEquals(3, (int)$block->getMdColSpan(), $block->getNameInLayout().' md_col_span');
        }
    }

    private function assertHouseNumberAndAdditionNotSideBySide(LayoutInterface $layout, string $addressType): void
    {
        foreach (['street1', 'street2'] as $field) {
            $block = $this->getBlock($layout, $addressType, $field);
            $this->assertNotEquals(3, (int)$block->getMdColSpan(), $block->getNameInLayout().' md_col_span');
        }
    }

    private function assertGridNames(
        LayoutInterface $layout,
        string $gridName,
        string $matchingAddressType,
        string $otherAddressType
    ): void {
        $config = $this->get(Config::class);
        $matchingForm = $layout->getBlock('loki-checkout.'.$matchingAddressType.'.address.form');
        $otherForm = $layout->getBlock('loki-checkout.'.$otherAddressType.'.address.form');
        $this->assertInstanceOf(AbstractBlock::class, $matchingForm);
        $this->assertInstanceOf(AbstractBlock::class, $otherForm);
        $this->assertEquals($gridName, $config->getGrid($matchingForm)->getName());
        $this->assertNotEquals($gridName, $config->getGrid($otherForm)->getName());
    }

    /**
     * @return array<string, string>
     */
    private function getExpectedLabels(): array
    {
        return [
            'street0' => 'Street Name',
            'street1' => 'Housenumber',
            'street2' => 'Addition',
            'postcode' => 'Postcode',
            'region' => 'Region',
        ];
    }

    private function getBlock(LayoutInterface $layout, string $addressType, string $field): AbstractBlock
    {
        $blockName = 'loki-checkout.'.$addressType.'.address.'.$field;
        $block = $layout->getBlock($blockName);
        $this->assertInstanceOf(AbstractBlock::class, $block, $blockName);

        return $block;
    }

    private function getLayout(string $shippingCountryId, string $billingCountryId): LayoutInterface
    {
        $fixture = $this->get(DataFixtureStorageManager::class)->getStorage()->get('cart');
        $this->assertInstanceOf(DataObject::class, $fixture);

        $cart = $this->get(CartRepositoryInterface::class)->get((int)$fixture->getId());
        $this->assertInstanceOf(Quote::class, $cart);
        $cart->getShippingAddress()->setCountryId($shippingCountryId);
        $cart->getBillingAddress()->setCountryId($billingCountryId);

        $checkoutState = $this->get(CheckoutState::class);
        $checkoutState->setQuote($cart);
        $quoteId = $cart->getId();
        $this->assertIsNumeric($quoteId);
        $checkoutState->setQuoteId((int)$quoteId);
        $this->get(CheckoutSession::class)->replaceQuote($cart);

        return $this->get(LayoutLoader::class)->load(['checkout_index_index'], [], true);
    }
}
