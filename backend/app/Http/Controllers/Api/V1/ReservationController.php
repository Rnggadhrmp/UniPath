<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Services\ReservationWorkflow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ReservationController extends Controller
{
    private function own(Request $request)
    {
        return Reservation::where('user_id', $request->user()->id)->with('room.floor.building');
    }

    private function summary(Reservation $record): array
    {
        return [
            'id'=>(string)$record->id, 'room'=>$record->room ? ['name' => \App\Services\ExhibitionDirectory::historicalName($record)] + $record->room->only(['id','code']) : null,
            'building'=>$record->room?->floor?->building?->name,
            'can_cancel'=>in_array('cancelled', ReservationWorkflow::next($record->status), true),
            'purpose'=>$record->purpose, 'participant_count'=>$record->participant_count,
            'starts_at'=>$record->starts_at->setTimezone('Asia/Jakarta')->toIso8601String(),
            'ends_at'=>$record->ends_at->setTimezone('Asia/Jakarta')->toIso8601String(),
            'status'=>$record->status, 'status_label'=>ReservationWorkflow::LABELS[$record->status] ?? $record->status,
        ];
    }

    public function rooms(Request $request, ReservationWorkflow $workflow)
    {
        $data = $request->validate(['date'=>'required|date_format:Y-m-d'], ['date.required'=>'Pilih tanggal.', 'date.date_format'=>'Tanggal tidak valid.']);
        $day = \Carbon\CarbonImmutable::parse($data['date'],'Asia/Jakarta');
        $rooms = \App\Services\ClassroomFinder::eligible()->with('policy')->whereHas('policy',fn ($q) => $q->where('reservable',true))
            ->orderBy('name')->orderBy('id')->get()->map(fn ($room) => $workflow->options($room,$day))->filter()->values();
        return response()->json(['success'=>true,'data'=>$rooms]);
    }

    public function index(Request $request)
    {
        $rows = $this->own($request)->latest('id')->paginate(20);
        return response()->json(['success'=>true,'data'=>$rows->getCollection()->map(fn ($row) => $this->summary($row)),
            'meta'=>['current_page'=>$rows->currentPage(),'last_page'=>$rows->lastPage(),'total'=>$rows->total()]]);
    }

    public function show(Request $request, int $id)
    {
        $row = $this->own($request)->findOrFail($id);
        $history = DB::table('reservation_decisions')->where('reservation_id',$id)->orderBy('id')->get(['status','reason','created_at']);
        return response()->json(['success'=>true,'data'=>$this->summary($row) + ['history'=>$history]]);
    }

    public function store(Request $request, ReservationWorkflow $workflow)
    {
        $data = $request->validate([
            'request_id' => ['sometimes', 'required', 'string', 'regex:/\A[0-9a-f]{32}\z/'],
            'room_id'=>'required|integer|min:1','date'=>'required|date_format:Y-m-d',
            'start_time'=>'required|date_format:H:i','end_time'=>'required|date_format:H:i|after:start_time',
            'purpose'=>['required',Rule::in(array_keys(ReservationWorkflow::PURPOSES))],
            'participant_count'=>'required|integer|between:1,65535',
        ], ['*.required'=>'Kolom ini wajib diisi.','*.integer'=>'Masukkan bilangan bulat.',
            '*.date_format'=>'Gunakan format :format.','*.min'=>'Nilai terlalu kecil.',
            '*.between'=>'Jumlah peserta harus antara 1 dan 65.535.','purpose.in'=>'Tujuan kegiatan tidak tersedia.',
            'end_time.after'=>'Waktu selesai harus setelah waktu mulai.']);
        $record = $workflow->submit($request->user(), $data, mobile: true);

        return response()->json([
            'success' => true,
            'message' => $record->wasRecentlyCreated ? 'Pengajuan diterima dan menunggu peninjauan.' : 'Pengajuan sudah tercatat.',
            'data' => $this->summary($record),
        ], $record->wasRecentlyCreated ? 201 : 200);
    }

    public function cancel(Request $request, int $id, ReservationWorkflow $workflow)
    {
        $row = $this->own($request)->findOrFail($id);
        $data = $request->validate(['reason'=>'nullable|string|max:255'],['reason.string'=>'Masukkan alasan berupa teks.','reason.max'=>'Alasan maksimal 255 karakter.']);
        return response()->json(['success'=>true,'data'=>$this->summary($workflow->transition($row,$request->user(),'cancelled',$data['reason'] ?? null,false))]);
    }
}
