<?php
declare(strict_types=1);

namespace Mconnect\OrderCommentAuthor\Plugin;

use Magento\Authorization\Model\UserContextInterface;
use Magento\Sales\Block\Adminhtml\Order\Comments\View;
use Mconnect\OrderCommentAuthor\Model\AuthorNames;
use Mconnect\OrderCommentAuthor\Model\Config;
use Mconnect\OrderCommentAuthor\Model\RowMarkup;
use Psr\Log\LoggerInterface;

/**
 * Adds "by Name" to invoice, credit memo and shipment comments, using the user_id column
 * Magento itself fills on those comment tables (2.4.8 and later).
 */
class EntityCommentsBlock
{
    private const LIST_START = '<ul class="note-list">';
    private const ROW_START = '<li>';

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
     * @param View $subject
     * @param string $result
     * @return string
     */
    public function afterToHtml(View $subject, $result)
    {
        if (!is_string($result) || $result === '' || !$this->config->isDisplayEnabled()) {
            return $result;
        }
        try {
            $listPos = strpos($result, self::LIST_START);
            $entity = $subject->getEntity();
            if ($listPos === false || !is_object($entity) || !method_exists($entity, 'getCommentsCollection')) {
                return $result;
            }
            $collection = $entity->getCommentsCollection();
            if (!is_object($collection) || !method_exists($collection, 'getItems')) {
                return $result;
            }
            $comments = array_values($collection->getItems());
            $head = substr($result, 0, $listPos);
            $parts = explode(self::ROW_START, substr($result, $listPos));
            if (count($parts) - 1 !== count($comments)) {
                return $result;
            }
            $ids = [];
            foreach ($comments as $comment) {
                $ids[] = $this->adminId($comment);
            }
            $this->authorNames->preload($ids);
            foreach ($ids as $index => $userId) {
                if ($userId <= 0) {
                    continue;
                }
                $label = $this->authorNames->label($userId);
                if ($label !== '') {
                    $parts[$index + 1] = $this->rowMarkup->insert($parts[$index + 1], $this->rowMarkup->span($label));
                }
            }
            return $head . implode(self::ROW_START, $parts);
        } catch (\Throwable $e) {
            $this->logger->error('Could not show comment authors on a sales document: ' . $e->getMessage());
            return $result;
        }
    }

    /**
     * @param object $comment
     * @return int
     */
    private function adminId($comment): int
    {
        if (!is_object($comment) || !method_exists($comment, 'getData')) {
            return 0;
        }
        if ((int)$comment->getData('user_type') !== UserContextInterface::USER_TYPE_ADMIN) {
            return 0;
        }
        return (int)$comment->getData('user_id');
    }
}
