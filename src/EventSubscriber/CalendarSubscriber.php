<?php

namespace App\EventSubscriber;

// ...

use App\Repository\ReservationRepository;
use CalendarBundle\Entity\Event;
use CalendarBundle\Event\SetDataEvent;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class CalendarSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly ReservationRepository $reservationRepository,
        private readonly UrlGeneratorInterface $router
    ) {}

    // ...

public static function getSubscribedEvents()
    {
        return [
            SetDataEvent::class => 'onCalendarSetData',
        ];
    }

public function onCalendarSetData(SetDataEvent $setDataEvent)
    {

        $start = $setDataEvent->getStart();
        $end = $setDataEvent->getEnd();
        $filters = $setDataEvent->getFilters();

        // Modify the query to fit to your entity and needs
        // Change booking.beginAt by your start date property
        $reservations = $this->reservationRepository
            ->createQueryBuilder('reservation')
            ->where('reservation.startDate BETWEEN :start and :end OR reservation.endDate BETWEEN :start and :end')
            ->setParameter('start', $start->format('Y-m-d H:i:s'))
            ->setParameter('end', $end->format('Y-m-d H:i:s'))
            ->getQuery()
            ->getResult()
        ;

        foreach ($reservations as $reservation) {
            // this create the events with your data (here booking data) to fill calendar
            $bookingEvent = new Event(
                $reservation->getTitle(),
                $reservation->getStartDate(),
                $reservation->getEndDate() // If the end date is null or not defined, a all day event is created.
            );

            /*
             * Add custom options to events
             *
             * For more information see: https://fullcalendar.io/docs/event-object
             */
            $bookingEvent->setOptions([
                'backgroundColor' => 'red',
                //'borderColor' => 'red',
            ]);
            // $bookingEvent->addOption(
            //     'url',
            //     $this->router->generate('app_reservation_show', [
            //         'id' => $reservation->getId(),
            //     ])
            // );

            // finally, add the event to the CalendarEvent to fill the calendar
            $setDataEvent->addEvent($bookingEvent);
        }
    }
}