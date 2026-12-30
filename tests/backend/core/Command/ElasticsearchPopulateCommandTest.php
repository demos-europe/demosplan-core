<?php

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace Tests\Core\Command;

use ArrayObject;
use demosplan\DemosPlanCoreBundle\Command\ElasticsearchPopulateCommand;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBag;

class ElasticsearchPopulateCommandTest extends TestCase
{
    /**
     * @dataProvider workerProvider
     *
     * @param array<string, string> $options
     * @param list<string>          $expectedSteps
     */
    public function testPersisterDependsOnNumberOfWorkers(int $configured, array $options, array $expectedSteps): void
    {
        $steps = new ArrayObject();
        $sut = $this->createCommand($configured, 0, $steps);

        static::assertSame(Command::SUCCESS, $this->runCommand($sut, $options));
        static::assertSame($expectedSteps, $steps->getArrayCopy());
    }

    public static function workerProvider(): array
    {
        $inPlace = ['reset', 'populate in_place'];
        $queue = ['reset', 'start workers', 'populate queue', 'stop workers'];

        return [
            'single worker'                 => [1, [], $inPlace],
            'several workers'               => [3, [], $queue],
            'option raises configured size' => [1, ['--workers' => '2'], $queue],
            'option lowers configured size' => [3, ['--workers' => '1'], $inPlace],
        ];
    }

    /**
     * @dataProvider failureProvider
     *
     * @param list<string> $expectedSteps
     */
    public function testFailedPopulateIsReported(int $workers, array $expectedSteps): void
    {
        $steps = new ArrayObject();
        $sut = $this->createCommand($workers, 255, $steps);

        static::assertSame(Command::FAILURE, $this->runCommand($sut, []));
        static::assertSame($expectedSteps, $steps->getArrayCopy());
    }

    public static function failureProvider(): array
    {
        return [
            'in place'                 => [1, ['reset', 'populate in_place']],
            'queue also stops workers' => [2, ['reset', 'start workers', 'populate queue', 'stop workers']],
        ];
    }

    private function runCommand(Command $command, array $options): int
    {
        return $command->run(new ArrayInput($options), new BufferedOutput());
    }

    /**
     * @param ArrayObject<int, string> $steps
     */
    private function createCommand(int $workers, int $populateExitCode, ArrayObject $steps): ElasticsearchPopulateCommand
    {
        $parameterBag = new ParameterBag(['elasticsearch_populate_workers' => $workers]);

        return new class($parameterBag, $populateExitCode, $steps) extends ElasticsearchPopulateCommand {
            public function __construct(ParameterBag $parameterBag, private readonly int $populateExitCode, private readonly ArrayObject $steps)
            {
                parent::__construct($parameterBag);
            }

            protected function resetIndex(OutputInterface $output): void
            {
                $this->steps->append('reset');
            }

            protected function startWorkers(OutputInterface $output): void
            {
                $this->steps->append('start workers');
            }

            protected function stopWorkers(OutputInterface $output): void
            {
                $this->steps->append('stop workers');
            }

            protected function populate(string $pagerPersister, OutputInterface $output): int
            {
                $this->steps->append('populate '.$pagerPersister);

                return $this->populateExitCode;
            }
        };
    }
}
