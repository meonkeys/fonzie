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
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

final class SyncMessages extends Command {
	public function __construct(
		private readonly MessageService $service,
	) {
		parent::__construct();
	}

	#[Override]
	protected function configure(): void {
		$this
			->setName('nct:sync-messages')
			->setDescription('Pulls incoming and sent messages from the phone\'s SMSGate and stores any Nextcloud doesn\'t have yet, same as opening the NCT page does.');
	}

	#[Override]
	protected function execute(InputInterface $input, OutputInterface $output): int {
		$output->writeln('Stored ' . $this->service->syncMessages() . ' new message(s).');

		return 0;
	}
}
