<?php

namespace App\Command;

use App\Entity\Event;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:seed-it-events',
    description: 'Replaces current data with Tunisia-based IT events.',
)]
class SeedItEventsCommand extends Command
{
    private const EVENTS = [
        [
            'title' => 'Tunisia Code Sprint Hackathon',
            'description' => 'A 24-hour hackathon focused on civic-tech and smart city solutions. Teams build real prototypes, get mentor feedback, and pitch to a Tunisian tech jury.',
            'date' => '2026-04-18 09:00:00',
            'location' => 'Cite des Sciences, Tunis',
            'seats' => 180,
            'image' => 'https://images.unsplash.com/photo-1518770660439-4636190af475?auto=format&fit=crop&w=1400&q=80',
        ],
        [
            'title' => 'National Problem Solving Challenge',
            'description' => 'Competitive programming and algorithmic problem solving for university teams. Includes warm-up sessions, live ranking, and coaching on contest strategy.',
            'date' => '2026-05-09 10:00:00',
            'location' => 'Novation City, Sousse',
            'seats' => 220,
            'image' => 'https://images.unsplash.com/photo-1526379095098-d400fd0bf935?auto=format&fit=crop&w=1400&q=80',
        ],
        [
            'title' => 'AI and Cloud Tech Talks Tunisia',
            'description' => 'A full day of tech talks on AI agents, cloud architecture, and production security. Speakers include engineers from Tunisian startups and regional labs.',
            'date' => '2026-06-06 14:00:00',
            'location' => 'Sfax Digital Research Center, Sfax',
            'seats' => 150,
            'image' => 'https://images.unsplash.com/photo-1582192730841-2a682d7375f9?auto=format&fit=crop&w=1400&q=80',
        ],
        [
            'title' => 'Cyber Defense CTF Night',
            'description' => 'Hands-on capture-the-flag event for students and junior developers. Participants solve web, reverse engineering, and forensic challenges in teams.',
            'date' => '2026-07-04 18:00:00',
            'location' => 'El Ghazala Technopark, Ariana',
            'seats' => 120,
            'image' => 'https://images.unsplash.com/photo-1550751827-4bd374c3f58b?auto=format&fit=crop&w=1400&q=80',
        ],
        [
            'title' => 'Open Source Builders Weekend',
            'description' => 'Collaborative weekend for building open source tools with maintainers from the local ecosystem. Includes onboarding, issue triage, and release planning.',
            'date' => '2026-09-12 09:30:00',
            'location' => 'INSAT Campus, Tunis',
            'seats' => 160,
            'image' => 'https://images.unsplash.com/photo-1517048676732-d65bc937f952?auto=format&fit=crop&w=1400&q=80',
        ],
        [
            'title' => 'Data Engineering Problem Solving Day',
            'description' => 'Practical workshops on pipelines, SQL optimization, and debugging data quality issues. The day ends with a team challenge based on real-world datasets.',
            'date' => '2026-10-24 15:00:00',
            'location' => 'Technopole Borj Cedria, Ben Arous',
            'seats' => 140,
            'image' => 'https://images.unsplash.com/photo-1461749280684-dccba630e2f6?auto=format&fit=crop&w=1400&q=80',
        ],
    ];

    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $connection = $this->entityManager->getConnection();

        $connection->beginTransaction();

        try {
            $connection->executeStatement('TRUNCATE TABLE reservation RESTART IDENTITY CASCADE');
            $connection->executeStatement('TRUNCATE TABLE event RESTART IDENTITY CASCADE');

            foreach (self::EVENTS as $eventData) {
                $event = (new Event())
                    ->setTitle($eventData['title'])
                    ->setDescription($eventData['description'])
                    ->setDate(new \DateTime($eventData['date']))
                    ->setLocation($eventData['location'])
                    ->setSeats($eventData['seats'])
                    ->setImage($eventData['image']);

                $this->entityManager->persist($event);
            }

            $this->entityManager->flush();
            $connection->commit();
        } catch (\Throwable $exception) {
            if ($connection->isTransactionActive()) {
                $connection->rollBack();
            }

            $io->error(sprintf('Unable to seed IT events: %s', $exception->getMessage()));

            return Command::FAILURE;
        }

        $io->success(sprintf(
            'Current data removed. Inserted %d IT events in Tunisia.',
            count(self::EVENTS)
        ));

        return Command::SUCCESS;
    }
}
