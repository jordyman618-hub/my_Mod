<?php

$EM_CONF[$_EXTKEY] = [
    'title' => 'My Mod',
    'description' => 'Backend module (Update-Assistent), first skeleton for TYPO3 10.4: only displays a page.',
    'category' => 'module',
    'author' => 'Jordy',
    'state' => 'alpha',
    'version' => '0.1.0',
    'constraints' => [
        'depends' => [
            'typo3' => '10.4.0-10.4.99',
            'php' => '7.4.0-7.4.99',
        ],
        'conflicts' => [],
        'suggests' => [],
    ],
    'autoload' => [
        'psr-4' => [
            'Vendor\\MyMod\\' => 'Classes',
        ],
    ],
];
