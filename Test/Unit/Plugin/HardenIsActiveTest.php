<?php declare(strict_types=1);

namespace Yireo\MspDevToolsFixes\Test\Unit\Plugin;

use Magento\Framework\App\State;
use Magento\Framework\HTTP\PhpEnvironment\RemoteAddress;
use MSP\DevTools\Model\Config;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Yireo\MspDevToolsFixes\Plugin\HardenIsActive;
use Yireo\MspDevToolsFixes\Util\IpRangeMatcher;

class HardenIsActiveTest extends TestCase
{
    /**
     * @dataProvider provideCases
     */
    #[DataProvider('provideCases')]
    public function testAroundIsActive(
        string $sapiName,
        bool $enabled,
        string $mode,
        string $ip,
        array $ranges,
        bool $expected
    ): void {
        $plugin = $this->createPlugin($mode, $ip, $sapiName);
        $config = $this->createConfig($enabled, $ranges);

        $this->assertSame($expected, $plugin->aroundIsActive($config, $this->createFailingProceed()));
    }

    public static function provideCases(): array
    {
        $developer = State::MODE_DEVELOPER;

        return [
            'developer mode and matching IP' => ['fpm-fcgi', true, $developer, '127.0.0.1', ['127.0.0.1'], true],
            'IPv6 client and IPv6 range' => ['fpm-fcgi', true, $developer, '2001:db8::1', ['2001:db8::/48'], true],
            'IPv6 /128 range' => ['fpm-fcgi', true, $developer, '::1', ['::1/128'], true],
            'match after IPv6 range' => ['fpm-fcgi', true, $developer, '10.0.0.5', ['2001:db8::/48', '10.0.0.0/8'], true],
            'command line' => ['cli', true, $developer, '127.0.0.1', ['127.0.0.1'], false],
            'disabled' => ['fpm-fcgi', false, $developer, '127.0.0.1', ['127.0.0.1'], false],
            'production mode' => ['fpm-fcgi', true, State::MODE_PRODUCTION, '127.0.0.1', ['127.0.0.1'], false],
            'default mode' => ['fpm-fcgi', true, State::MODE_DEFAULT, '127.0.0.1', ['127.0.0.1'], false],
            'IP not matching' => ['fpm-fcgi', true, $developer, '8.8.8.8', ['127.0.0.1'], false],
            'upstream default range' => ['fpm-fcgi', true, $developer, '8.8.8.8', ['0.0.0.0/0'], false],
            'IPv6 client with empty range' => ['fpm-fcgi', true, $developer, '2001:db8::1', [''], false],
            'IPv4 client with IPv6 range' => ['fpm-fcgi', true, $developer, '10.0.0.1', ['2001:db8::/48'], false],
            'netmask too large' => ['fpm-fcgi', true, $developer, '10.0.0.1', ['10.0.0.0/33'], false],
            'non-numeric netmask' => ['fpm-fcgi', true, $developer, '10.0.0.1', ['10.0.0.0/abc'], false],
            'empty netmask' => ['fpm-fcgi', true, $developer, '10.0.0.1', ['10.0.0.0/'], false],
        ];
    }

    public function testRemembersResult(): void
    {
        $appState = $this->createMock(State::class);
        $appState->expects($this->once())->method('getMode')->willReturn(State::MODE_DEVELOPER);

        $remoteAddress = $this->createMock(RemoteAddress::class);
        $remoteAddress->method('getRemoteAddress')->willReturn('127.0.0.1');

        $plugin = new HardenIsActive($appState, $remoteAddress, new IpRangeMatcher(), 'fpm-fcgi');
        $config = $this->createConfig(true, ['127.0.0.1']);

        $this->assertTrue($plugin->aroundIsActive($config, $this->createFailingProceed()));
        $this->assertTrue($plugin->aroundIsActive($config, $this->createFailingProceed()));
    }

    public function testDoesNotRecurseWhileDeterminingIsActive(): void
    {
        $plugin = $this->createPlugin(State::MODE_DEVELOPER, '127.0.0.1', 'fpm-fcgi');
        $config = $this->createMock(Config::class);
        $config->method('getAllowedRanges')->willReturn(['127.0.0.1']);

        $nestedResults = [];
        $config->expects($this->once())->method('isEnabled')->willReturnCallback(
            function () use ($plugin, $config, &$nestedResults): bool {
                $nestedResults[] = $plugin->aroundIsActive($config, $this->createFailingProceed());
                return true;
            }
        );

        $this->assertTrue($plugin->aroundIsActive($config, $this->createFailingProceed()));
        $this->assertSame([false], $nestedResults);
    }

    public function testFallsBackToCurrentSapi(): void
    {
        $plugin = new HardenIsActive(
            $this->createMock(State::class),
            $this->createMock(RemoteAddress::class),
            new IpRangeMatcher()
        );
        $config = $this->createMock(Config::class);
        $config->expects($this->never())->method('isEnabled');

        $this->assertFalse($plugin->aroundIsActive($config, $this->createFailingProceed()));
    }

    private function createPlugin(string $mode, string $ip, string $sapiName): HardenIsActive
    {
        $appState = $this->createMock(State::class);
        $appState->method('getMode')->willReturn($mode);

        $remoteAddress = $this->createMock(RemoteAddress::class);
        $remoteAddress->method('getRemoteAddress')->willReturn($ip);

        return new HardenIsActive($appState, $remoteAddress, new IpRangeMatcher(), $sapiName);
    }

    private function createConfig(bool $enabled, array $ranges): Config
    {
        $config = $this->createMock(Config::class);
        $config->method('isEnabled')->willReturn($enabled);
        $config->method('getAllowedRanges')->willReturn($ranges);
        $config->expects($this->never())->method('isIpMatched');
        $config->expects($this->never())->method('isIpInRange');

        return $config;
    }

    private function createFailingProceed(): callable
    {
        return function (): bool {
            throw new RuntimeException('The upstream isActive() must not be called');
        };
    }
}
