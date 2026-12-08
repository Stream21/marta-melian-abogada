<?php

declare(strict_types=1);

namespace App\Infrastructure\Symfony\Command;

use App\Application\Port\CryptoPort;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:crypto:migrate-files',
    description: 'Cifra (idempotente) ficheros bajo var/expedientes|clientes|gastos',
)]
final class MigrateEncryptedFilesCommand extends Command
{
    public function __construct(
        private readonly string $projectDir,
        private readonly CryptoPort $crypto,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Solo informar sin escribir')
            ->addOption('path', null, InputOption::VALUE_REQUIRED, 'Subruta relativa bajo el proyecto', 'var');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        if (!$this->crypto->isEnabled()) {
            $io->error('DOCUMENT_ENCRYPTION_KEY no está configurada.');

            return Command::FAILURE;
        }

        $dryRun = (bool) $input->getOption('dry-run');
        $relativeRoot = trim((string) $input->getOption('path'), '/');
        $roots = [
            $this->projectDir . '/' . $relativeRoot . '/expedientes',
            $this->projectDir . '/' . $relativeRoot . '/clientes',
            $this->projectDir . '/' . $relativeRoot . '/gastos',
        ];

        $scanned = 0;
        $encrypted = 0;
        $skipped = 0;

        foreach ($roots as $root) {
            if (!is_dir($root)) {
                continue;
            }
            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS),
            );
            /** @var \SplFileInfo $file */
            foreach ($iterator as $file) {
                if (!$file->isFile()) {
                    continue;
                }
                ++$scanned;
                $path = $file->getPathname();
                $payload = (string) file_get_contents($path);
                if ($this->crypto->isEncryptedBlob($payload)) {
                    ++$skipped;
                    continue;
                }
                if ($dryRun) {
                    $io->writeln('[dry-run] would encrypt: ' . $path);
                    ++$encrypted;
                    continue;
                }
                $cipher = $this->crypto->encrypt($payload);
                if (false === file_put_contents($path, $cipher)) {
                    $io->error('No se pudo escribir: ' . $path);

                    return Command::FAILURE;
                }
                ++$encrypted;
            }
        }

        $io->success(sprintf(
            'Scanned=%d encrypted=%d already_encrypted=%d dryRun=%s',
            $scanned,
            $encrypted,
            $skipped,
            $dryRun ? 'yes' : 'no',
        ));

        return Command::SUCCESS;
    }
}
