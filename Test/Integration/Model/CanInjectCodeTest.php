<?php declare(strict_types=1);

namespace Yireo\MspDevToolsFixes\Test\Integration\Model;

use Magento\TestFramework\Helper\Bootstrap;
use MSP\DevTools\Model\CanInjectCode;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use Yireo\MspDevToolsFixes\Model\InjectionRules\JsonRequest;

/**
 * @magentoAppArea frontend
 */
class CanInjectCodeTest extends TestCase
{
    public function testJsonRequestRuleIsAddedToUpstreamRules()
    {
        $canInjectCode = Bootstrap::getObjectManager()->create(CanInjectCode::class);
        $property = new ReflectionProperty(CanInjectCode::class, 'rules');
        $property->setAccessible(true);
        $rules = $property->getValue($canInjectCode);

        $this->assertArrayHasKey('jsonRequest', $rules);
        $this->assertInstanceOf(JsonRequest::class, $rules['jsonRequest']);

        foreach (['requestWith', 'ajax', 'areaCode', 'livewire'] as $upstreamRule) {
            $this->assertArrayHasKey($upstreamRule, $rules);
        }
    }
}
