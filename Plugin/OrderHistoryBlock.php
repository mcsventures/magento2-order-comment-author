<?php
declare(strict_types=1);

namespace Mconnect\OrderCommentAuthor\Plugin;

use Magento\Sales\Block\Adminhtml\Order\View\History;
use Mconnect\OrderCommentAuthor\Model\AuthorNames;
use Mconnect\OrderCommentAuthor\Model\Config;
use Mconnect\OrderCommentAuthor\Model\RowMarkup;
use Psr\Log\LoggerInterface;

/**
 * Adds "by Name" to each row of Notes for this Order on the order view page.
 */
class OrderHistoryBlock
{
    private const ROW_START = '<li class="note-list-item">';

    /**
     * @var Config
     */
    private $config;

    /**
     * @var AuthorNames
     */
    private $authorNames;

    /**
     * @var RowMarkup
     */
    private $rowMarkup;

    /**
     * @var LoggerInterface
     */
    private $logger;

    /**
     * @param Config $config
     * @param AuthorNames $authorNames
     * @param RowMarkup $rowMarkup
     * @param LoggerInterface $logger
     */
    public function __construct(
        Config $config,
        AuthorNames $authorNames,
        RowMarkup $rowMarkup,
        LoggerInterface $logger
    ) {
        $this->config = $config;
        $this->authorNames = $authorNames;
        $this->rowMarkup = $rowMarkup;
        $this->logger = $logger;
    }

    /**
     * @param History $subject
     * @param string $result
     * @return string
     */
    public function afterToHtml(History $subject, $result)
    {
        if (!is_string($result) || strpos($result, self::ROW_START) === false || !$this->config->isDisplayEnabled()) {
            return $result;
        }
        try {
            $order = $subject->getOrder();
            if (!$order || !$order->getId()) {
                return $result;
            }
            $parts = explode(self::ROW_START, $result);
            $items = array_values($order->getStatusHistoryCollection()->getItems());
            if (count($parts) - 1 !== count($items)) {
                return $result;
            }
            $ids = [];
            foreach ($items as $item) {
                $ids[] = (int)$item->getData('admin_user_id');
            }
            $this->authorNames->preload($ids);
            foreach ($items as $index => $item) {
                $label = $this->authorNames->label(
                    (int)$item->getData('admin_user_id'),
                    (string)$item->getData('admin_username')
                );
                if ($label !== '') {
                    $parts[$index + 1] = $this->rowMarkup->insert($parts[$index + 1], $this->rowMarkup->span($label));
                }
            }
            return implode(self::ROW_START, $parts);
        } catch (\Throwable $e) {
            $this->logger->error('Could not show comment authors on the order view: ' . $e->getMessage());
            return $result;
        }
    }
}
