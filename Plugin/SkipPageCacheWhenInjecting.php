<?php declare(strict_types=1);

namespace Yireo\MspDevToolsFixes\Plugin;

use Magento\Framework\App\PageCache\Kernel;
use Magento\Framework\App\Response\Http as HttpResponse;
use MSP\DevTools\Model\CanInjectCode;

class SkipPageCacheWhenInjecting
{
    public function __construct(
        private readonly CanInjectCode $canInjectCode
    ) {
    }

    /**
     * @param Kernel $subject
     * @param HttpResponse $response
     * @return void
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function beforeProcess(Kernel $subject, HttpResponse $response): void
    {
        if ($this->canInjectCode->execute()) {
            $response->setNoCacheHeaders();
        }
    }
}
