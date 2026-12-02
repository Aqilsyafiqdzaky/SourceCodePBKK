<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\Exceptions\PageNotFoundException;
use Endroid\QrCode\Color\Color;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\SvgWriter;

class Tickets extends BaseController
{
    // ==========================================
    // QUERY TIKET MILIK PENGGUNA
    // ==========================================

    private function ticketQuery()
    {
        $db = \Config\Database::connect();

        return $db->table('tickets')
            ->select([
                'tickets.*',
                'order_items.event_title',
                'order_items.ticket_name',
                'order_items.unit_price',
                'orders.order_code',
                'orders.user_id',
                'orders.status AS order_status',
                'events.start_at',
                'events.end_at',
                'events.venue',
                'events.address',
            ])
            ->join(
                'order_items',
                'order_items.id = tickets.order_item_id'
            )
            ->join(
                'orders',
                'orders.id = order_items.order_id'
            )
            ->join(
                'ticket_types',
                'ticket_types.id = order_items.ticket_type_id'
            )
            ->join(
                'events',
                'events.id = ticket_types.event_id'
            )
            ->where(
                'orders.user_id',
                session()->get('user_id')
            )
            ->where(
                'orders.status',
                'paid'
            );
    }

    // ==========================================
    // DAFTAR E-TICKET
    // ==========================================

    public function index()
    {
        $tickets = $this->ticketQuery()
            ->orderBy('tickets.created_at', 'DESC')
            ->get()
            ->getResultArray();

        return view('public/tickets/index', [
            'title' => 'Tiket Saya',
            'tickets' => $tickets,
        ]);
    }

    // ==========================================
    // DETAIL E-TICKET
    // ==========================================

    public function show($id)
    {
        $ticket = $this->ticketQuery()
            ->where('tickets.id', (int) $id)
            ->get()
            ->getRowArray();

        if (!$ticket) {
            throw PageNotFoundException::forPageNotFound(
                'E-ticket tidak ditemukan.'
            );
        }

        return view('public/tickets/show', [
            'title' => 'E-ticket ' . $ticket['ticket_code'],
            'ticket' => $ticket,
        ]);
    }

    // ==========================================
    // GENERATE QR CODE SVG
    // ==========================================

    public function qr($id)
    {
        $ticket = $this->ticketQuery()
            ->where('tickets.id', (int) $id)
            ->get()
            ->getRowArray();

        if (!$ticket) {
            throw PageNotFoundException::forPageNotFound(
                'E-ticket tidak ditemukan.'
            );
        }

        if (!in_array($ticket['status'], ['valid', 'used'], true)) {
            throw PageNotFoundException::forPageNotFound(
                'QR Code tiket tidak tersedia.'
            );
        }

        $qrCode = new QrCode(
            data: $ticket['qr_token'],
            encoding: new Encoding('UTF-8'),
            errorCorrectionLevel: ErrorCorrectionLevel::High,
            size: 320,
            margin: 15,
            roundBlockSizeMode: RoundBlockSizeMode::Margin,
            foregroundColor: new Color(37, 29, 74),
            backgroundColor: new Color(255, 255, 255)
        );

        $writer = new SvgWriter();

        $result = $writer->write($qrCode);

        return $this->response
            ->setHeader('Content-Type', 'image/svg+xml; charset=utf-8')
            ->setHeader('Cache-Control', 'private, no-store')
            ->setBody($result->getString());
    }
}
