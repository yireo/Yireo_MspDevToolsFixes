<?php declare(strict_types=1);

namespace Yireo\MspDevToolsFixes\Test\Unit\Plugin;

use Magento\Framework\App\Response\Http as HttpResponse;
use MSP\DevTools\Model\CanInjectCode;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yireo\MspDevToolsFixes\Plugin\NoCacheWhenInjecting;

class NoCacheWhenInjectingTest extends TestCase
{
    /**
     * @dataProvider provideCanInject
     */
    #[DataProvider('provideCanInject')]
    public function testSetsNoCacheHeadersOnlyWhenInjecting(bool $canInject): void
    {
        $canInjectCode = $this->createMock(CanInjectCode::class);
        $canInjectCode->method('execute')->willReturn($canInject);

        $response = $this->createMock(HttpResponse::class);
        $response->expects($canInject ? $this->once() : $this->never())->method('setNoCacheHeaders');

        (new NoCacheWhenInjecting($canInjectCode))->beforeSendResponse($response);
    }

    public static function provideCanInject(): array
    {
        return [
            'injecting' => [true],
            'not injecting' => [false],
        ];
    }
}
