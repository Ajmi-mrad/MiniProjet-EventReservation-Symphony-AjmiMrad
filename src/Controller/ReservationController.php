<?php

namespace App\Controller;

use App\Entity\Event;
use App\Entity\Reservation;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class ReservationController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    #[Route('/event/{id}/reserve', name: 'app_reservation_new', methods: ['GET', 'POST'])]
    public function reserve(Event $event, Request $request): Response
    {
        if ($event->getAvailableSeats() <= 0) {
            $this->addFlash('error', 'Sorry, this event is fully booked.');
            return $this->redirectToRoute('app_event_show', ['id' => $event->getId()]);
        }

        if ($request->isMethod('POST')) {
            $reservation = new Reservation();
            $reservation->setEvent($event);
            $reservation->setName($request->request->get('name'));
            $reservation->setEmail($request->request->get('email'));
            $reservation->setPhone($request->request->get('phone'));
            $reservation->setCreatedAt(new \DateTime());

            $this->entityManager->persist($reservation);
            $this->entityManager->flush();

            return $this->redirectToRoute('app_reservation_confirmation', [
                'id' => $reservation->getId(),
            ]);
        }

        return $this->render('reservation/form.html.twig', [
            'event' => $event,
        ]);
    }

    #[Route('/reservation/{id}/confirmation', name: 'app_reservation_confirmation')]
    public function confirmation(Reservation $reservation): Response
    {
        return $this->render('reservation/confirmation.html.twig', [
            'reservation' => $reservation,
        ]);
    }
}
