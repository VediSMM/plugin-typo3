<?php

declare(strict_types=1);

return [
    'vedismm_submit_page' => [
        'path' => '/vedismm/submit-page',
        'target' => \VediSMM\Typo3\Controller\SubmissionController::class . '::submitPageAction',
        'methods' => ['POST'],
    ],
];
