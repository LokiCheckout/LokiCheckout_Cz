<?php
declare(strict_types=1);

namespace LokiCheckout\Cz\Test\Integration\Validator;

use LokiCheckout\Cz\Test\Integration\ObjectManagerTrait;
use Magento\Directory\Model\Country\Postcode\ConfigInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PostcodeFormatTest extends TestCase
{
    use ObjectManagerTrait;

    #[DataProvider('getPostcodes')]
    public function testCzechPostcodePattern(string $postcode, bool $expectedValid): void
    {
        $this->assertSame($expectedValid, $this->matchesCzechPattern($postcode), $postcode);
    }

    /**
     * @return array<int, array{string, bool}>
     */
    public static function getPostcodes(): array
    {
        return [
            ['123 45', true],
            ['110 00', true],
            ['1234', false],
            ['12345', false],
        ];
    }

    private function matchesCzechPattern(string $postcode): bool
    {
        $postcodes = $this->get(ConfigInterface::class)->getPostCodes();
        $this->assertArrayHasKey('CZ', $postcodes);

        foreach ($postcodes['CZ'] as $pattern) {
            if (preg_match('/'.$pattern['pattern'].'/', $postcode) === 1) {
                return true;
            }
        }

        return false;
    }
}
