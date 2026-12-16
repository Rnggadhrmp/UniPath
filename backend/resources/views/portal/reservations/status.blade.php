<span data-reservation-status="{{ $reservation->status }}">{{ \App\Services\ReservationWorkflow::LABELS[$reservation->status] ?? 'Status tidak tersedia' }}</span>
