<?php

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace demosplan\DemosPlanCoreBundle\Command\Db;

use demosplan\DemosPlanCoreBundle\Application\DemosPlanKernel;
use demosplan\DemosPlanCoreBundle\Command\CoreCommand;
use demosplan\DemosPlanCoreBundle\Utilities\DemosPlanPath;
use EFrane\ConsoleAdditions\Batch\Batch;
use Exception;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * dplan:migrate.
 *
 * Simplify running core and project migrations
 *
 * This basically does
 *
 * sf doctrine:migrate:migrate && sf doctrine:migrate:migrate -C /vendor/demosplan/DemosPlanCoreBundle/Resources/config/project_migrations.yml
 */
#[AsCommand(name: 'dplan:migrate', description: 'Run core and project migrations in correct order')]
class MigrateCommand extends CoreCommand
{
    public function configure(): void
    {
        $this->addOption('db', null, InputOption::VALUE_REQUIRED, 'Use Database configuration');
    }

    /**
     * @throws Exception
     */
    public function execute(InputInterface $input, OutputInterface $output): int
    {
        $env = $input->getOption('env');
        $db = $input->getOption('db');

        if (null !== $db) {
            $db = '--conn='.$db;
        }

        $commands = [
            "dplan:migrations:cache --env={$env}",
            "doctrine:migrations:sync-metadata-storage {$db} --env={$env}",
            // delete migration named "on" that was created by initial database creation
            "doctrine:migrations:version on --delete {$db} --env={$env} ",
        ];

        $migrationsConfigurationPath = DemosPlanPath::getProjectPath('app/config/project_migrations.yml');
        $migrationsSyncCommand = 'doctrine:migrations:sync-metadata-storage --configuration ';
        $migrationsCommand = 'doctrine:migrations:migrate --configuration ';

        $commands[] = "doctrine:migrations:migrate -vvv {$db} --env={$env}";
        $commands[] = $migrationsSyncCommand.$migrationsConfigurationPath." {$db} --env={$env}";
        $commands[] = $migrationsCommand.$migrationsConfigurationPath." {$db} --env={$env}";

        /** @var DemosPlanKernel $kernel */
        $kernel = $this->getApplication()->getKernel();
        $activeProject = $kernel->getActiveProject();

        $batch = Batch::create($this->getApplication(), $output);

        \collect($commands)->map(
            static function (string $commandString): array {
                return collect(['bin/console'])
                    ->merge(explode(' ', $commandString))
                    // remove empty entries when no $db is given
                    ->filter()
                    ->toArray();
            }
        )->each(
            static function (array $command) use ($batch, $activeProject) {
                $batch->addShell($command, DemosPlanPath::getRootPath(), ['ACTIVE_PROJECT' => $activeProject]);
            }
        );

        foreach ($batch->getActions() as $action) {
            $exitCode = $batch->runOne($action);
            if (Command::SUCCESS !== $exitCode) {
                $output->writeln("<error>Migration step failed with exit code {$exitCode}: {$action}</error>");

                return Command::FAILURE;
            }
        }

        return Command::SUCCESS;
    }
}
