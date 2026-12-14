<?php

declare(strict_types=1);

namespace Vendor\MyMod\Service;

use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Utility\GeneralUtility;

class ExtensionCatalog
{
    private const TABLE = 'tx_extensionmanager_domain_model_extension';

    public function findVersions(string $extensionKey): array
    {
        $queryBuilder = GeneralUtility::makeInstance(ConnectionPool::class)
            ->getQueryBuilderForTable(self::TABLE);
        $queryBuilder->getRestrictions()->removeAll();
        $rows = $queryBuilder
            ->select('version', 'review_state', 'serialized_dependencies')
            ->from(self::TABLE)
            ->where($queryBuilder->expr()->eq(
                'extension_key',
                $queryBuilder->createNamedParameter($extensionKey)
            ))
            ->orderBy('integer_version', 'DESC')
            ->execute()
            ->fetchAll();

        $versions = [];
        foreach ($rows as $row) {
            $versions[] = [
                'version' => (string)$row['version'],
                'reviewState' => (int)$row['review_state'],
                'typo3Range' => $this->readTypo3Range((string)$row['serialized_dependencies']),
            ];
        }
        return $versions;
    }

    public function countEntries(): int
    {
        $queryBuilder = GeneralUtility::makeInstance(ConnectionPool::class)
            ->getQueryBuilderForTable(self::TABLE);
        $queryBuilder->getRestrictions()->removeAll();
        return (int)$queryBuilder->count('uid')->from(self::TABLE)->execute()->fetchColumn(0);
    }

    private function readTypo3Range(string $serialized): string
    {
        if ($serialized === '') {
            return '';
        }
        $dependencies = @unserialize($serialized, ['allowed_classes' => false]);
        if (!is_array($dependencies)) {
            return '';
        }
        return (string)($dependencies['depends']['typo3'] ?? '');
    }
}