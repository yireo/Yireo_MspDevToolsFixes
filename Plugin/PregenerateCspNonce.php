<?php declare(strict_types=1);

namespace Yireo\MspDevToolsFixes\Plugin;

use Magento\Csp\Api\CspRendererInterface;
use Magento\Framework\App\Response\HttpInterface;
use MSP\DevTools\Model\CanInjectCode;
use Yireo\MspDevToolsFixes\Util\CspNonceGenerator;

class PregenerateCspNonce
{
    public function __construct(
        private readonly CanInjectCode $canInjectCode,
        private readonly CspNonceGenerator $cspNonceGenerator
    ) {
    }

    /**
     * @param CspRendererInterface $subject
     * @param HttpInterface $response
     * @return void
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function beforeRender(CspRendererInterface $subject, HttpInterface $response): void
    {
        if ($this->canInjectCode->execute()) {
            $this->cspNonceGenerator->getNonce();
        }
    }
}
