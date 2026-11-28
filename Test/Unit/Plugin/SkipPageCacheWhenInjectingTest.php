<?php declare(strict_types=1);

namespace Yireo\MspDevToolsFixes\Test\Unit\Plugin;

use Magento\Framework\App\PageCache\Kernel;
use Magento\Framework\App\Response\Http as HttpResponse;
use MSP\DevTools\Model\CanInjectCode;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yireo\MspDevToolsFixes\Plugin\SkipPageCacheWhenInjecting;

class SkipPageCacheWhenInjectingTest extends TestCase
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

        (new SkipPageCacheWhenInjecting($canInjectCode))->beforeProcess($this->createMock(Kernel::class), $response);
    }

    public static function provideCanInject(): array
    {
        return [
            'injecting' => [true],
            'not injecting' => [false],
        ];
    }
}
