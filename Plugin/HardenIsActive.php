<?php declare(strict_types=1);

namespace Yireo\MspDevToolsFixes\Plugin;

use Magento\Framework\App\State;
use Magento\Framework\HTTP\PhpEnvironment\RemoteAddress;
use MSP\DevTools\Model\Config;
use Yireo\MspDevToolsFixes\Util\IpRangeMatcher;

class HardenIsActive
{
    private ?bool $isActive = null;

    public function __construct(
        private readonly State $appState,
        private readonly RemoteAddress $remoteAddress,
        private readonly IpRangeMatcher $ipRangeMatcher,
        private readonly ?string $sapiName = null
    ) {
    }

    /**
     * The upstream IP matching is skipped entirely, because it throws on IPv6 ranges and invalid netmasks
     *
     * @param Config $subject
     * @param callable $proceed
     * @return bool
     */
    public function aroundIsActive(Config $subject, callable $proceed): bool
    {
        if ($this->isActive === null) {
            // Loading the configuration dispatches events that call isActive() again
            $this->isActive = false;
            $this->isActive = $this->determineIsActive($subject);
        }

        return $this->isActive;
    }

    private function determineIsActive(Config $config): bool
    {
        if (($this->sapiName ?? PHP_SAPI) === 'cli') {
            return false;
        }

        if (true !== $config->isEnabled()) {
            return false;
        }

        if ($this->appState->getMode() !== State::MODE_DEVELOPER) {
            return false;
        }

        $ip = (string)$this->remoteAddress->getRemoteAddress();

        return $this->ipRangeMatcher->isMatched($ip, (array)$config->getAllowedRanges());
    }
}
