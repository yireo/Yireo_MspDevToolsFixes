<?php declare(strict_types=1);

namespace Yireo\MspDevToolsFixes\Test\Integration\Plugin;

use Magento\TestFramework\Helper\Bootstrap;
use MSP\DevTools\Model\Config;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yireo\MspDevToolsFixes\Test\Integration\Traits\ActivateDevTools;

/**
 * @magentoAppArea frontend
 * @magentoAppIsolation enabled
 */
class HardenIsActiveTest extends TestCase
{
    use ActivateDevTools;

    /**
     * @dataProvider provideRanges
     */
    #[DataProvider('provideRanges')]
    public function testIsActiveWithRealConfig(string $ip, string $ranges, bool $expected)
    {
        $this->activateDevTools($ip, $ranges);

        $this->assertSame($expected, Bootstrap::getObjectManager()->get(Config::class)->isActive());
    }

    public static function provideRanges(): array
    {
        return [
            'allowed IP' => ['127.0.0.1', '127.0.0.1', true],
            'denied IP' => ['192.168.1.1', '127.0.0.1', false],
            'upstream default range' => ['8.8.8.8', '0.0.0.0/0', false],
            'comma-separated list' => ['10.1.2.3', '127.0.0.1, 10.0.0.0/8', true],
            'semicolon-separated list' => ['10.1.2.3', '127.0.0.1;10.0.0.0/8', true],
            'IPv6 range with large prefix' => ['2001:db8::1', '2001:db8::/48', true],
            'IPv4 client after IPv6 range' => ['10.1.2.3', '2001:db8::/48,10.0.0.0/8', true],
            'netmask too large' => ['10.0.0.1', '10.0.0.0/33', false],
            'non-numeric netmask' => ['10.0.0.1', '10.0.0.0/abc', false],
            'empty netmask' => ['10.0.0.1', '10.0.0.0/', false],
            'empty list' => ['127.0.0.1', '', false],
        ];
    }

    public function testIsInactiveWhenDisabled()
    {
        $this->activateDevTools('127.0.0.1', '127.0.0.1', false);

        $this->assertFalse(Bootstrap::getObjectManager()->get(Config::class)->isActive());
    }
}
