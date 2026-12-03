<?php
declare(strict_types=1);

namespace Mconnect\OrderCommentAuthor\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Sales\Model\Order;
use Mconnect\OrderCommentAuthor\Model\ActionNote;
use Mconnect\OrderCommentAuthor\Model\Config;

/**
 * Event sales_order_save_before (adminhtml area only). Detects hold and unhold from the state change.
 */
class HoldNote implements ObserverInterface
{
    /**
     * @var Config
     */
    private $config;

    /**
     * @var ActionNote
     */
    private $actionNote;

    /**
     * @param Config $config
     * @param ActionNote $actionNote
     */
    public function __construct(Config $config, ActionNote $actionNote)
    {
        $this->config = $config;
        $this->actionNote = $actionNote;
    }

    /**
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer)
    {
        if (!$this->config->isActionNotesEnabled()) {
            return;
        }
        $order = $observer->getEvent()->getData('order');
        if (!$order instanceof Order || !$order->getId()) {
            return;
        }
        $before = (string)$order->getOrigData('state');
        $after = (string)$order->getState();
        if ($before === '' || $before === $after) {
            return;
        }
        if ($after === Order::STATE_HOLDED) {
            $this->actionNote->add($order, ActionNote::HOLD);
        } elseif ($before === Order::STATE_HOLDED) {
            $this->actionNote->add($order, ActionNote::UNHOLD);
        }
    }
}
