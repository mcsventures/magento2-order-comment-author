<?php
declare(strict_types=1);

namespace Mconnect\OrderCommentAuthor\Model;

use Magento\Backend\Model\Auth\Session;
use Magento\Framework\App\ResourceConnection;

/**
 * Finds the signed-in admin and turns admin user IDs into display names.
 */
class AuthorNames
{
    /**
     * @var ResourceConnection
     */
    private $resource;

    /**
     * @var Session
     */
    private $authSession;

    /**
     * @var array<int, array|null>
     */
    private $rows = [];

    /**
     * @param ResourceConnection $resource
     * @param Session $authSession
     */
    public function __construct(ResourceConnection $resource, Session $authSession)
    {
        $this->resource = $resource;
        $this->authSession = $authSession;
    }

    /**
     * The admin user of the current admin session, or null.
     *
     * @return array{id: int, username: string}|null
     */
    public function currentAdmin(): ?array
    {
        if (!$this->authSession->hasUser()) {
            return null;
        }
        $user = $this->authSession->getUser();
        if (!$user || !$user->getId()) {
            return null;
        }
        return ['id' => (int)$user->getId(), 'username' => (string)$user->getUserName()];
    }

    /**
     * Load names for several admin user IDs with one query.
     *
     * @param int[] $ids
     * @return void
     */
    public function preload(array $ids): void
    {
        $missing = [];
        foreach ($ids as $id) {
            $id = (int)$id;
            if ($id > 0 && !array_key_exists($id, $this->rows)) {
                $missing[$id] = $id;
            }
        }
        if (!$missing) {
            return;
        }
        foreach ($missing as $id) {
            $this->rows[$id] = null;
        }
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from($this->resource->getTableName('admin_user'), ['user_id', 'username', 'firstname', 'lastname'])
            ->where('user_id IN (?)', array_values($missing));
        foreach ($connection->fetchAll($select) as $row) {
            $this->rows[(int)$row['user_id']] = $row;
        }
    }

    /**
     * Display label like "Jane Smith (jsmith)". Empty string when nothing is known.
     *
     * @param int $userId
     * @param string $storedUsername
     * @return string
     */
    public function label(int $userId, string $storedUsername = ''): string
    {
        if ($userId > 0) {
            $this->preload([$userId]);
            $row = $this->rows[$userId] ?? null;
            if ($row) {
                $username = (string)$row['username'];
                $fullName = trim((string)$row['firstname'] . ' ' . (string)$row['lastname']);
                if ($fullName !== '' && $username !== '') {
                    return $fullName . ' (' . $username . ')';
                }
                if ($username !== '') {
                    return $username;
                }
            }
        }
        if ($storedUsername !== '') {
            return $storedUsername;
        }
        if ($userId > 0) {
            return (string)__('admin user #%1', $userId);
        }
        return '';
    }
}
