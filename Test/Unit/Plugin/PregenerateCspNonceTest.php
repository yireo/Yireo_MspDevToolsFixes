<?php declare(strict_types=1);

namespace Yireo\MspDevToolsFixes\Test\Unit\Plugin;

use Magento\Csp\Api\CspRendererInterface;
use Magento\Framework\App\Response\HttpInterface;
use MSP\DevTools\Model\CanInjectCode;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yireo\MspDevToolsFixes\Plugin\PregenerateCspNonce;
use Yireo\MspDevToolsFixes\Util\CspNonceGenerator;

class PregenerateCspNonceTest extends TestCase
{
    /**
     * @dataProvider provideCanInject
     */
    #[DataProvider('provideCanInject')]
    public function testGeneratesNonceOnlyWhenInjecting(bool $canInject): void
    {
        $canInjectCode = $this->createMock(CanInjectCode::class);
        $canInjectCode->method('execute')->willReturn($canInject);

        $nonceGenerator = $this->createMock(CspNonceGenerator::class);
        $nonceGenerator->expects($canInject ? $this->once() : $this->never())->method('getNonce')->willReturn('YWJj');

        $plugin = new PregenerateCspNonce($canInjectCode, $nonceGenerator);
        $plugin->beforeRender(
            $this->createMock(CspRendererInterface::class),
            $this->createMock(HttpInterface::class)
        );
    }

    public static function provideCanInject(): array
    {
        return [
            'injecting' => [true],
            'not injecting' => [false],
        ];
    }
}
