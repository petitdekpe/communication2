<?php

namespace App\Command;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(name: 'app:create-user', description: "Crée (ou met à jour) un compte d'accès à l'administration")]
class CreateUserCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UserRepository $users,
        private readonly UserPasswordHasherInterface $passwordHasher,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('email', InputArgument::REQUIRED, 'Adresse e-mail (identifiant)')
            ->addArgument('name', InputArgument::OPTIONAL, 'Nom complet', 'Administrateur')
            ->addOption('editor', null, InputOption::VALUE_NONE, 'Crée un éditeur (contenus uniquement) au lieu d\'un administrateur');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $email = mb_strtolower($input->getArgument('email'));

        $password = $io->askHidden('Mot de passe (10 caractères minimum)', static function (?string $value): string {
            if (mb_strlen((string) $value) < 10) {
                throw new \RuntimeException('Le mot de passe doit contenir au moins 10 caractères.');
            }

            return $value;
        });

        $user = $this->users->findOneBy(['email' => $email]) ?? (new User())->setEmail($email);
        $user
            ->setFullName($input->getArgument('name'))
            ->setRoles([$input->getOption('editor') ? 'ROLE_EDITOR' : 'ROLE_ADMIN'])
            ->setPassword($this->passwordHasher->hashPassword($user, $password));

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        $io->success(\sprintf('Compte %s enregistré.', $email));

        return Command::SUCCESS;
    }
}
