<?php declare(strict_types=1);

namespace Yireo\MspDevToolsFixes\Test\Unit\Util;

use Magento\Csp\Helper\CspNonceProvider;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Phrase;
use PHPUnit\Framework\TestCase;
use Yireo\MspDevToolsFixes\Util\CspNonceGenerator;

class CspNonceGeneratorTest extends TestCase
{
    public function testReturnsNonceOfProvider(): void
    {
        $provider = $this->createMock(CspNonceProvider::class);
        $provider->method('generateNonce')->willReturn('YWJj');

        $this->assertSame('YWJj', (new CspNonceGenerator($provider))->getNonce());
    }

    public function testReturnsEmptyStringWhenProviderFails(): void
    {
        $provider = $this->createMock(CspNonceProvider::class);
        $provider->method('generateNonce')->willThrowException(new LocalizedException(new Phrase('Boom')));

        $this->assertSame('', (new CspNonceGenerator($provider))->getNonce());
    }
}
