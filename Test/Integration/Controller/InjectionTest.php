<?php declare(strict_types=1);

namespace Yireo\MspDevToolsFixes\Test\Integration\Controller;

use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\TestFramework\TestCase\AbstractController;
use Yireo\MspDevToolsFixes\Test\Integration\Traits\ActivateDevTools;

/**
 * @magentoAppArea frontend
 * @magentoAppIsolation enabled
 */
class InjectionTest extends AbstractController
{
    use ActivateDevTools;

    protected function tearDown(): void
    {
        unset($GLOBALS['msp_devtools_profiler']);
        parent::tearDown();
    }

    public function testInjectsScriptIntoHomepage()
    {
        $this->activateDevTools('127.0.0.1');
        $this->getHttpRequest()->setQueryValue('password', 'secret123');
        $this->getHttpRequest()->setQueryValue('q', 'shoes');

        $content = $this->dispatchAndSendContent('/');

        $this->assertMatchesRegularExpression(
            '#<script type="text/javascript" nonce="([A-Za-z0-9+/=]+)">if \(!window\.mspDevTools\)[^<]+</script></body>#i',
            $content
        );
        $this->assertSame(1, substr_count($content, 'window.mspDevTools["_protocol"]'));
        $this->assertStringContainsString('"password":"***"', $content);
        $this->assertStringContainsString('"q":"shoes"', $content);
        $this->assertStringNotContainsString('secret123', $this->getDevToolsScript($content));
        $this->assertStringContainsString('START_MSPDEV', $content);
        $this->assertTrue($GLOBALS['msp_devtools_profiler'] ?? false);

        $cacheControl = $this->getHttpResponse()->getHeader('Cache-Control');
        $this->assertNotFalse($cacheControl);
        $this->assertStringContainsString('no-store', $cacheControl->getFieldValue());
    }

    /**
     * @magentoConfigFixture current_store csp/mode/storefront/report_only 0
     * @magentoConfigFixture current_store csp/policies/storefront/scripts/inline 0
     */
    public function testAddsNonceOfScriptToCspHeader()
    {
        $this->activateDevTools('127.0.0.1');

        $content = $this->dispatchAndSendContent('/');

        $this->assertSame(1, preg_match('#<script type="text/javascript" nonce="([^"]+)">if \(!window\.mspDevTools\)#', $content, $match));
        $headers = $this->getHttpResponse()->getHeaders()->toString();
        $this->assertMatchesRegularExpression('/^Content-Security-Policy:.*script-src[^;]*\'nonce-' . preg_quote($match[1], '/') . '\'/mi', $headers);
    }

    public function testSkipsJsonRequest()
    {
        $this->activateDevTools('127.0.0.1');
        $this->getHttpRequest()->getHeaders()->addHeaderLine('Accept', 'application/json');

        $content = $this->dispatchAndSendContent('/');

        $this->assertStringNotContainsString('window.mspDevTools', $content);
        $this->assertStringNotContainsString('START_MSPDEV', $content);
    }

    public function testSkipsNonHtmlResponse()
    {
        $this->activateDevTools('127.0.0.1');

        $content = $this->dispatchAndSendContent('/customer/section/load/?sections=cart');

        $this->assertStringNotContainsString('window.mspDevTools', $content);
        $this->assertIsArray(json_decode($content, true));
    }

    public function testSkipsDisallowedIp()
    {
        $this->activateDevTools('192.168.1.1');

        $content = $this->dispatchAndSendContent('/');

        $this->assertStringContainsString('</body>', $content);
        $this->assertStringNotContainsString('window.mspDevTools', $content);
        $this->assertStringNotContainsString('START_MSPDEV', $content);
        $this->assertArrayNotHasKey('msp_devtools_profiler', $GLOBALS);
    }

    public function testDoesNotBreakOnInvalidRanges()
    {
        $this->activateDevTools('127.0.0.1', '2001:db8::/48,10.0.0.0/abc,127.0.0.1');

        $content = $this->dispatchAndSendContent('/');

        $this->assertSame(200, $this->getHttpResponse()->getHttpResponseCode());
        $this->assertStringContainsString('window.mspDevTools', $content);
    }

    private function getHttpRequest(): HttpRequest
    {
        $request = $this->getRequest();
        $this->assertInstanceOf(HttpRequest::class, $request);

        return $request;
    }

    private function getHttpResponse(): HttpResponse
    {
        $response = $this->getResponse();
        $this->assertInstanceOf(HttpResponse::class, $response);

        return $response;
    }

    private function getDevToolsScript(string $content): string
    {
        $this->assertSame(1, preg_match('#<script[^>]*>if \(!window\.mspDevTools\).*?</script>#s', $content, $match));

        return $match[0];
    }

    private function dispatchAndSendContent(string $uri): string
    {
        $this->dispatch($uri);

        $response = $this->getHttpResponse();

        ob_start();
        $response->sendContent();
        ob_end_clean();

        return (string)$response->getContent();
    }
}
