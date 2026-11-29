<?php declare(strict_types=1);

namespace Yireo\MspDevToolsFixes\Test\Integration\Model\InjectionRules;

use Magento\Framework\App\Request\Http;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yireo\MspDevToolsFixes\Model\InjectionRules\JsonRequest;

/**
 * @magentoAppArea frontend
 */
class JsonRequestTest extends TestCase
{
    /**
     * @dataProvider provideHeaders
     */
    #[DataProvider('provideHeaders')]
    public function testExecuteWithRealRequest(array $headers, bool $expected)
    {
        $objectManager = Bootstrap::getObjectManager();
        $request = $objectManager->create(Http::class);
        foreach ($headers as $name => $value) {
            $request->getHeaders()->addHeaderLine($name, $value);
        }

        $rule = $objectManager->create(JsonRequest::class, ['http' => $request]);
        $this->assertSame($expected, $rule->execute());
    }

    public static function provideHeaders(): array
    {
        return [
            'browser page request' => [['Accept' => 'text/html,application/xhtml+xml,*/*;q=0.8'], true],
            'no headers' => [[], true],
            'JSON content type' => [['Content-Type' => 'application/json; charset=UTF-8'], false],
            'JSON accept' => [['Accept' => 'application/json, text/javascript, */*; q=0.01'], false],
        ];
    }
}
