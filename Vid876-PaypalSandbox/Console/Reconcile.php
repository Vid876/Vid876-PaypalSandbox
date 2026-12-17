<?php
declare(strict_types=1);

namespace Vid876\PaypalSandbox\Console;

use Magento\Framework\App\Area;
use Magento\Framework\App\State;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Vid876\PaypalSandbox\Model\Checkout;

class Reconcile extends Command
{
    public function __construct(
        private readonly Checkout $checkout,
        private readonly State $state
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->setName('vid876:paypal:reconcile')
            ->setDescription('Record a completed PayPal Sandbox payment after an interrupted return.')
            ->addArgument('store', InputArgument::REQUIRED, 'Numeric Magento store ID')
            ->addArgument('order', InputArgument::REQUIRED, 'Magento order increment ID');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $store = (int) $input->getArgument('store');
        $number = (string) $input->getArgument('order');
        try {
            $this->state->emulateAreaCode(Area::AREA_FRONTEND, function () use ($store, $number) {
                return $this->checkout->run($store, $number, 'reconcile', '', '');
            });
            $output->writeln('<info>Payment already recorded or successfully reconciled.</info>');
            return Command::SUCCESS;
        } catch (\Throwable $e) {
            $output->writeln('<error>No completed payment could be verified. Check the order and sandbox settings.</error>');
            return Command::FAILURE;
        }
    }
}
