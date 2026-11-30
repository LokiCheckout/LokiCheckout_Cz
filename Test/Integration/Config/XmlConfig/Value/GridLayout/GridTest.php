<?php
declare(strict_types=1);

namespace LokiCheckout\Cz\Test\Integration\Config\XmlConfig\Value\GridLayout;

use LokiCheckout\Cz\Test\Integration\ObjectManagerTrait;
use LokiCheckout\Core\Config\XmlConfig;
use Magento\TestFramework\Fixture\Cache;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class GridTest extends TestCase
{
    use ObjectManagerTrait;

    #[Cache('config', false)]
    public function testCountryIdSpansFullWidth(): void
    {
        $gridLayout = $this->get(XmlConfig::class)->getGridLayout('default_grid');
        $this->assertContains('czech', $gridLayout->getGridNames());

        $block = $gridLayout->getGridByName('czech')->getBlock('country_id');
        $this->assertSame(12, $block->getColSpan());
        $this->assertSame(12, $block->getMdColSpan());
    }

    #[Cache('config', false)]
    #[DataProvider('getInheritedBlockAliases')]
    public function testBlocksAreInheritedFromDefaultGrid(string $blockAlias): void
    {
        $gridLayout = $this->get(XmlConfig::class)->getGridLayout('default_grid');
        $czechBlock = $gridLayout->getGridByName('czech')->getBlock($blockAlias);
        $defaultBlock = $gridLayout->getGridByName('default')->getBlock($blockAlias);

        $this->assertSame($defaultBlock->getColSpan(), $czechBlock->getColSpan());
        $this->assertSame($defaultBlock->getMdColSpan(), $czechBlock->getMdColSpan());
        $this->assertSame($defaultBlock->getSortOrder(), $czechBlock->getSortOrder());
    }

    /**
     * @return array<int, array{string}>
     */
    public static function getInheritedBlockAliases(): array
    {
        return [
            ['street0'],
            ['postcode'],
            ['city'],
        ];
    }
}
