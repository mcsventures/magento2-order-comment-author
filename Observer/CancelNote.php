<?php
declare(strict_types=1);

namespace Mconnect\OrderCommentAuthor\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Sales\Model\Order;
use Mconnect\OrderCommentAuthor\Model\ActionNote;

/**
 * Event order_cancel_after (adminhtml area only). The order is saved after this by OrderService::cancel.
 */
class CancelNote implements ObserverInterface
{
    /**
     * @var ActionNote
     */
    private $actionNote;

    /**
     * @param ActionNote $actionNote
     */
    public function __construct(ActionNote $actionNote)
    {
        $this->actionNote = $actionNote;
    }

    /**
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer)
    {
        $order = $observer->getEvent()->getData('order');
        if ($order instanceof Order) {
            $this->actionNote->add($order, ActionNote::CANCEL);
        }
    }
}
