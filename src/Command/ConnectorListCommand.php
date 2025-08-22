<?php

namespace App\Command;

use App\Service\Connector\ConnectorRegistry;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class ConnectorListCommand extends Command
{
    protected static $defaultName = 'app:connectors:list';

    public function __construct(private ConnectorRegistry $registry)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->setName('app:connectors:list');
        $this->setDescription('List registered connectors');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $connectors = $this->registry->all();
        foreach ($connectors as $id => $c) {
            $output->writeln($id);
        }

        return Command::SUCCESS;
    }
}
