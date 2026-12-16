<?php

/*
 * Fails the image build when an addon from the project's addons.yml is not installed.
 *
 * dplan:addon:autoinstall reports success even when an install fails, and its exit code is ignored
 * in the Dockerfile, so the result is checked here: every configured addon must be registered and
 * enabled in addons/addons.yaml, in the configured version unless it is installed from a branch.
 *
 * Usage: php verify-addons.php <project>
 */

declare(strict_types=1);

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

use Symfony\Component\Yaml\Yaml;

require_once __DIR__.'/vendor/autoload.php';

$project = $argv[1] ?? '';
if ('' === $project) {
    fwrite(STDERR, "Usage: php verify-addons.php <project>\n");
    exit(2);
}

$configFile = __DIR__."/projects/{$project}/app/config/addons.yml";
$configured = is_file($configFile) ? (Yaml::parseFile($configFile)['dplan_addons'] ?? []) : [];
if ([] === $configured) {
    echo "No addons configured for {$project}.\n";
    exit(0);
}

$registryFile = __DIR__.'/addons/addons.yaml';
$installed = is_file($registryFile) ? (Yaml::parseFile($registryFile)['addons'] ?? []) : [];

$errors = [];
foreach ($configured as $addon) {
    $name = $addon['name'];
    $entry = $installed['demos-europe/'.$name] ?? null;
    $expected = isset($addon['branch']) ? "branch {$addon['branch']}" : $addon['version'];

    if (null === $entry) {
        $errors[] = "{$name} ({$expected}) is not installed";
    } elseif (true !== ($entry['enabled'] ?? false)) {
        $errors[] = "{$name} is installed but not enabled";
    } elseif (!isset($addon['branch']) && $entry['version'] !== $addon['version']) {
        $errors[] = "{$name} is installed in {$entry['version']} instead of {$addon['version']}";
    }
}

if ([] !== $errors) {
    fwrite(STDERR, "Addon installation incomplete for {$project}:\n  - ".implode("\n  - ", $errors)."\n");
    exit(1);
}

echo 'All '.count($configured)." addons of {$project} are installed.\n";
