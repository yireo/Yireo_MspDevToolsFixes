<?php declare(strict_types=1);

namespace Yireo\MspDevToolsFixes\Test\Integration\Plugin;

use Magento\Csp\Api\CspRendererInterface;
use Magento\Framework\App\PageCache\Kernel;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Framework\HTTP\PhpEnvironment\Response as PhpEnvironmentResponse;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\Interception\PluginList;
use MSP\DevTools\Model\Config;
use PHPUnit\Framework\TestCase;
use Yireo\IntegrationTestHelper\Test\Integration\Traits\AssertInterceptorPluginIsRegistered;
use Yireo\MspDevToolsFixes\Plugin\EnhancedResponsePlugin;
use Yireo\MspDevToolsFixes\Plugin\HardenIsActive;
use Yireo\MspDevToolsFixes\Plugin\NoCacheWhenInjecting;
use Yireo\MspDevToolsFixes\Plugin\PregenerateCspNonce;
use Yireo\MspDevToolsFixes\Plugin\SkipPageCacheWhenInjecting;

abstract class AbstractPluginRegistrationTestCase extends TestCase
{
    use AssertInterceptorPluginIsRegistered;

    public function testHardenIsActiveIsRegistered()
    {
        $this->assertInterceptorPluginIsRegistered(
            Config::class,
            HardenIsActive::class,
            'Yireo_MspDevToolsFixes::hardenIsActive'
        );
    }

    public function testResponsePluginsAreRegistered()
    {
        $this->assertInterceptorPluginIsRegistered(
            PhpEnvironmentResponse::class,
            EnhancedResponsePlugin::class,
            'Yireo_MspDevToolsFixes::enhancedResponse'
        );

        $this->assertInterceptorPluginIsRegistered(
            HttpResponse::class,
            NoCacheWhenInjecting::class,
            'Yireo_MspDevToolsFixes::noCacheWhenInjecting'
        );

        $this->assertInterceptorPluginIsRegistered(
            CspRendererInterface::class,
            PregenerateCspNonce::class,
            'Yireo_MspDevToolsFixes::pregenerateCspNonce'
        );

        $this->assertInterceptorPluginIsRegistered(
            Kernel::class,
            SkipPageCacheWhenInjecting::class,
            'Yireo_MspDevToolsFixes::skipPageCacheWhenInjecting'
        );
    }

    public function testUpstreamResponsePluginIsDisabled()
    {
        $this->assertArrayNotHasKey('mSPDevToolsResponse', $this->getActivePlugins(PhpEnvironmentResponse::class));
    }

    private function getActivePlugins(string $type): array
    {
        $pluginList = Bootstrap::getObjectManager()->get(PluginList::class);

        return array_filter(
            (array)$pluginList->get($type, []),
            fn (array $plugin) => empty($plugin['disabled'])
        );
    }
}
