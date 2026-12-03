<?php
declare(strict_types=1);

namespace Mconnect\OrderCommentAuthor\Model;

use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Status\History;
use Psr\Log\LoggerInterface;

/**
 * Adds a short history note when an admin cancels, holds or unholds an order.
 */
class ActionNote
{
    public const CANCEL = 'cancel';
    public const HOLD = 'hold';
    public const UNHOLD = 'unhold';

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
     * @param Order $order
     * @param string $action one of the class constants
     * @return void
     */
    public function add(Order $order, string $action): void
    {
        try {
            if (!$this->config->isActionNotesEnabled() || !$order->getId()) {
                return;
            }
            $flag = 'mconnect_oca_note_' . $action;
            if ($order->getData($flag)) {
                return;
            }
            if ($this->authorNames->currentAdmin() === null) {
                return;
            }
            $histories = $order->getStatusHistories();
            if (is_array($histories)) {
                foreach ($histories as $history) {
                    if ($history instanceof History && !$history->getId()) {
                        // Magento already adds a row in this save; it gets the author stamp.
                        return;
                    }
                }
            }
            $texts = [
                self::CANCEL => __('Order canceled.'),
                self::HOLD => __('Order put on hold.'),
                self::UNHOLD => __('Hold released.'),
            ];
            if (!isset($texts[$action])) {
                return;
            }
            $history = $order->addCommentToStatusHistory((string)$texts[$action], false, false);
            $history->setIsCustomerNotified(false);
            $order->setData($flag, true);
        } catch (\Throwable $e) {
            $this->logger->error('Could not add ' . $action . ' note: ' . $e->getMessage());
        }
    }
}
