<?php

namespace App\Command;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\Question;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[AsCommand(name: 'app:create-admin', description: 'Create or promote the first RoomBooking administrator account.')]
final class CreateAdminCommand extends Command
{
    public function __construct(private EntityManagerInterface $em, private UserPasswordHasherInterface $hasher, private ValidatorInterface $validator) { parent::__construct(); }
    protected function configure(): void
    {
        $this->addArgument('email', InputArgument::OPTIONAL, 'Administrator email address')
            ->addArgument('first-name', InputArgument::OPTIONAL, 'First name')
            ->addArgument('last-name', InputArgument::OPTIONAL, 'Last name');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new \Symfony\Component\Console\Style\SymfonyStyle($input, $output);
        $email = (string) ($input->getArgument('email') ?: $io->ask('Administrator email'));
        $first = (string) ($input->getArgument('first-name') ?: $io->ask('First name'));
        $last = (string) ($input->getArgument('last-name') ?: $io->ask('Last name'));
        $user = $this->em->getRepository(User::class)->findOneBy(['email' => mb_strtolower(trim($email))]) ?? new User();
        $user->setEmail($email)->setFirstName($first)->setLastName($last)->setRoles(['ROLE_ADMIN']);
        $errors = $this->validator->validate($user);
        if (count($errors)) { foreach ($errors as $error) $io->error($error->getMessage()); return Command::FAILURE; }
        $question = new Question('Set a password (at least 12 characters): '); $question->setHidden(true); $question->setHiddenFallback(false);
        $password = (string) $io->askQuestion($question);
        if (strlen($password) < 12) { $io->error('The password must contain at least 12 characters.'); return Command::FAILURE; }
        $user->setPassword($this->hasher->hashPassword($user, $password));
        $this->em->persist($user); $this->em->flush();
        $io->success(sprintf('Administrator account %s is ready.', $user->getEmail()));
        return Command::SUCCESS;
    }
}
