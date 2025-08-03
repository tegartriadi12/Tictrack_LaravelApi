<?php

namespace App\Http\Controllers;

use App\Http\Requests\TicketReplyStoreRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Requests\TicketStoreRequest;
use App\Http\Resources\TicketReplyResource;
use App\Http\Resources\TicketResource;
use App\Models\Ticket;
use App\Models\TicketReply;
use Exception;

class TicketController extends Controller
{
    public function index(Request $request)
    {
        try {
            $query = Ticket::query();

            // Filter pencarian
            if ($request->search) {
                $query->where(function($q) use ($request) {
                    $q->where('code', 'like', '%' . $request->search . '%')
                      ->orWhere('title', 'like', '%' . $request->search . '%');
                });
            }

            if ($request->status) {
                $query->where('status', $request->status);
            }

            if ($request->priority) {
                $query->where('priority', $request->priority);
            }

            // Filter berdasarkan user jika rolenya 'user'
            if (auth()->user()->role === 'user') {
                $query->where('user_id', auth()->id());
            }

            $tickets = $query->orderBy('created_at', 'desc')->get();

            return response()->json([
                'message' => 'Data Tiket Berhasil Ditampilkan',
                'data'    => TicketResource::collection($tickets),
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'message' => 'Terjadi Kesalahan',
                'error'   => $e->getMessage(),
                'data'    => null,
            ], 500);
        }
    }

    public function store(TicketStoreRequest $request)
    {
        $data = $request->validated();
        DB::beginTransaction();

        try {
            $ticket = new Ticket();
            $ticket->user_id     = auth()->id();
            $ticket->code        = 'TIC-' . rand(10000, 99999);
            $ticket->title       = $data['title'];
            $ticket->description = $data['description'];
            $ticket->status      = 'open';
            $ticket->priority    = $data['priority'];
            $ticket->save();

            DB::commit();

            return response()->json([
                'message' => 'Ticket Berhasil Ditambahkan',
                'data'    => new TicketResource($ticket),
            ], 201);
        } catch (Exception $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'Terjadi Kesalahan',
                'error'   => $e->getMessage(),
                'data'    => null,
            ], 500);
        }
    }

    public function show($code)
    {
        try {
            $ticket = Ticket::where('code', $code)->first();

            if(!$ticket){
                return response()->json([
                    'message'   => 'Tiket Tidak Ditemukan'
                ], 404);
            }

            if(auth()->user()->role == 'user' && $ticket->user_id != auth()->user()->id){
                return response()->json([
                    'message'   => 'Anda Tidak Diperbolehkan mengkakses tiket ini'
                ], 403);
            }
            return response()->json([
                'message'   => 'Tiket Berhasil Ditampilkan',
                'data'      => new TicketResource($ticket)
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'message' => 'Terjadi Kesalahan',
                'error'   => $e->getMessage(),
                'data'    => null,
            ], 500);
        }
    }

    public function storeReply(TicketReplyStoreRequest $request,$code)
    {
        $data = $request->validated();
        DB::beginTransaction();

        try {
            $ticket = Ticket::where('code', $code)->first();

            if(!$ticket){
                return response()->json([
                    'message'   => 'Ticket Tidak Ditemukan'
                ], 404);
            }

            if(auth()->user()->role == 'user' && $ticket->user_id != auth()->user()->id){
                return response()->json([
                    'message'   => 'Anda Tidak Diperbolehkan Membalas Tiket Ini!'
                ], 404);
            }

            $ticketReply = new TicketReply();
            $ticketReply->ticket_id = $ticket->id;
            $ticketReply->user_id = auth()->user()->id;
            $ticketReply->content = $data['content'];
            $ticketReply->save();

            if(auth()->user()->role == 'admin'){
                $ticket->status = $data['status'];
                if($data['status'] == 'resolved'){
                    $ticket->completed_at = now();
                }
                $ticket->save();
            }

            DB::commit();
            return response()->json([
                'message' => 'Berhasil Menambahkan Balasan',
                'data'    => new TicketReplyResource($ticketReply)
            ], 201);

        } catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Terjadi Kesalahan',
                'error'   => $e->getMessage()
            ], 500);
        }
    }
}
