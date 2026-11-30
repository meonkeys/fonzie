<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Adam Monsen <haircut@gmail.com>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Nct\Command;

use OCA\Nct\Service\MessageService;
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
			->setName('nct:flush-messages')
			->setDescription('Deletes every message and attachment stored in Nextcloud. Incoming messages still in the phone\'s SMSGate inbox can be pulled back with occ nct:sync-inbox; sent messages are stored only in Nextcloud and are gone for good.');
	}

	#[Override]
	protected function execute(InputInterface $input, OutputInterface $output): int {
		/** @var QuestionHelper $helper */
		$helper = $this->getHelper('question');
		$question = new ConfirmationQuestion('Delete all stored messages, including sent ones, which cannot be recovered? [y/N] ', false);
		if (!$helper->ask($input, $output, $question)) {
			$output->writeln('Aborted.');

			return 1;
		}

		$output->writeln('Deleted ' . $this->service->flushMessages() . ' message(s).');

		return 0;
	}
}
