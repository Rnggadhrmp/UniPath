<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Services\ReservationWorkflow;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ReservationController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate(['status'=>['nullable',Rule::in(array_keys(ReservationWorkflow::LABELS))],
            'room'=>'nullable|string|max:120','building'=>'nullable|string|max:160','date'=>'nullable|date_format:Y-m-d'],
            ['*.in'=>'Status tidak tersedia.','*.max'=>'Teks filter terlalu panjang.','*.string'=>'Gunakan teks pencarian.','date.date_format'=>'Gunakan tanggal yang valid.']);
        $rows = Reservation::with(['user','room.floor.building'])->latest('starts_at')->latest('id');
        if ($status = $filters['status'] ?? null) {
            $rows->where('status',$status);
        }
        foreach (['room'=>'room','building'=>'room.floor.building'] as $key=>$relation) {
            if ($term = $filters[$key] ?? null) {
                $rows->whereHas($relation,fn ($q) => $q->where(fn ($names) => $names->where('name','like',"%$term%")->orWhere('code','like',"%$term%")));
            }
        }
        if ($date = $filters['date'] ?? null) {
            $day = CarbonImmutable::parse($date,'Asia/Jakarta')->startOfDay();
            $rows->where('starts_at','>=',$day->utc())->where('starts_at','<',$day->addDay()->utc());
        }
        return view('admin.reservations.index',['rows'=>$rows->paginate(20)->withQueryString()]);
    }

    public function show(Reservation $reservation)
    {
        $history = DB::table('reservation_decisions as d')->join('users as u','u.id','=','d.actor_id')
            ->where('d.reservation_id',$reservation->id)->orderBy('d.id')->get(['d.*','u.name']);
        return view('admin.reservations.show',['row'=>$reservation->load('room.floor.building','user'),'history'=>$history]);
    }

    public function decide(Request $request, Reservation $reservation, ReservationWorkflow $workflow)
    {
        $data = $request->validate(['status'=>'required|in:reviewing,confirmed,rejected','confirmation'=>'accepted',
            'reason'=>'required_if:status,rejected|nullable|string|max:255','coverage'=>'sometimes|accepted'],
            ['*.required'=>'Pilih tindakan.','*.accepted'=>'Konfirmasi diperlukan.','*.in'=>'Tindakan tidak tersedia.',
            'reason.required_if'=>'Tuliskan alasan penolakan.','reason.string'=>'Alasan harus berupa teks.','reason.max'=>'Alasan maksimal 255 karakter.']);
        $workflow->transition($reservation,$request->user('admin'),$data['status'],$data['reason'] ?? null,$request->boolean('coverage'));
        return back()->with('status','Keputusan reservasi tersimpan.');
    }
}
