<?php

namespace App\Controllers;

use App\Models\EventModel;
use App\Models\EventCategoryModel;
use App\Models\TicketTypeModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class Home extends BaseController
{
    protected $eventModel;
    protected $categoryModel;
    protected $ticketTypeModel;

    public function __construct()
    {
        $this->eventModel = new EventModel();
        $this->categoryModel = new EventCategoryModel();
        $this->ticketTypeModel = new TicketTypeModel();

        helper(['url', 'text']);
    }

    // ==========================================
    // HOMEPAGE DAN KATALOG ACARA
    // ==========================================

    public function index()
    {
        $search = trim((string) $this->request->getGet('q'));
        $categoryId = (int) $this->request->getGet('category');

        $builder = $this->eventModel
            ->select('events.*, event_categories.name AS category_name')
            ->join(
                'event_categories',
                'event_categories.id = events.category_id',
                'left'
            )
            ->where('events.status', 'published');

        // PENCARIAN ACARA
        if ($search !== '') {
            $builder->groupStart()
                ->like('events.title', $search)
                ->orLike('events.description', $search)
                ->orLike('events.venue', $search)
                ->groupEnd();
        }

        // FILTER KATEGORI
        if ($categoryId > 0) {
            $builder->where('events.category_id', $categoryId);
        }

        $events = $builder
            ->orderBy('events.start_at', 'ASC')
            ->findAll();

        $categories = $this->categoryModel
            ->orderBy('name', 'ASC')
            ->findAll();

        return view('public/home', [
            'title' => 'Temukan Acara',
            'events' => $events,
            'categories' => $categories,
            'search' => $search,
            'selectedCategory' => $categoryId,
        ]);
    }

    // ==========================================
    // DETAIL ACARA
    // ==========================================

    public function detail($slug)
    {
        $event = $this->eventModel
            ->select('events.*, event_categories.name AS category_name')
            ->join(
                'event_categories',
                'event_categories.id = events.category_id',
                'left'
            )
            ->where('events.slug', $slug)
            ->where('events.status', 'published')
            ->first();

        if (!$event) {
            throw PageNotFoundException::forPageNotFound(
                'Acara tidak ditemukan.'
            );
        }

        $ticketTypes = $this->ticketTypeModel
            ->where('event_id', $event['id'])
            ->where('status', 'active')
            ->orderBy('price', 'ASC')
            ->findAll();

        // Waktu disamakan dengan zona waktu Indonesia.
        $timezone = new \DateTimeZone('Asia/Jakarta');
        $now = new \DateTimeImmutable('now', $timezone);

        foreach ($ticketTypes as &$ticket) {

            $ticket['available'] = max(
                0,
                (int) $ticket['quota']
                - (int) $ticket['sold']
                - (int) $ticket['reserved']
            );

            $ticket['sales_state'] = 'available';

            if ($ticket['available'] <= 0) {
                $ticket['sales_state'] = 'sold_out';
            }

            if (
                $ticket['sales_start_at'] &&
                $now < new \DateTimeImmutable(
                    $ticket['sales_start_at'],
                    $timezone
                )
            ) {
                $ticket['sales_state'] = 'upcoming';
            }

            if (
                $ticket['sales_end_at'] &&
                $now > new \DateTimeImmutable(
                    $ticket['sales_end_at'],
                    $timezone
                )
            ) {
                $ticket['sales_state'] = 'closed';
            }

            $eventStart = new \DateTimeImmutable(
            $event['start_at'],
            $timezone
        );

        if ($now >= $eventStart) {
            $ticket['sales_state'] = 'closed';
        }
        }

        unset($ticket);

        return view('public/detail', [
            'title' => $event['title'],
            'event' => $event,
            'ticketTypes' => $ticketTypes,
        ]);
    }
}
