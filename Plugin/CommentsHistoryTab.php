<?php
declare(strict_types=1);

namespace Mconnect\OrderCommentAuthor\Plugin;

use Magento\Authorization\Model\UserContextInterface;
use Magento\Sales\Block\Adminhtml\Order\View\Tab\History;
use Mconnect\OrderCommentAuthor\Model\AuthorNames;
use Mconnect\OrderCommentAuthor\Model\Config;
use Psr\Log\LoggerInterface;

/**
 * Adds "by Name" to rows of the Comments History tab on the order view page.
 *
 * getFullHistory() returns plain arrays, so rows are matched back to their records by
 * title, time and comment text, the same values core uses to build each row.
 */
class CommentsHistoryTab
{
    private const KEY = 'mconnect_comment_author';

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
     * @param History $subject
     * @param array $result
     * @return array
     */
    public function afterGetFullHistory(History $subject, $result)
    {
        if (!is_array($result) || !$result || !$this->config->isDisplayEnabled()) {
            return $result;
        }
        try {
            $order = $subject->getOrder();
            if (!$order || !$order->getId()) {
                return $result;
            }
            $pending = [];
            $statusLabels = [];
            foreach ($order->getAllStatusHistory() as $history) {
                $status = (string)$history->getStatus();
                if (!array_key_exists($status, $statusLabels)) {
                    $statusLabels[$status] = (string)$history->getStatusLabel();
                }
                $pending[] = [
                    'key' => $this->key(
                        $statusLabels[$status],
                        $subject->getOrderAdminDate($history->getCreatedAt()),
                        (string)$history->getComment()
                    ),
                    'id' => (int)$history->getData('admin_user_id'),
                    'username' => (string)$history->getData('admin_username'),
                ];
            }
            $documents = [
                'Credit memo #%1 comment added' => $order->getCreditmemosCollection(),
                'Shipment #%1 comment added' => $order->getShipmentsCollection(),
                'Invoice #%1 comment added' => $order->getInvoiceCollection(),
            ];
            foreach ($documents as $title => $collection) {
                if (!is_iterable($collection)) {
                    continue;
                }
                foreach ($collection as $document) {
                    $rowTitle = (string)__($title, $document->getIncrementId());
                    foreach ($document->getCommentsCollection() as $comment) {
                        if ((int)$comment->getData('user_type') !== UserContextInterface::USER_TYPE_ADMIN) {
                            continue;
                        }
                        $pending[] = [
                            'key' => $this->key(
                                $rowTitle,
                                $subject->getOrderAdminDate($comment->getCreatedAt()),
                                (string)$comment->getComment()
                            ),
                            'id' => (int)$comment->getData('user_id'),
                            'username' => '',
                        ];
                    }
                }
            }
            $queues = [];
            $ids = [];
            foreach ($pending as $entry) {
                if ($entry['id'] <= 0 && $entry['username'] === '') {
                    continue;
                }
                $queues[$entry['key']][] = $entry;
                $ids[] = $entry['id'];
            }
            if (!$queues) {
                return $result;
            }
            $this->authorNames->preload($ids);
            foreach ($result as $index => $item) {
                if (!is_array($item)) {
                    continue;
                }
                $key = $this->key(
                    (string)($item['title'] ?? ''),
                    $item['created_at'] ?? null,
                    (string)($item['comment'] ?? '')
                );
                if (empty($queues[$key])) {
                    continue;
                }
                $entry = array_shift($queues[$key]);
                $label = $this->authorNames->label($entry['id'], $entry['username']);
                if ($label !== '') {
                    $result[$index][self::KEY] = $label;
                }
            }
        } catch (\Throwable $e) {
            $this->logger->error('Could not show comment authors in Comments History: ' . $e->getMessage());
        }
        return $result;
    }

    /**
     * @param History $subject
     * @param string $result
     * @param array $item
     * @return string
     */
    public function afterGetItemTitle(History $subject, $result, $item = [])
    {
        if (!is_array($item) || empty($item[self::KEY]) || !is_string($result)) {
            return $result;
        }
        return $result . ' <span class="mconnect-comment-author">'
            . $subject->escapeHtml((string)__('by %1', $item[self::KEY]))
            . '</span>';
    }

    /**
     * @param string $title
     * @param mixed $createdAt
     * @param string $comment
     * @return string
     */
    private function key(string $title, $createdAt, string $comment): string
    {
        $time = $createdAt instanceof \DateTimeInterface ? (string)$createdAt->getTimestamp() : '';
        return sha1($title . "\n" . $time . "\n" . $comment);
    }
}
