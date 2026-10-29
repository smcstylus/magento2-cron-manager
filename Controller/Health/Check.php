<?php
/**
 * SMCstylus_CronManager – Health URL.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-cron-manager
 */
declare(strict_types=1);

namespace SMCstylus\CronManager\Controller\Health;

use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\Result\ForwardFactory;
use Magento\Framework\Controller\Result\JsonFactory;
use SMCstylus\CronManager\Model\Config;
use SMCstylus\CronManager\Model\Detector\CronStopped;
use SMCstylus\CronManager\Model\IncidentRepository;

/**
 * GET /smccron/health/check?token=... for an external monitor: 200 when cron runs, 503 when not.
 * It re-checks on every call, so it stays honest when no visitor triggers the storefront check.
 */
class Check extends Action implements HttpGetActionInterface
{
    /** @var Config */
    private Config $config;
    /** @var CronStopped */
    private CronStopped $cronStopped;
    /** @var IncidentRepository */
    private IncidentRepository $incidents;
    /** @var JsonFactory */
    private JsonFactory $jsonFactory;
    /** @var ForwardFactory */
    private ForwardFactory $forwardFactory;

    /**
     * @param Context $context
     * @param Config $config
     * @param CronStopped $cronStopped
     * @param IncidentRepository $incidents
     * @param JsonFactory $jsonFactory
     * @param ForwardFactory $forwardFactory
     */
    public function __construct(
        Context $context,
        Config $config,
        CronStopped $cronStopped,
        IncidentRepository $incidents,
        JsonFactory $jsonFactory,
        ForwardFactory $forwardFactory
    ) {
        parent::__construct($context);
        $this->config = $config;
        $this->cronStopped = $cronStopped;
        $this->incidents = $incidents;
        $this->jsonFactory = $jsonFactory;
        $this->forwardFactory = $forwardFactory;
    }

    /**
     * @inheritdoc
     */
    public function execute()
    {
        $token = $this->config->getHealthToken();
        $given = $this->getRequest()->getParam('token');
        if (!$this->config->isEnabled() || $token === '' || !is_string($given) || !hash_equals($token, $given)) {
            return $this->forwardFactory->create()->forward('noroute');
        }
        $this->cronStopped->run(new \DateTimeImmutable('now', new \DateTimeZone('UTC')));
        $open = $this->incidents->openIncidents();
        $ok = !array_filter($open, static fn($i) => $i['type'] === 'cron_stopped');
        $last = $this->cronStopped->lastExecutedAt();
        $result = $this->jsonFactory->create();
        $result->setHttpResponseCode($ok ? 200 : 503);
        // no X-Magento-Tags header, so the page cache never stores it
        $result->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate', true);
        $result->setHeader('Pragma', 'no-cache', true);
        return $result->setData([
            'ok' => $ok,
            'last_executed_at' => $last === null ? null : gmdate('Y-m-d\TH:i:s\Z', strtotime($last . ' UTC')),
            'open_incidents' => count($open),
        ]);
    }
}
