<?php

namespace App\Command;

use App\Admin\UploadStorage;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:uploads:sync', description: 'Retire du dossier public les fichiers inutilisés ou non publiés')]
class SyncUploadsCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UploadStorage $storage,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('dry-run', null, InputOption::VALUE_NONE, 'Liste les fichiers concernés sans rien déplacer');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        // An empty database would make every file look unused: refuse to touch anything.
        $references = 0;
        foreach (UploadStorage::FIELDS as $class => $fields) {
            foreach (array_keys($fields) as $property) {
                $references += (int) $this->entityManager
                    ->createQuery(\sprintf('SELECT COUNT(e.id) FROM %s e WHERE e.%s IS NOT NULL', $class, $property))
                    ->getSingleScalarResult();
            }
        }
        if (0 === $references) {
            $io->error('La base ne référence aucun fichier : vérifiez DATABASE_URL. Rien n\'a été déplacé.');

            return Command::FAILURE;
        }

        $folders = array_unique(array_merge(...array_values(array_map('array_values', UploadStorage::FIELDS))));
        $dryRun = (bool) $input->getOption('dry-run');
        $moved = 0;

        foreach ($folders as $folder) {
            $names = array_unique([...$this->storage->filesIn($folder), ...$this->storage->filesIn($folder, private: true)]);
            foreach ($names as $name) {
                if ($this->storage->reconcile($this->entityManager, $folder, $name, $dryRun)) {
                    $io->writeln(\sprintf($dryRun ? 'À déplacer : %s/%s' : 'Déplacé : %s/%s', $folder, $name));
                    ++$moved;
                }
            }
        }

        $io->success(\sprintf($dryRun ? '%d fichier(s) à déplacer.' : '%d fichier(s) déplacé(s).', $moved));

        return Command::SUCCESS;
    }
}
