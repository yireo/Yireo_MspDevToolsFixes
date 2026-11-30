<?php declare(strict_types=1);

namespace Yireo\MspDevToolsFixes\Test\Integration\Traits;

use Magento\Framework\App\Config\MutableScopeConfigInterface;
use Magento\Framework\HTTP\PhpEnvironment\RemoteAddress;
use Magento\Framework\Interception\PluginList\PluginList;
use Magento\Framework\Interception\PluginListInterface;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\ObjectManager;
use MSP\DevTools\Model\CanInjectCode;
use MSP\DevTools\Model\Config;
use MSP\DevTools\Model\ElementRegistry;
use MSP\DevTools\Model\EventRegistry;
use MSP\DevTools\Model\PageInfo;
use MSP\DevTools\Plugin\Event\ManagerInterfacePlugin;
use MSP\DevTools\Plugin\View\Element\AbstractBlockPlugin;
use MSP\DevTools\Plugin\View\LayoutPlugin;
use ReflectionProperty;
use RuntimeException;
use Yireo\MspDevToolsFixes\Model\InjectionRules\JsonRequest;
use Yireo\MspDevToolsFixes\Plugin\EnhancedResponsePlugin;
use Yireo\MspDevToolsFixes\Plugin\HardenIsActive;
use Yireo\MspDevToolsFixes\Plugin\NoCacheWhenInjecting;
use Yireo\MspDevToolsFixes\Plugin\PregenerateCspNonce;
use Yireo\MspDevToolsFixes\Plugin\SkipPageCacheWhenInjecting;

/**
 * Integration tests run on the CLI and DevTools remembers its state, so both need to be reset to simulate a web request
 */
trait ActivateDevTools
{
    private function activateDevTools(string $remoteAddress, string $ranges = '127.0.0.1', bool $enabled = true): void
    {
        $objectManager = Bootstrap::getObjectManager();
        $objectManager->configure([HardenIsActive::class => ['arguments' => ['sapiName' => 'fpm-fcgi']]]);

        $scopeConfig = $objectManager->get(MutableScopeConfigInterface::class);
        $scopeConfig->setValue(Config::XML_PATH_GENERAL_ENABLED, $enabled ? '1' : '0');
        $scopeConfig->setValue(Config::XML_PATH_GENERAL_AUTHORIZED_IPS, $ranges);

        $this->setRemoteAddress($remoteAddress);
        $this->resetDevToolsState();
    }

    private function setRemoteAddress(string $remoteAddress): void
    {
        $_SERVER['REMOTE_ADDR'] = $remoteAddress;
        $request = Bootstrap::getObjectManager()->get(\Magento\Framework\App\RequestInterface::class);
        $request->getServer()->set('REMOTE_ADDR', $remoteAddress);
    }

    private function resetDevToolsState(): void
    {
        $objectManager = Bootstrap::getObjectManager();
        if (false === $objectManager instanceof ObjectManager) {
            throw new RuntimeException('Expected the object manager of the integration test framework');
        }

        $classNames = [
            Config::class,
            CanInjectCode::class,
            ElementRegistry::class,
            EventRegistry::class,
            PageInfo::class,
            RemoteAddress::class,
            JsonRequest::class,
            HardenIsActive::class,
            EnhancedResponsePlugin::class,
            NoCacheWhenInjecting::class,
            PregenerateCspNonce::class,
            SkipPageCacheWhenInjecting::class,
            AbstractBlockPlugin::class,
            LayoutPlugin::class,
            ManagerInterfacePlugin::class,
        ];

        foreach ($classNames as $className) {
            $objectManager->removeSharedInstance($className);
        }

        $pluginList = $objectManager->get(PluginListInterface::class);
        if ($pluginList instanceof PluginList) {
            $property = new ReflectionProperty(PluginList::class, '_pluginInstances');
            $property->setValue($pluginList, []);
        }
    }
}
