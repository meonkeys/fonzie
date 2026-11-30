<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Adam Monsen <haircut@gmail.com>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Fonzie\Command;

use OCA\Fonzie\Service\MessageService;
use Override;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\QuestionHelper;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\ConfirmationQuestion;

final class FlushMessages extends Command {
	public function __construct(
		private readonly MessageService $service,
	) {
		parent::__construct();
	}

	#[Override]
	protected function configure(): void {
		$this
			->setName('fonzie:flush-messages')
			->setDescription('Deletes every message and attachment stored in Nextcloud. Messages the phone\'s SMSGate still has are pulled back the next time the Fonzie page is opened; older ones are gone for good.');
	}

	#[Override]
	protected function execute(InputInterface $input, OutputInterface $output): int {
		/** @var QuestionHelper $helper */
		$helper = $this->getHelper('question');
		$question = new ConfirmationQuestion('Delete all stored messages? Ones SMSGate no longer has cannot be recovered. [y/N] ', false);
		if (!$helper->ask($input, $output, $question)) {
			$output->writeln('Aborted.');

			return 1;
		}

		$output->writeln('Deleted ' . $this->service->flushMessages() . ' message(s).');

		return 0;
	}
}
