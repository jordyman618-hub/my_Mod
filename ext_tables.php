<?php
defined('TYPO3_MODE') or die();

(static function () {
    \TYPO3\CMS\Extbase\Utility\ExtensionUtility::registerModule(
        'MyMod',
        'tools',
        'mymod',
        'bottom',
        [
            \Vendor\MyMod\Controller\DefaultController::class => 'index',
        ],
        [
            'access' => 'admin',
            'icon' => 'EXT:my_mod/Resources/Public/Icons/Extension.svg',
            'labels' => 'LLL:EXT:my_mod/Resources/Private/Language/locallang_mod.xlf',
        ]
    );
})();
