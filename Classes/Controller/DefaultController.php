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
    private const DEFAULT_TARGET = '11.5.0';

    public function indexAction(string $target = self::DEFAULT_TARGET): void
    {
        $target = trim($target);
        $targetInvalid = !preg_match('/^\d+\.\d+(\.\d+)?$/', $target);
        if ($targetInvalid) {
            $target = self::DEFAULT_TARGET;
        }

        $catalog = new ExtensionCatalog();
        $rows = [];
        if ($catalog->countEntries() > 0) {
            /** @var ListUtility $listUtility */
            $listUtility = $this->objectManager->get(ListUtility::class);
            $extensions = $listUtility->getAvailableAndInstalledExtensionsWithAdditionalInformation();
            ksort($extensions);
            foreach ($extensions as $key => $extension) {
                if (($extension['type'] ?? '') !== 'Local' || empty($extension['installed'])) {
                    continue;
                }
                $rows[] = $this->buildRow((string)$key, $extension, $catalog, $target);
            }
        }

        $this->view->assignMultiple([
            'requestArguments' => $this->request->getArguments(),
            'currentVersion' => VersionNumberUtility::getCurrentTypo3Version(),
            'target' => $target,
            'targetInvalid' => $targetInvalid,
            'catalogEmpty' => $rows === [] && $catalog->countEntries() === 0,
            'rows' => $rows,
        ]);
    }

    private function buildRow(string $key, array $extension, ExtensionCatalog $catalog, string $target): array
    {
        $installed = (string)($extension['version'] ?? '');
        $versions = $catalog->findVersions($key);

        $installedRow = null;
        $recommended = null;
        foreach ($versions as $candidate) {
            if ($candidate['version'] === $installed) {
                $installedRow = $candidate;
            }
            if ($recommended === null
                && $candidate['reviewState'] !== -1
                && VersionRange::contains($candidate['typo3Range'], $target)
            ) {
                $recommended = $candidate['version'];
            }
        }

        $installedCompatible = $installedRow !== null
            ? VersionRange::contains($installedRow['typo3Range'], $target)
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
            'recommended' => $recommended,
            'status' => $status,
            'badge' => $badge,
        ];
    }
}