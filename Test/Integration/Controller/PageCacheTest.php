<?php declare(strict_types=1);

namespace Yireo\MspDevToolsFixes\Test\Integration\Controller;

use Magento\Framework\App\PageCache\Kernel;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\PageCache\Model\Cache\Type as PageCacheType;
use Magento\TestFramework\TestCase\AbstractController;
use ReflectionProperty;
use Yireo\MspDevToolsFixes\Test\Integration\Traits\ActivateDevTools;

/**
 * @magentoAppArea frontend
 * @magentoAppIsolation enabled
 * @magentoCache full_page enabled
 * @magentoConfigFixture default/system/full_page_cache/caching_application 1
 */
class PageCacheTest extends AbstractController
{
    use ActivateDevTools;

    protected function setUp(): void
    {
        parent::setUp();
        $this->_objectManager->get(PageCacheType::class)->clean();
    }

    protected function tearDown(): void
    {
        unset($GLOBALS['msp_devtools_profiler']);
        $this->_objectManager->get(PageCacheType::class)->clean();
        parent::tearDown();
    }

    public function testDoesNotCachePageWhileInjecting()
    {
        $this->activateDevTools('127.0.0.1');
        $this->dispatch('/');

        $this->assertStringContainsString('START_MSPDEV', $this->getResponseContent());
        $this->assertFalse($this->loadCachedPage());
    }

    public function testCachesPageWhenNotInjecting()
    {
        $this->activateDevTools('192.168.1.1');
        $this->dispatch('/');

        $this->assertStringNotContainsString('START_MSPDEV', $this->getResponseContent());
        $this->assertNotFalse($this->loadCachedPage());
    }

    private function getResponseContent(): string
    {
        $response = $this->getResponse();
        $this->assertInstanceOf(HttpResponse::class, $response);

        return (string)$response->getContent();
    }

    private function loadCachedPage(): string|false
    {
        $property = new ReflectionProperty(Kernel::class, 'identifierForSave');
        $identifier = $property->getValue($this->_objectManager->get(Kernel::class));

        return $this->_objectManager->get(PageCacheType::class)->load($identifier->getValue());
    }
}
