<?php
declare(strict_types=1);

namespace Mconnect\OrderCommentAuthor\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;

class Config
{
    public const XML_RECORD_ENABLED = 'mconnect_order_comment_author/record/enabled';
    public const XML_DISPLAY_ENABLED = 'mconnect_order_comment_author/display/enabled';
    public const XML_ACTION_NOTES_ENABLED = 'mconnect_order_comment_author/action_notes/enabled';

    /**
     * @var ScopeConfigInterface
     */
    private $scopeConfig;

    /**
     * @param ScopeConfigInterface $scopeConfig
     */
    public function __construct(ScopeConfigInterface $scopeConfig)
    {
        $this->scopeConfig = $scopeConfig;
    }

    /**
     * @return bool
     */
    public function isRecordEnabled(): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_RECORD_ENABLED);
    }

    /**
     * @return bool
     */
    public function isDisplayEnabled(): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_DISPLAY_ENABLED);
    }

    /**
     * @return bool
     */
    public function isActionNotesEnabled(): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_ACTION_NOTES_ENABLED);
    }
}
