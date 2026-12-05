<?php

$finder = (new PhpCsFixer\Finder())
    ->in(__DIR__ . '/../wp-content/plugins/sog-unc-cookie-banner')
    ->in(__DIR__ . '/../wp-content/plugins/sog-unc-utility-bar')
    ->in(__DIR__ . '/../wp-content/plugins/sog-unc-rebrand')
    ->in(__DIR__ . '/../wp-content/plugins/sog-saml-conf')
    ->in(__DIR__ . '/../wp-content/plugins/sog-saml-conf-2027')
    ->in(__DIR__ . '/../wp-content/themes/sog-foundation-parent')
;

return (new PhpCsFixer\Config())
    ->setRules([
        '@PER-CS' => true,
        '@PHP82Migration' => true,
    ])
    ->setFinder($finder)
;