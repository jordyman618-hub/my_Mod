<?php

declare(strict_types=1);

namespace Vendor\MyMod\Controller;

use TYPO3\CMS\Core\Utility\VersionNumberUtility;
use TYPO3\CMS\Extbase\Mvc\Controller\ActionController;
use TYPO3\CMS\Extensionmanager\Utility\ListUtility;
use Vendor\MyMod\Service\ExtensionCatalog;
use Vendor\MyMod\Service\VersionRange;

class DefaultController extends ActionController
{
       /** Zielserien, die das Modul anbietet (eine Stelle, leicht erweiterbar). */
    private const TARGETS = [
        '10.4' => 'TYPO3 10.4',
        '11.5' => 'TYPO3 11.5',
        '12.4' => 'TYPO3 12.4',
        '13.4' => 'TYPO3 13.4',
    ];

    private const DEFAULT_TARGET = '11.5';

    public function indexAction(string $target = self::DEFAULT_TARGET, string $strategy = 'latest'): void
    {
        $target = trim($target);
  $targetInvalid = !isset(self::TARGETS[$target]);
        if ($targetInvalid) {
            $target = self::DEFAULT_TARGET;
        }
        if (!in_array($strategy, ['latest', 'prudent'], true)) {
            $strategy = 'latest';
        }

        $catalog = new ExtensionCatalog();
        $catalogSize = $catalog->countEntries();
        $rows = [];
        if ($catalogSize > 0) {
            /** @var ListUtility $listUtility */
            $listUtility = $this->objectManager->get(ListUtility::class);
            $extensions = $listUtility->getAvailableAndInstalledExtensionsWithAdditionalInformation();
            ksort($extensions);
            foreach ($extensions as $key => $extension) {
                if (($extension['type'] ?? '') !== 'Local' || empty($extension['installed'])) {
                    continue;
                }
                $rows[] = $this->buildRow((string)$key, $extension, $catalog, $target, $strategy);
            }
        }

        $this->view->assignMultiple([
            'currentVersion' => VersionNumberUtility::getCurrentTypo3Version(),
            'target' => $target,
            'targets' => self::TARGETS,
            'strategy' => $strategy,
            'targetInvalid' => $targetInvalid,
            'catalogEmpty' => $catalogSize === 0,
            'rows' => $rows,
        ]);
    }

    private function isCompatible(string $range, string $target): bool
    {
        // "12.4" = irgendein Patch-Level der Serie, "12.4.37" = genau diese Version
        if (substr_count($target, '.') === 1) {
            return VersionRange::overlapsSeries($range, $target);
        }
        return VersionRange::contains($range, $target);
    }

    private function isLowerBound(?string $a, ?string $b): bool
    {
        if ($a === null) {
            return false;
        }
        if ($b === null) {
            return true;
        }
        return version_compare($a, $b, '<');
    }

    private function buildRow(string $key, array $extension, ExtensionCatalog $catalog, string $target, string $strategy): array
    {
        $installed = (string)($extension['version'] ?? '');
        $versions = $catalog->findVersions($key);

        $installedRow = null;
        $latest = null;
        $prudent = null;
        $prudentUpper = null;
        foreach ($versions as $candidate) {
            if ($candidate['version'] === $installed) {
                $installedRow = $candidate;
            }
            if ($candidate['reviewState'] === -1
                || !$this->isCompatible($candidate['typo3Range'], $target)
            ) {
                continue;
            }
            if ($latest === null) {
                $latest = $candidate['version'];
            }
            $upper = VersionRange::upperBound($candidate['typo3Range']);
            if ($prudent === null || $this->isLowerBound($upper, $prudentUpper)) {
                $prudent = $candidate['version'];
                $prudentUpper = $upper;
            }
        }
        $recommended = $strategy === 'prudent' ? $prudent : $latest;

        $installedCompatible = $installedRow !== null
            ? $this->isCompatible($installedRow['typo3Range'], $target)
            : null;
        $installedInsecure = $installedRow !== null && $installedRow['reviewState'] === -1;

        if ($versions === []) {
            $status = 'Nicht im TER-Katalog';
            $badge = 'secondary';
        } elseif ($installedCompatible === true && !$installedInsecure) {
            $status = 'Installierte Version passt';
            $badge = 'success';
        } elseif ($recommended === null) {
            $status = 'Keine kompatible Version';
            $badge = 'danger';
        } else {
            $status = 'Wechsel empfohlen';
            $badge = 'warning';
        }

        return [
            'key' => $key,
            'title' => (string)($extension['title'] ?? $key),
            'installed' => $installed,
            'installedInsecure' => $installedInsecure,
            'latest' => $latest,
            'prudent' => $prudent,
            'status' => $status,
            'badge' => $badge,
        ];
    }
}