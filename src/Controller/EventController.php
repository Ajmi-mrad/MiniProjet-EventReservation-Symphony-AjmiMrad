<?php

namespace App\Controller;

use App\Entity\Event;
use App\Repository\EventRepository;
use App\Repository\ReservationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\String\Slugger\SluggerInterface;

class EventController extends AbstractController
{
    public function __construct(
        private readonly EventRepository $eventRepository,
        private readonly ReservationRepository $reservationRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly SluggerInterface $slugger,
    ) {
    }


    #[Route('/', name: 'app_home')]
    public function index(): Response
    {
        $events = $this->eventRepository->findUpcoming();

        return $this->render('event/index.html.twig', [
            'events' => $events,
        ]);
    }

    #[Route('/event/{id}', name: 'app_event_show', requirements: ['id' => '\d+'])]
    public function show(Event $event): Response
    {
        return $this->render('event/show.html.twig', [
            'event' => $event,
        ]);
    }


    #[Route('/admin', name: 'admin_index')]
    public function adminIndex(): Response
    {
        return $this->redirectToRoute('admin_dashboard');
    }

    #[Route('/admin/dashboard', name: 'admin_dashboard')]
    public function adminDashboard(): Response
    {
        $events = $this->eventRepository->findAllOrderedByDate();

        return $this->render('admin/dashboard.html.twig', [
            'events' => $events,
        ]);
    }

    #[Route('/admin/event/new', name: 'admin_event_new', methods: ['GET', 'POST'])]
    public function adminCreate(Request $request): Response
    {
        if ($request->isMethod('POST')) {
            $event = new Event();
            $this->handleEventForm($event, $request);

            $this->entityManager->persist($event);
            $this->entityManager->flush();

            $this->addFlash('success', 'Event created successfully!');
            return $this->redirectToRoute('admin_dashboard');
        }

        return $this->render('admin/event_form.html.twig', [
            'event' => null,
            'action' => 'Create',
        ]);
    }

    #[Route('/admin/event/{id}/edit', name: 'admin_event_edit', methods: ['GET', 'POST'])]
    public function adminEdit(Event $event, Request $request): Response
    {
        if ($request->isMethod('POST')) {
            $this->handleEventForm($event, $request);
            $this->entityManager->flush();

            $this->addFlash('success', 'Event updated successfully!');
            return $this->redirectToRoute('admin_dashboard');
        }

        return $this->render('admin/event_form.html.twig', [
            'event' => $event,
            'action' => 'Edit',
        ]);
    }

    #[Route('/admin/event/{id}/delete', name: 'admin_event_delete', methods: ['POST'])]
    public function adminDelete(Event $event, Request $request): Response
    {
        if ($this->isCsrfTokenValid('delete' . $event->getId(), $request->request->get('_token'))) {
            $this->entityManager->remove($event);
            $this->entityManager->flush();
            $this->addFlash('success', 'Event deleted successfully!');
        }

        return $this->redirectToRoute('admin_dashboard');
    }

    #[Route('/admin/event/{id}/reservations', name: 'admin_event_reservations')]
    public function adminReservations(Event $event): Response
    {
        $reservations = $this->reservationRepository->findByEvent($event->getId());

        return $this->render('admin/reservations.html.twig', [
            'event' => $event,
            'reservations' => $reservations,
        ]);
    }


    private function handleEventForm(Event $event, Request $request): void
    {
        $event->setTitle($request->request->get('title'));
        $event->setDescription($request->request->get('description'));
        $event->setDate(new \DateTime($request->request->get('date')));
        $event->setLocation($request->request->get('location'));
        $event->setSeats((int) $request->request->get('seats'));

        
        $imageFile = $request->files->get('image');
        if ($imageFile) {
            $originalFilename = pathinfo($imageFile->getClientOriginalName(), PATHINFO_FILENAME);
            $safeFilename = $this->slugger->slug($originalFilename);
            $newFilename = $safeFilename . '-' . uniqid() . '.' . $imageFile->guessExtension();

            try {
                $imageFile->move(
                    $this->getParameter('kernel.project_dir') . '/public/uploads/events',
                    $newFilename
                );
                $event->setImage('uploads/events/' . $newFilename);
            } catch (FileException $e) {
            }
        }
    }
}
