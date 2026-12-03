<?php
declare(strict_types=1);

namespace Mconnect\OrderCommentAuthor\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Sales\Model\Order\Status\History;
use Mconnect\OrderCommentAuthor\Model\AuthorNames;
use Mconnect\OrderCommentAuthor\Model\Config;
use Psr\Log\LoggerInterface;

/**
 * Event sales_order_status_history_save_before (adminhtml area only).
 */
class StampAuthor implements ObserverInterface
{
    /**
     * @var Config
     */
    private $config;

    /**
     * @var AuthorNames
     */
    private $authorNames;

    /**
     * @var LoggerInterface
     */
    private $logger;

    /**
     * @param Config $config
     * @param AuthorNames $authorNames
     * @param LoggerInterface $logger
     */
    public function __construct(Config $config, AuthorNames $authorNames, LoggerInterface $logger)
    {
        $this->config = $config;
        $this->authorNames = $authorNames;
        $this->logger = $logger;
    }

    /**
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer)
    {
        try {
            if (!$this->config->isRecordEnabled()) {
                return;
            }
            $history = $observer->getEvent()->getData('status_history');
            if (!$history instanceof History || $history->getId() || $history->getData('admin_user_id')) {
                return;
            }
            $admin = $this->authorNames->currentAdmin();
            if ($admin === null) {
                return;
            }
            $history->setData('admin_user_id', $admin['id']);
            $history->setData('admin_username', substr($admin['username'], 0, 40));
        } catch (\Throwable $e) {
            $this->logger->error('Could not record comment author: ' . $e->getMessage());
        }
    }
}
